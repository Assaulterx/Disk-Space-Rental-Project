<?php
session_start();
require 'config.php';

// Must be logged in
if (!isset($_SESSION['user_id'])) {
    die('Not authorized');
}

if (!isset($_GET['fileId'])) {
    die('fileId is required');
}

$userId = (int) $_SESSION['user_id'];
$fileId = (int) $_GET['fileId'];

// Verify file belongs to this renter (or owner, if you want to allow both)
$sql = "
    SELECT 
        f.file_id,
        f.rental_id,
        f.owner_id,
        f.renter_id,
        f.file_name,
        f.original_name,
        f.file_size,
        f.encryption_key,
        f.file_path,
        f.status
    FROM files f
    JOIN rentals r ON f.rental_id = r.rental_id
    WHERE f.file_id   = $fileId
      AND f.status    = 'active'
      AND r.renter_id = $userId
    LIMIT 1
";

$result = mysqli_query($conn, $sql);

if (!$result || mysqli_num_rows($result) === 0) {
    die('File not found or access denied');
}

$file = mysqli_fetch_assoc($result);

// Build full path
$baseDir  = dirname(__DIR__);
$filePath = $baseDir . DIRECTORY_SEPARATOR . $file['file_path'];

if (!file_exists($filePath)) {
    die('File missing on server');
}

// Decrypt
$cipher = 'AES-256-CBC';
$key    = $file['encryption_key'];

$payload   = file_get_contents($filePath);
$decoded   = base64_decode($payload);
$ivLen     = openssl_cipher_iv_length($cipher);
$iv        = substr($decoded, 0, $ivLen);
$encrypted = substr($decoded, $ivLen);

$decrypted = openssl_decrypt($encrypted, $cipher, $key, OPENSSL_RAW_DATA, $iv);

if ($decrypted === false) {
    die('Decryption failed');
}

// Send headers for download
$downloadName = $file['original_name'];

header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . basename($downloadName) . '"');
header('Content-Length: ' . strlen($decrypted));
header('Cache-Control: must-revalidate');
header('Pragma: public');

echo $decrypted;
exit;
