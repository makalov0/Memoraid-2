<?require_once '../models/Flashcard.php';
require_once '../models/UserFlashcardProgress.php';
require_once '../models/Category.php';

class FlashcardController {
    private $db;
    private $flashcard;
    private $progress;
    private $category;

    public function __construct($db) {
        $this->db = $db;
        $this->flashcard = new Flashcard($db);
        $this->progress = new UserFlashcardProgress($db);
        $this->category = new Category($db);
    }

    public function getByCategory($category_id) {
        $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 20;
        $difficulty = isset($_GET['difficulty']) ? $_GET['difficulty'] : 'all';

        // Validate category exists
        $category = $this->category->getById($category_id);
        if (!$category) {
            sendResponse(404, null, "Category not found");
        }

        $flashcards = $this->flashcard->getByCategory($category_id, $limit, $difficulty);

        sendResponse(200, [
            'category' => $category,
            'flashcards' => $flashcards
        ], "Flashcards retrieved successfully");
    }

    public function updateProgress() {
        $user = requireAuth();
        $data = json_decode(file_get_contents("php://input"));

        if (empty($data->flashcard_id) || empty($data->status)) {
            sendResponse(400, null, "Flashcard ID and status are required");
        }

        $valid_statuses = ['new', 'learning', 'known'];
        if (!in_array($data->status, $valid_statuses)) {
            sendResponse(400, null, "Invalid status. Must be: new, learning, or known");
        }

        if ($this->progress->updateProgress($user['user_id'], $data->flashcard_id, $data->status)) {
            sendResponse(200, null, "Progress updated successfully");
        } else {
            sendResponse(500, null, "Failed to update progress");
        }
    }

    public function getDueCards() {
        $user = requireAuth();
        $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 20;

        $dueCards = $this->flashcard->getDueCards($user['user_id'], $limit);
        $userProgress = $this->progress->getProgress($user['user_id']);

        sendResponse(200, [
            'flashcards' => $dueCards,
            'progress' => $userProgress
        ], "Due cards retrieved successfully");
    }

    public function getAudio($id) {
        // This would serve audio files - implement based on your file storage
        $audioPath = "../assets/audio/{$id}.mp3";
        
        if (file_exists($audioPath)) {
            header('Content-Type: audio/mpeg');
            header('Content-Length: ' . filesize($audioPath));
            readfile($audioPath);
        } else {
            sendResponse(404, null, "Audio file not found");
        }
    }
}?>