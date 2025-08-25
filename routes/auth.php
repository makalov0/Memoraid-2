<?php
// routes/auth.php
require_once '../controllers/AuthController.php';

$database = new Database();
$db = $database->getConnection();
$authController = new AuthController($db);

$method = $_SERVER['REQUEST_METHOD'];
$path = $_SERVER['PATH_INFO'] ?? '/';

switch ($method) {
    case 'POST':
        switch ($path) {
            case '/login':
                $authController->login();
                break;
            case '/register':
                $authController->register();
                break;
            case '/logout':
                $authController->logout();
                break;
            default:
                sendResponse(404, null, "Endpoint not found");
        }
        break;
    default:
        sendResponse(405, null, "Method not allowed");
}
?>