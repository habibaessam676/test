<?php
// Include database configuration
require_once "config.php";

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $customer_name = trim($_POST['customer_name']);
    $perfume_list = trim($_POST['perfume_list']);
    $submitted_total = floatval($_POST['total_price']);

    // Connect to the database
    $conn = getDatabaseConnection();

    // Server-side validation: Parse perfume_list and recalculate total
    $calculated_total = 0;
    $items = explode(", ", $perfume_list);
    foreach ($items as $item) {
        if (preg_match('/^(.*) \(x(\d+)\)$/', $item, $matches)) {
            $product_name = trim($matches[1]);
            $quantity = intval($matches[2]);

            // Query product price from DB
            $stmt = $conn->prepare("SELECT price FROM products WHERE product_name = ?");
            $stmt->bind_param("s", $product_name);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows === 1) {
                $row = $result->fetch_assoc();
                $calculated_total += $row['price'] * $quantity;
            } else {
                echo "❌ Invalid product: $product_name";
                $stmt->close();
                closeDatabaseConnection($conn);
                exit();
            }
            $stmt->close();
        }
    }

    // Check if calculated matches submitted (prevent tampering)
    if (abs($calculated_total - $submitted_total) > 0.01) {  // Allow minor float diff
        echo "❌ Total price mismatch. Possible tampering.";
        closeDatabaseConnection($conn);
        exit();
    }

    // Optional: Check stock (example, expand as needed)
    // For each item, check stock_quantity >= quantity, deduct if ok

    // Prepare SQL statement (added user_id if logged in)
    $user_id = null;  // Default anonymous
    if (function_exists('isLoggedIn') && isLoggedIn()) {  // If auth integrated
        require_once "auth.php";
        $current_user = getCurrentUser();
        $user_id = $current_user['user_id'];
    }

    $stmt = $conn->prepare("INSERT INTO orders (user_id, customer_name, perfume_list, total_price, order_date) VALUES (?, ?, ?, ?, NOW())");
    $stmt->bind_param("issd", $user_id, $customer_name, $perfume_list, $submitted_total);

    // Execute and check
    if ($stmt->execute()) {
        echo "✅ Order placed successfully!";
        // Optionally, redirect to thank you page
        // header("Location: thankyou.html");
        // exit();
    } else {
        echo "❌ Error: " . $stmt->error;
    }

    // Close connections
    $stmt->close();
    closeDatabaseConnection($conn);
}
?>