<?php
$_SESSION['acc_no'] = 2; // dummy branch
$_SESSION['user_id_crm'] = '1731041234567999'; // dummy large string ID
$_GET['action'] = 'status';

ob_start();
require 'c:\xampp\htdocs\time\api\attendance_shift.php';
$output = ob_get_clean();

echo $output;
