import importlib.util
import io
import json
from pathlib import Path
import tarfile
import tempfile
import unittest
from unittest.mock import patch

spec = importlib.util.spec_from_file_location('deploy', Path(__file__).resolve().parents[2] / 'scripts/deploy.py')
deploy = importlib.util.module_from_spec(spec)
spec.loader.exec_module(deploy)


class DeploymentTests(unittest.TestCase):
    def setUp(self):
        self.temp = tempfile.TemporaryDirectory()
        self.addCleanup(self.temp.cleanup)
        self.root = Path(self.temp.name)
        self.old = self.root / 'releases/old'
        (self.old / 'config').mkdir(parents=True)
        (self.root / 'current').symlink_to(self.old, target_is_directory=True)
        for item in ('storage', 'config'):
            (self.root / 'shared' / item).mkdir(parents=True)
        for item in ('config/database.php', 'installed.lock'):
            (self.root / 'shared' / item).write_text('persistent')
        self.archive = self.root / 'release.tar.gz'
        with tarfile.open(self.archive, 'w:gz') as archive:
            payload = b'<?php echo 1;'
            member = tarfile.TarInfo('index.php')
            member.size = len(payload)
            archive.addfile(member, io.BytesIO(payload))
        self.config = {'root': str(self.root), 'url': 'https://example.test', 'reload_command': ['true']}

    def run_deploy(self):
        deploy.deploy(self.config, self.archive, 'a' * 40)

    @patch.object(deploy.subprocess, 'run')
    @patch.object(deploy, 'smoke')
    def test_success_preserves_runtime(self, smoke, run):
        self.run_deploy()
        active = (self.root / 'current').resolve()
        self.assertNotEqual(active, self.old)
        self.assertEqual((active / 'storage').resolve(), self.root / 'shared/storage')
        self.assertEqual((active / 'config/database.php').read_text(), 'persistent')
        self.assertTrue(self.old.is_dir())
        self.assertFalse((self.root / 'pending.json').exists())

    @patch.object(deploy.subprocess, 'run')
    @patch.object(deploy, 'smoke', side_effect=[None, RuntimeError('failed smoke'), None])
    def test_failed_release_restores_previous(self, smoke, run):
        with self.assertRaises(RuntimeError):
            self.run_deploy()
        self.assertEqual((self.root / 'current').resolve(), self.old)
        self.assertEqual(smoke.call_args.args[1], None)
        self.assertFalse((self.root / 'pending.json').exists())

    @patch.object(deploy.subprocess, 'run')
    @patch.object(deploy, 'smoke', side_effect=[None, RuntimeError('bad'), RuntimeError('rollback unhealthy')])
    def test_failed_recovery_retains_journal(self, smoke, run):
        with self.assertRaises(RuntimeError):
            self.run_deploy()
        self.assertEqual((self.root / 'current').resolve(), self.old)
        self.assertTrue((self.root / 'pending.json').exists())

    @patch.object(deploy.subprocess, 'run')
    @patch.object(deploy, 'smoke')
    def test_interrupted_deploy_is_recovered_first(self, smoke, run):
        other = self.root / 'releases/interrupted'
        other.mkdir()
        deploy.switch(self.root / 'current', other)
        deploy.atomic_json(self.root / 'pending.json', {'previous': str(self.old), 'previous_release': None})
        self.run_deploy()
        self.assertEqual(smoke.call_args_list[0].args[1], None)
        self.assertEqual(json.loads((self.root / 'last-success.json').read_text())['previous'], str(self.old))

    def test_rejects_archive_traversal(self):
        with tarfile.open(self.archive, 'w:gz') as archive:
            archive.addfile(tarfile.TarInfo('../escape'))
        with self.assertRaises(ValueError):
            deploy.extract(self.archive, self.root / 'candidate')

    @patch.object(deploy.subprocess, 'run', side_effect=RuntimeError('syntax'))
    @patch.object(deploy, 'smoke')
    def test_validation_failure_does_not_switch(self, smoke, run):
        with self.assertRaises(RuntimeError):
            self.run_deploy()
        self.assertEqual((self.root / 'current').resolve(), self.old)

    def test_smoke_rejects_wrong_revision(self):
        response = unittest.mock.MagicMock()
        response.__enter__.return_value = response
        response.status = 200
        response.read.return_value = b'{"ok": true, "service": "proma-pay", "release": "old"}'
        with patch.object(deploy.urllib.request, 'urlopen', return_value=response):
            with self.assertRaises(RuntimeError):
                deploy.smoke('https://example.test', 'a' * 40, attempts=1)


if __name__ == '__main__':
    unittest.main()
