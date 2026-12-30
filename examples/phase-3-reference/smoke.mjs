import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';

const base = new URL(process.env.ML_REFERENCE_URL || 'http://127.0.0.1:18883');
assert.equal(base.hostname, '127.0.0.1');
const password = process.env.ML_REFERENCE_PASSWORD;
assert.ok(password, 'Set the disposable fixture password');

function client() {
    let cookie, csrf;
    return async (path, method = 'GET', data, options = {}) => {
        const headers = { ...options.headers };
        if (cookie) headers.Cookie = cookie;
        if (csrf && !options.omitCsrf) headers['X-CSRF-Token'] = csrf;
        if (data !== undefined) headers['Content-Type'] = 'application/json';
        const response = await fetch(new URL(path, base), {
            method, headers, body: JSON.stringify(data), redirect: 'error', signal: AbortSignal.timeout(8000),
        });
        const nextCookie = response.headers.get('set-cookie')?.split(';')[0];
        const previousCookie = cookie;
        if (nextCookie) cookie = nextCookie;
        const text = await response.text();
        const json = response.headers.get('content-type')?.includes('application/json') ? JSON.parse(text) : null;
        csrf = json?.csrf ?? csrf;
        return { status: response.status, text, json, cookie, previousCookie, headers: response.headers };
    };
}
const login = async (call, email) => {
    assert.equal((await call('/csrf')).status, 200);
    const logged = await call('/login', 'POST', { email, password });
    assert.equal(logged.status, 200, logged.text);
    assert.ok(logged.cookie);
    assert.notEqual(logged.cookie, logged.previousCookie);
    assert.match(logged.headers.get('set-cookie'), /HttpOnly/i);
};
const alice = client();
const bob = client();
const tasks = '/api/teams/1/tasks';
const events = '/api/teams/1/events';
assert.equal((await alice(tasks)).status, 401);
await login(alice, 'alice@example.test');
await login(bob, 'bob@example.test');
assert.equal((await bob(tasks)).status, 404);
assert.equal((await bob(events)).status, 404);
assert.equal((await bob('/api/teams/2/tasks')).status, 200);
assert.equal((await alice(tasks, 'POST', { title: 'Denied' }, { omitCsrf: true })).status, 419);
assert.equal((await alice(tasks, 'POST', { title: '' })).status, 422);
const created = await alice(tasks, 'POST', { title: 'Publish the release notes' });
assert.equal(created.status, 201, created.text);
const task = created.json.data;
assert.deepEqual((await alice(tasks)).json.data, [task]);
assert.equal((await bob(`${tasks}/${task.id}`, 'DELETE')).status, 404);
assert.match((await alice(events)).text, /^retry: 1000\s*$/);
const worker = spawnSync(process.env.ML_REFERENCE_PHP || 'php', [...process.argv.slice(2), fileURLToPath(new URL('./console.php', import.meta.url)), 'work-once'], { encoding: 'utf8', timeout: 8000 });
assert.equal(worker.status, 0, worker.stderr || worker.stdout);
const notification = await alice(events);
assert.equal(notification.status, 200);
assert.match(notification.headers.get('content-type'), /^text\/event-stream/);
assert.match(notification.text, /event: task-created/);
const event = JSON.parse(notification.text.match(/^data: (.+)$/m)[1]);
assert.equal(event.task_id, task.id);
assert.equal(event.title, task.title);
assert.match((await alice(events, 'GET', undefined, { headers: { 'Last-Event-ID': String(event.id) } })).text, /^retry: 1000\s*$/);
assert.match((await bob('/api/teams/2/events')).text, /^retry: 1000\s*$/);
assert.equal((await alice(`${tasks}/${task.id}`, 'PATCH', { title: 'Update the release notes' })).json.data.title, 'Update the release notes');
assert.equal((await alice(`${tasks}/${task.id}`, 'DELETE')).status, 204);
assert.deepEqual((await alice(tasks)).json.data, []);
assert.equal((await alice('/logout', 'POST')).status, 204);
assert.equal((await alice(tasks)).status, 401);
console.log('Reference app passed: session auth, CSRF, team isolation, JSON CRUD, Redis worker, SSE delivery and cursor, logout.');
