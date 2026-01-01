<?php
session_start();
header('Content-Type: application/json');

require 'config.php';

// Must be logged in as renter
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$renterId = (int) $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

if (!isset($_POST['rentalId']) || empty($_FILES['files'])) {
    echo json_encode(['success' => false, 'message' => 'Missing rentalId or files']);
    exit;
}

$rentalId    = (int) $_POST['rentalId'];
$description = isset($_POST['description']) ? mysqli_real_escape_string($conn, $_POST['description']) : '';

// 1) Check that rental exists and belongs to this renter
$rentalSql = "
    SELECT r.rental_id, r.owner_id, r.storage_gb, r.status
    FROM rentals r
    WHERE r.rental_id = $rentalId
      AND r.renter_id = $renterId
      AND r.status = 'active'
    LIMIT 1
";
$rentalRes = mysqli_query($conn, $rentalSql);

if (!$rentalRes || mysqli_num_rows($rentalRes) === 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid or inactive rental']);
    exit;
}

$rental   = mysqli_fetch_assoc($rentalRes);
$ownerId  = (int) $rental['owner_id'];
$totalGB  = (float) $rental['storage_gb'];

// 2) Calculate already used space for this rental
$usedSql = "
    SELECT COALESCE(SUM(file_size), 0) AS used_bytes
    FROM files
    WHERE rental_id = $rentalId
      AND status = 'active'
";
$usedRes = mysqli_query($conn, $usedSql);
$usedRow = $usedRes ? mysqli_fetch_assoc($usedRes) : ['used_bytes' => 0];

$usedBytes      = (float) $usedRow['used_bytes'];
$usedGB         = $usedBytes / (1024 * 1024 * 1024);
$availableGB    = max($totalGB - $usedGB, 0);

// 3) Check total upload size vs remaining space
$totalUploadBytes = 0;
foreach ($_FILES['files']['tmp_name'] as $idx => $tmp) {
    $totalUploadBytes += (int) $_FILES['files']['size'][$idx];
}
$totalUploadGB = $totalUploadBytes / (1024 * 1024 * 1024);

if ($totalUploadGB > $availableGB + 0.0001) {
    echo json_encode(['success' => false, 'message' => 'Not enough storage space left']);
    exit;
}

// 4) Ensure upload folder structure
$baseDir    = dirname(__DIR__); // go to project root
$uploadRoot = $baseDir . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'encrypted';
$rentalDir  = $uploadRoot . DIRECTORY_SEPARATOR . $rentalId;

if (!is_dir($uploadRoot)) {
    mkdir($uploadRoot, 0777, true);
}
if (!is_dir($rentalDir)) {
    mkdir($rentalDir, 0777, true);
}

// Simple symmetric key for demo (store securely in real app)
$key = 'my-secret-key-32-bytes-min'; // keep same for encrypt/decrypt

$cipher = 'AES-256-CBC';
$filesInserted = 0;

// 5) Handle each uploaded file
foreach ($_FILES['files']['tmp_name'] as $idx => $tmpName) {
    if (!is_uploaded_file($tmpName)) {
        continue;
    }

    $originalName = basename($_FILES['files']['name'][$idx]);
    $sizeBytes    = (int) $_FILES['files']['size'][$idx];

    // Read file contents
    $data = file_get_contents($tmpName);
    if ($data === false) {
        continue;
    }

    // Generate IV
    $ivLen = openssl_cipher_iv_length($cipher);
    $iv    = openssl_random_pseudo_bytes($ivLen);

    // Encrypt
    $encrypted = openssl_encrypt($data, $cipher, $key, OPENSSL_RAW_DATA, $iv);
    if ($encrypted === false) {
        continue;
    }

    $payload = base64_encode($iv . $encrypted);

    // Generate unique file name
    $uniqueName = uniqid('file_', true) . '.enc';
    $filePath   = $rentalDir . DIRECTORY_SEPARATOR . $uniqueName;

    // Save encrypted file
    if (file_put_contents($filePath, $payload) === false) {
        continue;
    }

    // Store metadata in DB (relative path for safety)
    $relPath = 'uploads/encrypted/' . $rentalId . '/' . $uniqueName;

    $originalNameEsc = mysqli_real_escape_string($conn, $originalName);
    $relPathEsc      = mysqli_real_escape_string($conn, $relPath);
    $encKeyEsc       = mysqli_real_escape_string($conn, $key);

    $insertSql = "
        INSERT INTO files (rental_id, owner_id, renter_id, file_name, original_name, file_size, encryption_key, file_path, description, status)
        VALUES (
            $rentalId,
            $ownerId,
            $renterId,
            '$uniqueName',
            '$originalNameEsc',
            $sizeBytes,
            '$encKeyEsc',
            '$relPathEsc',
            '$description',
            'active'
        )
    ";

    if (mysqli_query($conn, $insertSql)) {
        $filesInserted++;
    }
}

if ($filesInserted > 0) {
    echo json_encode(['success' => true, 'message' => 'Files uploaded', 'count' => $filesInserted]);
} else {
    echo json_encode(['success' => false, 'message' => 'No files uploaded']);
}
