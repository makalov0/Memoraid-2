<?require_once '../models/Question.php';
require_once '../models/Category.php';

class QuestionController {
    private $db;
    private $question;
    private $category;

    public function __construct($db) {
        $this->db = $db;
        $this->question = new Question($db);
        $this->category = new Category($db);
    }

    public function getByCategory($category_id) {
        $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
        $difficulty = isset($_GET['difficulty']) ? $_GET['difficulty'] : 'all';

        // Validate category exists
        $category = $this->category->getById($category_id);
        if (!$category) {
            sendResponse(404, null, "Category not found");
        }

        $questions = $this->question->getByCategory($category_id, $limit, $difficulty);
        
        // Remove correct answers from response for security
        $safeQuestions = array_map(function($q) {
            unset($q['correct_choice']);
            return $q;
        }, $questions);

        sendResponse(200, [
            'category' => $category,
            'questions' => $safeQuestions
        ], "Questions retrieved successfully");
    }
}?>