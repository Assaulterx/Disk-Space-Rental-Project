<?php
session_start();
header('Content-Type: application/json');

require 'config.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!isset($data['fileId'])) {
    echo json_encode(['success' => false, 'message' => 'fileId is required']);
    exit;
}

$userId = (int) $_SESSION['user_id'];
$fileId = (int) $data['fileId'];

// Ensure file belongs to this renter
$sql = "
    SELECT f.file_id, f.file_path
    FROM files f
    JOIN rentals r ON f.rental_id = r.rental_id
    WHERE f.file_id   = $fileId
      AND r.renter_id = $userId
      AND f.status    = 'active'
    LIMIT 1
";

$result = mysqli_query($conn, $sql);

if (!$result || mysqli_num_rows($result) === 0) {
    echo json_encode(['success' => false, 'message' => 'File not found or access denied']);
    exit;
}

$file = mysqli_fetch_assoc($result);

// Soft delete in DB
$update = "UPDATE files SET status = 'deleted' WHERE file_id = $fileId";
if (!mysqli_query($conn, $update)) {
    echo json_encode(['success' => false, 'message' => 'Could not update database']);
    exit;
}

// Optional: also delete file from disk
$baseDir  = dirname(__DIR__);
$filePath = $baseDir . DIRECTORY_SEPARATOR . $file['file_path'];

if (file_exists($filePath)) {
    @unlink($filePath);  // ignore errors
}

echo json_encode(['success' => true, 'message' => 'File deleted']);
