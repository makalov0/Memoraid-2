<?php
// admin/pages/users.php - User Management
require_once '../config/database.php';
require_once 'includes/header.php';

$database = new Database();
$db = $database->getConnection();

$message = '';
$message_type = '';

// Handle user actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $user_id = $_GET['id'];
    $action = $_GET['action'];
    
    try {
        if ($action === 'activate') {
            $stmt = $db->prepare("UPDATE users SET is_active = 1 WHERE id = ?");
            $stmt->execute([$user_id]);
            $message = "User activated successfully!";
            $message_type = "success";
        } elseif ($action === 'deactivate') {
            $stmt = $db->prepare("UPDATE users SET is_active = 0 WHERE id = ?");
            $stmt->execute([$user_id]);
            $message = "User deactivated successfully!";
            $message_type = "warning";
        } elseif ($action === 'delete') {
            $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $message = "User deleted successfully!";
            $message_type = "success";
        }
    } catch(PDOException $e) {
        $message = "Error: " . $e->getMessage();
        $message_type = "danger";
    }
}

// Get users with their statistics
$stmt = $db->prepare("
    SELECT u.*, 
           COUNT(DISTINCT us.id) as total_games,
           AVG(us.score_percentage) as avg_score,
           MAX(us.played_at) as last_played
    FROM users u 
    LEFT JOIN user_scores us ON u.id = us.user_id 
    GROUP BY u.id 
    ORDER BY u.created_at DESC
");
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get user statistics
$stmt = $db->prepare("SELECT COUNT(*) as total_users FROM users");
$stmt->execute();
$total_users = $stmt->fetch(PDO::FETCH_ASSOC)['total_users'];

$stmt = $db->prepare("SELECT COUNT(*) as active_users FROM users WHERE is_active = 1");
$stmt->execute();
$active_users = $stmt->fetch(PDO::FETCH_ASSOC)['active_users'];

$stmt = $db->prepare("SELECT COUNT(*) as new_users FROM users WHERE DATE(created_at) = CURDATE()");
$stmt->execute();
$new_users_today = $stmt->fetch(PDO::FETCH_ASSOC)['new_users'];
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Users</li>
            </ol>
        </nav>
        <h1><i class="fas fa-users"></i> User Management</h1>
    </div>
    <div class="text-muted">
        Total: <?= $total_users ?> | Active: <?= $active_users ?> | New Today: <?= $new_users_today ?>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= $message_type ?> alert-dismissible fade show">
        <?= $message ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- User Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white">
            <div class="card-body text-center">
                <i class="fas fa-users fa-2x mb-2"></i>
                <h4><?= $total_users ?></h4>
                <p>Total Users</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body text-center">
                <i class="fas fa-user-check fa-2x mb-2"></i>
                <h4><?= $active_users ?></h4>
                <p>Active Users</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body text-center">
                <i class="fas fa-user-plus fa-2x mb-2"></i>
                <h4><?= $new_users_today ?></h4>
                <p>New Today</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-warning text-white">
            <div class="card-body text-center">
                <i class="fas fa-user-times fa-2x mb-2"></i>
                <h4><?= $total_users - $active_users ?></h4>
                <p>Inactive Users</p>
            </div>
        </div>
    </div>
</div>

<!-- Users Table -->
<div class="card">
    <div class="card-header">
        <h5><i class="fas fa-table"></i> User List</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Games Played</th>
                        <th>Average Score</th>
                        <th>Last Played</th>
                        <th>Status</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= $user['id'] ?></td>
                        <td>
                            <strong><?= htmlspecialchars($user['username']) ?></strong>
                        </td>
                        <td><?= htmlspecialchars($user['email']) ?></td>
                        <td>
                            <span class="badge bg-info"><?= $user['total_games'] ?? 0 ?></span>
                        </td>
                        <td>
                            <?php if ($user['avg_score']): ?>
                                <span class="badge bg-<?= $user['avg_score'] >= 80 ? 'success' : ($user['avg_score'] >= 60 ? 'warning' : 'danger') ?>">
                                    <?= number_format($user['avg_score'], 1) ?>%
                                </span>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?= $user['last_played'] ? date('Y-m-d', strtotime($user['last_played'])) : 'Never' ?>
                        </td>
                        <td>
                            <span class="badge <?= $user['is_active'] ? 'bg-success' : 'bg-secondary' ?>">
                                <?= $user['is_active'] ? 'Active' : 'Inactive' ?>
                            </span>
                        </td>
                        <td><?= date('Y-m-d', strtotime($user['created_at'])) ?></td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <?php if ($user['is_active']): ?>
                                    <a href="?action=deactivate&id=<?= $user['id'] ?>" class="btn btn-warning" 
                                       onclick="return confirm('Deactivate this user?')">
                                        <i class="fas fa-user-times"></i>
                                    </a>
                                <?php else: ?>
                                    <a href="?action=activate&id=<?= $user['id'] ?>" class="btn btn-success" 
                                       onclick="return confirm('Activate this user?')">
                                        <i class="fas fa-user-check"></i>
                                    </a>
                                <?php endif; ?>
                                
                                <button class="btn btn-info" onclick="viewUserDetails(<?= $user['id'] ?>)">
                                    <i class="fas fa-eye"></i>
                                </button>
                                
                                <a href="?action=delete&id=<?= $user['id'] ?>" class="btn btn-danger" 
                                   onclick="return confirm('Are you sure you want to delete this user? This action cannot be undone.')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function viewUserDetails(userId) {
    // You can implement user details modal here
    alert('View user details - User ID: ' + userId);
}
</script>

<?php require_once 'includes/footer.php'; ?>