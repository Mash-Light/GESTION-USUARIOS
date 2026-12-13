<?php

use App\Models\Person;
use App\Models\Role;
use App\Services\AccountProvisioningService;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();
if (! $app->environment('testing') || config('database.connections.mysql.database') !== 'gestion_usuarios_senior_test') {
    throw new RuntimeException('Concurrent test worker requires the isolated testing database.');
}
$input = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
if (isset($input['ready'], $input['gate'])) {
    file_put_contents($input['ready'], 'ready', LOCK_EX);
    $deadline = microtime(true) + 15;
    while (! is_file($input['gate'])) {
        if (microtime(true) > $deadline) {
            throw new RuntimeException('Concurrent worker gate timed out.');
        }
        usleep(10000);
    }
}
if (($input['operation'] ?? '') === 'provision') {
    try {
        $person = Person::findOrFail($input['person_id']);
        $role = Role::where('name', 'viewer')->firstOrFail();
        app(AccountProvisioningService::class)->createForPerson($person, $role);
        echo json_encode(['status' => 201]);
    } catch (RuntimeException) {
        echo json_encode(['status' => 409]);
    }
    exit;
}
$request = Request::create($input['uri'], $input['method'] ?? 'POST', $input['data'] ?? [], $input['cookies'] ?? [], [], ['HTTP_ACCEPT' => 'application/json']);
$response = $kernel->handle($request);
$result = ['status' => $response->getStatusCode()];
if ($request->hasSession()) {
    $result['session_hash'] = hash('sha256', $request->session()->getId());
}
foreach ($response->headers->getCookies() as $cookie) {
    if ($cookie->getName() === config('session.cookie')) {
        $result['cookie_name'] = $cookie->getName();
        $result['cookie_value'] = $cookie->getValue();
    }
}
$kernel->terminate($request, $response);
echo json_encode($result, JSON_THROW_ON_ERROR);
