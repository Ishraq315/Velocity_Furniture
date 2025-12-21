<?php
/**
 * Test Order Creation
 * File: test-order.php
 * Tests if order creation is working properly
 */

require_once 'database.php';

header('Content-Type: text/html; charset=utf-8');

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Order Creation - VELOCITY</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
            padding: 20px;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #410445;
            margin-bottom: 30px;
            text-align: center;
        }
        .test-section {
            margin-bottom: 30px;
            padding: 20px;
            background: #f9f9f9;
            border-radius: 8px;
            border-left: 4px solid #410445;
        }
        .test-section h2 {
            color: #410445;
            margin-bottom: 15px;
            font-size: 1.3rem;
        }
        .result {
            padding: 15px;
            margin: 10px 0;
            border-radius: 5px;
            font-family: monospace;
            white-space: pre-wrap;
        }
        .success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }
        th, td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background: #410445;
            color: white;
        }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: #410445;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin: 10px 5px;
            cursor: pointer;
            border: none;
        }
        .btn:hover {
            background: #f3961c;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🧪 Test Order Creation</h1>

        <?php
        $database = new Database();
        $db = $database->getConnection();

        if (!$db) {
            echo '<div class="result error">❌ Database connection failed!</div>';
            exit;
        }

        echo '<div class="test-section">';
        echo '<h2>1. Database Connection</h2>';
        echo '<div class="result success">✅ Database connected successfully</div>';
        echo '</div>';

        // Check if users exist
        echo '<div class="test-section">';
        echo '<h2>2. Check Users</h2>';
        try {
            $stmt = $db->query("SELECT user_id, username, email, role FROM users LIMIT 5");
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (count($users) > 0) {
                echo '<table>';
                echo '<tr><th>User ID</th><th>Username</th><th>Email</th><th>Role</th></tr>';
                foreach ($users as $user) {
                    echo '<tr>';
                    echo '<td>' . htmlspecialchars($user['user_id']) . '</td>';
                    echo '<td>' . htmlspecialchars($user['username']) . '</td>';
                    echo '<td>' . htmlspecialchars($user['email']) . '</td>';
                    echo '<td>' . htmlspecialchars($user['role']) . '</td>';
                    echo '</tr>';
                }
                echo '</table>';
            } else {
                echo '<div class="result error">❌ No users found. Please create a user first.</div>';
            }
        } catch (Exception $e) {
            echo '<div class="result error">❌ Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
        echo '</div>';

        // Check if products exist
        echo '<div class="test-section">';
        echo '<h2>3. Check Products</h2>';
        try {
            $stmt = $db->query("SELECT product_id, product_name, price, stock_quantity FROM products WHERE status = 'ACTIVE' LIMIT 5");
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (count($products) > 0) {
                echo '<table>';
                echo '<tr><th>Product ID</th><th>Product Name</th><th>Price</th><th>Stock</th></tr>';
                foreach ($products as $product) {
                    echo '<tr>';
                    echo '<td>' . htmlspecialchars($product['product_id']) . '</td>';
                    echo '<td>' . htmlspecialchars($product['product_name']) . '</td>';
                    echo '<td>৳' . number_format($product['price'], 2) . '</td>';
                    echo '<td>' . htmlspecialchars($product['stock_quantity']) . '</td>';
                    echo '</tr>';
                }
                echo '</table>';
            } else {
                echo '<div class="result error">❌ No products found. Please add products first.</div>';
            }
        } catch (Exception $e) {
            echo '<div class="result error">❌ Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
        echo '</div>';

        // Check existing orders
        echo '<div class="test-section">';
        echo '<h2>4. Existing Orders</h2>';
        try {
            $stmt = $db->query("SELECT o.order_id, o.order_number, o.user_id, o.final_amount, o.order_status, o.created_at, 
                                u.username, COUNT(oi.order_item_id) as item_count
                                FROM orders o
                                LEFT JOIN users u ON o.user_id = u.user_id
                                LEFT JOIN order_items oi ON o.order_id = oi.order_id
                                GROUP BY o.order_id
                                ORDER BY o.created_at DESC
                                LIMIT 10");
            $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (count($orders) > 0) {
                echo '<table>';
                echo '<tr><th>Order ID</th><th>Order Number</th><th>User</th><th>Amount</th><th>Status</th><th>Items</th><th>Date</th></tr>';
                foreach ($orders as $order) {
                    echo '<tr>';
                    echo '<td>' . htmlspecialchars($order['order_id']) . '</td>';
                    echo '<td>' . htmlspecialchars($order['order_number']) . '</td>';
                    echo '<td>' . htmlspecialchars($order['username'] ?? 'N/A') . '</td>';
                    echo '<td>৳' . number_format($order['final_amount'], 2) . '</td>';
                    echo '<td>' . htmlspecialchars($order['order_status']) . '</td>';
                    echo '<td>' . htmlspecialchars($order['item_count']) . '</td>';
                    echo '<td>' . htmlspecialchars($order['created_at']) . '</td>';
                    echo '</tr>';
                }
                echo '</table>';
            } else {
                echo '<div class="result info">ℹ️ No orders found yet. Create an order to test.</div>';
            }
        } catch (Exception $e) {
            echo '<div class="result error">❌ Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
        echo '</div>';

        // Test order creation (if POST request)
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_order'])) {
            echo '<div class="test-section">';
            echo '<h2>5. Test Order Creation</h2>';
            
            try {
                $testUserId = intval($_POST['user_id']);
                $testProductId = intval($_POST['product_id']);
                
                // Get product details
                $productStmt = $db->prepare("SELECT product_id, product_name, price FROM products WHERE product_id = :product_id");
                $productStmt->execute([':product_id' => $testProductId]);
                $product = $productStmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$product) {
                    throw new Exception('Product not found');
                }
                
                $db->beginTransaction();
                
                // Generate order number
                $orderNumber = generateOrderNumber();
                
                // Create order
                $subtotal = floatval($product['price']);
                $tax = $subtotal * 0.05;
                $finalAmount = $subtotal + $tax;
                
                $orderStmt = $db->prepare("INSERT INTO orders (order_number, user_id, total_amount, tax_amount, final_amount, payment_method, order_status, payment_status) 
                                          VALUES (:order_number, :user_id, :total_amount, :tax_amount, :final_amount, 'CASH_ON_DELIVERY', 'PENDING', 'PENDING')");
                $orderStmt->execute([
                    ':order_number' => $orderNumber,
                    ':user_id' => $testUserId,
                    ':total_amount' => $subtotal,
                    ':tax_amount' => $tax,
                    ':final_amount' => $finalAmount
                ]);
                
                $orderId = $db->lastInsertId();
                
                // Create order item
                $itemStmt = $db->prepare("INSERT INTO order_items (order_id, product_id, quantity, unit_price, subtotal) 
                                         VALUES (:order_id, :product_id, 1, :unit_price, :subtotal)");
                $itemStmt->execute([
                    ':order_id' => $orderId,
                    ':product_id' => $testProductId,
                    ':unit_price' => $product['price'],
                    ':subtotal' => $subtotal
                ]);
                
                $db->commit();
                
                echo '<div class="result success">';
                echo "✅ Test order created successfully!\n\n";
                echo "Order ID: $orderId\n";
                echo "Order Number: $orderNumber\n";
                echo "Product: {$product['product_name']}\n";
                echo "Total Amount: ৳" . number_format($finalAmount, 2) . "\n";
                echo '</div>';
                
            } catch (Exception $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                echo '<div class="result error">❌ Error creating test order: ' . htmlspecialchars($e->getMessage()) . '</div>';
            }
            
            echo '</div>';
        }

        // Test form
        if (count($users) > 0 && count($products) > 0) {
            echo '<div class="test-section">';
            echo '<h2>5. Create Test Order</h2>';
            echo '<form method="POST" style="margin-top: 15px;">';
            echo '<input type="hidden" name="test_order" value="1">';
            echo '<label>Select User:</label><br>';
            echo '<select name="user_id" required style="width: 100%; padding: 8px; margin: 10px 0;">';
            foreach ($users as $user) {
                echo '<option value="' . $user['user_id'] . '">' . htmlspecialchars($user['username']) . ' (' . htmlspecialchars($user['email']) . ')</option>';
            }
            echo '</select><br>';
            echo '<label>Select Product:</label><br>';
            echo '<select name="product_id" required style="width: 100%; padding: 8px; margin: 10px 0;">';
            foreach ($products as $product) {
                echo '<option value="' . $product['product_id'] . '">' . htmlspecialchars($product['product_name']) . ' - ৳' . number_format($product['price'], 2) . '</option>';
            }
            echo '</select><br>';
            echo '<button type="submit" class="btn">Create Test Order</button>';
            echo '</form>';
            echo '</div>';
        }
        ?>

        <div class="test-section">
            <h2>Next Steps</h2>
            <p>1. Make sure you are logged in on the website</p>
            <p>2. Add items to cart</p>
            <p>3. Go to cart page and click "Checkout"</p>
            <p>4. Check this page again to see if order was created</p>
            <p style="margin-top: 15px;">
                <a href="test-db-connection.php" class="btn">Test Database Connection</a>
                <a href="dashboard.html" class="btn">Go to Dashboard</a>
                <a href="cart.html" class="btn">Go to Cart</a>
            </p>
        </div>
    </div>
</body>
</html>

