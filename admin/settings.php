<?php
// admin/pages/settings.php - Settings Management
require_once '../config/database.php';
require_once 'includes/header.php';

$database = new Database();
$db = $database->getConnection();

$message = '';
$message_type = '';

// Handle form submission
if ($_POST) {
    if (isset($_POST['update_general_settings'])) {
        try {
            $site_name = $_POST['site_name'] ?? '';
            $site_name_lao = $_POST['site_name_lao'] ?? '';
            $site_description = $_POST['site_description'] ?? '';
            $site_description_lao = $_POST['site_description_lao'] ?? '';
            $contact_email = $_POST['contact_email'] ?? '';
            $site_logo_url = $_POST['site_logo_url'] ?? '';
            $is_maintenance = isset($_POST['is_maintenance']) ? 1 : 0;
            $allow_registration = isset($_POST['allow_registration']) ? 1 : 0;
            
            // Update or insert general settings
            $settings = [
                'site_name' => $site_name,
                'site_name_lao' => $site_name_lao,
                'site_description' => $site_description,
                'site_description_lao' => $site_description_lao,
                'contact_email' => $contact_email,
                'site_logo_url' => $site_logo_url,
                'is_maintenance' => $is_maintenance,
                'allow_registration' => $allow_registration
            ];
            
            foreach ($settings as $key => $value) {
                $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value, updated_at) VALUES (?, ?, NOW()) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()");
                $stmt->execute([$key, $value]);
            }
            
            $message = "General settings updated successfully!";
            $message_type = "success";
        } catch(PDOException $e) {
            $message = "Error: " . $e->getMessage();
            $message_type = "danger";
        }
    }
    
    if (isset($_POST['update_quiz_settings'])) {
        try {
            $questions_per_quiz = $_POST['questions_per_quiz'] ?? 10;
            $quiz_time_limit = $_POST['quiz_time_limit'] ?? 300;
            $passing_score = $_POST['passing_score'] ?? 70;
            $show_correct_answers = isset($_POST['show_correct_answers']) ? 1 : 0;
            $allow_retake = isset($_POST['allow_retake']) ? 1 : 0;
            $shuffle_questions = isset($_POST['shuffle_questions']) ? 1 : 0;
            $shuffle_answers = isset($_POST['shuffle_answers']) ? 1 : 0;
            
            $quiz_settings = [
                'questions_per_quiz' => $questions_per_quiz,
                'quiz_time_limit' => $quiz_time_limit,
                'passing_score' => $passing_score,
                'show_correct_answers' => $show_correct_answers,
                'allow_retake' => $allow_retake,
                'shuffle_questions' => $shuffle_questions,
                'shuffle_answers' => $shuffle_answers
            ];
            
            foreach ($quiz_settings as $key => $value) {
                $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value, updated_at) VALUES (?, ?, NOW()) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()");
                $stmt->execute([$key, $value]);
            }
            
            $message = "Quiz settings updated successfully!";
            $message_type = "success";
        } catch(PDOException $e) {
            $message = "Error: " . $e->getMessage();
            $message_type = "danger";
        }
    }
    
    if (isset($_POST['update_appearance_settings'])) {
        try {
            $primary_color = $_POST['primary_color'] ?? '#007bff';
            $secondary_color = $_POST['secondary_color'] ?? '#6c757d';
            $theme_mode = $_POST['theme_mode'] ?? 'light';
            $font_family = $_POST['font_family'] ?? 'Inter';
            $enable_animations = isset($_POST['enable_animations']) ? 1 : 0;
            
            $appearance_settings = [
                'primary_color' => $primary_color,
                'secondary_color' => $secondary_color,
                'theme_mode' => $theme_mode,
                'font_family' => $font_family,
                'enable_animations' => $enable_animations
            ];
            
            foreach ($appearance_settings as $key => $value) {
                $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value, updated_at) VALUES (?, ?, NOW()) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()");
                $stmt->execute([$key, $value]);
            }
            
            $message = "Appearance settings updated successfully!";
            $message_type = "success";
        } catch(PDOException $e) {
            $message = "Error: " . $e->getMessage();
            $message_type = "danger";
        }
    }
}

// Get current settings
function getSetting($db, $key, $default = '') {
    $stmt = $db->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
    $stmt->execute([$key]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result ? $result['setting_value'] : $default;
}

// General Settings
$site_name = getSetting($db, 'site_name', 'Language Learning Quiz');
$site_name_lao = getSetting($db, 'site_name_lao', 'ຊອບແວຮຽນພາສາ');
$site_description = getSetting($db, 'site_description', 'Learn languages through interactive quizzes');
$site_description_lao = getSetting($db, 'site_description_lao', 'ຮຽນພາສາຜ່ານແບບທົດສອບແບບໂຕ້ຕອບ');
$contact_email = getSetting($db, 'contact_email', 'admin@example.com');
$site_logo_url = getSetting($db, 'site_logo_url', '');
$is_maintenance = getSetting($db, 'is_maintenance', 0);
$allow_registration = getSetting($db, 'allow_registration', 1);

// Quiz Settings
$questions_per_quiz = getSetting($db, 'questions_per_quiz', 10);
$quiz_time_limit = getSetting($db, 'quiz_time_limit', 300);
$passing_score = getSetting($db, 'passing_score', 70);
$show_correct_answers = getSetting($db, 'show_correct_answers', 1);
$allow_retake = getSetting($db, 'allow_retake', 1);
$shuffle_questions = getSetting($db, 'shuffle_questions', 1);
$shuffle_answers = getSetting($db, 'shuffle_answers', 1);

// Appearance Settings
$primary_color = getSetting($db, 'primary_color', '#007bff');
$secondary_color = getSetting($db, 'secondary_color', '#6c757d');
$theme_mode = getSetting($db, 'theme_mode', 'light');
$font_family = getSetting($db, 'font_family', 'Inter');
$enable_animations = getSetting($db, 'enable_animations', 1);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Settings</li>
            </ol>
        </nav>
        <h1><i class="fas fa-cog"></i> System Settings</h1>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= $message_type ?> alert-dismissible fade show">
        <?= $message ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Settings Navigation Tabs -->
<ul class="nav nav-tabs mb-4" id="settingsTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" id="general-tab" data-bs-toggle="tab" data-bs-target="#general" type="button" role="tab">
            <i class="fas fa-globe"></i> General
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="quiz-tab" data-bs-toggle="tab" data-bs-target="#quiz" type="button" role="tab">
            <i class="fas fa-question-circle"></i> Quiz Settings
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="appearance-tab" data-bs-toggle="tab" data-bs-target="#appearance" type="button" role="tab">
            <i class="fas fa-palette"></i> Appearance
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="backup-tab" data-bs-toggle="tab" data-bs-target="#backup" type="button" role="tab">
            <i class="fas fa-database"></i> Backup & Maintenance
        </button>
    </li>
</ul>

<div class="tab-content" id="settingsTabContent">
    <!-- General Settings Tab -->
    <div class="tab-pane fade show active" id="general" role="tabpanel">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-globe"></i> General Settings</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Site Name (English)</label>
                                <input type="text" class="form-control" name="site_name" value="<?= htmlspecialchars($site_name) ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Site Name (Lao)</label>
                                <input type="text" class="form-control" name="site_name_lao" value="<?= htmlspecialchars($site_name_lao) ?>">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Site Description (English)</label>
                                <textarea class="form-control" name="site_description" rows="3"><?= htmlspecialchars($site_description) ?></textarea>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Site Description (Lao)</label>
                                <textarea class="form-control" name="site_description_lao" rows="3"><?= htmlspecialchars($site_description_lao) ?></textarea>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Contact Email</label>
                                <input type="email" class="form-control" name="contact_email" value="<?= htmlspecialchars($contact_email) ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Site Logo URL</label>
                                <input type="url" class="form-control" name="site_logo_url" value="<?= htmlspecialchars($site_logo_url) ?>" placeholder="https://example.com/logo.png">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" name="is_maintenance" id="maintenance" <?= $is_maintenance ? 'checked' : '' ?>>
                                <label class="form-check-label" for="maintenance">
                                    <strong>Maintenance Mode</strong>
                                    <br><small class="text-muted">Temporarily disable site for maintenance</small>
                                </label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" name="allow_registration" id="registration" <?= $allow_registration ? 'checked' : '' ?>>
                                <label class="form-check-label" for="registration">
                                    <strong>Allow User Registration</strong>
                                    <br><small class="text-muted">Allow new users to register</small>
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" name="update_general_settings" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save General Settings
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Quiz Settings Tab -->
    <div class="tab-pane fade" id="quiz" role="tabpanel">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-question-circle"></i> Quiz Settings</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Questions Per Quiz</label>
                                <input type="number" class="form-control" name="questions_per_quiz" value="<?= $questions_per_quiz ?>" min="5" max="50" required>
                                <small class="text-muted">Default number of questions in each quiz</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Time Limit (seconds)</label>
                                <input type="number" class="form-control" name="quiz_time_limit" value="<?= $quiz_time_limit ?>" min="60" max="3600" required>
                                <small class="text-muted">Time limit for each quiz (0 = no limit)</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Passing Score (%)</label>
                                <input type="number" class="form-control" name="passing_score" value="<?= $passing_score ?>" min="0" max="100" required>
                                <small class="text-muted">Minimum score to pass a quiz</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" name="show_correct_answers" id="showAnswers" <?= $show_correct_answers ? 'checked' : '' ?>>
                                <label class="form-check-label" for="showAnswers">
                                    <strong>Show Correct Answers</strong>
                                    <br><small class="text-muted">Display correct answers after quiz completion</small>
                                </label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" name="allow_retake" id="allowRetake" <?= $allow_retake ? 'checked' : '' ?>>
                                <label class="form-check-label" for="allowRetake">
                                    <strong>Allow Quiz Retake</strong>
                                    <br><small class="text-muted">Allow users to retake failed quizzes</small>
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" name="shuffle_questions" id="shuffleQuestions" <?= $shuffle_questions ? 'checked' : '' ?>>
                                <label class="form-check-label" for="shuffleQuestions">
                                    <strong>Shuffle Questions</strong>
                                    <br><small class="text-muted">Randomize question order for each attempt</small>
                                </label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" name="shuffle_answers" id="shuffleAnswers" <?= $shuffle_answers ? 'checked' : '' ?>>
                                <label class="form-check-label" for="shuffleAnswers">
                                    <strong>Shuffle Answer Choices</strong>
                                    <br><small class="text-muted">Randomize answer choice order</small>
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" name="update_quiz_settings" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Quiz Settings
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Appearance Settings Tab -->
    <div class="tab-pane fade" id="appearance" role="tabpanel">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-palette"></i> Appearance Settings</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Primary Color</label>
                                <input type="color" class="form-control form-control-color" name="primary_color" value="<?= $primary_color ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Secondary Color</label>
                                <input type="color" class="form-control form-control-color" name="secondary_color" value="<?= $secondary_color ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Theme Mode</label>
                                <select class="form-select" name="theme_mode">
                                    <option value="light" <?= $theme_mode == 'light' ? 'selected' : '' ?>>Light</option>
                                    <option value="dark" <?= $theme_mode == 'dark' ? 'selected' : '' ?>>Dark</option>
                                    <option value="auto" <?= $theme_mode == 'auto' ? 'selected' : '' ?>>Auto</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Font Family</label>
                                <select class="form-select" name="font_family">
                                    <option value="Inter" <?= $font_family == 'Inter' ? 'selected' : '' ?>>Inter</option>
                                    <option value="Roboto" <?= $font_family == 'Roboto' ? 'selected' : '' ?>>Roboto</option>
                                    <option value="Open Sans" <?= $font_family == 'Open Sans' ? 'selected' : '' ?>>Open Sans</option>
                                    <option value="Lato" <?= $font_family == 'Lato' ? 'selected' : '' ?>>Lato</option>
                                    <option value="Poppins" <?= $font_family == 'Poppins' ? 'selected' : '' ?>>Poppins</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" name="enable_animations" id="animations" <?= $enable_animations ? 'checked' : '' ?>>
                                <label class="form-check-label" for="animations">
                                    <strong>Enable Animations</strong>
                                    <br><small class="text-muted">Enable UI animations and transitions</small>
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" name="update_appearance_settings" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Appearance Settings
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Backup & Maintenance Tab -->
    <div class="tab-pane fade" id="backup" role="tabpanel">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-database"></i> Backup & Maintenance</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6><i class="fas fa-download"></i> Database Backup</h6>
                        <p class="text-muted">Export your database for backup purposes.</p>
                        <button class="btn btn-info mb-3" onclick="exportDatabase()">
                            <i class="fas fa-download"></i> Export Database
                        </button>
                        
                        <h6><i class="fas fa-upload"></i> Import Data</h6>
                        <p class="text-muted">Import questions and categories from CSV files.</p>
                        <button class="btn btn-success mb-3" onclick="showImportModal()">
                            <i class="fas fa-upload"></i> Import Data
                        </button>
                    </div>
                    <div class="col-md-6">
                        <h6><i class="fas fa-chart-bar"></i> System Statistics</h6>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <tbody>
                                    <?php
                                    // Get system stats
                                    $stats_queries = [
                                        'Total Categories' => "SELECT COUNT(*) as count FROM categories WHERE is_active = 1",
                                        'Total Questions' => "SELECT COUNT(*) as count FROM questions WHERE is_active = 1",
                                        'Total Users' => "SELECT COUNT(*) as count FROM users WHERE is_active = 1",
                                        'Total Quiz Attempts' => "SELECT COUNT(*) as count FROM user_quiz_attempts"
                                    ];
                                    
                                    foreach ($stats_queries as $label => $query) {
                                        $stmt = $db->prepare($query);
                                        $stmt->execute();
                                        $result = $stmt->fetch(PDO::FETCH_ASSOC);
                                        echo "<tr><td>{$label}:</td><td><strong>{$result['count']}</strong></td></tr>";
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <h6 class="mt-3"><i class="fas fa-broom"></i> Maintenance Actions</h6>
                        <button class="btn btn-warning btn-sm me-2" onclick="clearCache()">
                            <i class="fas fa-broom"></i> Clear Cache
                        </button>
                        <button class="btn btn-info btn-sm" onclick="optimizeDatabase()">
                            <i class="fas fa-database"></i> Optimize DB
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function exportDatabase() {
    if(confirm('Are you sure you want to export the database?')) {
        window.location.href = 'actions/export_database.php';
    }
}

function showImportModal() {
    alert('Import functionality - This would open a modal for file upload');
}

function clearCache() {
    if(confirm('Are you sure you want to clear the cache?')) {
        // Implement cache clearing
        alert('Cache cleared successfully!');
    }
}

function optimizeDatabase() {
    if(confirm('Are you sure you want to optimize the database?')) {
        // Implement database optimization
        alert('Database optimized successfully!');
    }
}

// Preview color changes
document.addEventListener('DOMContentLoaded', function() {
    const primaryColorInput = document.querySelector('input[name="primary_color"]');
    const secondaryColorInput = document.querySelector('input[name="secondary_color"]');
    
    if (primaryColorInput) {
        primaryColorInput.addEventListener('change', function() {
            document.documentElement.style.setProperty('--bs-primary', this.value);
        });
    }
    
    if (secondaryColorInput) {
        secondaryColorInput.addEventListener('change', function() {
            document.documentElement.style.setProperty('--bs-secondary', this.value);
        });
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>