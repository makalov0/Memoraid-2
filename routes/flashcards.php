<?php
// routes/flashcards.php
require_once '../controllers/FlashcardController.php';

$database = new Database();
$db = $database->getConnection();
$flashcardController = new FlashcardController($db);

$method = $_SERVER['REQUEST_METHOD'];
$path = $_SERVER['PATH_INFO'] ?? '/';

switch ($method) {
    case 'GET':
        if (preg_match('/^\/category\/(\d+)$/', $path, $matches)) {
            // GET /api/flashcards/category/{id}?limit=20&difficulty=easy
            $categoryId = $matches[1];
            $limit = $_GET['limit'] ?? 20;
            $difficulty = $_GET['difficulty'] ?? 'all';
            $flashcardController->getByCategory($categoryId, $limit, $difficulty);
        } elseif (preg_match('/^\/(\d+)\/audio$/', $path, $matches)) {
            // GET /api/flashcards/{id}/audio
            $flashcardId = $matches[1];
            $flashcardController->getAudio($flashcardId);
        } elseif ($path === '/due') {
            // GET /api/flashcards/due
            $flashcardController->getDueCards();
        } else {
            sendResponse(404, null, "Endpoint not found");
        }
        break;
    case 'POST':
        if ($path === '/progress') {
            // POST /api/flashcards/progress
            $flashcardController->updateProgress();
        } else {
            sendResponse(404, null, "Endpoint not found");
        }
        break;
    default:
        sendResponse(405, null, "Method not allowed");
}
?>