<?php
// controllers/ScoreController.php
require_once '../models/UserScore.php';
require_once '../models/User.php';
require_once '../models/Question.php';

class ScoreController {
    private $db;
    private $score;
    private $user;
    private $question;

    public function __construct($db) {
        $this->db = $db;
        $this->score = new UserScore($db);
        $this->user = new User($db);
        $this->question = new Question($db);
    }

    public function submitQuiz() {
        try {
            $user = requireAuth();
            $data = json_decode(file_get_contents("php://input"), true);

            // Improved validation
            if (!$this->validateQuizSubmission($data)) {
                sendResponse(400, null, "Invalid quiz submission data");
                return;
            }

            $total_questions = count($data['answers']);
            $correct_answers = 0;

            // Validate answers with better error handling
            foreach ($data['answers'] as $answer) {
                if (!isset($answer['question_id']) || !isset($answer['selected_choice'])) {
                    sendResponse(400, null, "Invalid answer format");
                    return;
                }

                $question = $this->question->getById($answer['question_id']);
                if (!$question) {
                    sendResponse(400, null, "Question not found: " . $answer['question_id']);
                    return;
                }

                if ($question['correct_choice'] == $answer['selected_choice']) {
                    $correct_answers++;
                }
            }

            $score_percentage = $total_questions > 0 ? ($correct_answers / $total_questions) * 100 : 0;
            $points = $correct_answers * 10; // 10 points per correct answer

            // Use database transaction for data integrity
            $this->db->beginTransaction();

            try {
                // Save score
                $score_id = $this->score->create(
                    $user['user_id'], 
                    $data['category_id'], 
                    $total_questions, 
                    $correct_answers, 
                    $data['time_taken']
                );

                if (!$score_id) {
                    throw new Exception("Failed to save score");
                }

                // Update user's total score
                if (!$this->user->updateScore($user['user_id'], $points)) {
                    throw new Exception("Failed to update user score");
                }

                $this->db->commit();

                sendResponse(200, [
                    'score_id' => $score_id,
                    'total_questions' => $total_questions,
                    'correct_answers' => $correct_answers,
                    'score_percentage' => round($score_percentage, 2),
                    'points_earned' => $points,
                    'time_taken' => $data['time_taken'],
                    'timestamp' => date('Y-m-d H:i:s')
                ], "Quiz completed successfully");

            } catch (Exception $e) {
                $this->db->rollBack();
                error_log("Quiz submission error: " . $e->getMessage());
                sendResponse(500, null, "Failed to save quiz results");
            }

        } catch (Exception $e) {
            error_log("Quiz submission error: " . $e->getMessage());
            sendResponse(500, null, "Internal server error");
        }
    }

    private function validateQuizSubmission($data) {
        if (!is_array($data)) {
            return false;
        }

        if (empty($data['category_id']) || empty($data['answers']) || !isset($data['time_taken'])) {
            return false;
        }

        if (!is_numeric($data['category_id']) || !is_array($data['answers']) || !is_numeric($data['time_taken'])) {
            return false;
        }

        if ($data['time_taken'] < 0) {
            return false;
        }

        return true;
    }

    public function getUserScores($user_id) {
        try {
            $currentUser = requireAuth();
            
            // Access control - users can only access their own scores
            if ($currentUser['user_id'] != $user_id && !$this->isAdmin($currentUser)) {
                sendResponse(403, null, "Access denied");
                return;
            }

            $scores = $this->score->getUserScores($user_id);
            
            if ($scores === false) {
                sendResponse(500, null, "Failed to retrieve user scores");
                return;
            }

            sendResponse(200, $scores, "User scores retrieved successfully");

        } catch (Exception $e) {
            error_log("Get user scores error: " . $e->getMessage());
            sendResponse(500, null, "Internal server error");
        }
    }

    public function getLeaderboard() {
        try {
            $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
            $limit = max(1, min($limit, 100)); // Limit between 1 and 100
            
            $category_id = isset($_GET['category_id']) ? intval($_GET['category_id']) : null;
            $timeframe = isset($_GET['timeframe']) ? $_GET['timeframe'] : 'all'; // all, week, month
            
            $leaderboard = $this->score->getLeaderboard($limit, $category_id, $timeframe);
            
            if ($leaderboard === false) {
                sendResponse(500, null, "Failed to retrieve leaderboard");
                return;
            }

            sendResponse(200, $leaderboard, "Leaderboard retrieved successfully");

        } catch (Exception $e) {
            error_log("Get leaderboard error: " . $e->getMessage());
            sendResponse(500, null, "Internal server error");
        }
    }

    public function getUserStatistics($user_id) {
        try {
            $currentUser = requireAuth();
            
            // Access control
            if ($currentUser['user_id'] != $user_id && !$this->isAdmin($currentUser)) {
                sendResponse(403, null, "Access denied");
                return;
            }

            $stats = $this->score->getUserStatistics($user_id);
            
            if ($stats === false) {
                sendResponse(500, null, "Failed to retrieve user statistics");
                return;
            }

            sendResponse(200, $stats, "User statistics retrieved successfully");

        } catch (Exception $e) {
            error_log("Get user statistics error: " . $e->getMessage());
            sendResponse(500, null, "Internal server error");
        }
    }

    private function isAdmin($user) {
        return isset($user['role']) && $user['role'] === 'admin';
    }
}
?>