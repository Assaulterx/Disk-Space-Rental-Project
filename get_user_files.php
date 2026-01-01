<?php
session_start();
header('Content-Type: application/json');

require 'config.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$renterId = (int) $_SESSION['user_id'];

$sql = "
    SELECT 
        file_id,
        rental_id,
        owner_id,
        renter_id,
        file_name,
        original_name,
        file_size,
        status,
        upload_date
    FROM files
    WHERE renter_id = $renterId
      AND status <> 'deleted'
    ORDER BY upload_date DESC
";

$result = mysqli_query($conn, $sql);

if (!$result) {
    echo json_encode(['success' => false, 'message' => 'DB error']);
    exit;
}

$files = [];
while ($row = mysqli_fetch_assoc($result)) {
    $files[] = $row;
}

echo json_encode([
    'success' => true,
    'files'   => $files
]);
