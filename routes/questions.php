<?php
// routes/questions.php
require_once '../controllers/QuestionController.php';

$database = new Database();
$db = $database->getConnection();
$questionController = new QuestionController($db);

$method = $_SERVER['REQUEST_METHOD'];
$path = $_SERVER['PATH_INFO'] ?? '/';

switch ($method) {
    case 'GET':
        if (preg_match('/^\/category\/(\d+)$/', $path, $matches)) {
            // GET /api/questions/category/{id}?limit=10&difficulty=medium
            $categoryId = $matches[1];
            $limit = $_GET['limit'] ?? 10;
            $difficulty = $_GET['difficulty'] ?? 'all';
            $questionController->getByCategory($categoryId, $limit, $difficulty);
        } else {
            sendResponse(404, null, "Endpoint not found");
        }
        break;
    default:
        sendResponse(405, null, "Method not allowed");
}
?>