<?php
// admin/pages/questions.php - Question Management (Improved Version)
require_once '../config/database.php';
require_once 'includes/header.php';

$database = new Database();
$db = $database->getConnection();

$message = '';
$message_type = '';

// Handle form submission
if ($_POST) {
    // Sanitize input data
    $category_id = trim($_POST['category_id'] ?? '');
    $question_text_en = trim($_POST['question_text_en'] ?? '');
    $question_text_lao = trim($_POST['question_text_lao'] ?? '');
    $question_image_url = trim($_POST['question_image_url'] ?? '');
    $correct_answer_en = trim($_POST['correct_answer_en'] ?? '');
    $correct_answer_lao = trim($_POST['correct_answer_lao'] ?? '');
    $choice_a_en = trim($_POST['choice_a_en'] ?? '');
    $choice_a_lao = trim($_POST['choice_a_lao'] ?? '');
    $choice_b_en = trim($_POST['choice_b_en'] ?? '');
    $choice_b_lao = trim($_POST['choice_b_lao'] ?? '');
    $choice_c_en = trim($_POST['choice_c_en'] ?? '');
    $choice_c_lao = trim($_POST['choice_c_lao'] ?? '');
    $choice_d_en = trim($_POST['choice_d_en'] ?? '');
    $choice_d_lao = trim($_POST['choice_d_lao'] ?? '');
    $correct_choice = $_POST['correct_choice'] ?? '';
    $difficulty_level = $_POST['difficulty_level'] ?? 'easy';
    $question_type = $_POST['question_type'] ?? 'translation';
    $explanation_en = trim($_POST['explanation_en'] ?? '');
    $explanation_lao = trim($_POST['explanation_lao'] ?? '');
    
    // Basic validation
    if (empty($category_id) || empty($question_text_en) || empty($correct_answer_en) || 
        empty($choice_a_en) || empty($choice_b_en) || empty($choice_c_en) || 
        empty($choice_d_en) || empty($correct_choice)) {
        $message = "Please fill in all required fields.";
        $message_type = "danger";
    } else {
        if (isset($_POST['add_question'])) {
            try {
                $has_image = !empty($question_image_url) ? 1 : 0;
                $stmt = $db->prepare("INSERT INTO questions (category_id, question_text_en, question_text_lao, question_image_url, correct_answer_en, correct_answer_lao, choice_a_en, choice_a_lao, choice_b_en, choice_b_lao, choice_c_en, choice_c_lao, choice_d_en, choice_d_lao, correct_choice, explanation_en, explanation_lao, difficulty_level, question_type, has_image, is_active, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW())");
                $result = $stmt->execute([$category_id, $question_text_en, $question_text_lao, $question_image_url, $correct_answer_en, $correct_answer_lao, $choice_a_en, $choice_a_lao, $choice_b_en, $choice_b_lao, $choice_c_en, $choice_c_lao, $choice_d_en, $choice_d_lao, $correct_choice, $explanation_en, $explanation_lao, $difficulty_level, $question_type, $has_image]);
                
                if ($result) {
                    $message = "Question added successfully!";
                    $message_type = "success";
                } else {
                    $message = "Failed to add question.";
                    $message_type = "danger";
                }
            } catch(PDOException $e) {
                $message = "Error: " . $e->getMessage();
                $message_type = "danger";
            }
        }
        
        if (isset($_POST['update_question'])) {
            $question_id = $_POST['question_id'] ?? '';
            if (empty($question_id)) {
                $message = "Question ID is required for updates.";
                $message_type = "danger";
            } else {
                try {
                    $has_image = !empty($question_image_url) ? 1 : 0;
                    $stmt = $db->prepare("UPDATE questions SET category_id=?, question_text_en=?, question_text_lao=?, question_image_url=?, correct_answer_en=?, correct_answer_lao=?, choice_a_en=?, choice_a_lao=?, choice_b_en=?, choice_b_lao=?, choice_c_en=?, choice_c_lao=?, choice_d_en=?, choice_d_lao=?, correct_choice=?, explanation_en=?, explanation_lao=?, difficulty_level=?, question_type=?, has_image=?, updated_at=NOW() WHERE id=?");
                    $result = $stmt->execute([$category_id, $question_text_en, $question_text_lao, $question_image_url, $correct_answer_en, $correct_answer_lao, $choice_a_en, $choice_a_lao, $choice_b_en, $choice_b_lao, $choice_c_en, $choice_c_lao, $choice_d_en, $choice_d_lao, $correct_choice, $explanation_en, $explanation_lao, $difficulty_level, $question_type, $has_image, $question_id]);
                    
                    if ($result && $stmt->rowCount() > 0) {
                        $message = "Question updated successfully!";
                        $message_type = "success";
                    } else {
                        $message = "No changes were made or question not found.";
                        $message_type = "warning";
                    }
                } catch(PDOException $e) {
                    $message = "Error: " . $e->getMessage();
                    $message_type = "danger";
                }
            }
        }
    }
    
    if (isset($_POST['delete_question'])) {
        $question_id = $_POST['question_id'] ?? '';
        if (empty($question_id)) {
            $message = "Question ID is required for deletion.";
            $message_type = "danger";
        } else {
            try {
                $stmt = $db->prepare("UPDATE questions SET is_active = 0, updated_at = NOW() WHERE id = ?");
                $result = $stmt->execute([$question_id]);
                
                if ($result && $stmt->rowCount() > 0) {
                    $message = "Question deleted successfully!";
                    $message_type = "success";
                } else {
                    $message = "Question not found or already deleted.";
                    $message_type = "warning";
                }
            } catch(PDOException $e) {
                $message = "Error: " . $e->getMessage();
                $message_type = "danger";
            }
        }
    }
}

// Get categories for dropdown
try {
    $stmt = $db->prepare("SELECT id, name, name_lao FROM categories WHERE is_active = 1 ORDER BY display_order");
    $stmt->execute();
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $categories = [];
    $message = "Error loading categories: " . $e->getMessage();
    $message_type = "danger";
}

// Get questions with category names and pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10; // Questions per page
$offset = ($page - 1) * $limit;

try {
    // Count total questions
    $countStmt = $db->prepare("SELECT COUNT(*) FROM questions q JOIN categories c ON q.category_id = c.id WHERE q.is_active = 1");
    $countStmt->execute();
    $totalQuestions = $countStmt->fetchColumn();
    $totalPages = ceil($totalQuestions / $limit);
    
    // Get questions for current page
    $stmt = $db->prepare("
        SELECT q.*, c.name as category_name, c.name_lao as category_name_lao 
        FROM questions q 
        JOIN categories c ON q.category_id = c.id 
        WHERE q.is_active = 1 
        ORDER BY q.created_at DESC
        LIMIT $limit OFFSET $offset
    ");
    $stmt->execute();
    $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $questions = [];
    $totalQuestions = 0;
    $totalPages = 0;
    $message = "Error loading questions: " . $e->getMessage();
    $message_type = "danger";
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Questions</li>
            </ol>
        </nav>
        <h1><i class="fas fa-question-circle"></i> Question Management</h1>
        <p class="text-muted">Total Questions: <?= $totalQuestions ?></p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#questionModal" onclick="clearForm()">
        <i class="fas fa-plus"></i> Add Question
    </button>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= $message_type ?> alert-dismissible fade show">
        <?= htmlspecialchars($message) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Questions Table -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Category</th>
                        <th>Question</th>
                        <th>Type</th>
                        <th>Difficulty</th>
                        <th>Correct Answer</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($questions)): ?>
                    <tr>
                        <td colspan="7" class="text-center">No questions found.</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($questions as $question): ?>
                    <tr>
                        <td><?= $question['id'] ?></td>
                        <td>
                            <?= htmlspecialchars($question['category_name']) ?>
                            <?php if ($question['category_name_lao']): ?>
                                <br><small class="text-muted"><?= htmlspecialchars($question['category_name_lao']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong><?= htmlspecialchars(mb_substr($question['question_text_en'], 0, 50)) ?><?= mb_strlen($question['question_text_en']) > 50 ? '...' : '' ?></strong>
                            <?php if ($question['question_text_lao']): ?>
                                <br><small class="text-muted"><?= htmlspecialchars(mb_substr($question['question_text_lao'], 0, 50)) ?><?= mb_strlen($question['question_text_lao']) > 50 ? '...' : '' ?></small>
                            <?php endif; ?>
                            <?php if ($question['has_image']): ?>
                                <br><small class="text-info"><i class="fas fa-image"></i> Has Image</small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge bg-info"><?= ucfirst(str_replace('_', ' ', $question['question_type'])) ?></span>
                        </td>
                        <td>
                            <span class="badge <?= $question['difficulty_level'] == 'easy' ? 'bg-success' : ($question['difficulty_level'] == 'medium' ? 'bg-warning text-dark' : 'bg-danger') ?>">
                                <?= ucfirst($question['difficulty_level']) ?>
                            </span>
                        </td>
                        <td>
                            <strong><?= strtoupper($question['correct_choice']) ?></strong>: <?= htmlspecialchars($question['correct_answer_en']) ?>
                            <?php if ($question['correct_answer_lao']): ?>
                                <br><small class="text-muted"><?= htmlspecialchars($question['correct_answer_lao']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="btn-group" role="group">
                                <button class="btn btn-sm btn-info" onclick="viewQuestion(<?= $question['id'] ?>)" title="View">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button class="btn btn-sm btn-warning" onclick="editQuestion(<?= $question['id'] ?>)" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn btn-sm btn-danger" onclick="deleteQuestion(<?= $question['id'] ?>)" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <nav aria-label="Page navigation">
            <ul class="pagination justify-content-center">
                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="?page=<?= $page - 1 ?>">Previous</a>
                </li>
                
                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                    <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
                </li>
                <?php endfor; ?>
                
                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                    <a class="page-link" href="?page=<?= $page + 1 ?>">Next</a>
                </li>
            </ul>
        </nav>
        <?php endif; ?>
    </div>
</div>

<!-- Question Modal (Add/Edit) -->
<div class="modal fade" id="questionModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <form method="POST" id="questionForm">
                <input type="hidden" name="question_id" id="question_id">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Add New Question</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Category <span class="text-danger">*</span></label>
                                <select class="form-select" name="category_id" id="category_id" required>
                                    <option value="">Choose Category...</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?= $category['id'] ?>">
                                            <?= htmlspecialchars($category['name']) ?> 
                                            <?= $category['name_lao'] ? '(' . htmlspecialchars($category['name_lao']) . ')' : '' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Question Type <span class="text-danger">*</span></label>
                                <select class="form-select" name="question_type" id="question_type" required>
                                    <option value="translation">Translation</option>
                                    <option value="image_to_word">Image to Word</option>
                                    <option value="word_to_image">Word to Image</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Difficulty Level <span class="text-danger">*</span></label>
                                <select class="form-select" name="difficulty_level" id="difficulty_level" required>
                                    <option value="easy">Easy</option>
                                    <option value="medium">Medium</option>
                                    <option value="hard">Hard</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Question (English) <span class="text-danger">*</span></label>
                                <textarea class="form-control" name="question_text_en" id="question_text_en" rows="2" placeholder="What is this animal?" required></textarea>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Question (Lao)</label>
                                <textarea class="form-control" name="question_text_lao" id="question_text_lao" rows="2" placeholder="ສັດໂຕນີ້ແມ່ນຫຍັງ?"></textarea>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Question Image URL (Optional)</label>
                        <input type="url" class="form-control" name="question_image_url" id="question_image_url" placeholder="https://example.com/images/cat.jpg">
                        <small class="text-muted">Use this for image-based questions</small>
                    </div>
                    
                    <h6 class="mt-4">Answer Choices:</h6>
                    <div class="row">
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label class="form-label">Choice A (English) <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="choice_a_en" id="choice_a_en" placeholder="Cat" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Choice A (Lao)</label>
                                <input type="text" class="form-control" name="choice_a_lao" id="choice_a_lao" placeholder="ແມວ">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label class="form-label">Choice B (English) <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="choice_b_en" id="choice_b_en" placeholder="Dog" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Choice B (Lao)</label>
                                <input type="text" class="form-control" name="choice_b_lao" id="choice_b_lao" placeholder="ໝາ">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label class="form-label">Choice C (English) <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="choice_c_en" id="choice_c_en" placeholder="Bird" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Choice C (Lao)</label>
                                <input type="text" class="form-control" name="choice_c_lao" id="choice_c_lao" placeholder="ນົກ">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label class="form-label">Choice D (English) <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="choice_d_en" id="choice_d_en" placeholder="Fish" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Choice D (Lao)</label>
                                <input type="text" class="form-control" name="choice_d_lao" id="choice_d_lao" placeholder="ປາ">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Correct Answer <span class="text-danger">*</span></label>
                                <select class="form-select" name="correct_choice" id="correct_choice" required>
                                    <option value="">Choose correct answer...</option>
                                    <option value="a">A</option>
                                    <option value="b">B</option>
                                    <option value="c">C</option>
                                    <option value="d">D</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Correct Answer (English) <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="correct_answer_en" id="correct_answer_en" placeholder="Cat" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Correct Answer (Lao)</label>
                                <input type="text" class="form-control" name="correct_answer_lao" id="correct_answer_lao" placeholder="ແມວ">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Explanation (English) - Optional</label>
                                <textarea class="form-control" name="explanation_en" id="explanation_en" rows="2" placeholder="This is a cat, a common domestic animal..."></textarea>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Explanation (Lao) - Optional</label>
                                <textarea class="form-control" name="explanation_lao" id="explanation_lao" rows="2" placeholder="ນີ້ແມ່ນແມວ, ສັດລ້ຽງໃນບ້ານທົ່ວໄປ..."></textarea>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_question" id="submitBtn" class="btn btn-primary">Add Question</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Question Modal -->
<div class="modal fade" id="viewModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Question Preview</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="viewModalBody">
                <div class="text-center">
                    <div class="spinner-border" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="question_id" id="delete_question_id">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Delete</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete this question? This action will deactivate the question and cannot be undone.</p>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i> This will affect any existing quizzes that use this question.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="delete_question" class="btn btn-danger">Delete Question</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function clearForm() {
    document.getElementById('questionForm').reset();
    document.getElementById('question_id').value = '';
    document.getElementById('modalTitle').innerText = 'Add New Question';
    document.getElementById('submitBtn').name = 'add_question';
    document.getElementById('submitBtn').innerText = 'Add Question';
    document.getElementById('submitBtn').className = 'btn btn-primary';
}

function editQuestion(questionId) {
    // Show loading in modal
    document.getElementById('modalTitle').innerText = 'Loading...';
    
    fetch(`get_question.php?id=${questionId}`)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                const q = data.question;
                document.getElementById('question_id').value = q.id;
                document.getElementById('category_id').value = q.category_id;
                document.getElementById('question_type').value = q.question_type;
                document.getElementById('difficulty_level').value = q.difficulty_level;
                document.getElementById('question_text_en').value = q.question_text_en;
                document.getElementById('question_text_lao').value = q.question_text_lao || '';
                document.getElementById('question_image_url').value = q.question_image_url || '';
                document.getElementById('choice_a_en').value = q.choice_a_en;
                document.getElementById('choice_a_lao').value = q.choice_a_lao || '';
                document.getElementById('choice_b_en').value = q.choice_b_en;
                document.getElementById('choice_b_lao').value = q.choice_b_lao || '';
                document.getElementById('choice_c_en').value = q.choice_c_en;
                document.getElementById('choice_c_lao').value = q.choice_c_lao || '';
                document.getElementById('choice_d_en').value = q.choice_d_en;
                document.getElementById('choice_d_lao').value = q.choice_d_lao || '';
                document.getElementById('correct_choice').value = q.correct_choice;
                document.getElementById('correct_answer_en').value = q.correct_answer_en;
                document.getElementById('correct_answer_lao').value = q.correct_answer_lao || '';
                document.getElementById('explanation_en').value = q.explanation_en || '';
                document.getElementById('explanation_lao').value = q.explanation_lao || '';
                
                document.getElementById('modalTitle').innerText = 'Edit Question';
                document.getElementById('submitBtn').name = 'update_question';
                document.getElementById('submitBtn').innerText = 'Update Question';
                document.getElementById('submitBtn').className = 'btn btn-warning';
                
                new bootstrap.Modal(document.getElementById('questionModal')).show();
            } else {
                alert('Error: ' + (data.error || 'Failed to load question data'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error loading question data. Please check the console for details.');
        });
}

function viewQuestion(questionId) {
    // Show loading spinner
    document.getElementById('viewModalBody').innerHTML = `
        <div class="text-center">
            <div class="spinner-border" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-2">Loading question details...</p>
        </div>
    `;
    
    new bootstrap.Modal(document.getElementById('viewModal')).show();
    
    fetch(`get_question.php?id=${questionId}`)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                const q = data.question;
                const choices = {
                    'a': { en: q.choice_a_en, lao: q.choice_a_lao },
                    'b': { en: q.choice_b_en, lao: q.choice_b_lao },
                    'c': { en: q.choice_c_en, lao: q.choice_c_lao },
                    'd': { en: q.choice_d_en, lao: q.choice_d_lao }
                };
                
                let html = `
                    <div class="mb-3">
                        <div class="row">
                            <div class="col-md-4">
                                <strong>Category:</strong> ${q.category_name}
                                ${q.category_name_lao ? `<br><small class="text-muted">${q.category_name_lao}</small>` : ''}
                            </div>
                            <div class="col-md-4">
                                <strong>Type:</strong> <span class="badge bg-info">${q.question_type.replace('_', ' ')}</span>
                            </div>
                            <div class="col-md-4">
                                <strong>Difficulty:</strong> <span class="badge bg-${q.difficulty_level === 'easy' ? 'success' : q.difficulty_level === 'medium' ? 'warning text-dark' : 'danger'}">${q.difficulty_level}</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <h6>Question:</h6>
                        <div class="card">
                            <div class="card-body">
                                <p class="mb-2"><strong>English:</strong> ${q.question_text_en}</p>
                                ${q.question_text_lao ? `<p class="mb-0"><strong>Lao:</strong> ${q.question_text_lao}</p>` : ''}
                            </div>
                        </div>
                    </div>
                    
                    ${q.question_image_url ? `
                    <div class="mb-3">
                        <h6>Question Image:</h6>
                        <div class="text-center">
                            <img src="${q.question_image_url}" alt="Question Image" style="max-width: 300px; max-height: 300px;" class="img-thumbnail">
                        </div>
                    </div>
                    ` : ''}
                    
                    <div class="mb-3">
                        <h6>Answer Choices:</h6>
                        <div class="row">
                `;
                
                Object.keys(choices).forEach(key => {
                    const isCorrect = key === q.correct_choice;
                    html += `
                        <div class="col-md-6 mb-2">
                            <div class="card ${isCorrect ? 'border-success bg-success bg-opacity-10' : ''}">
                                <div class="card-body py-2">
                                    <strong>${key.toUpperCase()}.</strong> ${choices[key].en}
                                    ${choices[key].lao ? `<br><small class="text-muted">${choices[key].lao}</small>` : ''}
                                    ${isCorrect ? '<span class="badge bg-success ms-2"><i class="fas fa-check"></i> Correct</span>' : ''}
                                </div>
                            </div>
                        </div>
                    `;
                });
                
                html += `
                        </div>
                    </div>
                    
                    ${q.explanation_en || q.explanation_lao ? `
                    <div class="mb-3">
                        <h6>Explanation:</h6>
                        <div class="card">
                            <div class="card-body">
                                ${q.explanation_en ? `<p class="mb-2"><strong>English:</strong> ${q.explanation_en}</p>` : ''}
                                ${q.explanation_lao ? `<p class="mb-0"><strong>Lao:</strong> ${q.explanation_lao}</p>` : ''}
                            </div>
                        </div>
                    </div>
                    ` : ''}
                    
                    <div class="text-muted small">
                        <strong>Created:</strong> ${new Date(q.created_at).toLocaleString()}
                        ${q.updated_at ? `<br><strong>Updated:</strong> ${new Date(q.updated_at).toLocaleString()}` : ''}
                    </div>
                `;
                
                document.getElementById('viewModalBody').innerHTML = html;
            } else {
                document.getElementById('viewModalBody').innerHTML = `
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle"></i> Error: ${data.error || 'Failed to load question data'}
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('viewModalBody').innerHTML = `
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle"></i> Error loading question data. Please try again.
                </div>
            `;
        });
}

function deleteQuestion(questionId) {
    document.getElementById('delete_question_id').value = questionId;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}

// Auto-sync correct answer with selected choice
document.getElementById('correct_choice').addEventListener('change', function() {
    const selectedChoice = this.value;
    if (selectedChoice) {
        const choiceEnField = document.getElementById(`choice_${selectedChoice}_en`);
        const choiceLaoField = document.getElementById(`choice_${selectedChoice}_lao`);
        const correctAnswerEnField = document.getElementById('correct_answer_en');
        const correctAnswerLaoField = document.getElementById('correct_answer_lao');
        
        if (choiceEnField && choiceEnField.value) {
            correctAnswerEnField.value = choiceEnField.value;
        }
        if (choiceLaoField && choiceLaoField.value) {
            correctAnswerLaoField.value = choiceLaoField.value;
        }
    }
});

// Auto-update correct answer when choice is modified
['a', 'b', 'c', 'd'].forEach(choice => {
    const choiceEnField = document.getElementById(`choice_${choice}_en`);
    const choiceLaoField = document.getElementById(`choice_${choice}_lao`);
    
    if (choiceEnField) {
        choiceEnField.addEventListener('input', function() {
            const correctChoice = document.getElementById('correct_choice').value;
            if (correctChoice === choice) {
                document.getElementById('correct_answer_en').value = this.value;
            }
        });
    }
    
    if (choiceLaoField) {
        choiceLaoField.addEventListener('input', function() {
            const correctChoice = document.getElementById('correct_choice').value;
            if (correctChoice === choice) {
                document.getElementById('correct_answer_lao').value = this.value;
            }
        });
    }
});

// Form validation
document.getElementById('questionForm').addEventListener('submit', function(e) {
    const requiredFields = [
        'category_id', 'question_text_en', 'choice_a_en', 'choice_b_en', 
        'choice_c_en', 'choice_d_en', 'correct_choice', 'correct_answer_en'
    ];
    
    let isValid = true;
    let firstInvalidField = null;
    
    requiredFields.forEach(fieldName => {
        const field = document.getElementById(fieldName);
        if (field && !field.value.trim()) {
            field.classList.add('is-invalid');
            if (!firstInvalidField) {
                firstInvalidField = field;
            }
            isValid = false;
        } else if (field) {
            field.classList.remove('is-invalid');
        }
    });
    
    if (!isValid) {
        e.preventDefault();
        if (firstInvalidField) {
            firstInvalidField.focus();
        }
        alert('Please fill in all required fields.');
        return false;
    }
});

// Remove invalid class on input
document.querySelectorAll('.form-control, .form-select').forEach(field => {
    field.addEventListener('input', function() {
        this.classList.remove('is-invalid');
    });
    field.addEventListener('change', function() {
        this.classList.remove('is-invalid');
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>