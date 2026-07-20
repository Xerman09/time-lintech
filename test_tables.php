<?php
require 'c:\xampp\htdocs\time\modules\db_connect.php';
$conn = getDatabaseConnection();
$res = $conn->query('ALTER TABLE users MODIFY created_by VARCHAR(50) NULL');
if($conn->error) {
    echo "Error: " . $conn->error . "\n";
} else {
    echo "Success!\n";
}
