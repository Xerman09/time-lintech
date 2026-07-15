<?php
require 'c:\xampp\htdocs\time\modules\db_connect.php';
$conn = getDatabaseConnection();
$res = $conn->query('SHOW TABLES');
while($row = $res->fetch_row()){
    echo $row[0] . "\n";
}
