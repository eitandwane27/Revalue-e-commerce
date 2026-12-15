<?php
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/../../revalue/config/store_mode.php';

// Only the route under test and its dependencies are served. Never copy db.local.php.
$base = sys_get_temp_dir() . '/' . $dbName;
check(mkdir($base, 0700), 'create temporary directory');
$root = "$base/public";
mkdir($root, 0700);
foreach (['admin', 'account', 'config'] as $dir) {
    mkdir("$root/$dir", 0700);
}
$server = null;
try {
    foreach (['admin/store_settings.php', 'account/logout.php', 'config/db.php', 'config/auth.php', 'config/store_mode.php'] as $path) {
        $source = __DIR__ . '/../../revalue/' . $path;
        if (is_file($source)) {
            copy($source, "$root/$path");
        }
    }
    $config = ['host' => '127.0.0.1', 'port' => 33948, 'name' => $dbName, 'user' => 'root', 'password' => ''];
    check(file_put_contents("$root/config/db.local.php", '<?php return ' . var_export($config, true) . ';') > 0, 'local config');
    session_save_path($base);
    $token = bin2hex(random_bytes(32));
    foreach ([1, 3] as $id) {
        session_id(bin2hex(random_bytes(16)));
        session_start();
        $_SESSION = ['user_id' => $id, 'admin_authenticated' => $id === 3, 'csrf_token' => $token];
        $cookies[$id] = session_name() . '=' . session_id();
        session_write_close();
    }
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    $host = stream_socket_get_name($socket, false);
    fclose($socket);
    $server = proc_open([PHP_BINARY, '-d', "session.save_path=$base", '-S', $host, '-t', $root],
        [1 => ['file', "$base/server.log", 'a'], 2 => ['file', "$base/server.log", 'a']], $pipes, $root);
    check(is_resource($server), 'start server');
    for ($i = 0; $i < 60; $i++) {
        if ($ready = @stream_socket_client("tcp://$host", $errno, $message, 0.1)) {
            fclose($ready);
            break;
        }
        usleep(50000);
    }
    check((bool) $ready, 'server ready');
    $request = function (int $id, ?array $data, string $path = 'admin/store_settings.php') use ($host, $cookies): int {
        $cookie = $cookies[$id] ?? '';
        $context = stream_context_create(['http' => [
            'method' => $data === null ? 'GET' : 'POST',
            'header' => "Cookie: $cookie\r\nContent-Type: application/x-www-form-urlencoded",
            'content' => $data === null ? '' : http_build_query($data),
            'ignore_errors' => true, 'follow_location' => 0, 'timeout' => 3,
        ]]);
        file_get_contents("http://$host/$path", false, $context);
        return (int) explode(' ', $http_response_header[0])[1];
    };
    $initial = ['demo' => true, 'revision' => 1];
    $off = ['revision' => 1, 'csrf_token' => $token, 'demo_mode' => '0', 'confirm_live' => '1'];
    $on = ['revision' => 2, 'csrf_token' => $token, 'demo_mode' => '1'];
    foreach ([
        [0, $off, 303], [1, $off, 403], [3, null, 405], [3, ['csrf_token' => 'bad'] + $off, 403],
        [3, ['demo_mode' => '2'] + $off, 422], [3, array_diff_key($off, ['confirm_live' => 1]), 422],
    ] as [$id, $data, $expected]) {
        $actual = $request($id, $data);
        check($actual === $expected && readStoreMode($db) === $initial, "expected $expected, got $actual");
    }
    check($request(3, $off) === 303 && readStoreMode($db) === ['demo' => false, 'revision' => 2], 'live');
    check($request(3, ['revision' => 1] + $on) === 409 && !readStoreMode($db)['demo'], 'stale');
    check($request(3, $on) === 303, 'demo');
    check($request(3, null, 'account/logout.php') === 302, 'logout');
    check(readStoreMode($db) === ['demo' => true, 'revision' => 3], 'persistent');
    echo "Settings tests passed\n";
} finally {
    if (is_resource($server)) {
        proc_terminate($server);
        proc_close($server);
    }
    foreach (glob("$root/*/*") as $file) {
        unlink($file);
    }
    foreach (glob("$root/*") as $entry) {
        is_dir($entry) ? rmdir($entry) : unlink($entry);
    }
    rmdir($root);
    foreach (glob("$base/*") as $entry) {
        unlink($entry);
    }
    rmdir($base);
}
