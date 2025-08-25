<?php
// admin/includes/functions.php - Common admin functions

/**
 * Display flash messages from session
 */
function displayFlashMessage() {
    if (!isset($_SESSION)) {
        session_start();
    }
    
    $output = '';
    
    // Success messages
    if (isset($_SESSION['success_message'])) {
        $output .= '<div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle"></i> ' . htmlspecialchars($_SESSION['success_message']) . '
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>';
        unset($_SESSION['success_message']);
    }
    
    // Error messages
    if (isset($_SESSION['error_message'])) {
        $output .= '<div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle"></i> ' . htmlspecialchars($_SESSION['error_message']) . '
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>';
        unset($_SESSION['error_message']);
    }
    
    // Warning messages
    if (isset($_SESSION['warning_message'])) {
        $output .= '<div class="alert alert-warning alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle"></i> ' . htmlspecialchars($_SESSION['warning_message']) . '
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>';
        unset($_SESSION['warning_message']);
    }
    
    // Info messages
    if (isset($_SESSION['info_message'])) {
        $output .= '<div class="alert alert-info alert-dismissible fade show" role="alert">
                        <i class="fas fa-info-circle"></i> ' . htmlspecialchars($_SESSION['info_message']) . '
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>';
        unset($_SESSION['info_message']);
    }
    
    return $output;
}

/**
 * Set flash message
 */
function setFlashMessage($message, $type = 'success') {
    if (!isset($_SESSION)) {
        session_start();
    }
    $_SESSION[$type . '_message'] = $message;
}

/**
 * Sanitize input data
 */
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

/**
 * Validate email
 */
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Generate random string
 */
function generateRandomString($length = 10) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }
    return $randomString;
}

/**
 * Format file size
 */
function formatFileSize($bytes) {
    if ($bytes >= 1073741824) {
        $bytes = number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        $bytes = number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        $bytes = number_format($bytes / 1024, 2) . ' KB';
    } elseif ($bytes > 1) {
        $bytes = $bytes . ' bytes';
    } elseif ($bytes == 1) {
        $bytes = $bytes . ' byte';
    } else {
        $bytes = '0 bytes';
    }
    return $bytes;
}

/**
 * Time ago function
 */
function timeAgo($datetime, $full = false) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    $diff->w = floor($diff->d / 7);
    $diff->d -= $diff->w * 7;
    $string = [];
    if ($diff->y) {
        $string[] = $diff->y . ' year' . ($diff->y > 1 ? 's' : '');
    }
    if ($diff->m) {
        $string[] = $diff->m . ' month' . ($diff->m > 1 ? 's' : '');
    }
    if ($diff->d) {
        $string[] = $diff->d . ' day' . ($diff->d > 1 ? 's' : '');
    }
    if ($diff->h) {
        $string[] = $diff->h . ' hour' . ($diff->h > 1 ? 's' : '');
    }
    if ($diff->i) {
        $string[] = $diff->i . ' minute' . ($diff->i > 1 ? 's' : '');
    }
    if ($diff->s) {
        $string[] = $diff->s . ' second' . ($diff->s > 1 ? 's' : '');
    }
    if (!$full) {
        $string = array_slice($string, 0, 1);
    }
    if (!$string) {
        return 'just now';
    }
    if ($diff->w) {
        $string[] = $diff->w . ' week' . ($diff->w > 1 ? 's' : '');
    } 

    $string = array(
        'y' => 'year',
        'm' => 'month',
        'ws' => 'week',
        'd' => 'day',
        'h' => 'hour',
        'i' => 'minute',
        's' => 'second',
    );
    foreach ($string as $k => &$v) {
        if ($diff->$k) {
            $v = $diff->$k . ' ' . $v . ($diff->$k > 1 ? 's' : '');
        } else {
            unset($string[$k]);
        }
    }

    if (!$full) $string = array_slice($string, 0, 1);
    return $string ? implode(', ', $string) . ' ago' : 'just now';
}

/**
 * Check if user is admin
 */
function isAdmin() {
    if (!isset($_SESSION)) {
        session_start();
    }
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

/**
 * Require admin authentication
 */
function requireAdmin() {
    if (!isAdmin()) {
        header("Location: login.php");
        exit();
    }
}

/**
 * Log admin actions
 */
function logAdminAction($action, $details = '', $user_id = null) {
    try {
        // You can implement logging to database or file here
        $log_entry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'action' => $action,
            'details' => $details,
            'user_id' => $user_id ?? $_SESSION['admin_id'] ?? null,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ];
        
        // For now, just log to a file
        $log_file = __DIR__ . '/../logs/admin_actions.log';
        $log_dir = dirname($log_file);
        
        if (!file_exists($log_dir)) {
            mkdir($log_dir, 0755, true);
        }
        
        file_put_contents($log_file, json_encode($log_entry) . "\n", FILE_APPEND | LOCK_EX);
    } catch (Exception $e) {
        // Fail silently for logging errors
        error_log("Failed to log admin action: " . $e->getMessage());
    }
}

/**
 * Validate file upload
 */
function validateFileUpload($file, $allowed_types = ['jpg', 'jpeg', 'png', 'gif'], $max_size = 5242880) {
    $errors = [];
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Upload error: ' . $file['error'];
        return $errors;
    }
    
    $file_info = pathinfo($file['name']);
    $extension = strtolower($file_info['extension'] ?? '');
    
    if (!in_array($extension, $allowed_types)) {
        $errors[] = 'Invalid file type. Allowed types: ' . implode(', ', $allowed_types);
    }
    
    if ($file['size'] > $max_size) {
        $errors[] = 'File too large. Maximum size: ' . formatFileSize($max_size);
    }
    
    // Additional security checks
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    $allowed_mime_types = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'mp3' => 'audio/mpeg',
        'wav' => 'audio/wav',
        'ogg' => 'audio/ogg'
    ];
    
    if (isset($allowed_mime_types[$extension]) && $mime_type !== $allowed_mime_types[$extension]) {
        $errors[] = 'File content does not match extension';
    }
    
    return $errors;
}

/**
 * Generate secure filename
 */
function generateSecureFilename($original_filename) {
    $file_info = pathinfo($original_filename);
    $extension = strtolower($file_info['extension'] ?? '');
    $base_name = preg_replace('/[^a-zA-Z0-9]/', '', $file_info['filename']);
    
    if (empty($base_name)) {
        $base_name = 'file';
    }
    
    $timestamp = time();
    $random = generateRandomString(8);
    
    return $base_name . '_' . $timestamp . '_' . $random . '.' . $extension;
}

/**
 * Create thumbnail image
 */
function createThumbnail($source_path, $destination_path, $max_width = 300, $max_height = 300) {
    if (!file_exists($source_path)) {
        return false;
    }
    
    $image_info = getimagesize($source_path);
    if ($image_info === false) {
        return false;
    }
    
    list($orig_width, $orig_height, $image_type) = $image_info;
    
    // Calculate new dimensions
    $ratio = min($max_width / $orig_width, $max_height / $orig_height);
    $new_width = round($orig_width * $ratio);
    $new_height = round($orig_height * $ratio);
    
    // Create image resource
    switch ($image_type) {
        case IMAGETYPE_JPEG:
            $source_image = imagecreatefromjpeg($source_path);
            break;
        case IMAGETYPE_PNG:
            $source_image = imagecreatefrompng($source_path);
            break;
        case IMAGETYPE_GIF:
            $source_image = imagecreatefromgif($source_path);
            break;
        default:
            return false;
    }
    
    if (!$source_image) {
        return false;
    }
    
    // Create thumbnail
    $thumbnail = imagecreatetruecolor($new_width, $new_height);
    
    // Preserve transparency for PNG and GIF
    if ($image_type == IMAGETYPE_PNG || $image_type == IMAGETYPE_GIF) {
        imagealphablending($thumbnail, false);
        imagesavealpha($thumbnail, true);
        $transparent = imagecolorallocatealpha($thumbnail, 255, 255, 255, 127);
        imagefill($thumbnail, 0, 0, $transparent);
    }
    
    imagecopyresampled($thumbnail, $source_image, 0, 0, 0, 0, $new_width, $new_height, $orig_width, $orig_height);
    
    // Save thumbnail
    $result = false;
    switch ($image_type) {
        case IMAGETYPE_JPEG:
            $result = imagejpeg($thumbnail, $destination_path, 85);
            break;
        case IMAGETYPE_PNG:
            $result = imagepng($thumbnail, $destination_path, 8);
            break;
        case IMAGETYPE_GIF:
            $result = imagegif($thumbnail, $destination_path);
            break;
    }
    
    imagedestroy($source_image);
    imagedestroy($thumbnail);
    
    return $result;
}

/**
 * Paginate results
 */
function paginate($total_records, $records_per_page = 20, $current_page = 1) {
    $total_pages = ceil($total_records / $records_per_page);
    $current_page = max(1, min($current_page, $total_pages));
    $offset = ($current_page - 1) * $records_per_page;
    
    return [
        'total_records' => $total_records,
        'total_pages' => $total_pages,
        'current_page' => $current_page,
        'records_per_page' => $records_per_page,
        'offset' => $offset,
        'has_previous' => $current_page > 1,
        'has_next' => $current_page < $total_pages,
        'previous_page' => $current_page - 1,
        'next_page' => $current_page + 1
    ];
}

/**
 * Generate pagination HTML
 */
function generatePaginationHTML($pagination, $base_url = '') {
    if ($pagination['total_pages'] <= 1) {
        return '';
    }
    
    $html = '<nav aria-label="Page navigation"><ul class="pagination justify-content-center">';
    
    // Previous button
    if ($pagination['has_previous']) {
        $html .= '<li class="page-item">
                    <a class="page-link" href="' . $base_url . '?page=' . $pagination['previous_page'] . '">
                        <i class="fas fa-chevron-left"></i> Previous
                    </a>
                  </li>';
    } else {
        $html .= '<li class="page-item disabled">
                    <span class="page-link"><i class="fas fa-chevron-left"></i> Previous</span>
                  </li>';
    }
    
    // Page numbers
    $start_page = max(1, $pagination['current_page'] - 2);
    $end_page = min($pagination['total_pages'], $pagination['current_page'] + 2);
    
    if ($start_page > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $base_url . '?page=1">1</a></li>';
        if ($start_page > 2) {
            $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
    }
    
    for ($i = $start_page; $i <= $end_page; $i++) {
        if ($i == $pagination['current_page']) {
            $html .= '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
        } else {
            $html .= '<li class="page-item"><a class="page-link" href="' . $base_url . '?page=' . $i . '">' . $i . '</a></li>';
        }
    }
    
    if ($end_page < $pagination['total_pages']) {
        if ($end_page < $pagination['total_pages'] - 1) {
            $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
        $html .= '<li class="page-item"><a class="page-link" href="' . $base_url . '?page=' . $pagination['total_pages'] . '">' . $pagination['total_pages'] . '</a></li>';
    }
    
    // Next button
    if ($pagination['has_next']) {
        $html .= '<li class="page-item">
                    <a class="page-link" href="' . $base_url . '?page=' . $pagination['next_page'] . '">
                        Next <i class="fas fa-chevron-right"></i>
                    </a>
                  </li>';
    } else {
        $html .= '<li class="page-item disabled">
                    <span class="page-link">Next <i class="fas fa-chevron-right"></i></span>
                  </li>';
    }
    
    $html .= '</ul></nav>';
    
    return $html;
}

/**
 * Generate CSRF token
 */
function generateCSRFToken() {
    if (!isset($_SESSION)) {
        session_start();
    }
    
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    
    return $_SESSION['csrf_token'];
}

/**
 * Validate CSRF token
 */
function validateCSRFToken($token) {
    if (!isset($_SESSION)) {
        session_start();
    }
    
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Get CSRF input field
 */
function getCSRFInput() {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(generateCSRFToken()) . '">';
}

/**
 * Debug function
 */
function debug($data, $die = false) {
    echo '<pre style="background: #f4f4f4; padding: 10px; border: 1px solid #ddd; margin: 10px 0;">';
    print_r($data);
    echo '</pre>';
    
    if ($die) {
        die();
    }
}

/**
 * Check if string is JSON
 */
function isJSON($string) {
    json_decode($string);
    return json_last_error() === JSON_ERROR_NONE;
}

/**
 * Get client IP address
 */
function getClientIP() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }
}

/**
 * Format number with commas
 */
function formatNumber($number) {
    return number_format($number);
}

/**
 * Truncate text
 */
function truncateText($text, $length = 100, $append = '...') {
    if (strlen($text) <= $length) {
        return $text;
    }
    
    return substr($text, 0, $length) . $append;
}

/**
 * Generate slug from text
 */
function generateSlug($text) {
    // Replace non letter or digits by -
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    
    // Transliterate
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    
    // Remove unwanted characters
    $text = preg_replace('~[^-\w]+~', '', $text);
    
    // Trim
    $text = trim($text, '-');
    
    // Remove duplicate -
    $text = preg_replace('~-+~', '-', $text);
    
    // Lowercase
    $text = strtolower($text);
    
    if (empty($text)) {
        return 'n-a';
    }
    
    return $text;
}

/**
 * Validate uploaded image
 */
function validateImage($file, $max_size = 5242880, $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp']) {
    $errors = [];
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Upload error occurred';
        return $errors;
    }
    
    // Check file size
    if ($file['size'] > $max_size) {
        $errors[] = 'File size too large. Maximum: ' . formatFileSize($max_size);
    }
    
    // Check file extension
    $file_info = pathinfo($file['name']);
    $extension = strtolower($file_info['extension'] ?? '');
    
    if (!in_array($extension, $allowed_types)) {
        $errors[] = 'Invalid file type. Allowed: ' . implode(', ', $allowed_types);
    }
    
    // Check if it's actually an image
    if (getimagesize($file['tmp_name']) === false) {
        $errors[] = 'File is not a valid image';
    }
    
    return $errors;
}

/**
 * Get file icon based on extension
 */
function getFileIcon($filename) {
    $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    
    $icons = [
        'pdf' => 'fas fa-file-pdf text-danger',
        'doc' => 'fas fa-file-word text-primary',
        'docx' => 'fas fa-file-word text-primary',
        'xls' => 'fas fa-file-excel text-success',
        'xlsx' => 'fas fa-file-excel text-success',
        'ppt' => 'fas fa-file-powerpoint text-warning',
        'pptx' => 'fas fa-file-powerpoint text-warning',
        'zip' => 'fas fa-file-archive text-secondary',
        'rar' => 'fas fa-file-archive text-secondary',
        'txt' => 'fas fa-file-alt text-muted',
        'jpg' => 'fas fa-file-image text-info',
        'jpeg' => 'fas fa-file-image text-info',
        'png' => 'fas fa-file-image text-info',
        'gif' => 'fas fa-file-image text-info',
        'mp3' => 'fas fa-file-audio text-purple',
        'wav' => 'fas fa-file-audio text-purple',
        'mp4' => 'fas fa-file-video text-dark',
        'avi' => 'fas fa-file-video text-dark'
    ];
    
    return $icons[$extension] ?? 'fas fa-file text-muted';
}

/**
 * Convert bytes to human readable format
 */
function bytesToHuman($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB'];
    
    for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
        $bytes /= 1024;
    }
    
    return round($bytes, $precision) . ' ' . $units[$i];
}

/**
 * Check if user has permission
 */
function hasPermission($permission) {
    if (!isset($_SESSION)) {
        session_start();
    }
    
    // For now, all logged-in admins have all permissions
    // You can expand this with role-based permissions
    return isAdmin();
}

/**
 * Generate breadcrumbs
 */
function generateBreadcrumbs($items) {
    global $breadcrumbs;
    $breadcrumbs = $items;
}

/**
 * Format date for display
 */
function formatDate($date, $format = 'Y-m-d H:i:s') {
    if (empty($date) || $date === '0000-00-00 00:00:00') {
        return 'Never';
    }
    
    try {
        $datetime = new DateTime($date);
        return $datetime->format($format);
    } catch (Exception $e) {
        return 'Invalid date';
    }
}

/**
 * Get status badge HTML
 */
function getStatusBadge($status, $active_text = 'Active', $inactive_text = 'Inactive') {
    if ($status) {
        return '<span class="badge bg-success">' . $active_text . '</span>';
    } else {
        return '<span class="badge bg-secondary">' . $inactive_text . '</span>';
    }
}

/**
 * Get difficulty badge HTML
 */
function getDifficultyBadge($difficulty) {
    $badges = [
        'easy' => '<span class="badge bg-success">Easy</span>',
        'medium' => '<span class="badge bg-warning">Medium</span>',
        'hard' => '<span class="badge bg-danger">Hard</span>'
    ];
    
    return $badges[strtolower($difficulty)] ?? '<span class="badge bg-secondary">Unknown</span>';
}

/**
 * Clean filename for safe storage
 */
function cleanFilename($filename) {
    // Remove any path info
    $filename = basename($filename);
    
    // Replace spaces with underscores
    $filename = str_replace(' ', '_', $filename);
    
    // Remove any non-alphanumeric characters except dots, dashes, and underscores
    $filename = preg_replace('/[^a-zA-Z0-9.\-_]/', '', $filename);
    
    // Limit length
    if (strlen($filename) > 100) {
        $pathinfo = pathinfo($filename);
        $extension = isset($pathinfo['extension']) ? '.' . $pathinfo['extension'] : '';
        $basename = substr($pathinfo['filename'], 0, 100 - strlen($extension));
        $filename = $basename . $extension;
    }
    
    return $filename;
}

/**
 * Check if file exists and is readable
 */
function fileExistsAndReadable($filepath) {
    return file_exists($filepath) && is_readable($filepath);
}

/**
 * Get mime type of file
 */
function getMimeType($filepath) {
    if (!fileExistsAndReadable($filepath)) {
        return false;
    }
    
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $filepath);
    finfo_close($finfo);
    
    return $mime_type;
}

/**
 * Validate and sanitize URL
 */
function validateUrl($url) {
    $url = filter_var($url, FILTER_SANITIZE_URL);
    return filter_var($url, FILTER_VALIDATE_URL);
}

/**
 * Generate random color
 */
function randomColor() {
    $colors = [
        '#FF6B6B', '#4ECDC4', '#45B7D1', '#96CEB4', '#FECA57',
        '#FF9FF3', '#54A0FF', '#5F27CD', '#00D2D3', '#FF9F43',
        '#FC427B', '#0ABDE3', '#1DD1A1', '#FD79A8', '#FDCB6E'
    ];
    
    return $colors[array_rand($colors)];
}

/**
 * Check if string contains only alphanumeric characters
 */
function isAlphanumeric($string) {
    return ctype_alnum($string);
}

/**
 * Convert array to CSV string
 */
function arrayToCSV($array, $delimiter = ',') {
    $output = fopen('php://temp', 'r+');
    foreach ($array as $row) {
        fputcsv($output, $row, $delimiter);
    }
    rewind($output);
    $csv = stream_get_contents($output);
    fclose($output);
    
    return $csv;
}

/**
 * Parse CSV string to array
 */
function csvToArray($csv, $delimiter = ',') {
    $lines = explode("\n", trim($csv));
    $array = [];
    
    foreach ($lines as $line) {
        $array[] = str_getcsv($line, $delimiter);
    }
    
    return $array;
}

/**
 * Check if request is AJAX
 */
function isAjaxRequest() {
    return isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * Return JSON response
 */
function jsonResponse($data, $status_code = 200) {
    http_response_code($status_code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/**
 * Validate phone number (basic)
 */
function validatePhone($phone) {
    $phone = preg_replace('/[^0-9+]/', '', $phone);
    return strlen($phone) >= 10 && strlen($phone) <= 15;
}

/**
 * Generate QR code URL (using external service)
 */
function generateQRCodeUrl($data, $size = '200x200') {
    return 'https://api.qrserver.com/v1/create-qr-code/?size=' . $size . '&data=' . urlencode($data);
}

/**
 * Get user agent info
 */
function getUserAgentInfo() {
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    
    $info = [
        'full' => $user_agent,
        'browser' => 'Unknown',
        'os' => 'Unknown'
    ];
    
    // Simple browser detection
    if (strpos($user_agent, 'Chrome') !== false) {
        $info['browser'] = 'Chrome';
    } elseif (strpos($user_agent, 'Firefox') !== false) {
        $info['browser'] = 'Firefox';
    } elseif (strpos($user_agent, 'Safari') !== false) {
        $info['browser'] = 'Safari';
    } elseif (strpos($user_agent, 'Edge') !== false) {
        $info['browser'] = 'Edge';
    }
    
    // Simple OS detection
    if (strpos($user_agent, 'Windows') !== false) {
        $info['os'] = 'Windows';
    } elseif (strpos($user_agent, 'Mac') !== false) {
        $info['os'] = 'macOS';
    } elseif (strpos($user_agent, 'Linux') !== false) {
        $info['os'] = 'Linux';
    } elseif (strpos($user_agent, 'Android') !== false) {
        $info['os'] = 'Android';
    } elseif (strpos($user_agent, 'iOS') !== false) {
        $info['os'] = 'iOS';
    }
    
    return $info;
}

/**
 * Backup database table
 */
function backupTable($table_name, $database) {
    try {
        $stmt = $database->prepare("SELECT * FROM {$table_name}");
        $stmt->execute();
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $backup_dir = __DIR__ . '/../backups/';
        if (!file_exists($backup_dir)) {
            mkdir($backup_dir, 0755, true);
        }
        
        $filename = $backup_dir . $table_name . '_backup_' . date('Y-m-d_H-i-s') . '.json';
        file_put_contents($filename, json_encode($data, JSON_PRETTY_PRINT));
        
        return $filename;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Calculate percentage
 */
function calculatePercentage($part, $total) {
    if ($total == 0) {
        return 0;
    }
    
    return round(($part / $total) * 100, 2);
}

/**
 * Get color based on percentage
 */
function getPercentageColor($percentage) {
    if ($percentage >= 80) {
        return 'success';
    } elseif ($percentage >= 60) {
        return 'warning';
    } else {
        return 'danger';
    }
}

/**
 * Check if directory is writable
 */
function isDirectoryWritable($directory) {
    return is_dir($directory) && is_writable($directory);
}

/**
 * Create directory if it doesn't exist
 */
function createDirectoryIfNotExists($directory, $permissions = 0755) {
    if (!file_exists($directory)) {
        return mkdir($directory, $permissions, true);
    }
    
    return true;
}

/**
 * Get disk usage of directory
 */
function getDirectorySize($directory) {
    $size = 0;
    
    if (is_dir($directory)) {
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, RecursiveDirectoryIterator::SKIP_DOTS)
        );
        
        foreach ($files as $file) {
            $size += $file->getSize();
        }
    }
    
    return $size;
}

/**
 * Get system info
 */
function getSystemInfo() {
    return [
        'php_version' => PHP_VERSION,
        'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
        'document_root' => $_SERVER['DOCUMENT_ROOT'] ?? 'Unknown',
        'memory_limit' => ini_get('memory_limit'),
        'max_execution_time' => ini_get('max_execution_time'),
        'upload_max_filesize' => ini_get('upload_max_filesize'),
        'post_max_size' => ini_get('post_max_size'),
        'timezone' => date_default_timezone_get(),
        'current_time' => date('Y-m-d H:i:s')
    ];
}

/**
 * Check if extension is loaded
 */
function checkRequiredExtensions() {
    $required = ['pdo', 'pdo_mysql', 'gd', 'json', 'mbstring'];
    $missing = [];
    
    foreach ($required as $ext) {
        if (!extension_loaded($ext)) {
            $missing[] = $ext;
        }
    }
    
    return $missing;
}

/**
 * Log error to file
 */
function logError($message, $file = null) {
    $log_dir = __DIR__ . '/../logs/';
    createDirectoryIfNotExists($log_dir);
    
    $log_file = $log_dir . ($file ?? 'error.log');
    $timestamp = date('Y-m-d H:i:s');
    $log_entry = "[{$timestamp}] {$message}" . PHP_EOL;
    
    file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);
}

/**
 * Escape HTML output
 */
function e($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * Convert newlines to <br> tags
 */
function nl2br_safe($string) {
    return nl2br(htmlspecialchars($string, ENT_QUOTES, 'UTF-8'));
}

/**
 * Get configuration value with default
 */
function config($key, $default = null) {
    // This would typically read from a config file or database
    // For now, return some basic defaults
    $config = [
        'app_name' => 'Quiz App',
        'app_version' => '1.0.0',
        'items_per_page' => 20,
        'max_upload_size' => 5242880, // 5MB
        'allowed_image_types' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
        'allowed_audio_types' => ['mp3', 'wav', 'ogg']
    ];
    
    return $config[$key] ?? $default;
}

/**
 * End of functions file
 */