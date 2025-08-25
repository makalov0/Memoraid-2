<?class Flashcard {
    private $conn;
    private $table_name = "flashcards";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function getByCategory($category_id, $limit = 20, $difficulty = 'all') {
        $query = "SELECT * FROM " . $this->table_name . " 
                  WHERE category_id = :category_id AND is_active = 1";
        
        if ($difficulty !== 'all') {
            $query .= " AND difficulty_level = :difficulty";
        }
        
        $query .= " ORDER BY RAND() LIMIT :limit";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":category_id", $category_id);
        $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
        
        if ($difficulty !== 'all') {
            $stmt->bindParam(":difficulty", $difficulty);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getDueCards($user_id, $limit = 20) {
        $query = "SELECT f.*, ufp.status, ufp.times_seen, ufp.last_studied_at
                  FROM " . $this->table_name . " f
                  LEFT JOIN user_flashcard_progress ufp ON f.id = ufp.flashcard_id AND ufp.user_id = :user_id
                  WHERE f.is_active = 1 
                  AND (ufp.status IS NULL OR ufp.status != 'known' OR ufp.last_studied_at < DATE_SUB(NOW(), INTERVAL 1 DAY))
                  ORDER BY COALESCE(ufp.last_studied_at, '1970-01-01') ASC
                  LIMIT :limit";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}?>