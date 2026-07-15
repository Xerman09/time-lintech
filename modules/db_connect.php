<?php

require_once __DIR__ . '/../vendor/autoload.php';

function getDatabaseConnection() {
    $host = 'wpu.phr.mybluehost.me';
    $user = 'wpuphrmy_time';
    $pass = 'Erman@090645';
    $name = 'wpuphrmy_shift';

    $conn = new mysqli($host, $user, $pass, $name);
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    return $conn;
}
