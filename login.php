<?php
session_start();
include 'db.php';

$username = $_POST['username'] ?? '';
$email = $_POST['email'] ?? '';
$phone = $_POST['phone'] ?? '';
$password = $_POST['password'] ?? '';

$stmt = $conn->prepare('SELECT * FROM users WHERE username = ?');
$stmt->bind_param('s', $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();

    if (password_verify($password, $row['password'])) {
        $userEmail = isset($row['email']) ? $row['email'] : '';
        $userPhone = isset($row['phone']) ? $row['phone'] : '';

        if ($email !== '' && $userEmail !== '' && strtolower($email) !== strtolower($userEmail)) {
            echo 'Email does not match our records.';
            exit();
        }
        if ($phone !== '' && $userPhone !== '' && $phone !== $userPhone) {
            echo 'Phone number does not match our records.';
            exit();
        }

        if ($userEmail === '' && $email !== '') {
            $update = $conn->prepare('UPDATE users SET email = ? WHERE id = ?');
            $update->bind_param('si', $email, $row['id']);
            $update->execute();
            $update->close();
            $userEmail = $email;
        }
        if ($userPhone === '' && $phone !== '') {
            $update = $conn->prepare('UPDATE users SET phone = ? WHERE id = ?');
            $update->bind_param('si', $phone, $row['id']);
            $update->execute();
            $update->close();
            $userPhone = $phone;
        }

        $role = isset($row['role']) && strtolower($row['role']) === 'admin' ? 'admin' : 'user';
        $otpRequired = ($userEmail !== '' || $userPhone !== '');

        if ($otpRequired) {
            $_SESSION['pending_login'] = [
                'id' => $row['id'],
                'username' => $username,
                'role' => $role,
                'email' => $userEmail,
                'phone' => $userPhone
            ];
            $_SESSION['otp_code'] = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
            $_SESSION['otp_expires'] = time() + 300;
            $_SESSION['otp_sent_to'] = $userEmail !== '' ? $userEmail : $userPhone;
            header('Location: otp.php');
            exit();
        }

        $_SESSION['user'] = $username;
        $_SESSION['role'] = $role;
        $_SESSION['email'] = $userEmail;
        $_SESSION['phone'] = $userPhone;

        header('Location: dashboard.php');
        exit();
    } else {
        echo 'Wrong password';
    }
} else {
    echo 'User not found';
}

$stmt->close();
?>