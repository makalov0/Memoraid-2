<?class Question {
    private $conn;
    private $table_name = "questions";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function getByCategory($category_id, $limit = 10, $difficulty = 'all') {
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

    public function getById($id) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}?>