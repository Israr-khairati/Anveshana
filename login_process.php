<?php
session_start();

error_reporting(E_ALL);
ini_set('display_errors', 1);

include_once 'config/db.php';

$conn = $conn;

// Get and sanitize form data
$login = trim($_POST['login']);
$password = $_POST['password'];

// Basic validation
if (empty($login) || empty($password)) {
    header("Location: login.php?error=emptyfields");
    exit();
}

// Admin login check
if (($login === 'REMOVED' || $login === 'REMOVED') && $password === 'REMOVED') {
    // Optionally, you can set admin session variables here
    header("Location: admin/admin.php");
    exit();
}

$stmt = $conn->prepare("SELECT id, name, username, email, password FROM users WHERE email = ? OR username = ?");
$stmt->bind_param("ss", $login, $login);
$stmt->execute();
$result = $stmt->get_result();

if ($result && $result->num_rows === 1) {
    $user = $result->fetch_assoc();
    if (password_verify($password, $user['password'])) {
        // Login successful
        $_SESSION['userid'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['name'] = $user['name'];
        $_SESSION['email'] = $user['email'];
        error_log("login_process.php: User logged in. User ID: " . $_SESSION['userid']);
        
        // Log the login attempt
        $user_id = $user['id'];
        $name = $user['name'];
        $email = $user['email'];

        // Log the login attempt using the existing connection
        $login_stmt = $conn->prepare("INSERT INTO logins (user_id, name, email) VALUES (?, ?, ?)");
        $login_stmt->bind_param("iss", $user_id, $name, $email);
        if (!$login_stmt->execute()) {
            error_log("login_process.php: Error inserting into logins table: " . $login_stmt->error);
        }
        $login_stmt->close();

        $stmt->close();
        $conn->close();
        header("Location: dashboard.php?login=success");
        exit();
    } else {
        // Wrong password
        $stmt->close();
        $conn->close();
        header("Location: login.php?error=wrongpassword");
        exit();
    }
} else {
    // No user found
    $stmt->close();
    $conn->close();
    header("Location: login.php?error=nouser");
    exit();
}
?>