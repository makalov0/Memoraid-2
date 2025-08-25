<?php
class UserScore {
    private $conn;
    private $table_name = "user_scores";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create($user_id, $category_id, $total_questions, $correct_answers, $time_taken) {
        $score_percentage = ($correct_answers / $total_questions) * 100;
        
        $query = "INSERT INTO " . $this->table_name . "
                   SET user_id=:user_id, category_id=:category_id,
                       total_questions=:total_questions, correct_answers=:correct_answers,
                       score_percentage=:score_percentage, time_taken=:time_taken";
        
        try {
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":user_id", $user_id);
            $stmt->bindParam(":category_id", $category_id);
            $stmt->bindParam(":total_questions", $total_questions);
            $stmt->bindParam(":correct_answers", $correct_answers);
            $stmt->bindParam(":score_percentage", $score_percentage);
            $stmt->bindParam(":time_taken", $time_taken);
            
            if ($stmt->execute()) {
                return $this->conn->lastInsertId();
            }
            return false;
        } catch (PDOException $e) {
            error_log("UserScore create error: " . $e->getMessage());
            return false;
        }
    }

    public function getUserScores($user_id, $limit = 10) {
        $query = "SELECT us.*, c.name as category_name, c.name_lao as category_name_lao
                  FROM " . $this->table_name . " us
                  JOIN categories c ON us.category_id = c.id
                  WHERE us.user_id = :user_id
                  ORDER BY us.played_at DESC
                  LIMIT :limit";
        
        try {
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":user_id", $user_id);
            $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("UserScore getUserScores error: " . $e->getMessage());
            return false;
        }
    }

    public function getLeaderboard($limit = 10, $category_id = null, $timeframe = 'all') {
        $whereClause = "";
        $params = [':limit' => $limit];

        // Add category filter
        if ($category_id) {
            $whereClause .= " AND us.category_id = :category_id";
            $params[':category_id'] = $category_id;
        }

        // Add timeframe filter
        switch ($timeframe) {
            case 'week':
                $whereClause .= " AND us.played_at >= DATE_SUB(NOW(), INTERVAL 1 WEEK)";
                break;
            case 'month':
                $whereClause .= " AND us.played_at >= DATE_SUB(NOW(), INTERVAL 1 MONTH)";
                break;
        }

        $query = "SELECT u.username, u.total_score, u.games_played,
                         AVG(us.score_percentage) as avg_percentage,
                         SUM(us.correct_answers * 10) as category_points,
                         COUNT(us.id) as category_games
                  FROM users u
                  LEFT JOIN " . $this->table_name . " us ON u.id = us.user_id
                  WHERE 1=1 $whereClause
                  GROUP BY u.id
                  ORDER BY u.total_score DESC, avg_percentage DESC
                  LIMIT :limit";

        try {
            $stmt = $this->conn->prepare($query);
            foreach ($params as $key => $value) {
                if ($key === ':limit' || $key === ':category_id') {
                    $stmt->bindValue($key, $value, PDO::PARAM_INT);
                } else {
                    $stmt->bindValue($key, $value);
                }
            }
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("UserScore getLeaderboard error: " . $e->getMessage());
            return false;
        }
    }

    public function getUserStatistics($user_id) {
        try {
            // Get overall statistics
            $overallQuery = "SELECT 
                                COUNT(*) as total_quizzes,
                                SUM(correct_answers) as total_correct,
                                SUM(total_questions) as total_questions_answered,
                                AVG(score_percentage) as avg_percentage,
                                MAX(score_percentage) as best_percentage,
                                MIN(score_percentage) as worst_percentage,
                                SUM(correct_answers * 10) as total_points,
                                AVG(time_taken) as avg_time,
                                MIN(time_taken) as fastest_time,
                                MAX(time_taken) as slowest_time,
                                MIN(played_at) as first_quiz,
                                MAX(played_at) as last_quiz
                            FROM " . $this->table_name . " 
                            WHERE user_id = :user_id";

            $stmt = $this->conn->prepare($overallQuery);
            $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
            $stmt->execute();
            $overallStats = $stmt->fetch(PDO::FETCH_ASSOC);

            // Get category breakdown
            $categoryQuery = "SELECT 
                                c.name as category_name,
                                c.name_lao as category_name_lao,
                                COUNT(*) as quizzes_taken,
                                SUM(us.correct_answers) as correct_answers,
                                SUM(us.total_questions) as total_questions,
                                AVG(us.score_percentage) as avg_percentage,
                                MAX(us.score_percentage) as best_percentage,
                                SUM(us.correct_answers * 10) as points_earned,
                                AVG(us.time_taken) as avg_time
                            FROM " . $this->table_name . " us
                            JOIN categories c ON us.category_id = c.id
                            WHERE us.user_id = :user_id
                            GROUP BY us.category_id, c.name, c.name_lao
                            ORDER BY points_earned DESC";

            $stmt = $this->conn->prepare($categoryQuery);
            $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
            $stmt->execute();
            $categoryStats = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Get recent activity (last 10 quizzes)
            $recentQuery = "SELECT 
                                us.*,
                                c.name as category_name,
                                c.name_lao as category_name_lao
                            FROM " . $this->table_name . " us
                            JOIN categories c ON us.category_id = c.id
                            WHERE us.user_id = :user_id
                            ORDER BY us.played_at DESC
                            LIMIT 10";

            $stmt = $this->conn->prepare($recentQuery);
            $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
            $stmt->execute();
            $recentActivity = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Get monthly progress (last 6 months)
            $progressQuery = "SELECT 
                                DATE_FORMAT(played_at, '%Y-%m') as month,
                                COUNT(*) as quizzes_taken,
                                AVG(score_percentage) as avg_percentage,
                                SUM(correct_answers * 10) as points_earned
                            FROM " . $this->table_name . "
                            WHERE user_id = :user_id 
                            AND played_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                            GROUP BY DATE_FORMAT(played_at, '%Y-%m')
                            ORDER BY month DESC";

            $stmt = $this->conn->prepare($progressQuery);
            $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
            $stmt->execute();
            $monthlyProgress = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Get user rank
            $rankQuery = "SELECT COUNT(*) + 1 as user_rank
                         FROM users u
                         WHERE u.total_score > (
                             SELECT total_score 
                             FROM users 
                             WHERE id = :user_id
                         )";

            $stmt = $this->conn->prepare($rankQuery);
            $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
            $stmt->execute();
            $rankResult = $stmt->fetch(PDO::FETCH_ASSOC);

            return [
                'overall' => $overallStats,
                'by_category' => $categoryStats,
                'recent_activity' => $recentActivity,
                'monthly_progress' => $monthlyProgress,
                'user_rank' => $rankResult['user_rank'] ?? null
            ];

        } catch (PDOException $e) {
            error_log("UserScore getUserStatistics error: " . $e->getMessage());
            return false;
        }
    }

    public function getUserRank($user_id, $category_id = null) {
        try {
            if ($category_id) {
                // Rank within specific category
                $query = "SELECT COUNT(*) + 1 as rank
                         FROM (
                             SELECT u.id, SUM(us.correct_answers * 10) as category_points
                             FROM users u
                             INNER JOIN " . $this->table_name . " us ON u.id = us.user_id
                             WHERE us.category_id = :category_id
                             GROUP BY u.id
                             HAVING category_points > (
                                 SELECT SUM(correct_answers * 10)
                                 FROM " . $this->table_name . "
                                 WHERE user_id = :user_id AND category_id = :category_id2
                             )
                         ) as higher_scores";

                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(':category_id', $category_id, PDO::PARAM_INT);
                $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
                $stmt->bindParam(':category_id2', $category_id, PDO::PARAM_INT);
            } else {
                // Overall rank
                $query = "SELECT COUNT(*) + 1 as rank
                         FROM users u
                         WHERE u.total_score > (
                             SELECT total_score 
                             FROM users 
                             WHERE id = :user_id
                         )";

                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
            }

            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['rank'];

        } catch (PDOException $e) {
            error_log("UserScore getUserRank error: " . $e->getMessage());
            return false;
        }
    }

    public function getCategoryStats($category_id, $limit = 10) {
        try {
            $query = "SELECT 
                        u.username,
                        COUNT(us.id) as quizzes_taken,
                        AVG(us.score_percentage) as avg_percentage,
                        MAX(us.score_percentage) as best_percentage,
                        SUM(us.correct_answers * 10) as total_points
                      FROM " . $this->table_name . " us
                      JOIN users u ON us.user_id = u.id
                      WHERE us.category_id = :category_id
                      GROUP BY us.user_id, u.username
                      ORDER BY total_points DESC, avg_percentage DESC
                      LIMIT :limit";

            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':category_id', $category_id, PDO::PARAM_INT);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            error_log("UserScore getCategoryStats error: " . $e->getMessage());
            return false;
        }
    }
}
?>