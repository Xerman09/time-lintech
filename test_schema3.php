<?php
require 'c:\xampp\htdocs\time\modules\db_connect.php';
$conn = getDatabaseConnection();
$res = $conn->query('SHOW COLUMNS FROM user_weekly_schedule');
while($row = $res->fetch_assoc()){
    echo $row['Field'] . ' | ' . $row['Type'] . "\n";
}
