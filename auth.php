<?php
/*
 * 🌸 ELÉGANCIA AUTHENTICATION SYSTEM
 * Handles:
 * - User registration
 * - Login and logout
 * - Session management
 * - Email & password validation
 */

require_once 'config.php'; // Load database connection functions

// Start a session safely
function startSession() {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
}

// Register a new user
function registerUser($full_name, $email, $password, $phone = '') {
    $conn = getDatabaseConnection();

    try {
        // Check if email exists
        $check_stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
        $check_stmt->bind_param("s", $email);
        $check_stmt->execute();
        $result = $check_stmt->get_result();

        if ($result->num_rows > 0) {
            $check_stmt->close();
            closeDatabaseConnection($conn);
            return ['success' => false, 'message' => 'Email already exists.'];
        }
        $check_stmt->close();

        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Insert user
        $insert_stmt = $conn->prepare("INSERT INTO users (full_name, email, password, phone) VALUES (?, ?, ?, ?)");
        $insert_stmt->bind_param("ssss", $full_name, $email, $hashed_password, $phone);

        if ($insert_stmt->execute()) {
            $user_id = $conn->insert_id;
            $insert_stmt->close();
            closeDatabaseConnection($conn);
            return ['success' => true, 'message' => 'Account created successfully!', 'user_id' => $user_id];
        } else {
            $insert_stmt->close();
            closeDatabaseConnection($conn);
            return ['success' => false, 'message' => 'Error creating account.'];
        }

    } catch (Exception $e) {
        closeDatabaseConnection($conn);
        return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
    }
}

// Login user
function loginUser($email, $password) {
    $conn = getDatabaseConnection();

    try {
        $stmt = $conn->prepare("SELECT user_id, full_name, email, password FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $stmt->close();
                closeDatabaseConnection($conn);

                // Set session
                setUserSession($user);

                unset($user['password']); // Remove password from returned data
                return ['success' => true, 'message' => 'Login successful!', 'user' => $user];
            } else {
                $stmt->close();
                closeDatabaseConnection($conn);
                return ['success' => false, 'message' => 'Invalid email or password.'];
            }
        } else {
            $stmt->close();
            closeDatabaseConnection($conn);
            return ['success' => false, 'message' => 'Invalid email or password.'];
        }

    } catch (Exception $e) {
        closeDatabaseConnection($conn);
        return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
    }
}

// Check login status
function isLoggedIn() {
    startSession();
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Get current logged-in user
function getCurrentUser() {
    startSession();
    if (isLoggedIn()) {
        return [
            'user_id' => $_SESSION['user_id'],
            'full_name' => $_SESSION['full_name'],
            'email' => $_SESSION['email']
        ];
    }
    return null;
}

// Set user session
function setUserSession($user) {
    startSession();
    $_SESSION['user_id'] = $user['user_id'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['login_time'] = time();
}

// Logout user
function logoutUser() {
    startSession();
    session_unset();
    session_destroy();
}

// Require login to access a page
function requireLogin($redirect_url = 'signup.html') {
    if (!isLoggedIn()) {
        header("Location: $redirect_url");
        exit();
    }
}

// Validate email format
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Validate password (at least 6 chars, letters & numbers)
function validatePassword($password) {
    if (strlen($password) < 6) {
        return ['valid' => false, 'message' => 'Password must be at least 6 characters.'];
    }
    if (!preg_match('/[A-Za-z]/', $password)) {
        return ['valid' => false, 'message' => 'Password must contain at least one letter.'];
    }
    if (!preg_match('/[0-9]/', $password)) {
        return ['valid' => false, 'message' => 'Password must contain at least one number.'];
    }
    return ['valid' => true, 'message' => 'Password is valid.'];
}
?>
