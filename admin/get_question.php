<?php
// admin/get_question.php - AJAX endpoint to fetch question data
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo json_encode(['success' => false, 'error' => 'Question ID is required']);
    exit;
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    $question_id = $_GET['id'];
    
    // Fetch question with category information
    $stmt = $db->prepare("
        SELECT q.*, c.name as category_name, c.name_lao as category_name_lao 
        FROM questions q 
        JOIN categories c ON q.category_id = c.id 
        WHERE q.id = ? AND q.is_active = 1
    ");
    $stmt->execute([$question_id]);
    $question = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($question) {
        echo json_encode([
            'success' => true,
            'question' => $question
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'error' => 'Question not found'
        ]);
    }
    
} catch(PDOException $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}
?>