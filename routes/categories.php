<?php
// routes/categories.php
require_once '../controllers/CategoryController.php';

$database = new Database();
$db = $database->getConnection();
$categoryController = new CategoryController($db);

$method = $_SERVER['REQUEST_METHOD'];
$path = $_SERVER['PATH_INFO'] ?? '/';

switch ($method) {
    case 'GET':
        switch ($path) {
            case '/':
                $categoryController->getAll();
                break;
            default:
                // Handle dynamic routes like /1, /2, etc.
                if (preg_match('/^\/(\d+)$/', $path, $matches)) {
                    $categoryController->getById($matches[1]);
                } else {
                    sendResponse(404, null, "Endpoint not found");
                }
        }
        break;
    default:
        sendResponse(405, null, "Method not allowed");
}
?>
