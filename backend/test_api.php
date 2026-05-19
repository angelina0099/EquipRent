<?php
$url = 'http://127.0.0.1:8000/api/login';
$data = json_encode([
    'email' => 'admin@equiprent.ma',
    'password' => 'admin1234'
]);

$options = [
    'http' => [
        'header' => "Content-Type: application/json\r\n",
        'method' => 'POST',
        'content' => $data,
    ],
];

$context = stream_context_create($options);
$result = file_get_contents($url, false, $context);

if ($result === FALSE) {
    echo "Error making API call\n";
} else {
    echo "API Response:\n";
    echo $result . "\n";
}
?>