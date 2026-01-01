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
        r.rental_id,
        r.storage_gb,
        r.rental_end,
        r.status,
        u.email AS owner_email
    FROM rentals r
    JOIN users u ON r.owner_id = u.user_id
    WHERE r.renter_id = $renterId
      AND r.status = 'active'
";

$result = mysqli_query($conn, $sql);

if (!$result) {
    echo json_encode(['success' => false, 'message' => 'DB error']);
    exit;
}

$rentals = [];
while ($row = mysqli_fetch_assoc($result)) {
    $rentals[] = $row;
}

echo json_encode([
    'success' => true,
    'rentals' => $rentals
]);
