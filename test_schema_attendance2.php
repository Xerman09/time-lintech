<?php
require 'c:\xampp\htdocs\time\modules\db_connect.php';
$conn = getDatabaseConnection();
$res = $conn->query('SHOW COLUMNS FROM attendance_shift');
while($row = $res->fetch_assoc()){
    echo $row['Field'] . ' | ' . $row['Type'] . ' | ' . $row['Null'] . ' | ' . $row['Default'] . "\n";
}
