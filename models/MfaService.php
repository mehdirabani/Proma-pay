<?php

/** TOTP factors for internal accounts. Secrets are encrypted with a server-only key. */
final class MfaService
{
    private const PERIOD_SECONDS = 30;
    private const CODE_DIGITS = 6;

    public static function encryptionReady(): bool
    {
        return self::encryptionKey() !== null;
    }

    public static function isEnabled(int $userId): bool
    {
        if ($userId <= 0) return false;
        $row = Model::fetch('SELECT enabled_at FROM user_mfa_factors WHERE user_id = ? LIMIT 1', [$userId]);
        return !empty($row['enabled_at']);
    }

    public static function newSecret(): string
    {
        return self::base32Encode(random_bytes(20));
    }

    public static function provisioningUri(string $secret, array $user): string
    {
        $issuer = 'Proma Pay';
        $account = trim((string) ($user['email'] ?? '')) ?: trim((string) ($user['username'] ?? $user['id'] ?? 'کاربر'));
        $label = rawurlencode($issuer . ':' . $account);
        return 'otpauth://totp/' . $label . '?secret=' . rawurlencode($secret)
            . '&issuer=' . rawurlencode($issuer) . '&algorithm=SHA1&digits=' . self::CODE_DIGITS
            . '&period=' . self::PERIOD_SECONDS;
    }

    public static function verifyTotp(string $secret, string $code, ?int $time = null): bool
    {
        return self::matchingTotpStep($secret, $code, $time) !== null;
    }

    private static function matchingTotpStep(string $secret, string $code, ?int $time = null): ?int
    {
        $code = preg_replace('/\D+/', '', to_english_digits(trim($code)));
        if (!preg_match('/^\d{' . self::CODE_DIGITS . '}$/', $code)) return null;
        $key = self::base32Decode($secret);
        if ($key === '') return null;
        $counter = intdiv($time ?? time(), self::PERIOD_SECONDS);
        for ($offset = -1; $offset <= 1; $offset++) {
            $step = max(0, $counter + $offset);
            $hash = hash_hmac('sha1', pack('N2', 0, $step), $key, true);
            $position = ord($hash[19]) & 0x0f;
            $binary = unpack('N', substr($hash, $position, 4))[1] & 0x7fffffff;
            $expected = str_pad((string) ($binary % (10 ** self::CODE_DIGITS)), self::CODE_DIGITS, '0', STR_PAD_LEFT);
            if (hash_equals($expected, $code)) return $step;
        }
        return null;
    }

    /** Enables a factor after its first valid code and returns one-time recovery codes. */
    public static function enable(int $userId, string $secret, string $code): array
    {
        $step = self::matchingTotpStep($secret, $code);
        if ($userId <= 0 || $step === null) {
            throw new InvalidArgumentException('کد برنامهٔ احراز هویت معتبر نیست.');
        }
        $ciphertext = self::encryptSecret($userId, self::base32Decode($secret));
        $recoveryCodes = [];
        $hashes = [];
        for ($i = 0; $i < 10; $i++) {
            $raw = strtoupper(bin2hex(random_bytes(5)));
            $recoveryCodes[] = substr($raw, 0, 5) . '-' . substr($raw, 5, 5);
            $hashes[] = password_hash(str_replace('-', '', $recoveryCodes[$i]), PASSWORD_DEFAULT);
        }
        Model::execute(
            'INSERT INTO user_mfa_factors (user_id, secret_ciphertext, recovery_codes_json, last_used_step, enabled_at, created_at, updated_at)
             VALUES (?, ?, ?, ?, NOW(), NOW(), NOW())
             ON DUPLICATE KEY UPDATE secret_ciphertext = VALUES(secret_ciphertext), recovery_codes_json = VALUES(recovery_codes_json), last_used_step = VALUES(last_used_step), enabled_at = NOW(), updated_at = NOW()',
            [$userId, $ciphertext, json_encode($hashes), $step]
        );
        return $recoveryCodes;
    }

    /** Verify a TOTP code, or consume one recovery code exactly once. */
    public static function verifyAndConsume(int $userId, string $code): bool
    {
        Model::begin();
        try {
            $locked = Model::fetch('SELECT secret_ciphertext, recovery_codes_json, last_used_step FROM user_mfa_factors WHERE user_id = ? AND enabled_at IS NOT NULL FOR UPDATE', [$userId]);
            if (!$locked) {
                Model::rollBack();
                return false;
            }
            try {
                $secret = self::decryptSecret($userId, (string) $locked['secret_ciphertext']);
                $step = self::matchingTotpStep(self::base32Encode($secret), $code);
                if ($step !== null && $step > (int) ($locked['last_used_step'] ?? -1)) {
                    Model::execute('UPDATE user_mfa_factors SET last_used_step = ?, updated_at = NOW() WHERE user_id = ?', [$step, $userId]);
                    Model::commit();
                    return true;
                }
            } catch (Throwable $ignored) {
                // Recovery codes remain usable if the server key is unavailable;
                // the TOTP secret itself never falls back to plaintext.
            }
            $hashes = json_decode((string) ($locked['recovery_codes_json'] ?? ''), true);
            if (!is_array($hashes)) {
                Model::rollBack();
                return false;
            }
            $normalized = strtoupper(preg_replace('/[^A-Z0-9]/i', '', to_english_digits($code)));
            foreach ($hashes as $index => $hash) {
                if (is_string($hash) && password_verify($normalized, $hash)) {
                    unset($hashes[$index]);
                    Model::execute('UPDATE user_mfa_factors SET recovery_codes_json = ?, updated_at = NOW() WHERE user_id = ?', [json_encode(array_values($hashes)), $userId]);
                    Model::commit();
                    return true;
                }
            }
            Model::rollBack();
            return false;
        } catch (Throwable $e) {
            Model::rollBack();
            throw $e;
        }
    }

    public static function disable(int $userId): void
    {
        Model::execute('DELETE FROM user_mfa_factors WHERE user_id = ?', [$userId]);
    }

    private static function encryptionKey(): ?string
    {
        $configured = trim((string) getenv('PROMA_MFA_ENCRYPTION_KEY'));
        if ($configured === '') return null;
        if (preg_match('/\A[a-f0-9]{64}\z/i', $configured)) {
            $decoded = hex2bin($configured);
            return is_string($decoded) && strlen($decoded) === 32 ? $decoded : null;
        }
        if (strlen($configured) < 32) return null;
        return hash('sha256', $configured, true);
    }

    private static function encryptSecret(int $userId, string $secret): string
    {
        $key = self::encryptionKey();
        if ($key === null) throw new RuntimeException('کلید رمزنگاری MFA روی سرور تنظیم نشده است.');
        $nonce = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt($secret, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $nonce, $tag, 'proma-mfa:' . $userId, 16);
        if (!is_string($ciphertext)) throw new RuntimeException('ذخیره امن عامل MFA ممکن نشد.');
        return base64_encode($nonce . $tag . $ciphertext);
    }

    private static function decryptSecret(int $userId, string $encoded): string
    {
        $key = self::encryptionKey();
        $payload = base64_decode($encoded, true);
        if ($key === null || !is_string($payload) || strlen($payload) < 29) throw new RuntimeException('عامل MFA قابل رمزگشایی نیست.');
        $secret = openssl_decrypt(substr($payload, 28), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, substr($payload, 0, 12), substr($payload, 12, 16), 'proma-mfa:' . $userId);
        if (!is_string($secret)) throw new RuntimeException('کلید رمزنگاری MFA با کلید ثبت‌شده سازگار نیست.');
        return $secret;
    }

    private static function base32Encode(string $input): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $buffer = 0;
        $bits = 0;
        $output = '';
        foreach (str_split($input) as $char) {
            $buffer = ($buffer << 8) | ord($char);
            $bits += 8;
            while ($bits >= 5) {
                $bits -= 5;
                $output .= $alphabet[($buffer >> $bits) & 31];
            }
            $buffer = $bits > 0 ? ($buffer & ((1 << $bits) - 1)) : 0;
        }
        if ($bits > 0) $output .= $alphabet[($buffer << (5 - $bits)) & 31];
        return $output;
    }

    private static function base32Decode(string $input): string
    {
        $input = strtoupper(preg_replace('/[^A-Z2-7]/', '', $input));
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $buffer = 0;
        $bits = 0;
        $output = '';
        foreach (str_split($input) as $char) {
            $value = strpos($alphabet, $char);
            if ($value === false) return '';
            $buffer = ($buffer << 5) | $value;
            $bits += 5;
            if ($bits >= 8) {
                $bits -= 8;
                $output .= chr(($buffer >> $bits) & 255);
            }
            $buffer = $bits > 0 ? ($buffer & ((1 << $bits) - 1)) : 0;
        }
        return $output;
    }
}
