<?php
require_once "config.php";

$conn = getDatabaseConnection();
if ($conn) {
    echo "✅ Database connected successfully!<br>";

    // Test a simple insert (use a unique email)
    $full_name = "Debug User";
    $email = "debug" . time() . "@example.com"; // Unique
    $password = password_hash("Debug123", PASSWORD_DEFAULT);
    $phone = "123456789";

    $stmt = $conn->prepare("INSERT INTO users (full_name, email, password, phone) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $full_name, $email, $password, $phone);

    if ($stmt->execute()) {
        echo "✅ Test user inserted! Check phpMyAdmin.";
    } else {
        echo "❌ Insert error: " . $stmt->error;
    }

    $stmt->close();
    closeDatabaseConnection($conn);
} else {
    echo "❌ Connection failed.";
}
?>