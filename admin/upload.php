<?php
// admin/pages/upload.php - File Upload Manager
require_once '../config/database.php';
require_once 'includes/header.php';

$message = '';
$message_type = '';

// Create upload directories if they don't exist
$upload_dirs = ['../uploads/images/', '../uploads/audio/', '../uploads/categories/'];
foreach ($upload_dirs as $dir) {
    if (!file_exists($dir)) {
        mkdir($dir, 0777, true);
    }
}

// Handle file upload
if ($_POST && isset($_FILES['upload_file'])) {
    $file = $_FILES['upload_file'];
    $upload_type = $_POST['upload_type'];
    
    if ($file['error'] === UPLOAD_ERR_OK) {
        $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed_images = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $allowed_audio = ['mp3', 'wav', 'ogg'];
        
        $upload_path = '';
        $max_size = 5 * 1024 * 1024; // 5MB
        
        // Validate file type and set upload path
        if ($upload_type === 'image' && in_array($file_extension, $allowed_images)) {
            $upload_path = '../uploads/images/';
        } elseif ($upload_type === 'audio' && in_array($file_extension, $allowed_audio)) {
            $upload_path = '../uploads/audio/';
            $max_size = 10 * 1024 * 1024; // 10MB for audio
        } elseif ($upload_type === 'category' && in_array($file_extension, $allowed_images)) {
            $upload_path = '../uploads/categories/';
        } else {
            $message = "Invalid file type for selected upload category.";
            $message_type = "danger";
        }
        
        // Check file size
        if ($file['size'] > $max_size) {
            $message = "File size too large. Maximum size: " . ($max_size / 1024 / 1024) . "MB";
            $message_type = "danger";
        }
        
        if (empty($message) && !empty($upload_path)) {
            // Generate unique filename
            $new_filename = uniqid() . '_' . time() . '.' . $file_extension;
            $target_file = $upload_path . $new_filename;
            
            if (move_uploaded_file($file['tmp_name'], $target_file)) {
                $message = "File uploaded successfully: " . $new_filename;
                $message_type = "success";
                
                // Save file info to database
                try {
                    $database = new Database();
                    $db = $database->getConnection();
                    $stmt = $db->prepare("INSERT INTO uploaded_files (filename, original_name, file_path, file_type, file_size, upload_type, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
                    $stmt->execute([$new_filename, $file['name'], $target_file, $file_extension, $file['size'], $upload_type]);
                } catch(PDOException $e) {
                    // File uploaded but not logged to database
                }
            } else {
                $message = "Failed to upload file.";
                $message_type = "danger";
            }
        }
    } else {
        $message = "Upload error: " . $file['error'];
        $message_type = "danger";
    }
}

// Get uploaded files
$uploaded_files = [];
try {
    $database = new Database();
    $db = $database->getConnection();
    $stmt = $db->prepare("SELECT * FROM uploaded_files ORDER BY created_at DESC LIMIT 50");
    $stmt->execute();
    $uploaded_files = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Table might not exist
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">File Upload</li>
            </ol>
        </nav>
        <h1><i class="fas fa-upload"></i> File Upload Manager</h1>
    </div>
    <div class="text-muted">
        Supported: Images (JPG, PNG, GIF, WebP), Audio (MP3, WAV, OGG)
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= $message_type ?> alert-dismissible fade show">
        <?= $message ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Upload Form -->
<div class="row mb-4">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-cloud-upload-alt"></i> Upload New File</h5>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Upload Type</label>
                                <select class="form-select" name="upload_type" required>
                                    <option value="">Choose upload type...</option>
                                    <option value="image">Word Images</option>
                                    <option value="audio">Audio Files</option>
                                    <option value="category">Category Icons</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Select File</label>
                                <input type="file" class="form-control" name="upload_file" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="upload-area border-2 border-dashed rounded p-4 text-center mb-3" style="border-color: #ccc;">
                        <i class="fas fa-cloud-upload-alt fa-3x text-muted mb-3"></i>
                        <p class="text-muted">Drag and drop files here or click to browse</p>
                        <small class="text-muted">
                            Max size: 5MB for images, 10MB for audio files
                        </small>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-upload"></i> Upload File
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Upload Guidelines -->
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h6><i class="fas fa-info-circle"></i> Upload Guidelines</h6>
            </div>
            <div class="card-body">
                <h6>Image Files:</h6>
                <ul class="small">
                    <li>Formats: JPG, PNG, GIF, WebP</li>
                    <li>Max size: 5MB</li>
                    <li>Recommended: 400x400px</li>
                </ul>
                
                <h6>Audio Files:</h6>
                <ul class="small">
                    <li>Formats: MP3, WAV, OGG</li>
                    <li>Max size: 10MB</li>
                    <li>Recommended: MP3, 64-128kbps</li>
                </ul>
                
                <h6>Category Icons:</h6>
                <ul class="small">
                    <li>Square format preferred</li>
                    <li>Clear, simple icons</li>
                    <li>Consistent style</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- Recent Uploads -->
<?php if (!empty($uploaded_files)): ?>
<div class="card">
    <div class="card-header">
        <h5><i class="fas fa-history"></i> Recent Uploads</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Preview</th>
                        <th>Filename</th>
                        <th>Original Name</th>
                        <th>Type</th>
                        <th>Size</th>
                        <th>Uploaded</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($uploaded_files as $file): ?>
                    <tr>
                        <td>
                            <?php if (in_array($file['file_type'], ['jpg', 'jpeg', 'png', 'gif', 'webp'])): ?>
                                <img src="<?= $file['file_path'] ?>" class="img-thumbnail" style="width: 50px; height: 50px; object-fit: cover;">
                            <?php else: ?>
                                <i class="fas fa-file-audio fa-2x text-info"></i>
                            <?php endif; ?>
                        </td>
                        <td><code><?= $file['filename'] ?></code></td>
                        <td><?= htmlspecialchars($file['original_name']) ?></td>
                        <td>
                            <span class="badge bg-secondary"><?= strtoupper($file['file_type']) ?></span>
                            <br><small class="text-muted"><?= $file['upload_type'] ?></small>
                        </td>
                        <td><?= number_format($file['file_size'] / 1024, 2) ?> KB</td>
                        <td><?= date('Y-m-d H:i', strtotime($file['created_at'])) ?></td>
                        <td>
                            <button class="btn btn-sm btn-outline-primary" onclick="copyPath('<?= $file['file_path'] ?>')">
                                <i class="fas fa-copy"></i>
                            </button>
                            <a href="<?= $file['file_path'] ?>" target="_blank" class="btn btn-sm btn-outline-info">
                                <i class="fas fa-external-link-alt"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
function copyPath(path) {
    navigator.clipboard.writeText(path).then(function() {
        alert('File path copied to clipboard: ' + path);
    });
}

// Drag and drop functionality
document.querySelector('.upload-area').addEventListener('click', function() {
    document.querySelector('input[type="file"]').click();
});

document.querySelector('.upload-area').addEventListener('dragover', function(e) {
    e.preventDefault();
    this.style.borderColor = '#007bff';
    this.style.backgroundColor = '#f8f9fa';
});

document.querySelector('.upload-area').addEventListener('dragleave', function(e) {
    e.preventDefault();
    this.style.borderColor = '#ccc';
    this.style.backgroundColor = 'transparent';
});

document.querySelector('.upload-area').addEventListener('drop', function(e) {
    e.preventDefault();
    this.style.borderColor = '#ccc';
    this.style.backgroundColor = 'transparent';
    
    const files = e.dataTransfer.files;
    if (files.length > 0) {
        document.querySelector('input[type="file"]').files = files;
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>