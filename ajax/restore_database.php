<?php
/**
 * Restore Database AJAX Handler
 * QuickPOS - Point of Sale System
 */

error_reporting(E_ALL);
ini_set('display_errors', 0);

header('Content-Type: application/json');

session_start();

// Check login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Admin access required']);
    exit;
}

// Check file upload
if (!isset($_FILES['backup_file']) || $_FILES['backup_file']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'No file uploaded or upload error']);
    exit;
}

$file = $_FILES['backup_file'];

// Validate file type
$extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if ($extension !== 'sql') {
    echo json_encode(['success' => false, 'message' => 'Only .sql files are allowed']);
    exit;
}

// Read SQL content
$sqlContent = file_get_contents($file['tmp_name']);
if (empty($sqlContent)) {
    echo json_encode(['success' => false, 'message' => 'Backup file is empty']);
    exit;
}

// Database connection
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'quickpos_db';

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}
$conn->set_charset("utf8mb4");

// Disable foreign key checks
$conn->query("SET FOREIGN_KEY_CHECKS=0");

// Split SQL into statements
$statements = [];
$currentStatement = '';
$lines = explode("\n", $sqlContent);

foreach ($lines as $line) {
    $line = trim($line);
    
    // Skip empty lines and comments
    if (empty($line) || strpos($line, '--') === 0) {
        continue;
    }
    
    $currentStatement .= $line . "\n";
    
    // Check if statement is complete
    if (substr(trim($line), -1) === ';') {
        $statements[] = trim($currentStatement);
        $currentStatement = '';
    }
}

// Execute statements
$successCount = 0;
$errorCount = 0;
$errors = [];

foreach ($statements as $statement) {
    if (empty(trim($statement))) continue;
    
    if ($conn->query($statement)) {
        $successCount++;
    } else {
        $errorCount++;
        $errors[] = $conn->error;
    }
}

// Re-enable foreign key checks
$conn->query("SET FOREIGN_KEY_CHECKS=1");

// Save uploaded file to backups folder
$backupFolder = '../backups';
if (!file_exists($backupFolder)) {
    mkdir($backupFolder, 0755, true);
}
$restoredFilename = 'restored_' . date('Y-m-d_H-i-s') . '.sql';
move_uploaded_file($file['tmp_name'], $backupFolder . '/' . $restoredFilename);

$conn->close();

if ($errorCount === 0) {
    echo json_encode([
        'success' => true,
        'message' => "Database restored successfully! $successCount statements executed.",
        'statements' => $successCount
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => "Restore completed with $errorCount errors. $successCount statements succeeded.",
        'errors' => array_slice($errors, 0, 5)
    ]);
}
?>
