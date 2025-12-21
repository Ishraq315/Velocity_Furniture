<?php
/**
 * Admin API
 * File: api/admin.php
 * Handles administrative operations for the VELOCITY Furniture Shop
 */

require_once '../database.php';

setCorsHeaders();

// Check if user is admin
requireAdmin();

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    sendResponse(false, 'Database connection failed', null, 500);
}

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

switch ($method) {
    case 'GET':
        switch ($action) {
            case 'dashboard-stats':
                getDashboardStats($db);
                break;
            case 'products':
                getProducts($db);
                break;
            case 'orders':
                getOrders($db);
                break;
            case 'customers':
                getCustomers($db);
                break;
            case 'categories':
                getCategories($db);
                break;
            case 'reports':
                getReports($db);
                break;
            default:
                sendResponse(false, 'Invalid action', null, 400);
        }
        break;

    case 'POST':
        switch ($action) {
            case 'add-product':
                addProduct($db);
                break;
            case 'add-category':
                addCategory($db);
                break;
            case 'update-product':
                updateProduct($db);
                break;
            default:
                sendResponse(false, 'Invalid action', null, 400);
        }
        break;

    case 'PUT':
        switch ($action) {
            case 'update-product':
                updateProduct($db);
                break;
            case 'update-order':
                updateOrder($db);
                break;
            case 'update-category':
                updateCategory($db);
                break;
            case 'update-customer':
                updateCustomer($db);
                break;
            default:
                sendResponse(false, 'Invalid action', null, 400);
        }
        break;

    case 'DELETE':
        switch ($action) {
            case 'delete-product':
                deleteProduct($db);
                break;
            case 'delete-category':
                deleteCategory($db);
                break;
            default:
                sendResponse(false, 'Invalid action', null, 400);
        }
        break;

    default:
        sendResponse(false, 'Method not allowed', null, 405);
}

/**
 * Get dashboard statistics
 */
function getDashboardStats($db) {
    try {
        // Total products
        $stmt = $db->query("SELECT COUNT(*) as total FROM products WHERE status = 'ACTIVE'");
        $totalProducts = $stmt->fetch()['total'];

        // Total orders
        $stmt = $db->query("SELECT COUNT(*) as total FROM orders");
        $totalOrders = $stmt->fetch()['total'];

        // Total customers
        $stmt = $db->query("SELECT COUNT(*) as total FROM users WHERE role = 'CUSTOMER'");
        $totalCustomers = $stmt->fetch()['total'];

        // Total revenue
        $stmt = $db->query("SELECT SUM(final_amount) as total FROM orders WHERE payment_status = 'PAID'");
        $totalRevenue = $stmt->fetch()['total'] ?: 0;

        // Recent orders (last 30 days)
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM orders WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
        $stmt->execute();
        $recentOrders = $stmt->fetch()['total'];

        // Pending orders
        $stmt = $db->query("SELECT COUNT(*) as total FROM orders WHERE order_status IN ('PENDING', 'CONFIRMED', 'PROCESSING')");
        $pendingOrders = $stmt->fetch()['total'];

        // Low stock products
        $stmt = $db->query("SELECT COUNT(*) as total FROM products WHERE stock_quantity < 10 AND status = 'ACTIVE'");
        $lowStockProducts = $stmt->fetch()['total'];

        sendResponse(true, 'Dashboard stats retrieved', [
            'total_products' => (int)$totalProducts,
            'total_orders' => (int)$totalOrders,
            'total_customers' => (int)$totalCustomers,
            'total_revenue' => (float)$totalRevenue,
            'recent_orders' => (int)$recentOrders,
            'pending_orders' => (int)$pendingOrders,
            'low_stock_products' => (int)$lowStockProducts
        ]);

    } catch (PDOException $e) {
        sendResponse(false, 'Database error: ' . $e->getMessage(), null, 500);
    }
}

/**
 * Get all products for admin
 */
function getProducts($db) {
    try {
        $query = "SELECT p.*, c.category_name
                  FROM products p
                  LEFT JOIN categories c ON p.category_id = c.category_id
                  ORDER BY p.created_at DESC";

        $stmt = $db->prepare($query);
        $stmt->execute();
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        sendResponse(true, 'Products retrieved', ['products' => $products]);

    } catch (PDOException $e) {
        sendResponse(false, 'Database error: ' . $e->getMessage(), null, 500);
    }
}

/**
 * Get all orders for admin
 */
function getOrders($db) {
    try {
        // 1. Fetch orders
        $query = "SELECT o.*, u.full_name, u.email, u.phone
                  FROM orders o
                  LEFT JOIN users u ON o.user_id = u.user_id
                  ORDER BY o.created_at DESC";

        $stmt = $db->prepare($query);
        $stmt->execute();
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($orders)) {
            $orderIds = array_column($orders, 'order_id');
            $placeholders = implode(',', array_fill(0, count($orderIds), '?'));

            // 2. Fetch all items for these orders
            $itemQuery = "SELECT oi.*, p.product_name, p.image_url
                          FROM order_items oi
                          JOIN products p ON oi.product_id = p.product_id
                          WHERE oi.order_id IN ($placeholders)";
            
            $itemStmt = $db->prepare($itemQuery);
            $itemStmt->execute($orderIds);
            $allItems = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

            // 3. Map items to orders
            $orderItemsMap = [];
            foreach ($allItems as $item) {
                $orderItemsMap[$item['order_id']][] = $item;
            }

            foreach ($orders as &$order) {
                $order['items'] = $orderItemsMap[$order['order_id']] ?? [];
            }
        }

        sendResponse(true, 'Orders retrieved', ['orders' => $orders]);

    } catch (PDOException $e) {
        sendResponse(false, 'Database error: ' . $e->getMessage(), null, 500);
    }
}

/**
 * Get all customers for admin
 */
function getCustomers($db) {
    try {
        $query = "SELECT u.user_id, u.username, u.email, u.full_name, u.phone,
                         u.status, u.created_at, u.last_login,
                         COUNT(o.order_id) as total_orders,
                         COALESCE(SUM(o.final_amount), 0) as total_spent
                  FROM users u
                  LEFT JOIN orders o ON u.user_id = o.user_id
                  WHERE u.role = 'CUSTOMER'
                  GROUP BY u.user_id
                  ORDER BY u.created_at DESC";

        $stmt = $db->prepare($query);
        $stmt->execute();
        $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

        sendResponse(true, 'Customers retrieved', ['customers' => $customers]);

    } catch (PDOException $e) {
        sendResponse(false, 'Database error: ' . $e->getMessage(), null, 500);
    }
}

/**
 * Get all categories for admin
 */
function getCategories($db) {
    try {
        $query = "SELECT c.*, COUNT(p.product_id) as product_count
                  FROM categories c
                  LEFT JOIN products p ON c.category_id = p.category_id AND p.status = 'ACTIVE'
                  GROUP BY c.category_id
                  ORDER BY c.category_name ASC";

        $stmt = $db->prepare($query);
        $stmt->execute();
        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

        sendResponse(true, 'Categories retrieved', ['categories' => $categories]);

    } catch (PDOException $e) {
        sendResponse(false, 'Database error: ' . $e->getMessage(), null, 500);
    }
}

/**
 * Get reports and analytics
 */
function getReports($db) {
    try {
        $reports = [];

        // Sales by month (last 12 months)
        $query = "SELECT
                    DATE_FORMAT(created_at, '%Y-%m') as month,
                    COUNT(*) as order_count,
                    SUM(final_amount) as revenue
                  FROM orders
                  WHERE payment_status = 'PAID'
                  AND created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
                  GROUP BY DATE_FORMAT(created_at, '%Y-%m')
                  ORDER BY month DESC";

        $stmt = $db->prepare($query);
        $stmt->execute();
        $reports['monthly_sales'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Top selling products
        $query = "SELECT
                    p.product_name,
                    SUM(oi.quantity) as total_sold,
                    SUM(oi.subtotal) as total_revenue
                  FROM order_items oi
                  JOIN products p ON oi.product_id = p.product_id
                  JOIN orders o ON oi.order_id = o.order_id
                  WHERE o.payment_status = 'PAID'
                  GROUP BY p.product_id, p.product_name
                  ORDER BY total_sold DESC
                  LIMIT 10";

        $stmt = $db->prepare($query);
        $stmt->execute();
        $reports['top_products'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Order status distribution
        $query = "SELECT order_status, COUNT(*) as count
                  FROM orders
                  GROUP BY order_status";

        $stmt = $db->prepare($query);
        $stmt->execute();
        $reports['order_status'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        sendResponse(true, 'Reports retrieved', $reports);

    } catch (PDOException $e) {
        sendResponse(false, 'Database error: ' . $e->getMessage(), null, 500);
    }
}

/**
 * Add new product
 */
function addProduct($db) {
    // For file uploads, use $_POST instead of getRequestBody()
    $data = !empty($_POST) ? $_POST : getRequestBody();

    // Validate required fields
    $required = ['product_name', 'category_id', 'price', 'stock_quantity'];
    $missing = validateRequired($data, $required);

    if (!empty($missing)) {
        sendResponse(false, 'Missing required fields: ' . implode(', ', $missing), null, 400);
    }

    $imageUrl = 'image/placeholder.png'; // Default image

    // Check if category exists before proceeding
    $catStmt = $db->prepare("SELECT category_id FROM categories WHERE category_id = :cat_id");
    $catStmt->execute([':cat_id' => (int)$data['category_id']]);
    if ($catStmt->rowCount() === 0) {
        sendResponse(false, 'Invalid category selected. Category does not exist.', null, 400);
    }

    // Handle File Upload
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === 0) {
        $file = $_FILES['product_image'];
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        
        if (in_array($file['type'], $allowedTypes)) {
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $fileName = uniqid('prod_') . '.' . $extension;
            $uploadPath = '../image/' . $fileName;
            
            if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                $imageUrl = 'image/' . $fileName;
            }
        }
    }

    try {
        $query = "INSERT INTO products
                  (product_name, description, category_id, price, stock_quantity, image_url)
                  VALUES (:product_name, :description, :category_id, :price, :stock_quantity, :image_url)";

        $stmt = $db->prepare($query);
        $stmt->execute([
            ':product_name' => sanitizeInput($data['product_name']),
            ':description' => isset($data['description']) ? sanitizeInput($data['description']) : '',
            ':category_id' => (int)$data['category_id'],
            ':price' => (float)$data['price'],
            ':stock_quantity' => (int)$data['stock_quantity'],
            ':image_url' => $imageUrl
        ]);

        $productId = $db->lastInsertId();
        sendResponse(true, 'Product added successfully', ['product_id' => $productId], 201);

    } catch (PDOException $e) {
        sendResponse(false, 'Database error: ' . $e->getMessage(), null, 500);
    }
}

/**
 * Update product
 */
function updateProduct($db) {
    // Handle both JSON and Multipart/form-data
    $data = !empty($_POST) ? $_POST : getRequestBody();

    if (!isset($data['product_id'])) {
        sendResponse(false, 'Product ID is required', null, 400);
    }

    $productId = (int)$data['product_id'];

    // Check if product exists
    $stmt = $db->prepare("SELECT product_id, image_url FROM products WHERE product_id = :product_id");
    $stmt->execute([':product_id' => $productId]);
    $existingProduct = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$existingProduct) {
        sendResponse(false, 'Product not found', null, 404);
    }

    // Build update query
    $updates = [];
    $params = [':product_id' => $productId];

    $allowedFields = ['product_name', 'description', 'category_id', 'price', 'stock_quantity', 'status'];
    foreach ($allowedFields as $field) {
        if (isset($data[$field])) {
            $updates[] = "$field = :$field";
            $params[":$field"] = sanitizeInput($data[$field]);
        }
    }

    // Handle Image Upload if provided
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === 0) {
        $file = $_FILES['product_image'];
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        
        if (in_array($file['type'], $allowedTypes)) {
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $fileName = uniqid('prod_') . '.' . $extension;
            $uploadPath = '../image/' . $fileName;
            
            if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                $imageUrl = 'image/' . $fileName;
                $updates[] = "image_url = :image_url";
                $params[':image_url'] = $imageUrl;
            }
        }
    }

    if (empty($updates)) {
        sendResponse(false, 'No fields to update', null, 400);
    }

    try {
        $query = "UPDATE products SET " . implode(', ', $updates) . " WHERE product_id = :product_id";
        $stmt = $db->prepare($query);
        $stmt->execute($params);

        sendResponse(true, 'Product updated successfully');

    } catch (PDOException $e) {
        sendResponse(false, 'Database error: ' . $e->getMessage(), null, 500);
    }
}

/**
 * Delete product
 */
function deleteProduct($db) {
    if (!isset($_GET['id'])) {
        sendResponse(false, 'Product ID is required', null, 400);
    }

    $productId = (int)$_GET['id'];

    try {
        // Check if product has orders
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM order_items WHERE product_id = :product_id");
        $stmt->execute([':product_id' => $productId]);
        $orderCount = $stmt->fetch()['count'];

        if ($orderCount > 0) {
            // Soft delete - mark as inactive
            $stmt = $db->prepare("UPDATE products SET status = 'INACTIVE' WHERE product_id = :product_id");
            $stmt->execute([':product_id' => $productId]);
            sendResponse(true, 'Product marked as inactive (has existing orders)');
        } else {
            // Hard delete
            $stmt = $db->prepare("DELETE FROM products WHERE product_id = :product_id");
            $stmt->execute([':product_id' => $productId]);
            sendResponse(true, 'Product deleted successfully');
        }

    } catch (PDOException $e) {
        sendResponse(false, 'Database error: ' . $e->getMessage(), null, 500);
    }
}

/**
 * Update order status
 */
function updateOrder($db) {
    $data = getRequestBody();

    if (!isset($data['order_id']) || !isset($data['order_status'])) {
        sendResponse(false, 'Order ID and status are required', null, 400);
    }

    $orderId = (int)$data['order_id'];
    $status = sanitizeInput($data['order_status']);

    $validStatuses = ['PENDING', 'CONFIRMED', 'PROCESSING', 'SHIPPED', 'DELIVERED', 'CANCELLED'];

    if (!in_array($status, $validStatuses)) {
        sendResponse(false, 'Invalid order status', null, 400);
    }

    try {
        $stmt = $db->prepare("UPDATE orders SET order_status = :status WHERE order_id = :order_id");
        $stmt->execute([
            ':status' => $status,
            ':order_id' => $orderId
        ]);

        if ($stmt->rowCount() > 0) {
            sendResponse(true, 'Order status updated successfully');
        } else {
            sendResponse(false, 'Order not found', null, 404);
        }

    } catch (PDOException $e) {
        sendResponse(false, 'Database error: ' . $e->getMessage(), null, 500);
    }
}

/**
 * Update customer status
 */
function updateCustomer($db) {
    $data = getRequestBody();

    if (!isset($data['user_id']) || !isset($data['status'])) {
        sendResponse(false, 'User ID and status are required', null, 400);
    }

    $userId = (int)$data['user_id'];
    $status = sanitizeInput($data['status']);

    $validStatuses = ['ACTIVE', 'INACTIVE', 'BLOCKED'];

    if (!in_array($status, $validStatuses)) {
        sendResponse(false, 'Invalid user status', null, 400);
    }

    try {
        $stmt = $db->prepare("UPDATE users SET status = :status WHERE user_id = :user_id AND role = 'CUSTOMER'");
        $stmt->execute([
            ':status' => $status,
            ':user_id' => $userId
        ]);

        if ($stmt->rowCount() > 0) {
            sendResponse(true, 'Customer status updated successfully');
        } else {
            sendResponse(false, 'Customer not found', null, 404);
        }

    } catch (PDOException $e) {
        sendResponse(false, 'Database error: ' . $e->getMessage(), null, 500);
    }
}

/**
 * Add new category
 */
function addCategory($db) {
    $data = getRequestBody();

    if (!isset($data['category_name'])) {
        sendResponse(false, 'Category name is required', null, 400);
    }

    $categoryName = sanitizeInput($data['category_name']);
    $description = isset($data['description']) ? sanitizeInput($data['description']) : '';

    try {
        $stmt = $db->prepare("INSERT INTO categories (category_name, description) VALUES (:name, :description)");
        $stmt->execute([
            ':name' => $categoryName,
            ':description' => $description
        ]);

        $categoryId = $db->lastInsertId();

        sendResponse(true, 'Category added successfully', ['category_id' => $categoryId], 201);

    } catch (PDOException $e) {
        if ($e->getCode() == 23000) { // Duplicate entry
            sendResponse(false, 'Category name already exists', null, 400);
        }
        sendResponse(false, 'Database error: ' . $e->getMessage(), null, 500);
    }
}

/**
 * Update category
 */
function updateCategory($db) {
    $data = getRequestBody();

    if (!isset($data['category_id'])) {
        sendResponse(false, 'Category ID is required', null, 400);
    }

    $categoryId = (int)$data['category_id'];

    // Check if category exists
    $stmt = $db->prepare("SELECT category_id FROM categories WHERE category_id = :category_id");
    $stmt->execute([':category_id' => $categoryId]);

    if ($stmt->rowCount() === 0) {
        sendResponse(false, 'Category not found', null, 404);
    }

    // Build update query
    $updates = [];
    $params = [':category_id' => $categoryId];

    if (isset($data['category_name'])) {
        $updates[] = "category_name = :category_name";
        $params[':category_name'] = sanitizeInput($data['category_name']);
    }

    if (isset($data['description'])) {
        $updates[] = "description = :description";
        $params[':description'] = sanitizeInput($data['description']);
    }

    if (isset($data['status'])) {
        $updates[] = "status = :status";
        $params[':status'] = sanitizeInput($data['status']);
    }

    if (empty($updates)) {
        sendResponse(false, 'No fields to update', null, 400);
    }

    try {
        $query = "UPDATE categories SET " . implode(', ', $updates) . " WHERE category_id = :category_id";
        $stmt = $db->prepare($query);
        $stmt->execute($params);

        sendResponse(true, 'Category updated successfully');

    } catch (PDOException $e) {
        sendResponse(false, 'Database error: ' . $e->getMessage(), null, 500);
    }
}

/**
 * Delete category
 */
function deleteCategory($db) {
    if (!isset($_GET['id'])) {
        sendResponse(false, 'Category ID is required', null, 400);
    }

    $categoryId = (int)$_GET['id'];

    try {
        // Check if category has products
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM products WHERE category_id = :category_id");
        $stmt->execute([':category_id' => $categoryId]);
        $productCount = $stmt->fetch()['count'];

        if ($productCount > 0) {
            sendResponse(false, 'Cannot delete category with existing products', null, 400);
        }

        $stmt = $db->prepare("DELETE FROM categories WHERE category_id = :category_id");
        $stmt->execute([':category_id' => $categoryId]);

        if ($stmt->rowCount() > 0) {
            sendResponse(true, 'Category deleted successfully');
        } else {
            sendResponse(false, 'Category not found', null, 404);
        }

    } catch (PDOException $e) {
        sendResponse(false, 'Database error: ' . $e->getMessage(), null, 500);
    }
}
?>