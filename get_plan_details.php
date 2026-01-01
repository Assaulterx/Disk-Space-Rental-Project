<?php
session_start();
header('Content-Type: application/json');

require 'config.php';

if (!isset($_GET['planId'])) {
    echo json_encode(['success' => false, 'message' => 'planId is required']);
    exit;
}

$planId = (int) $_GET['planId'];

$sql = "
    SELECT 
        sp.plan_id,
        sp.owner_id,
        sp.storage_gb,
        sp.price_per_month,
        sp.status,
        u.email AS owner_email
    FROM storage_plans sp
    JOIN users u ON sp.owner_id = u.user_id
    WHERE sp.plan_id = $planId
    LIMIT 1
";

$result = mysqli_query($conn, $sql);

if (!$result || mysqli_num_rows($result) === 0) {
    echo json_encode(['success' => false, 'message' => 'Plan not found']);
    exit;
}

$plan = mysqli_fetch_assoc($result);

echo json_encode([
    'success' => true,
    'plan'    => $plan
]);
