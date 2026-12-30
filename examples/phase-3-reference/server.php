<?php

declare(strict_types=1);

use MonkeysLegion\Auth\Guard\SessionGuard;
use MonkeysLegion\Auth\Service\PasswordHasher;
use MonkeysLegion\Framework\Auth\DatabaseUserProvider;
use MonkeysLegion\Http\Emitter\SapiEmitter;
use MonkeysLegion\Http\Message\Response;
use MonkeysLegion\Http\Message\ServerRequest;
use MonkeysLegion\Http\Message\Stream;
use MonkeysLegion\Queue\Dispatcher\QueueDispatcher;
use MonkeysLegion\Router\RouteCollection;
use MonkeysLegion\Router\Router;
use MonkeysLegion\Session\Drivers\FileDriver;
use MonkeysLegion\Session\Middleware\SessionMiddleware;
use MonkeysLegion\Session\SessionManager;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Reference\NotifyTask;

// This teaching app intentionally uses HTTP cookies and fixture accounts only on loopback.
if (PHP_SAPI !== 'cli-server' || ($_SERVER['REMOTE_ADDR'] ?? '') !== '127.0.0.1') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/NotifyTask.php';

$connection = connection();
$db = $connection->pdo();
$session = new SessionManager(new FileDriver(statePath() . '/sessions'));
$users = new DatabaseUserProvider($connection);
$guard = new SessionGuard($session, $users);
$router = new Router(new RouteCollection());

$router->get('/csrf', static fn (): Response => Response::json(['csrf' => $session->token()]));
$router->post('/login', static function (ServerRequestInterface $request) use ($users, $guard, $session): Response {
    $body = $request->getParsedBody();
    $email = is_array($body) ? ($body['email'] ?? null) : null;
    $password = is_array($body) ? ($body['password'] ?? null) : null;
    if (!is_string($email) || strlen($email) > 254 || !is_string($password) || strlen($password) > 72) {
        return Response::json(['error' => 'Invalid credentials'], 401);
    }
    $user = $users->findByEmail(strtolower(trim($email)));
    if ($user === null || !new PasswordHasher()->verify($password, $user->getAuthPassword())) {
        return Response::json(['error' => 'Invalid credentials'], 401);
    }
    $guard->login($user);
    $session->regenerateToken();
    return Response::json(['csrf' => $session->token()]);
});
$router->post('/logout', static function () use ($session): Response {
    $session->invalidate();
    $session->regenerateToken();
    return Response::noContent();
});

$router->get('/api/teams/{team:\d+}/tasks', static fn (string $team): Response => Response::json(['data' =>
    execute($db, 'SELECT id,title FROM tasks WHERE team_id = ? ORDER BY id', [(int) $team])->fetchAll(PDO::FETCH_ASSOC),
]));
$titleFrom = static function (ServerRequestInterface $request): ?string {
    $body = $request->getParsedBody();
    $title = is_array($body) ? ($body['title'] ?? null) : null;
    return is_string($title) && trim($title) !== '' && strlen($title) <= 120 ? trim($title) : null;
};
$router->post('/api/teams/{team:\d+}/tasks', static function (ServerRequestInterface $request, string $team) use ($db, $titleFrom): Response {
    $title = $titleFrom($request);
    if ($title === null) {
        return Response::json(['error' => 'A task title is required'], 422);
    }
    execute($db, 'INSERT INTO tasks (team_id,title) VALUES (?,?)', [(int) $team, $title]);
    $id = (int) $db->lastInsertId();
    (new QueueDispatcher(queue()))->dispatch(new NotifyTask($id, (int) $team, $title));
    return Response::json(['data' => ['id' => $id, 'title' => $title]], 201);
});
$router->patch('/api/teams/{team:\d+}/tasks/{task:\d+}', static function (ServerRequestInterface $request, string $team, string $task) use ($db, $titleFrom): Response {
    $title = $titleFrom($request);
    if ($title === null) {
        return Response::json(['error' => 'A task title is required'], 422);
    }
    $params = [(int) $team, (int) $task];
    if (!execute($db, 'SELECT 1 FROM tasks WHERE team_id = ? AND id = ?', $params)->fetchColumn()) {
        return Response::json(['error' => 'Task not found'], 404);
    }
    execute($db, 'UPDATE tasks SET title = ? WHERE team_id = ? AND id = ?', [$title, ...$params]);
    return Response::json(['data' => ['id' => (int) $task, 'title' => $title]]);
});
$router->delete('/api/teams/{team:\d+}/tasks/{task:\d+}', static function (string $team, string $task) use ($db): Response {
    return execute($db, 'DELETE FROM tasks WHERE team_id = ? AND id = ?', [(int) $team, (int) $task])->rowCount() === 1
        ? Response::noContent() : Response::json(['error' => 'Task not found'], 404);
});
$router->get('/api/teams/{team:\d+}/events', static function (ServerRequestInterface $request, string $team) use ($db): Response {
    $cursor = $request->getHeaderLine('Last-Event-ID');
    $after = preg_match('/\A[0-9]{1,18}\z/', $cursor) ? (int) $cursor : 0;
    $rows = execute($db, 'SELECT id,task_id,title FROM notifications WHERE team_id = ? AND id > ? ORDER BY id LIMIT 50', [(int) $team, $after]);
    $body = "retry: 1000\n\n";
    foreach ($rows as $row) {
        $body .= "id: {$row['id']}\nevent: task-created\ndata: " . json_encode($row, JSON_THROW_ON_ERROR) . "\n\n";
    }
    // Finite SSE response; EventSource reconnects with Last-Event-ID without holding a session lock.
    return new Response(Stream::createFromString($body), 200, ['Content-Type' => 'text/event-stream']);
});

$endpoint = new readonly class ($router, $session, $guard, $db) implements RequestHandlerInterface {
    public function __construct(private Router $router, private SessionManager $session, private SessionGuard $guard, private PDO $db) {}

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        if (!in_array($request->getMethod(), ['GET', 'HEAD'], true)
            && !hash_equals($this->session->token(), $request->getHeaderLine('X-CSRF-Token'))) {
            return Response::json(['error' => 'Missing or invalid CSRF token'], 419);
        }
        $path = $request->getUri()->getPath();
        if (str_starts_with($path, '/api/') || $path === '/logout') {
            $user = $this->guard->authenticate($request->withCookieParams([]));
            if ($user === null) {
                return Response::json(['error' => 'Sign in first'], 401);
            }
            if (preg_match('#\A/api/teams/(\d+)(?:/|\z)#', $path, $match)
                && !execute($this->db, 'SELECT 1 FROM team_members WHERE team_id = ? AND user_id = ?',
                    [(int) $match[1], $user->getAuthIdentifier()])->fetchColumn()) {
                return Response::json(['error' => 'Team not found'], 404);
            }
        }
        return $this->router->dispatch($request);
    }
};
$response = new SessionMiddleware($session, ['cookie_secure' => false])->process(ServerRequest::fromGlobals(), $endpoint);
new SapiEmitter()->emit($response->withHeader('Cache-Control', 'no-store'));
