<?php
require 'c:\xampp\htdocs\time\modules\db_connect.php';
$conn = getDatabaseConnection();
$conn->query('ALTER TABLE user_weekly_schedule MODIFY user_id VARCHAR(20) NOT NULL');
if($conn->error) echo $conn->error; else echo 'Success';
