<?php
// routes/scores.php
require_once '../controllers/ScoreController.php';
require_once '../config/database.php';
require_once '../utils/response.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    if (!$db) {
        sendResponse(500, null, "Database connection failed");
        exit;
    }

    $scoreController = new ScoreController($db);

    $method = $_SERVER['REQUEST_METHOD'];
    $path = $_SERVER['PATH_INFO'] ?? '/';

    switch ($method) {
        case 'GET':
            if ($path === '/leaderboard' || $path === '/top') {
                // GET /api/scores/leaderboard - Get leaderboard
                $scoreController->getLeaderboard();
            } elseif (preg_match('/^\/user\/(\d+)$/', $path, $matches)) {
                // GET /api/scores/user/{id} - Get user's scores
                $userId = intval($matches[1]);
                $scoreController->getUserScores($userId);
            } elseif (preg_match('/^\/user\/(\d+)\/stats$/', $path, $matches)) {
                // GET /api/scores/user/{id}/stats - Get user's statistics
                $userId = intval($matches[1]);
                $scoreController->getUserStatistics($userId);
            } else {
                sendResponse(404, null, "Endpoint not found");
            }
            break;

        case 'POST':
            if ($path === '/submit' || $path === '/quiz/submit') {
                // POST /api/scores/submit - Submit quiz answers
                $scoreController->submitQuiz();
            } else {
                sendResponse(404, null, "Endpoint not found");
            }
            break;

        default:
            sendResponse(405, null, "Method not allowed");
            break;
    }

} catch (Exception $e) {
    error_log("Score routes error: " . $e->getMessage());
    sendResponse(500, null, "Internal server error");
}
?>