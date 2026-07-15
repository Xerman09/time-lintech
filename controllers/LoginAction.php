<?php
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error_log.txt');
error_reporting(E_ALL);
session_start();

try {
    // Load dependencies
    require_once '../classes/LoginManager.php';

    // Instantiate and run the login handler
    $loginManager = new LoginManager();
    $loginManager->handleLoginRequest();
} catch (Throwable $e) {
    // Force write the error if it crashes
    $logMessage = date('[Y-m-d H:i:s]') . " " . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n";
    file_put_contents(__DIR__ . '/error_log.txt', $logMessage, FILE_APPEND);
    
    // Show a message on the screen so it's not just blank
    die("A critical error occurred. Please open <b>error_log.txt</b> in the <b>controllers/</b> folder in cPanel File Manager to see the exact error.");
}
