<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$userId = $_SESSION['user_id'];

// Get user data
$userResult = mysqli_query($conn, "SELECT * FROM users WHERE user_id=$userId");
$user = mysqli_fetch_assoc($userResult);

if ($user['user_type'] === 'owner') {
    // Get owner's plans
    $plans = [];
    $planResult = mysqli_query($conn, "SELECT * FROM storage_plans WHERE owner_id=$userId");
    while ($plan = mysqli_fetch_assoc($planResult)) {
        $plans[] = $plan;
    }
    
    // Get transactions
    $transactions = [];
    $transResult = mysqli_query($conn, "
        SELECT r.*, u.email as renter_email 
        FROM rentals r
        JOIN users u ON r.renter_id = u.user_id
        WHERE r.owner_id = $userId
    ");
    while ($trans = mysqli_fetch_assoc($transResult)) {
        $transactions[] = $trans;
    }
    
    // Calculate earnings
    $earningsResult = mysqli_query($conn, "
        SELECT SUM(t.amount) as total FROM transactions t
        WHERE t.renter_id IN (SELECT renter_id FROM rentals WHERE owner_id=$userId)
    ");
    $earnings = mysqli_fetch_assoc($earningsResult);
    
    echo json_encode([
        'success' => true,
        'user' => $user,
        'plans' => $plans,
        'transactions' => $transactions,
        'earnings' => [
            'total' => $earnings['total'] ?? 0,
            'thisMonth' => 0,
            'allocations' => count($plans)
        ]
    ]);
} else {
    // Renter view
    $plans = [];
    $planResult = mysqli_query($conn, "SELECT sp.*, u.email as owner_email FROM storage_plans sp JOIN users u ON sp.owner_id = u.user_id WHERE sp.status='available'");
    while ($plan = mysqli_fetch_assoc($planResult)) {
        $plans[] = $plan;
    }
    
    $purchases = [];
    $purchaseResult = mysqli_query($conn, "
        SELECT r.*, u.email as owner_email FROM rentals r
        JOIN users u ON r.owner_id = u.user_id
        WHERE r.renter_id = $userId AND r.status = 'active'
    ");
    while ($purchase = mysqli_fetch_assoc($purchaseResult)) {
        $purchases[] = $purchase;
    }
    
    echo json_encode([
        'success' => true,
        'user' => $user,
        'plans' => $plans,
        'purchases' => $purchases,
        'storage' => [
            'total' => 50,
            'used' => 20,
            'available' => 30
        ]
    ]);
}
?>