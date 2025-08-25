<?php
// admin/pages/reports.php - Analytics & Reports
require_once '../config/database.php';
require_once 'includes/header.php';

$database = new Database();
$db = $database->getConnection();

// Get date range from filters
$date_from = $_GET['date_from'] ?? date('Y-m-d', strtotime('-30 days'));
$date_to = $_GET['date_to'] ?? date('Y-m-d');
$category_filter = $_GET['category'] ?? '';

// Overview Statistics
$stmt = $db->prepare("
    SELECT 
        (SELECT COUNT(*) FROM users WHERE is_active = 1) as total_users,
        (SELECT COUNT(*) FROM categories WHERE is_active = 1) as total_categories,
        (SELECT COUNT(*) FROM flashcards WHERE is_active = 1) as total_flashcards,
        (SELECT COUNT(*) FROM questions WHERE is_active = 1) as total_questions,
        (SELECT COUNT(*) FROM user_scores WHERE played_at >= ?) as recent_games,
        (SELECT COUNT(DISTINCT user_id) FROM user_scores WHERE played_at >= ?) as active_users,
        (SELECT ROUND(AVG(score_percentage), 2) FROM user_scores WHERE played_at >= ?) as avg_score
");
$stmt->execute([$date_from, $date_from, $date_from]);
$overview = $stmt->fetch(PDO::FETCH_ASSOC);

// Category Performance
$category_where = $category_filter ? "AND c.id = ?" : "";
$category_params = $category_filter ? [$date_from, $date_to, $category_filter] : [$date_from, $date_to];

$stmt = $db->prepare("
    SELECT 
        c.id,
        c.name,
        c.name_lao,
        c.color_code,
        c.total_flashcards,
        c.total_questions,
        COUNT(us.id) as games_played,
        COUNT(DISTINCT us.user_id) as unique_players,
        ROUND(AVG(us.score_percentage), 2) as avg_score,
        ROUND(AVG(us.time_taken), 2) as avg_time,
        SUM(us.correct_answers) as total_correct,
        SUM(us.total_questions) as total_attempts
    FROM categories c
    LEFT JOIN user_scores us ON c.id = us.category_id 
        AND us.played_at BETWEEN ? AND ?
    WHERE c.is_active = 1 $category_where
    GROUP BY c.id
    ORDER BY games_played DESC, c.display_order
");
$stmt->execute($category_params);
$category_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Top Performing Users
$stmt = $db->prepare("
    SELECT 
        u.id,
        u.username,
        u.email,
        u.total_score,
        u.games_played as lifetime_games,
        COUNT(us.id) as recent_games,
        ROUND(AVG(us.score_percentage), 2) as avg_recent_score,
        MAX(us.score_percentage) as best_score,
        ROUND(AVG(us.time_taken), 2) as avg_time
    FROM users u
    LEFT JOIN user_scores us ON u.id = us.user_id 
        AND us.played_at BETWEEN ? AND ?
    WHERE u.is_active = 1
    GROUP BY u.id
    HAVING recent_games > 0
    ORDER BY avg_recent_score DESC, recent_games DESC
    LIMIT 10
");
$stmt->execute([$date_from, $date_to]);
$top_users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Recent Game Activity
$stmt = $db->prepare("
    SELECT 
        us.*,
        u.username,
        c.name as category_name,
        c.color_code
    FROM user_scores us
    JOIN users u ON us.user_id = u.id
    JOIN categories c ON us.category_id = c.id
    WHERE us.played_at BETWEEN ? AND ?
    ORDER BY us.played_at DESC
    LIMIT 20
");
$stmt->execute([$date_from, $date_to]);
$recent_games = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Difficulty Analysis
$stmt = $db->prepare("
    SELECT 
        'flashcards' as type,
        difficulty_level,
        COUNT(*) as count
    FROM flashcards 
    WHERE is_active = 1 
    GROUP BY difficulty_level
    
    UNION ALL
    
    SELECT 
        'questions' as type,
        difficulty_level,
        COUNT(*) as count
    FROM questions 
    WHERE is_active = 1 
    GROUP BY difficulty_level
    
    ORDER BY type, 
        CASE difficulty_level 
            WHEN 'easy' THEN 1 
            WHEN 'medium' THEN 2 
            WHEN 'hard' THEN 3 
        END
");
$stmt->execute();
$difficulty_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Weekly Activity (last 4 weeks)
$stmt = $db->prepare("
    SELECT 
        DATE(played_at) as date,
        COUNT(*) as games,
        COUNT(DISTINCT user_id) as users,
        ROUND(AVG(score_percentage), 2) as avg_score
    FROM user_scores 
    WHERE played_at >= DATE_SUB(CURDATE(), INTERVAL 4 WEEK)
    GROUP BY DATE(played_at)
    ORDER BY date DESC
");
$stmt->execute();
$daily_activity = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Flashcard Progress Analysis
$stmt = $db->prepare("
    SELECT 
        status,
        COUNT(*) as count,
        ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM user_flashcard_progress), 2) as percentage
    FROM user_flashcard_progress 
    GROUP BY status
    ORDER BY 
        CASE status 
            WHEN 'new' THEN 1 
            WHEN 'learning' THEN 2 
            WHEN 'known' THEN 3 
        END
");
$stmt->execute();
$progress_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Categories for filter
$stmt = $db->prepare("SELECT id, name, name_lao FROM categories WHERE is_active = 1 ORDER BY display_order");
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Reports</li>
            </ol>
        </nav>
        <h1><i class="fas fa-chart-bar"></i> Analytics & Reports</h1>
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-outline-primary" onclick="exportReport()">
            <i class="fas fa-download"></i> Export
        </button>
        <button class="btn btn-outline-secondary" onclick="window.print()">
            <i class="fas fa-print"></i> Print
        </button>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Date From</label>
                <input type="date" class="form-control" name="date_from" value="<?= $date_from ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Date To</label>
                <input type="date" class="form-control" name="date_to" value="<?= $date_to ?>">
            </div>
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
            <div class="col-md-3 d-flex align-items-end">
                <button type="submit" class="btn btn-primary me-2">Update Report</button>
                <a href="reports.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Overview Cards -->
<div class="row mb-4">
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h3><?= number_format($overview['total_users']) ?></h3>
                        <p class="mb-0">Total Users</p>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-users fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card bg-success text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h3><?= number_format($overview['active_users']) ?></h3>
                        <p class="mb-0">Active Users</p>
                        <small>Last <?= (strtotime($date_to) - strtotime($date_from)) / 86400 ?> days</small>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-user-check fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h3><?= number_format($overview['recent_games']) ?></h3>
                        <p class="mb-0">Games Played</p>
                        <small>Recent period</small>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-gamepad fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card bg-warning text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h3><?= $overview['avg_score'] ?>%</h3>
                        <p class="mb-0">Avg Score</p>
                        <small>Recent period</small>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-trophy fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Content Statistics -->
<div class="row mb-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="fas fa-database"></i> Content Overview</h5>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-6">
                        <div class="border-end">
                            <h2 class="text-primary"><?= number_format($overview['total_flashcards']) ?></h2>
                            <p class="mb-0">Flashcards</p>
                        </div>
                    </div>
                    <div class="col-6">
                        <h2 class="text-success"><?= number_format($overview['total_questions']) ?></h2>
                        <p class="mb-0">Quiz Questions</p>
                    </div>
                </div>
                <hr>
                <div class="text-center">
                    <h4 class="text-info"><?= number_format($overview['total_categories']) ?></h4>
                    <p class="mb-0">Active Categories</p>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="fas fa-chart-pie"></i> Learning Progress</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($progress_stats)): ?>
                    <?php foreach ($progress_stats as $stat): ?>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="text-capitalize"><?= $stat['status'] ?></span>
                            <div class="d-flex align-items-center">
                                <div class="progress me-2" style="width: 100px;">
                                    <div class="progress-bar 
                                        <?= $stat['status'] == 'known' ? 'bg-success' : ($stat['status'] == 'learning' ? 'bg-warning' : 'bg-secondary') ?>" 
                                        style="width: <?= $stat['percentage'] ?>%">
                                    </div>
                                </div>
                                <span class="fw-bold"><?= $stat['percentage'] ?>%</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-muted text-center">No progress data available</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Category Performance -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="card-title mb-0"><i class="fas fa-folder-open"></i> Category Performance</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Content</th>
                        <th>Games Played</th>
                        <th>Unique Players</th>
                        <th>Avg Score</th>
                        <th>Avg Time</th>
                        <th>Accuracy</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($category_stats as $stat): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="color-indicator me-2" style="width: 12px; height: 12px; background-color: <?= $stat['color_code'] ?>; border-radius: 50%;"></div>
                                <div>
                                    <strong><?= htmlspecialchars($stat['name']) ?></strong>
                                    <br><small class="text-muted"><?= htmlspecialchars($stat['name_lao']) ?></small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-info me-1"><?= $stat['total_flashcards'] ?> FC</span>
                            <span class="badge bg-success"><?= $stat['total_questions'] ?> Q</span>
                        </td>
                        <td>
                            <strong><?= number_format($stat['games_played']) ?></strong>
                        </td>
                        <td>
                            <?= number_format($stat['unique_players']) ?>
                        </td>
                        <td>
                            <?php if ($stat['avg_score']): ?>
                                <span class="badge <?= $stat['avg_score'] >= 80 ? 'bg-success' : ($stat['avg_score'] >= 60 ? 'bg-warning' : 'bg-danger') ?>">
                                    <?= $stat['avg_score'] ?>%
                                </span>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?= $stat['avg_time'] ? gmdate("i:s", $stat['avg_time']) : '-' ?>
                        </td>
                        <td>
                            <?php if ($stat['total_attempts'] > 0): ?>
                                <?php $accuracy = round(($stat['total_correct'] / $stat['total_attempts']) * 100, 2); ?>
                                <span class="badge <?= $accuracy >= 80 ? 'bg-success' : ($accuracy >= 60 ? 'bg-warning' : 'bg-danger') ?>">
                                    <?= $accuracy ?>%
                                </span>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Top Users and Recent Activity -->
<div class="row mb-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="fas fa-medal"></i> Top Performers</h5>
                <small class="text-muted">Based on recent activity</small>
            </div>
            <div class="card-body">
                <?php if (!empty($top_users)): ?>
                    <?php foreach ($top_users as $index => $user): ?>
                        <div class="d-flex justify-content-between align-items-center mb-3 p-2 <?= $index < 3 ? 'bg-light rounded' : '' ?>">
                            <div class="d-flex align-items-center">
                                <div class="rank-badge me-3">
                                    <?php if ($index == 0): ?>
                                        <i class="fas fa-trophy text-warning"></i>
                                    <?php elseif ($index == 1): ?>
                                        <i class="fas fa-medal text-secondary"></i>
                                    <?php elseif ($index == 2): ?>
                                        <i class="fas fa-medal text-warning"></i>
                                    <?php else: ?>
                                        <span class="badge bg-light text-dark"><?= $index + 1 ?></span>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <strong><?= htmlspecialchars($user['username']) ?></strong>
                                    <br><small class="text-muted"><?= $user['recent_games'] ?> games played</small>
                                </div>
                            </div>
                            <div class="text-end">
                                <div class="fw-bold text-success"><?= $user['avg_recent_score'] ?>%</div>
                                <small class="text-muted">Best: <?= $user['best_score'] ?>%</small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-muted text-center">No user activity in selected period</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="fas fa-clock"></i> Recent Activity</h5>
            </div>
            <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                <?php if (!empty($recent_games)): ?>
                    <?php foreach ($recent_games as $game): ?>
                        <div class="d-flex justify-content-between align-items-center mb-2 p-2 border-bottom">
                            <div>
                                <strong><?= htmlspecialchars($game['username']) ?></strong>
                                <small class="text-muted d-block">
                                    <span class="badge" style="background-color: <?= $game['color_code'] ?>; font-size: 0.7em;">
                                        <?= htmlspecialchars($game['category_name']) ?>
                                    </span>
                                </small>
                            </div>
                            <div class="text-end">
                                <div class="fw-bold <?= $game['score_percentage'] >= 80 ? 'text-success' : ($game['score_percentage'] >= 60 ? 'text-warning' : 'text-danger') ?>">
                                    <?= $game['score_percentage'] ?>%
                                </div>
                                <small class="text-muted"><?= date('M j, H:i', strtotime($game['played_at'])) ?></small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-muted text-center">No recent activity</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Difficulty Distribution -->
<div class="row mb-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="fas fa-layer-group"></i> Content Difficulty</h5>
            </div>
            <div class="card-body">
                <?php 
                $flashcard_diff = array_filter($difficulty_data, function($item) { return $item['type'] == 'flashcards'; });
                $question_diff = array_filter($difficulty_data, function($item) { return $item['type'] == 'questions'; });
                ?>
                
                <h6>Flashcards</h6>
                <?php foreach ($flashcard_diff as $diff): ?>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-capitalize"><?= $diff['difficulty_level'] ?></span>
                        <span class="badge <?= $diff['difficulty_level'] == 'easy' ? 'bg-success' : ($diff['difficulty_level'] == 'medium' ? 'bg-warning' : 'bg-danger') ?>">
                            <?= $diff['count'] ?>
                        </span>
                    </div>
                <?php endforeach; ?>
                
                <hr>
                
                <h6>Quiz Questions</h6>
                <?php foreach ($question_diff as $diff): ?>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-capitalize"><?= $diff['difficulty_level'] ?></span>
                        <span class="badge <?= $diff['difficulty_level'] == 'easy' ? 'bg-success' : ($diff['difficulty_level'] == 'medium' ? 'bg-warning' : 'bg-danger') ?>">
                            <?= $diff['count'] ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="fas fa-calendar-alt"></i> Daily Activity</h5>
                <small class="text-muted">Last 30 days</small>
            </div>
            <div class="card-body">
                <?php if (!empty($daily_activity)): ?>
                    <div style="max-height: 300px; overflow-y: auto;">
                        <?php foreach (array_slice($daily_activity, 0, 10) as $day): ?>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div>
                                    <strong><?= date('M j', strtotime($day['date'])) ?></strong>
                                    <small class="text-muted d-block"><?= date('l', strtotime($day['date'])) ?></small>
                                </div>
                                <div class="text-end">
                                    <div><strong><?= $day['games'] ?></strong> games</div>
                                    <small class="text-muted"><?= $day['users'] ?> users, <?= $day['avg_score'] ?>% avg</small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center">No activity data available</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function exportReport() {
    const reportData = {
        date_from: '<?= $date_from ?>',
        date_to: '<?= $date_to ?>',
        category: '<?= $category_filter ?>',
        timestamp: new Date().toISOString()
    };
    
    alert('Export functionality would be implemented here.\nReport data: ' + JSON.stringify(reportData, null, 2));
}

// Print styles
const printStyles = `
    <style>
        @media print {
            .btn, .breadcrumb, .card-header .dropdown { display: none !important; }
            .card { border: 1px solid #dee2e6 !important; box-shadow: none !important; }
            body { font-size: 12px; }
            h1 { font-size: 18px; }
            .card-title { font-size: 14px; }
        }
    </style>
`;
document.head.insertAdjacentHTML('beforeend', printStyles);
</script>

<?php require_once 'includes/footer.php'; ?>