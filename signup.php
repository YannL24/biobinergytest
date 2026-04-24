<?php
include 'db.php';

$username = trim($_POST['username'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$role = trim($_POST['role'] ?? 'user');
$passwordRaw = $_POST['password'] ?? '';

if ($username === '' || $email === '' || $phone === '' || $passwordRaw === '' || $role === '') {
    echo 'Please fill in username, email, phone, role, and password.';
    exit();
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo 'Please enter a valid email address.';
    exit();
}
if (!in_array($role, ['user', 'admin'], true)) {
    $role = 'user';
}

$password = password_hash($passwordRaw, PASSWORD_DEFAULT);

$stmt = $conn->prepare('SELECT * FROM users WHERE username = ?');
$stmt->bind_param('s', $username);
$stmt->execute();
$check = $stmt->get_result();

if ($check && $check->num_rows > 0) {
    echo 'Username already exists!';
} else {
    $insert = $conn->prepare('INSERT INTO users (username, password, role, email, phone) VALUES (?, ?, ?, ?, ?)');
    $insert->bind_param('sssss', $username, $password, $role, $email, $phone);
    $insert->execute();
    $insert->close();
    header('Location: login.html');
    exit();
}

$stmt->close();
?>