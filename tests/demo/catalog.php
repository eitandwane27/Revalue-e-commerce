<?php
require __DIR__ . '/bootstrap.php';
importSql($db, __DIR__ . '/listing_fixture.sql');
$root = realpath(__DIR__ . '/../../revalue');
check(!is_file("$root/config/db.local.php"), 'Run catalog tests in a checkout without db.local.php.');
$socket = stream_socket_server('tcp://127.0.0.1:0');
$host = stream_socket_get_name($socket, false);
fclose($socket);
putenv('REVALUE_DB_HOST=127.0.0.1');
putenv('REVALUE_DB_PORT=33948');
putenv("REVALUE_DB_NAME=$dbName");
putenv('REVALUE_DB_USER=root');
putenv('REVALUE_DB_PASSWORD=');
$db->query("UPDATE users SET Pass='".password_hash('test-only', PASSWORD_DEFAULT)."'");
$log = tempnam(sys_get_temp_dir(), 'catalog');
$server = proc_open([PHP_BINARY, '-d', 'session.save_path='.sys_get_temp_dir(), '-S', $host, '-t', $root],
    [1=>['file', $log, 'a'], 2=>['file', $log, 'a']], $pipes, $root);
try {
    for ($i=0; $i<60; $i++) {
        if ($ready = @stream_socket_client("tcp://$host", $errno, $message, 0.1)) {
            fclose($ready);
            break;
        }
        usleep(50000);
    }
    check((bool)$ready, 'server ready');
    $request = function (string $path, ?array $data=null) use ($host, &$headers, &$cookie) {
        $context = stream_context_create(['http'=>[
            'method'=>$data === null ? 'GET' : 'POST', 'follow_location'=>0, 'ignore_errors'=>true,
            'header'=>"Content-Type: application/x-www-form-urlencoded\r\nCookie: ".($cookie ?? ''),
            'content'=>http_build_query($data ?? []), 'timeout'=>5,
        ]]);
        $html = file_get_contents("http://$host/$path", false, $context);
        $headers = implode("\n", $http_response_header);
        if (preg_match('/Set-Cookie: (PHPSESSID=[^;]+)/i', $headers, $match)) $cookie = $match[1];
        check(!preg_match('/Fatal error|Warning:|Deprecated:/', $html), 'unexpected PHP diagnostic');
        return $html;
    };
    $url = 'store.php?q=H%26M&size=M';
    $page = $request($url);
    check(str_contains($page, 'data-product-id="106"') && !str_contains($page, 'data-product-id="108"'), 'combined search');
    foreach (['%25','_', 'no-such-piece'] as $q) {
        check(str_contains($request("store.php?q=$q"), 'No matching pieces'), 'literal '.$q);
    }
    check(str_contains($page, 'id="shopping-faq"') && str_contains($page, '<details'), 'native FAQ');
    $detail = $url.'&item=106';
    $preview = $request($detail);
    check(str_contains($preview, '21.5 in') && str_contains($preview, 'Light fading'), 'measured item');
    check(str_contains($request('store.php?item=999999'), 'no longer available'), 'sold');
    $request('admin/addProduct.php', ['name'=>'Denied']);
    check(str_contains($headers, '303'), 'unauthorized write');
    $request($detail, ['login'=>'','username'=>'ana@test.local','password'=>'test-only']);
    check(str_contains($headers, 'Location: store.php?') && str_contains($headers, 'item=106') && str_contains($headers,'q=H%26M'), 'sign-in return');
    $request('admin/editProduct.php?id=106', []);
    check(str_contains($headers, '403'), 'customer denied');
    $request('store.php', ['login'=>'','username'=>'admin@test.local','password'=>'test-only']);
    $editor = $request('admin/editProduct.php?id=106');
    check(preg_match('/name="csrf_token" value="([^"]+)"/', $editor, $tokens) === 1, 'editor');
    $input = ['name'=>'Test garment','price'=>'250','category'=>'pants','size'=>'S','condition_grade'=>'Good',
        'wear_notes'=>'Repair <at knee>', 'inseam'=>'28.5','csrf_token'=>$tokens[1]];
    $retry = $request('admin/editProduct.php?id=106', $input);
    check(str_contains($headers, '422'), 'group confirmation');
    check(str_contains($retry, 'value="21.5"') && str_contains($retry, 'value="28.5"'), 'both groups preserved');
    $request('admin/editProduct.php?id=106', $input + ['confirm_change'=>'1']);
    check(str_contains($headers, '303'), 'admin edit');
    $updated = $request('store.php?item=106');
    check(str_contains($updated, '28.5 in') && str_contains($updated,'Repair &lt;at knee&gt;') && !str_contains($updated,'21.5 in'), 'updated fit and escaped notes');
    echo "Catalog tests passed\n";
} finally {
    proc_terminate($server);
    proc_close($server);
    unlink($log);
}
