<?php
/**
 * Products API
 * File: api/products.php
 */

require_once '../database.php';

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    sendResponse(false, 'Database connection failed', null, 500);
}

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

switch ($method) {
    case 'GET':
        if ($action === 'list') {
            getProducts($db);
        } elseif ($action === 'detail') {
            getProductDetail($db);
        } elseif ($action === 'search') {
            searchProducts($db);
        } elseif ($action === 'categories') {
            getCategories($db);
        } else {
            getProducts($db);
        }
        break;
        
    case 'POST':
        if ($action === 'create') {
            createProduct($db);
        } else {
            sendResponse(false, 'Invalid action', null, 400);
        }
        break;
        
    case 'PUT':
        if ($action === 'update') {
            updateProduct($db);
        } else {
            sendResponse(false, 'Invalid action', null, 400);
        }
        break;
        
    case 'DELETE':
        if ($action === 'delete') {
            deleteProduct($db);
        } else {
            sendResponse(false, 'Invalid action', null, 400);
        }
        break;
        
    default:
        sendResponse(false, 'Method not allowed', null, 405);
}

/**
 * Get all products with filters
 */
function getProducts($db) {
    $category_id = isset($_GET['category_id']) ? intval($_GET['category_id']) : null;
    $min_price = isset($_GET['min_price']) ? floatval($_GET['min_price']) : null;
    $max_price = isset($_GET['max_price']) ? floatval($_GET['max_price']) : null;
    $sort_by = isset($_GET['sort_by']) ? $_GET['sort_by'] : 'product_id';
    $sort_order = isset($_GET['sort_order']) ? $_GET['sort_order'] : 'ASC';
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 50;
    $offset = isset($_GET['offset']) ? intval($_GET['offset']) : 0;
    
    // Build query
    $query = "SELECT p.*, c.category_name 
              FROM products p 
              LEFT JOIN categories c ON p.category_id = c.category_id 
              WHERE p.status = 'ACTIVE'";
    
    $params = [];
    
    if ($category_id) {
        $query .= " AND p.category_id = :category_id";
        $params[':category_id'] = $category_id;
    }
    
    if ($min_price) {
        $query .= " AND p.price >= :min_price";
        $params[':min_price'] = $min_price;
    }
    
    if ($max_price) {
        $query .= " AND p.price <= :max_price";
        $params[':max_price'] = $max_price;
    }
    
    // Sanitize sort parameters
    $allowed_sort = ['product_id', 'product_name', 'price', 'created_at', 'views'];
    $sort_by = in_array($sort_by, $allowed_sort) ? $sort_by : 'product_id';
    $sort_order = strtoupper($sort_order) === 'DESC' ? 'DESC' : 'ASC';
    
    $query .= " ORDER BY p.$sort_by $sort_order LIMIT :limit OFFSET :offset";
    
    $stmt = $db->prepare($query);
    
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    
    $products = $stmt->fetchAll();
    
    // Get total count
    $countQuery = "SELECT COUNT(*) as total FROM products p WHERE p.status = 'ACTIVE'";
    $countParams = [];
    
    if ($category_id) {
        $countQuery .= " AND p.category_id = :category_id";
        $countParams[':category_id'] = $category_id;
    }
    
    if ($min_price) {
        $countQuery .= " AND p.price >= :min_price";
        $countParams[':min_price'] = $min_price;
    }
    
    if ($max_price) {
        $countQuery .= " AND p.price <= :max_price";
        $countParams[':max_price'] = $max_price;
    }
    
    $countStmt = $db->prepare($countQuery);
    foreach ($countParams as $key => $value) {
        $countStmt->bindValue($key, $value);
    }
    $countStmt->execute();
    $totalCount = $countStmt->fetch()['total'];
    
    sendResponse(true, 'Products retrieved successfully', [
        'products' => $products,
        'total' => $totalCount,
        'limit' => $limit,
        'offset' => $offset
    ]);
}

/**
 * Get product detail by ID
 */
function getProductDetail($db) {
    if (!isset($_GET['id'])) {
        sendResponse(false, 'Product ID is required', null, 400);
    }
    
    $product_id = intval($_GET['id']);
    
    $query = "SELECT p.*, c.category_name 
              FROM products p 
              LEFT JOIN categories c ON p.category_id = c.category_id 
              WHERE p.product_id = :product_id";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':product_id', $product_id, PDO::PARAM_INT);
    $stmt->execute();
    
    if ($stmt->rowCount() === 0) {
        sendResponse(false, 'Product not found', null, 404);
    }
    
    $product = $stmt->fetch();
    
    // Increment view count
    $updateQuery = "UPDATE products SET views = views + 1 WHERE product_id = :product_id";
    $updateStmt = $db->prepare($updateQuery);
    $updateStmt->bindParam(':product_id', $product_id, PDO::PARAM_INT);
    $updateStmt->execute();
    
    // Get product reviews
    $reviewQuery = "SELECT r.*, u.full_name, u.username 
                    FROM reviews r 
                    LEFT JOIN users u ON r.user_id = u.user_id 
                    WHERE r.product_id = :product_id AND r.status = 'APPROVED' 
                    ORDER BY r.created_at DESC";
    $reviewStmt = $db->prepare($reviewQuery);
    $reviewStmt->bindParam(':product_id', $product_id, PDO::PARAM_INT);
    $reviewStmt->execute();
    $reviews = $reviewStmt->fetchAll();
    
    // Calculate average rating
    $avgQuery = "SELECT AVG(rating) as avg_rating, COUNT(*) as total_reviews 
                 FROM reviews 
                 WHERE product_id = :product_id AND status = 'APPROVED'";
    $avgStmt = $db->prepare($avgQuery);
    $avgStmt->bindParam(':product_id', $product_id, PDO::PARAM_INT);
    $avgStmt->execute();
    $ratingData = $avgStmt->fetch();
    
    $product['avg_rating'] = $ratingData['avg_rating'] ? round($ratingData['avg_rating'], 1) : 0;
    $product['total_reviews'] = $ratingData['total_reviews'];
    $product['reviews'] = $reviews;
    
    sendResponse(true, 'Product details retrieved successfully', $product);
}

/**
 * Search products
 */
function searchProducts($db) {
    if (!isset($_GET['q'])) {
        sendResponse(false, 'Search query is required', null, 400);
    }
    
    $search = '%' . sanitizeInput($_GET['q']) . '%';
    
    $query = "SELECT p.*, c.category_name 
              FROM products p 
              LEFT JOIN categories c ON p.category_id = c.category_id 
              WHERE p.status = 'ACTIVE' 
              AND (p.product_name LIKE :search OR p.description LIKE :search)
              ORDER BY p.product_name ASC
              LIMIT 20";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':search', $search);
    $stmt->execute();
    
    $products = $stmt->fetchAll();
    
    sendResponse(true, 'Search completed', [
        'products' => $products,
        'count' => count($products)
    ]);
}

/**
 * Get all categories
 */
function getCategories($db) {
    $query = "SELECT c.*, COUNT(p.product_id) as product_count 
              FROM categories c 
              LEFT JOIN products p ON c.category_id = p.category_id AND p.status = 'ACTIVE'
              WHERE c.status = 'ACTIVE'
              GROUP BY c.category_id
              ORDER BY c.category_name ASC";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    
    $categories = $stmt->fetchAll();
    
    sendResponse(true, 'Categories retrieved successfully', $categories);
}

/**
 * Create new product (Admin only)
 */
function createProduct($db) {
    $user = requireAdmin();
    $data = getRequestBody();
    
    // Validate required fields
    $required = ['product_name', 'category_id', 'price', 'stock_quantity'];
    $missing = validateRequired($data, $required);
    
    if (!empty($missing)) {
        sendResponse(false, 'Missing required fields: ' . implode(', ', $missing), null, 400);
    }
    
    $product_name = sanitizeInput($data['product_name']);
    $description = isset($data['description']) ? sanitizeInput($data['description']) : '';
    $category_id = intval($data['category_id']);
    $price = floatval($data['price']);
    $stock_quantity = intval($data['stock_quantity']);
    $image_url = isset($data['image_url']) ? sanitizeInput($data['image_url']) : '';
    
    // Validate price and stock
    if ($price <= 0) {
        sendResponse(false, 'Price must be greater than 0', null, 400);
    }
    
    if ($stock_quantity < 0) {
        sendResponse(false, 'Stock quantity cannot be negative', null, 400);
    }
    
    // Insert product
    $query = "INSERT INTO products (product_name, description, category_id, price, stock_quantity, image_url) 
              VALUES (:product_name, :description, :category_id, :price, :stock_quantity, :image_url)";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':product_name', $product_name);
    $stmt->bindParam(':description', $description);
    $stmt->bindParam(':category_id', $category_id);
    $stmt->bindParam(':price', $price);
    $stmt->bindParam(':stock_quantity', $stock_quantity);
    $stmt->bindParam(':image_url', $image_url);
    
    if ($stmt->execute()) {
        $product_id = $db->lastInsertId();
        sendResponse(true, 'Product created successfully', ['product_id' => $product_id], 201);
    } else {
        sendResponse(false, 'Failed to create product', null, 500);
    }
}

/**
 * Update product (Admin only)
 */
function updateProduct($db) {
    $user = requireAdmin();
    $data = getRequestBody();
    
    if (!isset($data['product_id'])) {
        sendResponse(false, 'Product ID is required', null, 400);
    }
    
    $product_id = intval($data['product_id']);
    
    // Check if product exists
    $checkQuery = "SELECT product_id FROM products WHERE product_id = :product_id";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->bindParam(':product_id', $product_id);
    $checkStmt->execute();
    
    if ($checkStmt->rowCount() === 0) {
        sendResponse(false, 'Product not found', null, 404);
    }
    
    $updates = [];
    $params = [':product_id' => $product_id];
    
    if (isset($data['product_name'])) {
        $updates[] = "product_name = :product_name";
        $params[':product_name'] = sanitizeInput($data['product_name']);
    }
    
    if (isset($data['description'])) {
        $updates[] = "description = :description";
        $params[':description'] = sanitizeInput($data['description']);
    }
    
    if (isset($data['category_id'])) {
        $updates[] = "category_id = :category_id";
        $params[':category_id'] = intval($data['category_id']);
    }
    
    if (isset($data['price'])) {
        $price = floatval($data['price']);
        if ($price <= 0) {
            sendResponse(false, 'Price must be greater than 0', null, 400);
        }
        $updates[] = "price = :price";
        $params[':price'] = $price;
    }
    
    if (isset($data['stock_quantity'])) {
        $updates[] = "stock_quantity = :stock_quantity";
        $params[':stock_quantity'] = intval($data['stock_quantity']);
    }
    
    if (isset($data['image_url'])) {
        $updates[] = "image_url = :image_url";
        $params[':image_url'] = sanitizeInput($data['image_url']);
    }
    
    if (isset($data['status'])) {
        $updates[] = "status = :status";
        $params[':status'] = sanitizeInput($data['status']);
    }
    
    if (empty($updates)) {
        sendResponse(false, 'No fields to update', null, 400);
    }
    
    $query = "UPDATE products SET " . implode(', ', $updates) . " WHERE product_id = :product_id";
    $stmt = $db->prepare($query);
    
    if ($stmt->execute($params)) {
        sendResponse(true, 'Product updated successfully');
    } else {
        sendResponse(false, 'Failed to update product', null, 500);
    }
}

/**
 * Delete product (Admin only)
 */
function deleteProduct($db) {
    $user = requireAdmin();
    
    if (!isset($_GET['id'])) {
        sendResponse(false, 'Product ID is required', null, 400);
    }
    
    $product_id = intval($_GET['id']);
    
    $query = "DELETE FROM products WHERE product_id = :product_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':product_id', $product_id);
    
    if ($stmt->execute()) {
        if ($stmt->rowCount() > 0) {
            sendResponse(true, 'Product deleted successfully');
        } else {
            sendResponse(false, 'Product not found', null, 404);
        }
    } else {
        sendResponse(false, 'Failed to delete product', null, 500);
    }
}
?>