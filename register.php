<?php
session_start();
include 'config.php';

$fullName = mysqli_real_escape_string($conn, $_POST['fullName']);
$email = mysqli_real_escape_string($conn, $_POST['email']);
$phone = mysqli_real_escape_string($conn, $_POST['phone']);
$password = password_hash($_POST['password'], PASSWORD_BCRYPT);
$userType = mysqli_real_escape_string($conn, $_POST['userType']);

$checkEmail = mysqli_query($conn, "SELECT * FROM users WHERE email='$email'");
if (mysqli_num_rows($checkEmail) > 0) {
    header("Location: ../register.html?error=Email already exists");
    exit;
}

if ($userType === 'owner') {
    $totalSpace = (int)$_POST['totalSpace'];
    $pricePerGB = (float)$_POST['pricePerGB'];
    
    $sql = "INSERT INTO users (full_name, email, phone, password, user_type, total_space, price_per_gb)
            VALUES ('$fullName', '$email', '$phone', '$password', '$userType', $totalSpace, $pricePerGB)";
} else {
    $sql = "INSERT INTO users (full_name, email, phone, password, user_type)
            VALUES ('$fullName', '$email', '$phone', '$password', '$userType')";
}

if (mysqli_query($conn, $sql)) {
    header("Location: ../login.html?success=Registration successful");
    exit;
} else {
    header("Location: ../register.html?error=Registration failed");
    exit;
}
?>