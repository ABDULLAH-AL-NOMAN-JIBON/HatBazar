<?php
include_once '../config/database.php'; 

$error = '';

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirmPassword'];
    $role = $_POST['role'];

    // Validate form data
    if (empty($username) || empty($email) || empty($password) || empty($confirmPassword)) {
        $error = "Please fill all the fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (strlen($username) < 3 || strlen($username) > 50) {
        $error = "Username must be between 3 and 50 characters.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } elseif ($password !== $confirmPassword) {
        $error = "Passwords do not match.";
    } elseif (!in_array($role, ['farmer', 'agent', 'customer'], true)) {
        $error = "Invalid role selected.";
    } else {
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

        $sql = "INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)";

        
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("ssss", $username, $email, $hashedPassword, $role);

            try {
                if ($stmt->execute()) {
                    $stmt->close();
                    $conn->close();
                    header("Location: ../views/login.php");
                    exit();
                }
            } catch (mysqli_sql_exception $e) {
                if ($e->getCode() === 1062) {
                    $stmt->close();
                    $conn->close();
                    header("Location: ../views/registration.php?error=duplicate");
                    exit();
                }

                throw $e;
            }

            $stmt->close();
        } else {
            $error = "Failed to prepare the SQL query.";
        }
    }
}

$conn->close();
?>