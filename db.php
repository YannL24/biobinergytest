<?php
$conn = new mysqli("localhost", "root", "", "biobinergy");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
$conn->set_charset('utf8mb4');

/**
 * Return the current logged-in user's role.
 * Defaults to 'user' if not set.
 */
function getCurrentUserRole() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin' ? 'admin' : 'user';
}

function isAdminUser() {
    return getCurrentUserRole() === 'admin';
}
?>