<?php
function apiPost($url, $data) {
    $opts = [
        'http' => [
            'header' => "Content-Type: application/json\r\n",
            'method' => 'POST',
            'content' => json_encode($data),
            'ignore_errors' => true,
        ],
    ];
    $context = stream_context_create($opts);
    $response = file_get_contents($url, false, $context);
    return [$response, $http_response_header[0] ?? ''];
}

list($register, $registerStatus) = apiPost('http://127.0.0.1:8000/api/register', [
    'name' => 'Test User',
    'email' => 'testuser+' . time() . '@example.com',
    'password' => 'password123',
    'password_confirmation' => 'password123',
]);

list($login, $loginStatus) = apiPost('http://127.0.0.1:8000/api/login', [
    'email' => 'admin@equiprent.ma',
    'password' => 'admin1234',
]);

echo "REGISTER STATUS: $registerStatus\n";
echo "REGISTER RESPONSE: $register\n";
echo "LOGIN STATUS: $loginStatus\n";
echo "LOGIN RESPONSE: $login\n";
