<?class UserFlashcardProgress {
    private $conn;
    private $table_name = "user_flashcard_progress";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function updateProgress($user_id, $flashcard_id, $status) {
        $query = "INSERT INTO " . $this->table_name . " 
                  (user_id, flashcard_id, status, times_seen, times_correct, times_wrong, last_studied_at)
                  VALUES (:user_id, :flashcard_id, :status, 1, 
                          CASE WHEN :status = 'known' THEN 1 ELSE 0 END,
                          CASE WHEN :status = 'known' THEN 0 ELSE 1 END,
                          NOW())
                  ON DUPLICATE KEY UPDATE
                  status = :status,
                  times_seen = times_seen + 1,
                  times_correct = times_correct + CASE WHEN :status = 'known' THEN 1 ELSE 0 END,
                  times_wrong = times_wrong + CASE WHEN :status = 'known' THEN 0 ELSE 1 END,
                  last_studied_at = NOW()";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->bindParam(":flashcard_id", $flashcard_id);
        $stmt->bindParam(":status", $status);
        
        return $stmt->execute();
    }

    public function getProgress($user_id) {
        $query = "SELECT COUNT(*) as total_studied,
                         SUM(CASE WHEN status = 'known' THEN 1 ELSE 0 END) as known_count,
                         SUM(CASE WHEN status = 'learning' THEN 1 ELSE 0 END) as learning_count
                  FROM " . $this->table_name . " 
                  WHERE user_id = :user_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>