<?php
// admin/pages/api_test.php - API Testing Interface
require_once '../config/database.php';
require_once 'includes/header.php';

$database = new Database();
$db = $database->getConnection();

// API endpoint configurations
$api_endpoints = [
    'categories' => [
        'name' => 'Get Categories',
        'method' => 'GET',
        'url' => '../routes/categories.php',
        'description' => 'Fetch all active categories'
    ],
    'flashcards' => [
        'name' => 'Get Flashcards',
        'method' => 'GET', 
        'url' => '../routes/flashcards.php?category_id=1&limit=5',
        'description' => 'Fetch flashcards for a category'
    ],
    'questions' => [
        'name' => 'Get Questions',
        'method' => 'GET',
        'url' => '../routes/questions.php?category_id=1&limit=5',
        'description' => 'Fetch quiz questions for a category'
    ]
];

$test_result = '';
$test_endpoint = '';

if (isset($_POST['test_api'])) {
    $test_endpoint = $_POST['endpoint'];
    $endpoint_config = $api_endpoints[$test_endpoint] ?? null;
    
    if ($endpoint_config) {
        $url = $endpoint_config['url'];
        
        // Simple curl request to test API
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        $test_result = [
            'endpoint' => $test_endpoint,
            'url' => $url,
            'http_code' => $http_code,
            'response' => $response,
            'formatted_response' => json_decode($response, true)
        ];
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">API Testing</li>
            </ol>
        </nav>
        <h1><i class="fas fa-cogs"></i> API Testing Interface</h1>
    </div>
    <div class="text-muted">
        Test your API endpoints
    </div>
</div>

<!-- API Test Form -->
<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-play"></i> Test API Endpoints</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Select API Endpoint</label>
                        <select class="form-select" name="endpoint" required>
                            <option value="">Choose endpoint...</option>
                            <?php foreach ($api_endpoints as $key => $endpoint): ?>
                                <option value="<?= $key ?>" <?= $test_endpoint === $key ? 'selected' : '' ?>>
                                    <?= $endpoint['name'] ?> (<?= $endpoint['method'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <button type="submit" name="test_api" class="btn btn-primary">
                        <i class="fas fa-play"></i> Test API
                    </button>
                </form>
                
                <hr>
                
                <h6>Available Endpoints:</h6>
                <div class="list-group">
                    <?php foreach ($api_endpoints as $key => $endpoint): ?>
                        <div class="list-group-item">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1"><?= $endpoint['name'] ?></h6>
                                <small class="text-muted"><?= $endpoint['method'] ?></small>
                            </div>
                            <p class="mb-1"><?= $endpoint['description'] ?></p>
                            <small class="text-muted"><?= $endpoint['url'] ?></small>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Test Results -->
    <div class="col-md-6">
        <?php if ($test_result): ?>
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-terminal"></i> Test Results</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <strong>Endpoint:</strong> <?= htmlspecialchars($test_result['endpoint']) ?><br>
                        <strong>URL:</strong> <code><?= htmlspecialchars($test_result['url']) ?></code><br>
                        <strong>HTTP Code:</strong> 
                        <span class="badge <?= $test_result['http_code'] == 200 ? 'bg-success' : 'bg-danger' ?>">
                            <?= $test_result['http_code'] ?>
                        </span>
                    </div>
                    
                    <?php if ($test_result['formatted_response']): ?>
                        <h6>Formatted Response:</h6>
                        <pre class="bg-light p-3 rounded" style="max-height: 400px; overflow-y: auto;"><code><?= htmlspecialchars(json_encode($test_result['formatted_response'], JSON_PRETTY_PRINT)) ?></code></pre>
                    <?php else: ?>
                        <h6>Raw Response:</h6>
                        <pre class="bg-light p-3 rounded" style="max-height: 400px; overflow-y: auto;"><code><?= htmlspecialchars($test_result['response']) ?></code></pre>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="card-body text-center text-muted">
                    <i class="fas fa-info-circle fa-3x mb-3"></i>
                    <p>Select an API endpoint and click "Test API" to see results here.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- System Status -->
<div class="row mt-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-heartbeat"></i> System Status</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3">
                        <div class="text-center">
                            <i class="fas fa-database fa-2x <?= $db ? 'text-success' : 'text-danger' ?> mb-2"></i>
                            <h6>Database</h6>
                            <span class="badge <?= $db ? 'bg-success' : 'bg-danger' ?>">
                                <?= $db ? 'Connected' : 'Disconnected' ?>
                            </span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-center">
                            <i class="fas fa-folder fa-2x <?= is_dir('../uploads/') ? 'text-success' : 'text-danger' ?> mb-2"></i>
                            <h6>Upload Directory</h6>
                            <span class="badge <?= is_dir('../uploads/') ? 'bg-success' : 'bg-danger' ?>">
                                <?= is_dir('../uploads/') ? 'Available' : 'Missing' ?>
                            </span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-center">
                            <i class="fas fa-php fa-2x text-success mb-2"></i>
                            <h6>PHP Version</h6>
                            <span class="badge bg-info"><?= PHP_VERSION ?></span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-center">
                            <i class="fas fa-server fa-2x text-success mb-2"></i>
                            <h6>Server</h6>
                            <span class="badge bg-secondary"><?= $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown' ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>