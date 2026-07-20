<?php
require_once __DIR__ . '/modules/db_connect.php';

$conn = getDatabaseConnection();

$result = $conn->query("SELECT username, password FROM users LIMIT 10");

if ($result) {
    echo "Current User Passwords (Hashes):\n";
    echo str_repeat("-", 40) . "\n";
    while ($row = $result->fetch_assoc()) {
        echo "Username: " . $row['username'] . "\n";
        echo "Hash: " . $row['password'] . "\n";
        echo str_repeat("-", 40) . "\n";
    }
} else {
    echo "Error executing query: " . $conn->error;
}
$conn->close();
?>
