<?php
// admin/index.php - Main Dashboard Overview
require_once '../config/database.php';
require_once 'includes/header.php';

$database = new Database();
$db = $database->getConnection();

// Get dashboard statistics
try {
    // Categories stats
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM categories WHERE is_active = 1");
    $stmt->execute();
    $total_categories = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Flashcards stats
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM flashcards WHERE is_active = 1");
    $stmt->execute();
    $total_flashcards = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Questions stats
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM questions WHERE is_active = 1");
    $stmt->execute();
    $total_questions = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Users stats
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM users");
    $stmt->execute();
    $total_users = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    $stmt = $db->prepare("SELECT COUNT(*) as active FROM users WHERE is_active = 1");
    $stmt->execute();
    $active_users = $stmt->fetch(PDO::FETCH_ASSOC)['active'];

    // Recent activity
    $stmt = $db->prepare("SELECT COUNT(*) as new_today FROM users WHERE DATE(created_at) = CURDATE()");
    $stmt->execute();
    $new_users_today = $stmt->fetch(PDO::FETCH_ASSOC)['new_today'];

    // File uploads stats
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM uploaded_files");
    $stmt->execute();
    $total_files = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

} catch(PDOException $e) {
    $total_categories = 0;
    $total_flashcards = 0;
    $total_questions = 0;
    $total_users = 0;
    $active_users = 0;
    $new_users_today = 0;
    $total_files = 0;
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1><i class="fas fa-tachometer-alt"></i> Admin Dashboard</h1>
    <div class="text-muted">
        Welcome back, Administrator
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white">
            <div class="card-body text-center">
                <i class="fas fa-layer-group fa-2x mb-2"></i>
                <h4><?= $total_categories ?></h4>
                <p>Categories</p>
                <a href="categories.php" class="btn btn-outline-light btn-sm">Manage</a>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body text-center">
                <i class="fas fa-cards-blank fa-2x mb-2"></i>
                <h4><?= $total_flashcards ?></h4>
                <p>Flashcards</p>
                <a href="flashcards.php" class="btn btn-outline-light btn-sm">Manage</a>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body text-center">
                <i class="fas fa-question-circle fa-2x mb-2"></i>
                <h4><?= $total_questions ?></h4>
                <p>Questions</p>
                <a href="questions.php" class="btn btn-outline-light btn-sm">Manage</a>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-warning text-white">
            <div class="card-body text-center">
                <i class="fas fa-users fa-2x mb-2"></i>
                <h4><?= $total_users ?></h4>
                <p>Total Users</p>
                <a href="users.php" class="btn btn-outline-light btn-sm">Manage</a>
            </div>
        </div>
    </div>
</div>

<!-- Secondary Stats -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card">
            <div class="card-body text-center">
                <i class="fas fa-user-check fa-2x text-success mb-2"></i>
                <h5><?= $active_users ?></h5>
                <small class="text-muted">Active Users</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body text-center">
                <i class="fas fa-user-plus fa-2x text-info mb-2"></i>
                <h5><?= $new_users_today ?></h5>
                <small class="text-muted">New Today</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body text-center">
                <i class="fas fa-file-upload fa-2x text-primary mb-2"></i>
                <h5><?= $total_files ?></h5>
                <small class="text-muted">Uploaded Files</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body text-center">
                <i class="fas fa-cogs fa-2x text-secondary mb-2"></i>
                <h5>API</h5>
                <small class="text-muted">
                    <a href="api_test.php" class="btn btn-outline-secondary btn-sm">Test</a>
                </small>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="row mb-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-plus"></i> Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="categories.php" class="btn btn-outline-primary">
                        <i class="fas fa-plus"></i> Add New Category
                    </a>
                    <a href="flashcards.php" class="btn btn-outline-success">
                        <i class="fas fa-plus"></i> Add New Flashcard
                    </a>
                    <a href="questions.php" class="btn btn-outline-info">
                        <i class="fas fa-plus"></i> Add New Question
                    </a>
                    <a href="upload.php" class="btn btn-outline-warning">
                        <i class="fas fa-upload"></i> Upload Files
                    </a>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-tools"></i> System Tools</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="api_test.php" class="btn btn-outline-secondary">
                        <i class="fas fa-cogs"></i> Test API Endpoints
                    </a>
                    <a href="settings.php" class="btn btn-outline-dark">
                        <i class="fas fa-cog"></i> System Settings
                    </a>
                    <a href="sql/create_tables.sql" target="_blank" class="btn btn-outline-info">
                        <i class="fas fa-database"></i> Database Schema
                    </a>
                    <button class="btn btn-outline-danger" onclick="clearCache()">
                        <i class="fas fa-trash"></i> Clear Cache
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Activity -->
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-clock"></i> Recent Activity</h5>
            </div>
            <div class="card-body">
                <?php
                try {
                    // Get recent activities from different tables
                    $activities = [];
                    
                    // Recent users
                    $stmt = $db->prepare("SELECT username, created_at, 'user' as type FROM users ORDER BY created_at DESC LIMIT 5");
                    $stmt->execute();
                    $recent_users = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    foreach($recent_users as $user) {
                        $activities[] = [
                            'type' => 'user',
                            'message' => "New user registered: " . $user['username'],
                            'time' => $user['created_at']
                        ];
                    }
                    
                    // Recent files
                    $stmt = $db->prepare("SELECT filename, created_at, 'file' as type FROM uploaded_files ORDER BY created_at DESC LIMIT 5");
                    $stmt->execute();
                    $recent_files = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    foreach($recent_files as $file) {
                        $activities[] = [
                            'type' => 'file',
                            'message' => "File uploaded: " . $file['filename'],
                            'time' => $file['created_at']
                        ];
                    }
                    
                    // Sort by time
                    usort($activities, function($a, $b) {
                        return strtotime($b['time']) - strtotime($a['time']);
                    });
                    
                    // Display activities
                    if (!empty($activities)):
                        foreach(array_slice($activities, 0, 10) as $activity):
                ?>
                    <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                        <div>
                            <i class="fas fa-<?= $activity['type'] == 'user' ? 'user' : 'file' ?> text-muted me-2"></i>
                            <?= htmlspecialchars($activity['message']) ?>
                        </div>
                        <small class="text-muted">
                            <?= date('M j, H:i', strtotime($activity['time'])) ?>
                        </small>
                    </div>
                <?php 
                        endforeach;
                    else:
                ?>
                    <p class="text-muted text-center">No recent activity</p>
                <?php endif;
                } catch(PDOException $e) { ?>
                    <p class="text-muted text-center">Unable to load recent activity</p>
                <?php } ?>
            </div>
        </div>
    </div>
</div>

<script>
function clearCache() {
    if(confirm('Are you sure you want to clear the cache?')) {
        // Implement cache clearing logic here
        alert('Cache cleared successfully!');
    }
}
</script>

<?php require_once 'includes/footer.php'; ?>