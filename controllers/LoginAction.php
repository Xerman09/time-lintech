<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();

// Load dependencies
require_once '../classes/LoginManager.php';

// Instantiate and run the login handler
$loginManager = new LoginManager();
$loginManager->handleLoginRequest();
