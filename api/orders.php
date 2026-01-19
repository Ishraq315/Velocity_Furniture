<?php

require_once '../database.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

session_start();

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit();
}

switch ($method) {
    case 'POST':
        if ($action === 'create') {
            createOrder($db);
        } else {
            sendResponse(false, 'Invalid action', null, 400);
        }
        break;
        
    case 'GET':
        if ($action === 'list') {
            getUserOrders($db);
        } else {
            sendResponse(false, 'Invalid action', null, 400);
        }
        break;
        
    default:
        sendResponse(false, 'Method not allowed', null, 405);
}

/**
 * Create order from cart items
 */
function createOrder($db) {
    try {
        $data = getRequestBody();
        
        // Debug: Log received data
        error_log('Order creation request: ' . json_encode($data));
        
        if (!isset($data['items']) || empty($data['items'])) {
            sendResponse(false, 'No items in order', null, 400);
            return;
        }

        if (!isset($data['total_amount'])) {
            sendResponse(false, 'Total amount required', null, 400);
            return;
        }

        // Get user ID from data or token or session
        $userId = $data['user_id'] ?? null;
        
        if (!$userId) {
            $userId = getUserIdFromRequest();
        }
        
        if (!$userId) {
            error_log('User ID not found. Session: ' . json_encode($_SESSION ?? []));
            error_log('Headers: ' . json_encode(getallheaders() ?? []));
            sendResponse(false, 'Unauthorized - Could not get user ID. Please login again.', null, 401);
            return;
        }

        // Verify user exists
        $userCheck = $db->prepare("SELECT user_id FROM users WHERE user_id = :user_id");
        $userCheck->execute([':user_id' => $userId]);
        if ($userCheck->rowCount() === 0) {
            sendResponse(false, 'User not found', null, 404);
            return;
        }

        $db->beginTransaction();

        // Generate unique order number using generateOrderNumber function
        $orderNumber = generateOrderNumber();
        
        // Ensure order number is unique
        $checkOrder = $db->prepare("SELECT order_id FROM orders WHERE order_number = :order_number");
        $checkOrder->execute([':order_number' => $orderNumber]);
        $attempts = 0;
        while ($checkOrder->rowCount() > 0 && $attempts < 10) {
            $orderNumber = generateOrderNumber();
            $checkOrder->execute([':order_number' => $orderNumber]);
            $attempts++;
        }
        
        // Create order
        $paymentMethod = $data['payment_method'] ?? 'CASH_ON_DELIVERY';
        $finalAmount = floatval($data['total_amount']);
        $taxAmount = floatval($data['tax'] ?? 0);
        $discountAmount = floatval($data['discount'] ?? 0);
        $subtotal = floatval($data['subtotal'] ?? ($finalAmount - $taxAmount + $discountAmount));
        
        // Insert order with correct field mapping
        $query = "INSERT INTO orders (order_number, user_id, total_amount, tax_amount, discount_amount, final_amount, payment_method, order_status, payment_status) 
                  VALUES (:order_number, :user_id, :total_amount, :tax_amount, :discount_amount, :final_amount, :payment_method, 'PENDING', 'PENDING')";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':order_number', $orderNumber);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':total_amount', $subtotal, PDO::PARAM_STR);
        $stmt->bindValue(':tax_amount', $taxAmount, PDO::PARAM_STR);
        $stmt->bindValue(':discount_amount', $discountAmount, PDO::PARAM_STR);
        $stmt->bindValue(':final_amount', $finalAmount, PDO::PARAM_STR);
        $stmt->bindParam(':payment_method', $paymentMethod);
        
        if (!$stmt->execute()) {
            $errorInfo = $stmt->errorInfo();
            throw new Exception('Failed to create order: ' . ($errorInfo[2] ?? 'Unknown error'));
        }

        $orderId = $db->lastInsertId();

        // Insert order items
        foreach ($data['items'] as $item) {
            $quantity = intval($item['quantity'] ?? 1);
            $price = floatval($item['price'] ?? 0);
            $productId = intval($item['product_id'] ?? 0);
            $itemSubtotal = $quantity * $price;

            if ($productId <= 0) {
                throw new Exception('Invalid product ID in order items');
            }

            // Verify product exists and check stock
            $productCheck = $db->prepare("SELECT product_id, stock_quantity, product_name FROM products WHERE product_id = :product_id");
            $productCheck->execute([':product_id' => $productId]);
            $product = $productCheck->fetch(PDO::FETCH_ASSOC);

            if (!$product) {
                throw new Exception("Product ID $productId not found");
            }

            if ($product['stock_quantity'] < $quantity) {
                throw new Exception("Insufficient stock for '{$product['product_name']}'. Only {$product['stock_quantity']} available.");
            }

            // Insert order item
            $query = "INSERT INTO order_items (order_id, product_id, quantity, unit_price, subtotal) 
                      VALUES (:order_id, :product_id, :quantity, :unit_price, :subtotal)";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':order_id', $orderId, PDO::PARAM_INT);
            $stmt->bindParam(':product_id', $productId, PDO::PARAM_INT);
            $stmt->bindParam(':quantity', $quantity, PDO::PARAM_INT);
            $stmt->bindValue(':unit_price', $price, PDO::PARAM_STR);
            $stmt->bindValue(':subtotal', $itemSubtotal, PDO::PARAM_STR);
            
            if (!$stmt->execute()) {
                $errorInfo = $stmt->errorInfo();
                throw new Exception('Failed to create order item: ' . ($errorInfo[2] ?? 'Unknown error'));
            }

            // Reduce stock
            $updateStock = $db->prepare("UPDATE products SET stock_quantity = stock_quantity - :qty WHERE product_id = :pid");
            $updateStock->execute([':qty' => $quantity, ':pid' => $productId]);
        }

        $db->commit();

        error_log("Order created successfully: Order ID $orderId, Order Number $orderNumber");

        sendResponse(true, 'Order created successfully', [
            'order_id' => $orderId,
            'order_number' => $orderNumber,
            'user_id' => $userId,
            'total_amount' => $finalAmount,
            'status' => 'PENDING',
            'payment_method' => $paymentMethod
        ], 201);

    } catch (PDOException $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('Order creation PDO error: ' . $e->getMessage());
        sendResponse(false, 'Database error: ' . $e->getMessage(), null, 500);
    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('Order creation error: ' . $e->getMessage());
        sendResponse(false, 'Error: ' . $e->getMessage(), null, 500);
    }
}

/**
 * Get user's orders
 */
function getUserOrders($db) {
    $userId = getUserIdFromRequest();
    
    if (!$userId) {
        sendResponse(false, 'Unauthorized', null, 401);
        return;
    }

    try {
        $query = "SELECT o.*, u.username, u.full_name, u.email
                  FROM orders o
                  JOIN users u ON o.user_id = u.user_id
                  WHERE o.user_id = :user_id
                  ORDER BY o.created_at DESC";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();
        
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Get items for each order
        $ordersWithItems = [];
        foreach ($orders as $order) {
            $itemsQuery = "SELECT oi.*, p.product_name, p.image_url 
                          FROM order_items oi
                          JOIN products p ON oi.product_id = p.product_id
                          WHERE oi.order_id = :order_id";
            
            $itemsStmt = $db->prepare($itemsQuery);
            $itemsStmt->bindParam(':order_id', $order['order_id']);
            $itemsStmt->execute();
            
            $order['items'] = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
            $ordersWithItems[] = $order;
        }

        sendResponse(true, 'Orders retrieved successfully', $ordersWithItems);

    } catch (Exception $e) {
        sendResponse(false, 'Error: ' . $e->getMessage(), null, 500);
    }
}

/**
 * Get user ID from Authorization header or session
 */
function getUserIdFromRequest() {
    // Check session first
    if (!empty($_SESSION['user_id'])) {
        return intval($_SESSION['user_id']);
    }

    // Check Authorization header
    $headers = getallheaders();
    $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? null;
    
    if ($authHeader) {
        // Remove 'Bearer ' prefix if present
        $token = preg_replace('/Bearer\s+/i', '', $authHeader);
        
        // Try to decode token
        try {
            $decoded = json_decode(base64_decode($token), true);
            if ($decoded && isset($decoded['user_id'])) {
                return intval($decoded['user_id']);
            }
        } catch (Exception $e) {
            error_log('Token decode error: ' . $e->getMessage());
        }
    }

    return null;
}
?>