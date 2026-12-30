#!/usr/bin/env python3
"""Rehearse a published dependency upgrade without replacing installed app source."""
import argparse
import base64
from contextlib import closing, contextmanager
from datetime import datetime, timezone
import hashlib
from http.cookiejar import CookieJar
import json
import os
from pathlib import Path
import platform
import re
import secrets
import shutil
import socket
import sqlite3
import subprocess
import tempfile
import time
from urllib.error import HTTPError
from urllib.request import (HTTPCookieProcessor, HTTPRedirectHandler, ProxyHandler,
                            Request, build_opener)
import xml.etree.ElementTree as ET


FRAMEWORK = 'monkeyscloud/monkeyslegion'
BEFORE, AFTER = '2.3.2', '2.4.0'
ROOTS = {'api': ('starter-api', '2.3.0'), 'live': ('starter-live', '2.4.0'),
         'inertia': ('starter-inertia', '2.4.0'), 'reference': ('skeleton', '2.4.0')}
DIST_VERSION = re.compile(r'v?\d+(?:\.\d+){0,3}')
EXAMPLE = Path(__file__).resolve().parents[1] / 'examples' / 'phase-3-reference'
COMPOSER = ('composer', '--no-plugins', '--no-scripts', '--no-interaction', '--no-ansi')
TITLE = 'Phase 5 persisted fixture'


def require(condition, message):
    if not condition:
        raise RuntimeError(message)


def digest(path):
    return hashlib.sha256(path.read_bytes()).hexdigest()


def loopback_port():
    with socket.socket() as sock:
        sock.bind(('127.0.0.1', 0))
        return sock.getsockname()[1]


def wait_for_port(process, port):
    for _ in range(100):
        require(process.poll() is None, 'Loopback service exited at startup')
        try:
            with socket.create_connection(('127.0.0.1', port), timeout=0.2):
                return
        except OSError:
            time.sleep(0.1)
    raise RuntimeError('Loopback service did not listen')


class NoRedirect(HTTPRedirectHandler):
    def redirect_request(self, *args, **kwargs):
        return None


def client():
    return build_opener(ProxyHandler({}), NoRedirect(), HTTPCookieProcessor(CookieJar()))


def request(opener, base, path, expected=200, data=None, csrf=None):
    headers = {'Accept': 'application/json' if path.startswith('/api/') or data else '*/*'}
    if data is not None:
        headers['Content-Type'] = 'application/json'
    if csrf:
        headers['X-CSRF-Token'] = csrf
    req = Request(base + path, None if data is None else json.dumps(data).encode(), headers)
    try:
        response = opener.open(req, timeout=8)
    except HTTPError as error:
        response = error
    with response:
        body = response.read().decode(errors='replace')
        require(response.code == expected, f'{path}: expected {expected}, got {response.code}')
        return body


def snapshot(project):
    # Capture the entire installed app tree except generated dependency/build/cache/log directories.
    generated = {'vendor', 'node_modules', '.phpunit.cache', 'var', 'storage', 'public/build'}
    result = {}
    for dirname, dirs, files in os.walk(project):
        directory = Path(dirname)
        dirs[:] = [d for d in dirs if (directory / d).relative_to(project).as_posix() not in generated]
        require(not any((directory / d).is_symlink() for d in dirs), 'Unexpected symlink in app tree')
        for file in files:
            path = directory / file
            name = path.relative_to(project).as_posix()
            if name != 'composer.lock':
                require(path.is_file() and not path.is_symlink(), f'Unexpected app entry: {name}')
                result[name] = digest(path)
    return result


def metadata(package, version):
    opener = build_opener(ProxyHandler({}))
    with opener.open(f'https://repo.packagist.org/p2/{package}.json', timeout=30) as response:
        releases = json.load(response)['packages'][package]
    entry = next(p for p in releases if p['version'].lstrip('v') == version)
    dist = entry['dist']
    require(dist['type'] == 'zip' and dist['url'].startswith('https://'), f'No HTTPS dist for {package} {version}')
    return dist['reference']


class Rehearsal:
    def __init__(self, kind, root, redis_extension, result):
        self.kind, self.root, self.result = kind, root, result
        self.project = root / 'app'
        self.state = root / 'state'
        home = root / 'home'
        for directory in (home, self.state, root / 'tmp', root / 'www'):
            directory.mkdir()
        self.env = {key: os.environ[key] for key in ('PATH', 'LANG', 'LC_ALL') if key in os.environ}
        self.env.update(HOME=str(home), TMPDIR=str(root / 'tmp'), COMPOSER_HOME=str(home / 'composer'),
                        COMPOSER_CACHE_DIR=str(home / 'composer-cache'), COMPOSER_SOURCE_FALLBACK='0',
                        XDEBUG_MODE='off', APP_ENV='testing', APP_DEBUG='false',
                        APP_KEY='base64:' + base64.b64encode(secrets.token_bytes(32)).decode(),
                        JWT_SECRET=secrets.token_hex(32), DB_CONNECTION='sqlite',
                        DB_DATABASE=str(self.state / 'starter.sqlite'), SESSION_DRIVER='file',
                        SESSION_COOKIE_SECURE='false', SESSION_COOKIE_NAME='ml_session',
                        CACHE_DRIVER='file', REDIS_HOST='127.0.0.1', QUEUE_DEFAULT='null',
                        ML_REFERENCE_STATE=str(self.state), ML_REFERENCE_PASSWORD=secrets.token_hex(24))
        if redis_extension:
            ini = root / 'php-ini'
            ini.mkdir()
            (ini / 'redis.ini').write_text(f'extension="{redis_extension}"\n')
            self.env['PHP_INI_SCAN_DIR'] = os.pathsep + str(ini)
        self.result.update(root=str(root), stages={})

    def command(self, label, *args, cwd=None, allow_failure=False, env=None):
        stage = self.result['stages'][label] = {}
        start = time.monotonic()
        logfile = self.root / (label + '.log')
        try:
            with logfile.open('wb') as log:
                completed = subprocess.run(args, cwd=cwd or self.project, env=env or self.env,
                                           stdout=log, stderr=subprocess.STDOUT, timeout=300)
            stage['exit'] = completed.returncode
            if not allow_failure:
                require(completed.returncode == 0, f'{label} exited {completed.returncode}')
        finally:
            stage['seconds'] = round(time.monotonic() - start, 2)
        return logfile.read_text(errors='replace')

    @contextmanager
    def service(self, label, port, *args, env=None):
        with (self.root / (label + '.log')).open('wb') as log:
            process = subprocess.Popen(args, cwd=self.project, env=env or self.env,
                                       stdout=log, stderr=subprocess.STDOUT)
            try:
                wait_for_port(process, port)
                yield
            finally:
                if process.poll() is None:
                    process.terminate()
                    try:
                        process.wait(timeout=4)
                    except subprocess.TimeoutExpired:
                        process.kill()
                        process.wait()

    def install(self, package, version):
        self.result['root_package'] = dict(name=package, version=version, reference=metadata(package, version))
        output = self.command('create-project', *COMPOSER, 'create-project', '--no-install', '--prefer-dist',
                              '--no-progress', package, str(self.project), version, cwd=self.root)
        require(': extracting archive' in output.lower() and not (self.project / '.git').exists(),
                'Root did not install from a dist archive')
        manifest = json.loads((self.project / 'composer.json').read_text())
        require(manifest['name'] == package and FRAMEWORK in manifest['require'], 'Unexpected root manifest')
        require(not manifest.get('repositories') and manifest.get('minimum-stability', 'stable') == 'stable',
                'Expected default Composer repositories and stable minimum stability')
        require(not any((self.project / name).exists() for name in ('.env', 'vendor', 'composer.local.json')),
                'Expected a pristine app archive')
        self.result['shipped_lock'] = (self.project / 'composer.lock').exists()
        require(not self.result['shipped_lock'], 'Expected the selected root release to ship without a lock')

    def lock(self, phase, version, resolve=True):
        if resolve:
            self.command(f'{phase}-update', *COMPOSER, 'update', '--prefer-dist', '--no-progress',
                         '--with', f'{FRAMEWORK}:{version}')
        lock = self.project / 'composer.lock'
        data = json.loads(lock.read_text())
        installed_path = self.project / 'vendor/composer/installed.json'
        installed = {p['name']: p for p in json.loads(installed_path.read_text())['packages']}
        packages = {}
        for entry in data['packages'] + data['packages-dev']:
            name, locked = entry['name'], entry['version']
            dist = entry.get('dist', {})
            require(DIST_VERSION.fullmatch(locked) and dist.get('type') == 'zip'
                    and dist.get('url', '').startswith('https://') and installed[name]['version'] == locked
                    and installed[name].get('installation-source') == 'dist'
                    and not (self.project / 'vendor' / name).is_symlink(), f'Non-release or non-dist package: {name}')
            packages[name] = dict(version=locked, reference=dist.get('reference'))
        require(set(installed) == set(packages), 'Installed packages differ from lock')
        require(packages[FRAMEWORK] == dict(version=version, reference=metadata(FRAMEWORK, version)),
                f'Expected Packagist dist of Framework {version}')
        self.command(f'{phase}-validate', *COMPOSER, 'validate', '--no-check-publish')
        self.command(f'{phase}-platform', *COMPOSER, 'check-platform-reqs')
        audit = self.command(f'{phase}-audit', *COMPOSER, 'audit', '--locked', '--format=json', allow_failure=True)
        self.result['stages'][f'{phase}-audit']['findings'] = json.loads(audit)
        self.result[phase] = dict(lock_sha256=digest(lock), packages=packages)

    def phpunit(self, phase):
        junit = self.root / f'{phase}-phpunit.xml'
        self.command(f'{phase}-phpunit', 'php', 'vendor/bin/phpunit', '--log-junit', str(junit),
                     '--display-skipped', '--fail-on-warning', '--fail-on-risky', allow_failure=True)
        cases = list(ET.parse(junit).iter('testcase'))
        require(cases, 'PHPUnit did not execute any tests')
        self.result['stages'][f'{phase}-phpunit'].update(tests=len(cases),
            assertions=sum(int(case.get('assertions', 0)) for case in cases),
            skipped=[f'{case.get("class")}::{case.get("name")}' for case in cases if case.find('skipped') is not None])

    def seed_starter(self):
        with closing(sqlite3.connect(self.env['DB_DATABASE'])) as db, db:
            db.executescript('''
                CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT NOT NULL, email TEXT NOT NULL,
                  password_hash TEXT NOT NULL, is_active INTEGER DEFAULT 1, deleted_at TEXT,
                  created_at TEXT NOT NULL, updated_at TEXT NOT NULL);
                CREATE TABLE posts (id INTEGER PRIMARY KEY, title TEXT NOT NULL, slug TEXT NOT NULL,
                  body TEXT NOT NULL, status TEXT NOT NULL, author_id INTEGER NOT NULL REFERENCES users(id),
                  published_at TEXT, deleted_at TEXT, created_at TEXT NOT NULL, updated_at TEXT NOT NULL);
                INSERT INTO users VALUES (1, 'Fixture Author', 'author@example.test', 'unused', 1, NULL,
                  '2026-01-01 12:00:00', '2026-01-01 12:00:00');
            ''')
            db.execute('INSERT INTO posts VALUES (42, ?, ?, ?, ?, 1, ?, NULL, ?, ?)',
                       (TITLE, 'phase-5-fixture', 'Original body', 'published', *(['2026-01-01 12:00:00'] * 3)))

    @contextmanager
    def http(self, label, *, reference=False, env=None):
        port = loopback_port()
        base = f'http://127.0.0.1:{port}'
        web_env = dict(env or self.env, APP_URL=base, ML_REFERENCE_URL=base)
        docroot, router = (str(self.root / 'www'), 'reference/server.php') if reference else ('public', 'public/index.php')
        with self.service(label, port, 'php', '-d', 'variables_order=EGPCS', '-S', f'127.0.0.1:{port}',
                          '-t', docroot, router, env=web_env):
            yield base, web_env

    def starter_probe(self, phase):
        with self.http(f'{phase}-http') as (base, _):
            browser = client()
            require(bool(request(browser, base, '/').strip()), 'Empty starter home page')
            if self.kind != 'api':
                require(bool(request(browser, base, '/sign-in').strip()), 'Empty starter sign-in page')
            browser = client()
            post = json.loads(request(browser, base, '/api/v2/posts/42'))['data']
            require(post['id'] == 42 and post['attributes']['title'] == TITLE
                    and post['attributes']['body'] == 'Original body'
                    and post['relationships']['author']['id'] == 1
                    and post['relationships']['author']['name'] == 'Fixture Author', 'Wrong post or author returned')
            posts = json.loads(request(browser, base, '/api/v2/posts'))['data']
            require(posts == [post], 'Post listing disagrees with detail')
            search = json.loads(request(browser, base, '/api/v2/posts?q=fixture'))['data']
            require(search == [post], 'Post search disagrees with detail')
            request(browser, base, '/api/v2/posts/not-an-id', 404)
            self.result[phase]['http'] = ['GET /:200', *(['GET /sign-in:200'] if self.kind != 'api' else []),
                                          'GET /api/v2/posts/42:200 (ID/title/body/author)',
                                          'GET /api/v2/posts/not-an-id:404']

    def reference_smoke(self, phase):
        state = self.root / f'{phase}-smoke-state'
        state.mkdir()
        env = dict(self.env, ML_REFERENCE_STATE=str(state))
        self.command(f'{phase}-smoke-init', 'php', 'reference/console.php', 'init', env=env)
        with self.http(f'{phase}-smoke-http', reference=True, env=env) as (_, web_env):
            self.command(f'{phase}-reference-smoke', 'node', 'reference/smoke.mjs', env=web_env)

    def reference_probe(self, phase):
        tasks, events = '/api/teams/1/tasks', '/api/teams/1/events'
        with self.http(f'{phase}-http', reference=True) as (base, _):
            if phase == 'baseline':
                self.alice = client()
                csrf = json.loads(request(self.alice, base, '/csrf'))['csrf']
                csrf = json.loads(request(self.alice, base, '/login', data={
                    'email': 'alice@example.test', 'password': self.env['ML_REFERENCE_PASSWORD']}, csrf=csrf))['csrf']
                self.task = json.loads(request(self.alice, base, tasks, 201, data={'title': TITLE}, csrf=csrf))['data']
                self.result[phase]['http'] = ['GET /csrf:200', 'POST /login:200', 'POST tasks:201']
            else:
                self.result[phase]['http'] = ['Existing session cookie accepted after restart']
            require(json.loads(request(self.alice, base, tasks))['data'] == [self.task], 'Persisted task not returned')
            require('data:' not in request(self.alice, base, events), 'Notification should still be queued')
            self.result[phase]['http'] += ['GET tasks:200 (same task)', 'GET events:200 (empty)']
            if phase != 'baseline':
                self.command('upgraded-drain-baseline-job', 'php', 'reference/console.php', 'work-once')
                feed = request(self.alice, base, events)
                payload = re.findall(r'^data: (.+)$', feed, re.M)
                require('event: task-created' in feed and len(payload) == 1, 'Expected one task-created notification')
                event = json.loads(payload[0])
                require(event['task_id'] == self.task['id'] and event['title'] == TITLE, 'Wrong queued notification')
                self.result[phase]['http'].append('GET events:200 (old job drained by upgraded worker)')

    def run(self):
        suffix, version = ROOTS[self.kind]
        package = f'monkeyscloud/monkeyslegion-{suffix}'
        self.install(package, version)
        if self.kind == 'reference':
            example = self.project / 'reference'
            shutil.copytree(EXAMPLE, example)
            self.result['example_sha256'] = snapshot(example)
        candidate = self.result.get('candidate_controller')
        if candidate:
            contents = Path(candidate['path']).read_bytes()
            (self.project / 'app/Controller/Api/PostController.php').write_bytes(contents)
            candidate['sha256'] = hashlib.sha256(contents).hexdigest()
            if candidate['test_path']:
                test = Path(candidate['test_path']).read_bytes()
                (self.project / 'tests/Unit/Controller/PostControllerTest.php').write_bytes(test)
                candidate['test_sha256'] = hashlib.sha256(test).hexdigest()
        self.lock('baseline', BEFORE)
        if self.kind == 'inertia':
            self.command('npm-ci', 'npm', 'ci', '--no-audit', '--no-fund')
            self.command('baseline-build', 'npm', 'run', 'build')
        port = loopback_port()
        self.env.update(REDIS_PORT=str(port), ML_REFERENCE_REDIS_PORT=str(port))
        with self.service('redis', port, 'redis-server', '--bind', '127.0.0.1', '--port', str(port),
                          '--save', '', '--appendonly', 'no', '--dir', str(self.state)):
            self.exercise()
        checks = self.result['stages']
        if any(step['exit'] != 0 for step in checks.values()):
            return 'failed-checks'
        return 'passed-with-skips' if any(step.get('skipped') for step in checks.values()) else 'passed'

    def exercise(self):
        if self.kind == 'reference':
            self.command('reference-init', 'php', 'reference/console.php', 'init')
            self.reference_smoke('baseline')
            self.reference_probe('baseline')
            database = self.state / 'reference.sqlite'
        else:
            self.phpunit('baseline')
            self.seed_starter()
            self.starter_probe('baseline')
            database = Path(self.env['DB_DATABASE'])
        previous_db = digest(database)
        previous_files = snapshot(self.project)
        self.lock('upgraded', AFTER)
        require(self.result['baseline']['lock_sha256'] != self.result['upgraded']['lock_sha256'], 'Lock did not change')
        require(snapshot(self.project) == previous_files, 'App files changed during lock update')
        require(digest(database) == previous_db, 'Fixture database changed during lock update')
        self.result['update_preserved'] = dict(app_files=len(previous_files), sqlite_sha256=previous_db)
        shutil.rmtree(self.project / 'vendor')
        self.command('clean-install', *COMPOSER, 'install', '--prefer-dist', '--no-progress')
        require(digest(self.project / 'composer.lock') == self.result['upgraded']['lock_sha256'], 'Clean install changed lock')
        require(snapshot(self.project) == previous_files and digest(database) == previous_db,
                'App files or fixture database changed during clean locked install')
        self.lock('reinstalled', AFTER, resolve=False)
        self.result['clean_install_preserved'] = True
        if self.kind == 'reference':
            self.reference_probe('upgraded')
            self.reference_smoke('upgraded')
        else:
            self.starter_probe('upgraded')
            require(digest(database) == previous_db, 'Read-only starter probes changed the database')
            self.phpunit('upgraded')
            if self.kind == 'inertia':
                self.command('upgraded-build', 'npm', 'run', 'build')


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--target', choices=ROOTS, action='append', help='repeatable; defaults to all four')
    parser.add_argument('--report', required=True, type=Path, help='new JSON report path; never overwritten')
    parser.add_argument('--keep-work', action='store_true', help='retain private scratch dirs and logs for inspection')
    parser.add_argument('--redis-extension', type=Path, help='load this local phpredis module via scratch PHP ini')
    parser.add_argument('--candidate-controller', type=Path,
                        help='overlay a reviewed PostController on one disposable starter (not release evidence)')
    parser.add_argument('--candidate-test', type=Path,
                        help='matching PostControllerTest overlay for the candidate controller')
    args = parser.parse_args()
    if args.candidate_test and not args.candidate_controller:
        parser.error('--candidate-test requires --candidate-controller')
    targets = args.target or list(ROOTS)
    if args.candidate_controller and (len(targets) != 1 or targets == ['reference']):
        parser.error('--candidate-controller requires exactly one starter target')
    if len(set(targets)) != len(targets):
        parser.error('target repeated')
    if args.redis_extension:
        args.redis_extension = args.redis_extension.resolve(strict=True)
        if not args.redis_extension.is_file() or any(c in str(args.redis_extension) for c in '\r\n"'):
            parser.error('invalid redis extension path')
    args.report = args.report.resolve()
    with args.report.open('x') as report:
        results = dict(started=datetime.now(timezone.utc).isoformat(), platform=platform.platform(),
                       framework={'baseline': BEFORE, 'upgraded': AFTER}, targets={})
        try:
            for kind in targets:
                root = Path(tempfile.mkdtemp(prefix=f'ml-phase5-{kind}-'))
                result = results['targets'][kind] = {}
                if args.candidate_controller:
                    result['candidate_controller'] = {
                        'path': str(args.candidate_controller.resolve()),
                        'test_path': str(args.candidate_test.resolve()) if args.candidate_test else None,
                    }
                try:
                    runner = Rehearsal(kind, root, args.redis_extension, result)
                    for tool, flag in (('php', '-v'), ('composer', '--version'), ('redis-server', '--version'),
                                       ('node', '--version'), ('npm', '--version')):
                        if tool in ('php', 'composer', 'redis-server') or kind in ('inertia', 'reference'):
                            version = runner.command(f'version-{tool}', tool, flag, cwd=root)
                            result.setdefault('tools', {})[tool] = version.splitlines()[0]
                    extensions = runner.command('php-extensions', 'php', '-r',
                                   'printf("pdo_sqlite=%s redis=%s\\n", phpversion("pdo_sqlite"), phpversion("redis"));'
                                   'exit(extension_loaded("pdo_sqlite") && extension_loaded("redis") ? 0 : 1);', cwd=root)
                    result['tools']['php-extensions'] = extensions.strip()
                    result['status'] = runner.run()
                except (OSError, ValueError, ET.ParseError, RuntimeError, KeyError, StopIteration, subprocess.TimeoutExpired) as error:
                    result.update(status='failed', error=str(error))
                finally:
                    if not args.keep_work:
                        shutil.rmtree(root)
                print(f'{kind}: {result["status"]}' + (f' ({result["error"]})' if 'error' in result else '')
                      + (f' — {root}' if args.keep_work else ''), flush=True)
        finally:
            results['finished'] = datetime.now(timezone.utc).isoformat()
            json.dump(results, report, indent=2)
            report.write('\n')
    return int(any(not target['status'].startswith('passed') for target in results['targets'].values()))


if __name__ == '__main__':
    raise SystemExit(main())
