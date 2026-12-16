"""Linux release deployment. Configuration and this script live OUTSIDE the web root."""
import argparse
import fcntl
import json
import os
from pathlib import Path
import re
import subprocess
import tarfile
import time
import urllib.request
import uuid


def atomic_json(path, value):
    temporary = path.with_suffix('.tmp')
    temporary.write_text(json.dumps(value), encoding='utf-8')
    os.replace(temporary, path)


def switch(current, target):
    temporary = current.parent / ('.switch-' + uuid.uuid4().hex)
    temporary.symlink_to(target, target_is_directory=True)
    os.replace(temporary, current)


def smoke(base, release, attempts=12):
    for attempt in range(attempts):
        try:
            for route in ('health/live', 'health/ready'):
                url = base.rstrip('/') + '/index.php?route=' + route + '&deploy=' + uuid.uuid4().hex
                request = urllib.request.Request(url, headers={'Cache-Control': 'no-cache'})
                with urllib.request.urlopen(request, timeout=10) as response:
                    payload = json.load(response)
                    if response.status != 200 or payload.get('ok') is not True or payload.get('service') != 'proma-pay' or payload.get('release') != release:
                        raise RuntimeError('Health response does not match expected healthy release')
            with urllib.request.urlopen(base.rstrip('/') + '/index.php?route=auth/login', timeout=10) as response:
                body = response.read(2_000_000).decode('utf-8', errors='replace')
                if response.status != 200 or 'type="password"' not in body:
                    raise RuntimeError('Login smoke failed')
            return
        except Exception:
            if attempt == attempts - 1:
                raise
            time.sleep(5)


def extract(archive, destination):
    with tarfile.open(archive, 'r:gz') as bundle:
        for member in bundle.getmembers():
            path = Path(member.name)
            if path.is_absolute() or '..' in path.parts or not (member.isfile() or member.isdir()):
                raise ValueError('Unsafe archive member: ' + member.name)
        bundle.extractall(destination, filter='data')


def deploy(config, archive, revision):
    if not re.fullmatch('[0-9a-f]{40}', revision):
        raise ValueError('Expected full git SHA')
    root = Path(config['root']).resolve()
    current = root / 'current'
    shared = root / 'shared'
    releases = root / 'releases'
    releases.mkdir(parents=True, exist_ok=True)
    with (root / 'deploy.lock').open('w') as lock:
        fcntl.flock(lock, fcntl.LOCK_EX)
        journal = root / 'pending.json'
        reload_command = config['reload_command']
        if not isinstance(reload_command, list) or not reload_command:
            raise ValueError('reload_command must be a nonempty argument array')

        def reload_php():
            subprocess.run(reload_command, check=True, timeout=60)

        # A terminated prior process may have switched the link but not completed smoke.
        if journal.exists():
            pending = json.loads(journal.read_text())
            switch(current, pending['previous'])
            reload_php()
            smoke(config['url'], pending['previous_release'])
            journal.unlink()
        if not current.is_symlink() or not current.resolve().is_dir():
            raise RuntimeError('Bootstrap current symlink to a known good release first')
        previous = current.resolve()
        marker = previous / 'config/deployment-release.php'
        previous_release = None
        if marker.exists():
            match = re.search(r"'([0-9a-f]{40})'", marker.read_text())
            if not match:
                raise RuntimeError('Invalid previous release marker')
            previous_release = match.group(1)
        smoke(config['url'], previous_release, attempts=1)
        candidate = releases / (revision + '-' + uuid.uuid4().hex[:8])
        candidate.mkdir()
        extract(archive, candidate)
        for relative in ('config/database.php', 'installed.lock', 'storage'):
            source = shared / relative
            target = candidate / relative
            if not source.exists() or target.exists() or target.is_symlink():
                raise RuntimeError('Missing shared path or archive includes runtime data: ' + relative)
            target.parent.mkdir(parents=True, exist_ok=True)
            target.symlink_to(source, target_is_directory=source.is_dir())
        (candidate / 'config/deployment-release.php').write_text("<?php return '" + revision + "';\n")
        php = config.get('php', '/usr/bin/php')
        for file in candidate.rglob('*.php'):
            if file.is_symlink() or shared in file.resolve().parents:
                continue
            subprocess.run([php, '-l', str(file)], check=True, stdout=subprocess.DEVNULL, timeout=30)
        atomic_json(journal, {'previous': str(previous), 'previous_release': previous_release, 'candidate': str(candidate)})
        try:
            switch(current, candidate)
            reload_php()
            smoke(config['url'], revision)
        except BaseException:
            switch(current, previous)
            reload_php()
            smoke(config['url'], previous_release)
            journal.unlink()
            print('ROLLBACK: restored and verified previous release', flush=True)
            raise
        journal.unlink()
        atomic_json(root / 'last-success.json', {'revision': revision, 'previous': str(previous), 'current': str(candidate)})
        print('DEPLOYED: ' + revision, flush=True)


if __name__ == '__main__':
    parser = argparse.ArgumentParser()
    parser.add_argument('--config', required=True)
    parser.add_argument('--archive', required=True)
    parser.add_argument('--revision', required=True)
    args = parser.parse_args()
    deploy(json.loads(Path(args.config).read_text()), args.archive, args.revision)
