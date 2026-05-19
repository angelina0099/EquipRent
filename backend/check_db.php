<?php
$db = new PDO('sqlite:database.sqlite');
$result = $db->query('SELECT * FROM users WHERE email = "admin@equiprent.ma"');
$user = $result->fetch(PDO::FETCH_ASSOC);
echo 'Admin user: ' . ($user ? 'EXISTS' : 'NOT FOUND') . PHP_EOL;
if ($user) {
    echo 'Name: ' . $user['name'] . PHP_EOL;
    echo 'Email: ' . $user['email'] . PHP_EOL;
    echo 'Role: ' . $user['role'] . PHP_EOL;
}
?>