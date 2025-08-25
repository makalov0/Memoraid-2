<?require_once '/models/Category.php';

class CategoryController {
    private $db;
    private $category;

    public function __construct($db) {
        $this->db = $db;
        $this->category = new Category($db);
    }

    public function getAll() {
        $categories = $this->category->getAll();
        sendResponse(200, $categories, "Categories retrieved successfully");
    }

    public function getById($id) {
        $category = $this->category->getById($id);
        
        if ($category) {
            sendResponse(200, $category, "Category retrieved successfully");
        } else {
            sendResponse(404, null, "Category not found");
        }
    }
}?>