<?php
// admin/pages/flashcards.php - Flashcard Management
require_once '../config/database.php';
require_once 'includes/header.php';

$database = new Database();
$db = $database->getConnection();

$message = '';
$message_type = '';

// Handle form submission
if ($_POST) {
    $category_id = $_POST['category_id'] ?? '';
    $english_word = $_POST['english_word'] ?? '';
    $lao_word = $_POST['lao_word'] ?? '';
    $english_pronunciation = $_POST['english_pronunciation'] ?? '';
    $lao_pronunciation = $_POST['lao_pronunciation'] ?? '';
    $definition = $_POST['definition'] ?? '';
    $example_sentence_en = $_POST['example_sentence_en'] ?? '';
    $example_sentence_lao = $_POST['example_sentence_lao'] ?? '';
    $word_image_url = $_POST['word_image_url'] ?? '';
    $category_icon_url = $_POST['category_icon_url'] ?? '';
    $audio_en_url = $_POST['audio_en_url'] ?? '';
    $audio_lao_url = $_POST['audio_lao_url'] ?? '';
    $difficulty_level = $_POST['difficulty_level'] ?? 'easy';
    
    if (isset($_POST['add_flashcard'])) {
        try {
            $has_image = !empty($word_image_url) ? 1 : 0;
            $has_audio = (!empty($audio_en_url) || !empty($audio_lao_url)) ? 1 : 0;
            
            $stmt = $db->prepare("INSERT INTO flashcards (category_id, english_word, lao_word, english_pronunciation, lao_pronunciation, definition, example_sentence_en, example_sentence_lao, word_image_url, category_icon_url, audio_en_url, audio_lao_url, difficulty_level, has_image, has_audio, is_active, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW())");
            $stmt->execute([$category_id, $english_word, $lao_word, $english_pronunciation, $lao_pronunciation, $definition, $example_sentence_en, $example_sentence_lao, $word_image_url, $category_icon_url, $audio_en_url, $audio_lao_url, $difficulty_level, $has_image, $has_audio]);
            $message = "Flashcard added successfully!";
            $message_type = "success";
        } catch(PDOException $e) {
            $message = "Error: " . $e->getMessage();
            $message_type = "danger";
        }
    }
    
    if (isset($_POST['edit_flashcard'])) {
        $id = $_POST['flashcard_id'];
        try {
            $has_image = !empty($word_image_url) ? 1 : 0;
            $has_audio = (!empty($audio_en_url) || !empty($audio_lao_url)) ? 1 : 0;
            
            $stmt = $db->prepare("UPDATE flashcards SET category_id = ?, english_word = ?, lao_word = ?, english_pronunciation = ?, lao_pronunciation = ?, definition = ?, example_sentence_en = ?, example_sentence_lao = ?, word_image_url = ?, category_icon_url = ?, audio_en_url = ?, audio_lao_url = ?, difficulty_level = ?, has_image = ?, has_audio = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$category_id, $english_word, $lao_word, $english_pronunciation, $lao_pronunciation, $definition, $example_sentence_en, $example_sentence_lao, $word_image_url, $category_icon_url, $audio_en_url, $audio_lao_url, $difficulty_level, $has_image, $has_audio, $id]);
            $message = "Flashcard updated successfully!";
            $message_type = "success";
        } catch(PDOException $e) {
            $message = "Error: " . $e->getMessage();
            $message_type = "danger";
        }
    }
}

// Handle delete action
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $id = $_GET['id'];
    try {
        $stmt = $db->prepare("UPDATE flashcards SET is_active = 0, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$id]);
        $message = "Flashcard deactivated successfully!";
        $message_type = "success";
    } catch(PDOException $e) {
        $message = "Error: " . $e->getMessage();
        $message_type = "danger";
    }
}

// Handle activate action
if (isset($_GET['activate']) && isset($_GET['id'])) {
    $id = $_GET['id'];
    try {
        $stmt = $db->prepare("UPDATE flashcards SET is_active = 1, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$id]);
        $message = "Flashcard activated successfully!";
        $message_type = "success";
    } catch(PDOException $e) {
        $message = "Error: " . $e->getMessage();
        $message_type = "danger";
    }
}

// Get categories for dropdown
$stmt = $db->prepare("SELECT id, name, name_lao, color_code FROM categories WHERE is_active = 1 ORDER BY display_order");
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get filter parameters
$category_filter = $_GET['category'] ?? '';
$difficulty_filter = $_GET['difficulty'] ?? '';
$search = $_GET['search'] ?? '';

// Build query with filters
$where_conditions = ["f.is_active = 1"];
$params = [];

if (!empty($category_filter)) {
    $where_conditions[] = "f.category_id = ?";
    $params[] = $category_filter;
}

if (!empty($difficulty_filter)) {
    $where_conditions[] = "f.difficulty_level = ?";
    $params[] = $difficulty_filter;
}

if (!empty($search)) {
    $where_conditions[] = "(f.english_word LIKE ? OR f.lao_word LIKE ? OR f.definition LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

$where_clause = implode(" AND ", $where_conditions);

// Get flashcards with category names
$stmt = $db->prepare("
    SELECT f.*, c.name as category_name, c.name_lao as category_name_lao, c.color_code as category_color
    FROM flashcards f 
    JOIN categories c ON f.category_id = c.id 
    WHERE $where_clause
    ORDER BY f.created_at DESC
");
$stmt->execute($params);
$flashcards = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get flashcard for editing if edit parameter is present
$edit_flashcard = null;
if (isset($_GET['edit']) && isset($_GET['id'])) {
    $stmt = $db->prepare("SELECT * FROM flashcards WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $edit_flashcard = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Flashcards</li>
            </ol>
        </nav>
        <h1><i class="fas fa-clone"></i> Flashcard Management</h1>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#flashcardModal">
        <i class="fas fa-plus"></i> Add Flashcard
    </button>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= $message_type ?> alert-dismissible fade show">
        <?= $message ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Category</label>
                <select class="form-select" name="category">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= $category['id'] ?>" <?= $category_filter == $category['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($category['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Difficulty</label>
                <select class="form-select" name="difficulty">
                    <option value="">All Levels</option>
                    <option value="easy" <?= $difficulty_filter == 'easy' ? 'selected' : '' ?>>Easy</option>
                    <option value="medium" <?= $difficulty_filter == 'medium' ? 'selected' : '' ?>>Medium</option>
                    <option value="hard" <?= $difficulty_filter == 'hard' ? 'selected' : '' ?>>Hard</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Search</label>
                <input type="text" class="form-control" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search words or definitions...">
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button type="submit" class="btn btn-outline-primary me-2">Filter</button>
                <a href="flashcards.php" class="btn btn-outline-secondary">Clear</a>
            </div>
        </form>
    </div>
</div>

<!-- Flashcards Grid View -->
<div class="row mb-4">
    <?php foreach (array_slice($flashcards, 0, 8) as $flashcard): ?>
    <div class="col-md-6 col-lg-3 mb-3">
        <div class="card h-100 flashcard-preview">
            <div class="card-header text-center" style="background: linear-gradient(135deg, <?= $flashcard['category_color'] ?>22, <?= $flashcard['category_color'] ?>44);">
                <?php if ($flashcard['word_image_url']): ?>
                    <img src="<?= htmlspecialchars($flashcard['word_image_url']) ?>" alt="Word Image" class="img-fluid mb-2" style="max-height: 80px; object-fit: cover;">
                <?php endif; ?>
                <h6 class="mb-0"><?= htmlspecialchars($flashcard['english_word']) ?></h6>
                <small class="text-muted">/<?= htmlspecialchars($flashcard['english_pronunciation'] ?: $flashcard['english_word']) ?>/</small>
            </div>
            <div class="card-body text-center">
                <h5 class="text-primary"><?= htmlspecialchars($flashcard['lao_word']) ?></h5>
                <small class="text-muted">/<?= htmlspecialchars($flashcard['lao_pronunciation'] ?: $flashcard['lao_word']) ?>/</small>
                
                <?php if ($flashcard['definition']): ?>
                    <p class="card-text mt-2 small"><?= htmlspecialchars(substr($flashcard['definition'], 0, 60)) ?>...</p>
                <?php endif; ?>
                
                <div class="d-flex justify-content-between align-items-center mt-3">
                    <span class="badge" style="background-color: <?= $flashcard['category_color'] ?>">
                        <?= htmlspecialchars($flashcard['category_name']) ?>
                    </span>
                    <span class="badge <?= $flashcard['difficulty_level'] == 'easy' ? 'bg-success' : ($flashcard['difficulty_level'] == 'medium' ? 'bg-warning' : 'bg-danger') ?>">
                        <?= ucfirst($flashcard['difficulty_level']) ?>
                    </span>
                </div>
                
                <div class="mt-2">
                    <?php if ($flashcard['has_audio']): ?>
                        <small class="text-info"><i class="fas fa-volume-up"></i> Audio</small>
                    <?php endif; ?>
                    <?php if ($flashcard['has_image']): ?>
                        <small class="text-success"><i class="fas fa-image"></i> Image</small>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card-footer text-center">
                <div class="btn-group btn-group-sm">
                    <button class="btn btn-outline-info" onclick="previewFlashcard(<?= $flashcard['id'] ?>)">
                        <i class="fas fa-eye"></i>
                    </button>
                    <button class="btn btn-outline-warning" onclick="editFlashcard(<?= htmlspecialchars(json_encode($flashcard)) ?>)" data-bs-toggle="modal" data-bs-target="#flashcardModal">
                        <i class="fas fa-edit"></i>
                    </button>
                    <a href="?delete=1&id=<?= $flashcard['id'] ?>" class="btn btn-outline-danger" onclick="return confirm('Deactivate this flashcard?')">
                        <i class="fas fa-trash"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Flashcards Table -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-table"></i> All Flashcards (<?= count($flashcards) ?> items)
        </h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Words</th>
                        <th>Category</th>
                        <th>Definition</th>
                        <th>Difficulty</th>
                        <th>Media</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($flashcards as $flashcard): ?>
                    <tr>
                        <td><?= $flashcard['id'] ?></td>
                        <td>
                            <div class="d-flex align-items-center">
                                <?php if ($flashcard['word_image_url']): ?>
                                    <img src="<?= htmlspecialchars($flashcard['word_image_url']) ?>" alt="Word" class="me-2" style="width: 30px; height: 30px; object-fit: cover; border-radius: 4px;">
                                <?php endif; ?>
                                <div>
                                    <strong><?= htmlspecialchars($flashcard['english_word']) ?></strong>
                                    <br><span class="text-primary"><?= htmlspecialchars($flashcard['lao_word']) ?></span>
                                    <?php if ($flashcard['english_pronunciation'] || $flashcard['lao_pronunciation']): ?>
                                        <br><small class="text-muted">
                                            <?= htmlspecialchars($flashcard['english_pronunciation']) ?>
                                            <?= $flashcard['lao_pronunciation'] ? ' / ' . htmlspecialchars($flashcard['lao_pronunciation']) : '' ?>
                                        </small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge" style="background-color: <?= $flashcard['category_color'] ?>">
                                <?= htmlspecialchars($flashcard['category_name']) ?>
                            </span>
                            <br><small class="text-muted"><?= htmlspecialchars($flashcard['category_name_lao']) ?></small>
                        </td>
                        <td>
                            <?php if ($flashcard['definition']): ?>
                                <?= htmlspecialchars(substr($flashcard['definition'], 0, 50)) ?>...
                            <?php else: ?>
                                <small class="text-muted">No definition</small>
                            <?php endif; ?>
                            
                            <?php if ($flashcard['example_sentence_en'] || $flashcard['example_sentence_lao']): ?>
                                <br><small class="text-info"><i class="fas fa-quote-left"></i> Has examples</small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge <?= $flashcard['difficulty_level'] == 'easy' ? 'bg-success' : ($flashcard['difficulty_level'] == 'medium' ? 'bg-warning' : 'bg-danger') ?>">
                                <?= ucfirst($flashcard['difficulty_level']) ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($flashcard['has_image']): ?>
                                <span class="badge bg-info me-1"><i class="fas fa-image"></i></span>
                            <?php endif; ?>
                            <?php if ($flashcard['has_audio']): ?>
                                <span class="badge bg-success"><i class="fas fa-volume-up"></i></span>
                            <?php endif; ?>
                            <?php if (!$flashcard['has_image'] && !$flashcard['has_audio']): ?>
                                <small class="text-muted">Text only</small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-info" onclick="previewFlashcard(<?= $flashcard['id'] ?>)">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="btn btn-sm btn-warning" onclick="editFlashcard(<?= htmlspecialchars(json_encode($flashcard)) ?>)" data-bs-toggle="modal" data-bs-target="#flashcardModal">
                                <i class="fas fa-edit"></i>
                            </button>
                            <a href="?delete=1&id=<?= $flashcard['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Deactivate this flashcard?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Flashcard Modal -->
<div class="modal fade" id="flashcardModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <form method="POST" id="flashcardForm">
                <input type="hidden" name="flashcard_id" id="flashcard_id">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Add New Flashcard</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Category *</label>
                                <select class="form-select" name="category_id" id="category_id" required>
                                    <option value="">Choose Category...</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?= $category['id'] ?>" data-color="<?= $category['color_code'] ?>">
                                            <?= htmlspecialchars($category['name']) ?> (<?= htmlspecialchars($category['name_lao']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">English Word *</label>
                                <input type="text" class="form-control" name="english_word" id="english_word" placeholder="Cat" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Lao Word *</label>
                                <input type="text" class="form-control" name="lao_word" id="lao_word" placeholder="ແມວ" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">English Pronunciation</label>
                                <input type="text" class="form-control" name="english_pronunciation" id="english_pronunciation" placeholder="[kæt]">
                                <small class="text-muted">IPA or phonetic spelling</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Lao Pronunciation</label>
                                <input type="text" class="form-control" name="lao_pronunciation" id="lao_pronunciation" placeholder="ແມ້ວ">
                                <small class="text-muted">Phonetic pronunciation</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Definition</label>
                        <textarea class="form-control" name="definition" id="definition" rows="2" placeholder="A small domesticated carnivorous mammal..."></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Example Sentence (English)</label>
                                <textarea class="form-control" name="example_sentence_en" id="example_sentence_en" rows="2" placeholder="The cat is sleeping on the sofa."></textarea>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Example Sentence (Lao)</label>
                                <textarea class="form-control" name="example_sentence_lao" id="example_sentence_lao" rows="2" placeholder="ແມວກຳລັງນອນຢູ່ເທິງໂຊຟາ."></textarea>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Word Image URL</label>
                                <input type="url" class="form-control" name="word_image_url" id="word_image_url" placeholder="https://example.com/cat.jpg">
                                <small class="text-muted">Image representing the word</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Category Icon URL</label>
                                <input type="url" class="form-control" name="category_icon_url" id="category_icon_url" placeholder="https://example.com/animals-icon.png">
                                <small class="text-muted">Category-specific icon</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Difficulty Level</label>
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
                                <label class="form-label">English Audio URL</label>
                                <input type="url" class="form-control" name="audio_en_url" id="audio_en_url" placeholder="https://example.com/cat-en.mp3">
                                <small class="text-muted">Audio pronunciation in English</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Lao Audio URL</label>
                                <input type="url" class="form-control" name="audio_lao_url" id="audio_lao_url" placeholder="https://example.com/cat-lao.mp3">
                                <small class="text-muted">Audio pronunciation in Lao</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_flashcard" id="submitBtn" class="btn btn-primary">Add Flashcard</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Preview Modal -->
<div class="modal fade" id="previewModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Flashcard Preview</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="previewContent">
                <!-- Preview content will be loaded here -->
            </div>
        </div>
    </div>
</div>

<style>
.flashcard-preview {
    transition: transform 0.2s;
}
.flashcard-preview:hover {
    transform: translateY(-5px);
}
</style>

<script>
function editFlashcard(flashcard) {
    // Populate form fields
    document.getElementById('flashcard_id').value = flashcard.id;
    document.getElementById('category_id').value = flashcard.category_id;
    document.getElementById('english_word').value = flashcard.english_word;
    document.getElementById('lao_word').value = flashcard.lao_word;
    document.getElementById('english_pronunciation').value = flashcard.english_pronunciation || '';
    document.getElementById('lao_pronunciation').value = flashcard.lao_pronunciation || '';
    document.getElementById('definition').value = flashcard.definition || '';
    document.getElementById('example_sentence_en').value = flashcard.example_sentence_en || '';
    document.getElementById('example_sentence_lao').value = flashcard.example_sentence_lao || '';
    document.getElementById('word_image_url').value = flashcard.word_image_url || '';
    document.getElementById('category_icon_url').value = flashcard.category_icon_url || '';
    document.getElementById('audio_en_url').value = flashcard.audio_en_url || '';
    document.getElementById('audio_lao_url').value = flashcard.audio_lao_url || '';
    document.getElementById('difficulty_level').value = flashcard.difficulty_level;
    
    // Update modal title and button
    document.getElementById('modalTitle').textContent = 'Edit Flashcard';
    document.getElementById('submitBtn').textContent = 'Update Flashcard';
    document.getElementById('submitBtn').name = 'edit_flashcard';
}

function previewFlashcard(flashcardId) {
    // Find the flashcard data
    const flashcards = <?= json_encode($flashcards) ?>;
    const flashcard = flashcards.find(f => f.id == flashcardId);
    
    if (flashcard) {
        const previewContent = `
            <div class="row">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header text-center" style="background-color: ${flashcard.category_color}22;">
                            ${flashcard.word_image_url ? `<img src="${flashcard.word_image_url}" alt="Word Image" class="img-fluid mb-2" style="max-height: 120px;">` : ''}
                            <h4>${flashcard.english_word}</h4>
                            <small class="text-muted">/${flashcard.english_pronunciation || flashcard.english_word}/</small>
                            ${flashcard.audio_en_url ? `<br><audio controls class="mt-2"><source src="${flashcard.audio_en_url}" type="audio/mpeg"></audio>` : ''}
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header text-center" style="background-color: ${flashcard.category_color}22;">
                            <h4 class="text-primary">${flashcard.lao_word}</h4>
                            <small class="text-muted">/${flashcard.lao_pronunciation || flashcard.lao_word}/</small>
                            ${flashcard.audio_lao_url ? `<br><audio controls class="mt-2"><source src="${flashcard.audio_lao_url}" type="audio/mpeg"></audio>` : ''}
                        </div>
                    </div>
                </div>
            </div>
            
            ${flashcard.definition ? `
                <div class="mt-3">
                    <h6>Definition:</h6>
                    <p>${flashcard.definition}</p>
                </div>
            ` : ''}
            
            ${flashcard.example_sentence_en || flashcard.example_sentence_lao ? `
                <div class="mt-3">
                    <h6>Example Sentences:</h6>
                    ${flashcard.example_sentence_en ? `<p><strong>English:</strong> ${flashcard.example_sentence_en}</p>` : ''}
                    ${flashcard.example_sentence_lao ? `<p><strong>Lao:</strong> ${flashcard.example_sentence_lao}</p>` : ''}
                </div>
            ` : ''}
            
            <div class="mt-3">
                <div class="row">
                    <div class="col-6">
                        <strong>Category:</strong> 
                        <span class="badge" style="background-color: ${flashcard.category_color}">${flashcard.category_name}</span>
                    </div>
                    <div class="col-6">
                        <strong>Difficulty:</strong> 
                        <span class="badge ${flashcard.difficulty_level === 'easy' ? 'bg-success' : flashcard.difficulty_level === 'medium' ? 'bg-warning' : 'bg-danger'}">${flashcard.difficulty_level.charAt(0).toUpperCase() + flashcard.difficulty_level.slice(1)}</span>
                    </div>
                </div>
            </div>
        `;
        
        document.getElementById('previewContent').innerHTML = previewContent;
        const previewModal = new bootstrap.Modal(document.getElementById('previewModal'));
        previewModal.show();
    }
}

// Reset form when modal is closed
document.getElementById('flashcardModal').addEventListener('hidden.bs.modal', function () {
    document.getElementById('flashcardForm').reset();
    document.getElementById('flashcard_id').value = '';
    document.getElementById('modalTitle').textContent = 'Add New Flashcard';
    document.getElementById('submitBtn').textContent = 'Add Flashcard';
    document.getElementById('submitBtn').name = 'add_flashcard';
    document.getElementById('difficulty_level').value = 'easy';
});

// Auto-populate edit form if URL has edit parameters
<?php if ($edit_flashcard): ?>
document.addEventListener('DOMContentLoaded', function() {
    editFlashcard(<?= json_encode($edit_flashcard) ?>);
    var modal = new bootstrap.Modal(document.getElementById('flashcardModal'));
    modal.show();
});
<?php endif; ?>
</script>

<?php require_once 'includes/footer.php'; ?>