<?php

session_start(); //use to start php session
require_once 'config.php'; //call in config.php to connect to mySQL

//REGISTER
if (isset($_POST['register'])) { //isset function is to check when register button clicked
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirmPassword'];
    $role = $_POST['role'];

    // Password validation
    $errors = [];
    if (strlen($password) < 8) $errors[] = "Password must be at least 8 characters long.";
    if (!preg_match('/[A-Z]/', $password)) $errors[] = "Password must contain at least one uppercase letter.";
    if (!preg_match('/[0-9]/', $password)) $errors[] = "Password must contain at least one number.";
    if (!preg_match('/[\W]/', $password)) $errors[] = "Password must contain at least one special character.";
    if ($password !== $confirmPassword) $errors[] = "Passwords do not match.";

    // Email already exists check
    $stmt = $conn->prepare("SELECT email FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) $errors[] = "Email is already registered.";
    $stmt->close();
    
    // Check if email already in pending admin table
    $stmt = $conn->prepare("SELECT email FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) $errors[] = "Email is already registered or pending approval.";
    $stmt->close();

    // If there are errors, redirect back with error message
    if (!empty($errors)) {
        $_SESSION['register_error'] = implode("<br>", $errors);
        $_SESSION['active_form'] = 'register';
        header("Location: index.php");
        exit();
    }

    // Hash the password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    if ($role === "admin") {
        // Admin request → goes into with role admin_pending
        $pendingRole = 'admin_pending';
        $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $name, $email, $hashedPassword, $pendingRole);
        $stmt->execute();
        $stmt->close();

        $_SESSION['register_error'] = "Admin request submitted. Please wait for approval.";
        $_SESSION['active_form'] = 'login';
        header("Location: index.php");
        exit();
    }

    // Normal user registration
    $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $name, $email, $hashedPassword, $role);
    $stmt->execute();
    $stmt->close();

    $_SESSION['register_error'] = "Registration successful! You can now log in.";
    $_SESSION['active_form'] = 'login';
    header("Location: index.php");
    exit();
}

//LOGIN
if (isset($_POST['login'])) { //isset function is to check when login button clicked
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
 
    // 1. Check if pending admin
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? AND role = 'admin_pending'");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $pending = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($pending) {
        if (password_verify($password, $pending['password'])) {
            $_SESSION['login_error'] = "Your admin request is still pending approval.";
            $_SESSION['active_form'] = 'login';
            header("Location: index.php");
            exit();
        }
    }

    // 2. Normal login in users table
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $userResult = $stmt->get_result();
    $stmt->close();

    if ($userResult->num_rows > 0) {
        $user = $userResult->fetch_assoc();

        if (password_verify($password, $user['password'])) {
            $_SESSION['name'] = $user['name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];

            header("Location: " . ($user['role'] === 'admin' ? "adminpage.php" : "userpage.php"));
            exit();
        }
    }

    $_SESSION['login_error'] = 'Incorrect Email or Password!';
    $_SESSION['active_form'] = 'login';
    header("Location: index.php");
    exit();
}
?>