<?php
session_start();
header('Content-Type: application/json');

require 'config.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Read JSON body
$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!$data || !isset($data['planId'], $data['amount'], $data['upiId'])) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

$renterId = (int) $_SESSION['user_id'];
$planId   = (int) $data['planId'];
$amount   = (float) $data['amount'];
$upiId    = mysqli_real_escape_string($conn, trim($data['upiId']));

// 1) Load plan and owner data
$planSql = "
    SELECT sp.plan_id, sp.owner_id, sp.storage_gb, sp.price_per_month, sp.status
    FROM storage_plans sp
    WHERE sp.plan_id = $planId
    LIMIT 1
";
$planRes = mysqli_query($conn, $planSql);

if (!$planRes || mysqli_num_rows($planRes) === 0) {
    echo json_encode(['success' => false, 'message' => 'Plan not found']);
    exit;
}

$plan    = mysqli_fetch_assoc($planRes);
$ownerId = (int) $plan['owner_id'];

if ($plan['status'] !== 'available') {
    echo json_encode(['success' => false, 'message' => 'Plan not available']);
    exit;
}

// 2) Begin transaction (optional, but safer)
mysqli_begin_transaction($conn);

try {
    $storageGB = (int) $plan['storage_gb'];
    $price     = (float) $plan['price_per_month'];

    // 3) Create rental (1 month duration by default)
    $rentalSql = "
        INSERT INTO rentals 
            (renter_id, owner_id, plan_id, storage_gb, price, rental_start, rental_end, status)
        VALUES 
            ($renterId, $ownerId, $planId, $storageGB, $price, NOW(), DATE_ADD(NOW(), INTERVAL 1 MONTH), 'active')
    ";
    if (!mysqli_query($conn, $rentalSql)) {
        throw new Exception('Failed to create rental');
    }

    $rentalId = mysqli_insert_id($conn);

    // 4) Create transaction record
    $txnSql = "
        INSERT INTO transactions 
            (rental_id, renter_id, plan_id, amount, upi_id, payment_method, status, payment_date)
        VALUES
            ($rentalId, $renterId, $planId, $amount, '$upiId', 'UPI', 'completed', NOW())
    ";
    if (!mysqli_query($conn, $txnSql)) {
        throw new Exception('Failed to record transaction');
    }

    $transactionId = mysqli_insert_id($conn);

    // 5) Optional: store hash into blockchain_records
    $payload = [
        'rental_id'      => $rentalId,
        'transaction_id' => $transactionId,
        'renter_id'      => $renterId,
        'owner_id'       => $ownerId,
        'plan_id'        => $planId,
        'amount'         => $amount,
        'time'           => time()
    ];

    $dataJson = json_encode($payload);
    $dataHash = hash('sha256', $dataJson);

    // previous_hash: last block’s hash or null
    $prevSql = "SELECT data_hash FROM blockchain_records ORDER BY block_id DESC LIMIT 1";
    $prevRes = mysqli_query($conn, $prevSql);
    $prevRow = $prevRes && mysqli_num_rows($prevRes) ? mysqli_fetch_assoc($prevRes) : null;
    $prevHash = $prevRow ? $prevRow['data_hash'] : null;

    $hashEsc = mysqli_real_escape_string($conn, $dataHash);
    $prevEsc = $prevHash ? ("'" . mysqli_real_escape_string($conn, $prevHash) . "'") : "NULL";

    $bcSql = "
        INSERT INTO blockchain_records (transaction_type, transaction_id, user_id, data_hash, previous_hash)
        VALUES ('payment', $transactionId, $renterId, '$hashEsc', $prevEsc)
    ";
    mysqli_query($conn, $bcSql); // non-critical; ignore failure for now

    // 6) Commit
    mysqli_commit($conn);

    echo json_encode(['success' => true, 'rentalId' => $rentalId, 'transactionId' => $transactionId]);
} catch (Exception $e) {
    mysqli_rollback($conn);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
