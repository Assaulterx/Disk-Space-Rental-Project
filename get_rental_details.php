<?php
session_start();
header('Content-Type: application/json');

require 'config.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

if (!isset($_GET['rentalId'])) {
    echo json_encode(['success' => false, 'message' => 'rentalId is required']);
    exit;
}

$renterId = (int) $_SESSION['user_id'];
$rentalId = (int) $_GET['rentalId'];

// Basic rental info + owner email
$sql = "
    SELECT 
        r.rental_id,
        r.renter_id,
        r.owner_id,
        r.storage_gb,
        r.rental_end,
        r.status,
        u.email AS owner_email
    FROM rentals r
    JOIN users u ON r.owner_id = u.user_id
    WHERE r.rental_id = $rentalId
      AND r.renter_id = $renterId
    LIMIT 1
";

$result = mysqli_query($conn, $sql);

if (!$result || mysqli_num_rows($result) === 0) {
    echo json_encode(['success' => false, 'message' => 'Rental not found']);
    exit;
}

$rental = mysqli_fetch_assoc($result);

// Optional: calculate used space under this rental
$usedSql = "
    SELECT COALESCE(SUM(file_size), 0) AS used_bytes
    FROM files
    WHERE rental_id = {$rental['rental_id']}
      AND status = 'active'
";
$usedResult = mysqli_query($conn, $usedSql);
$usedRow    = $usedResult ? mysqli_fetch_assoc($usedResult) : ['used_bytes' => 0];

$usedGB      = $usedRow['used_bytes'] / (1024 * 1024 * 1024);
$totalGB     = (float) $rental['storage_gb'];
$availableGB = max($totalGB - $usedGB, 0);

$rental['used_gb']      = round($usedGB, 2);
$rental['available_gb'] = round($availableGB, 2);

echo json_encode([
    'success' => true,
    'rental'  => $rental
]);
