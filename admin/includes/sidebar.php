<?php
// admin/includes/sidebar.php - Navigation Sidebar
$current_page = basename($_SERVER['PHP_SELF'], '.php');
?>

<div class="sidebar bg-dark" style="min-height: 100vh; width: 250px; position: fixed; left: 0; top: 0; overflow-y: auto; z-index: 1000;">
    <div class="p-3">
        <div class="text-center mb-4">
            <h4 class="text-white">Quiz Admin</h4>
            <small class="text-muted">Management Panel</small>
        </div>
        
        <nav class="nav flex-column">
            <!-- Dashboard -->
            <a href="../index.php" class="nav-link text-light <?= $current_page == 'index' ? 'active bg-primary' : '' ?> rounded mb-1">
                <i class="fas fa-tachometer-alt me-2"></i>
                Dashboard
            </a>
            
            <!-- Content Management -->
            <div class="nav-item mb-2">
                <h6 class="text-muted small text-uppercase mt-3 mb-2">Content</h6>
                
                <a href="categories.php" class="nav-link text-light <?= $current_page == 'categories' ? 'active bg-primary' : '' ?> rounded mb-1">
                    <i class="fas fa-layer-group me-2"></i>
                    Categories
                </a>
                
                <a href="flashcards.php" class="nav-link text-light <?= $current_page == 'flashcards' ? 'active bg-primary' : '' ?> rounded mb-1">
                    <i class="fas fa-cards-blank me-2"></i>
                    Flashcards
                </a>
                
                <a href="questions.php" class="nav-link text-light <?= $current_page == 'questions' ? 'active bg-primary' : '' ?> rounded mb-1">
                    <i class="fas fa-question-circle me-2"></i>
                    Questions
                </a>
            </div>
            
            <!-- User Management -->
            <div class="nav-item mb-2">
                <h6 class="text-muted small text-uppercase mt-3 mb-2">Users</h6>
                
                <a href="users.php" class="nav-link text-light <?= $current_page == 'users' ? 'active bg-primary' : '' ?> rounded mb-1">
                    <i class="fas fa-users me-2"></i>
                    User Management
                </a>
            </div>
            
            <!-- File Management -->
            <div class="nav-item mb-2">
                <h6 class="text-muted small text-uppercase mt-3 mb-2">Files</h6>
                
                <a href="upload.php" class="nav-link text-light <?= $current_page == 'upload' ? 'active bg-primary' : '' ?> rounded mb-1">
                    <i class="fas fa-upload me-2"></i>
                    File Upload
                </a>
            </div>
            
            <!-- System Tools -->
            <div class="nav-item mb-2">
                <h6 class="text-muted small text-uppercase mt-3 mb-2">System</h6>
                
                <a href="api_test.php" class="nav-link text-light <?= $current_page == 'api_test' ? 'active bg-primary' : '' ?> rounded mb-1">
                    <i class="fas fa-cogs me-2"></i>
                    API Testing
                </a>
                
                <a href="settings.php" class="nav-link text-light <?= $current_page == 'settings' ? 'active bg-primary' : '' ?> rounded mb-1">
                    <i class="fas fa-cog me-2"></i>
                    Settings
                </a>
            </div>
            
            <!-- Quick Stats -->
            <div class="nav-item mt-4">
                <div class="card bg-secondary">
                    <div class="card-body p-2">
                        <h6 class="card-title text-white small">Quick Stats</h6>
                        <?php
                        try {
                            require_once '../config/database.php';
                            $database = new Database();
                            $db = $database->getConnection();
                            
                            $stmt = $db->prepare("SELECT COUNT(*) as count FROM categories WHERE is_active = 1");
                            $stmt->execute();
                            $categories_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
                            
                            $stmt = $db->prepare("SELECT COUNT(*) as count FROM questions WHERE is_active = 1");
                            $stmt->execute();
                            $questions_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
                            
                            $stmt = $db->prepare("SELECT COUNT(*) as count FROM users WHERE is_active = 1");
                            $stmt->execute();
                            $users_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
                        } catch(Exception $e) {
                            $categories_count = 0;
                            $questions_count = 0;
                            $users_count = 0;
                        }
                        ?>
                        <div class="small text-light">
                            <div class="d-flex justify-content-between">
                                <span>Categories:</span>
                                <span class="badge bg-primary"><?= $categories_count ?></span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>Questions:</span>
                                <span class="badge bg-info"><?= $questions_count ?></span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>Users:</span>
                                <span class="badge bg-success"><?= $users_count ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </nav>
        
        <!-- Logout -->
        <div class="mt-auto pt-4">
            <a href="../logout.php" class="nav-link text-danger rounded" onclick="return confirm('Are you sure you want to logout?')">
                <i class="fas fa-sign-out-alt me-2"></i>
                Logout
            </a>
        </div>
    </div>
</div>

<!-- Main content area with sidebar offset -->
<div style="margin-left: 250px; padding: 20px;">
    <!-- Content goes here -->