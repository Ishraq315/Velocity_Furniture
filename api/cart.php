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

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

try {
    $database = new Database();
    $db = $database->getConnection();

    if (!$db) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database connection failed']);
        exit();
    }

    switch ($method) {
        case 'GET':
            if ($action === 'get') getCart($db);
            else sendResponse(false, 'Invalid action', null, 400);
            break;
        case 'POST':
            if ($action === 'add') addToCart($db);
            else sendResponse(false, 'Invalid action', null, 400);
            break;
        case 'PUT':
            if ($action === 'update') updateCart($db);
            else sendResponse(false, 'Invalid action', null, 400);
            break;
        case 'DELETE':
            if ($action === 'remove') removeFromCart($db);
            elseif ($action === 'clear') clearCart($db);
            else sendResponse(false, 'Invalid action', null, 400);
            break;
        default:
            sendResponse(false, 'Method not allowed', null, 405);
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}

function getCart($db) {
    try {
        $query = "SELECT c.cart_id, c.quantity, p.product_id, p.product_name, p.price, 
                  p.discount_percentage, (p.price - (p.price * p.discount_percentage / 100)) as final_price,
                  p.main_image, p.stock_quantity, (c.quantity * (p.price - (p.price * p.discount_percentage / 100))) as subtotal
                  FROM cart c JOIN products p ON c.product_id = p.product_id
                  WHERE c.user_id = :user_id AND p.status = 'ACTIVE' ORDER BY c.added_at DESC";
        
        $stmt = $db->prepare($query);
        $stmt->execute([':user_id' => $_SESSION['user_id']]);
        $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $total = array_sum(array_column($cart_items, 'subtotal'));
        sendResponse(true, 'Cart retrieved', ['items' => $cart_items, 'total_items' => count($cart_items), 'total_amount' => $total]);
    } catch (PDOException $e) {
        sendResponse(false, 'Error: ' . $e->getMessage(), null, 500);
    }
}

function addToCart($db) {
    try {
        $data = getRequestBody();
        if (empty($data['product_id']) || empty($data['quantity'])) sendResponse(false, 'Missing fields', null, 400);
        
        $product_id = intval($data['product_id']);
        $quantity = intval($data['quantity']);
        
        $stmt = $db->prepare("SELECT product_id FROM products WHERE product_id = :id AND status = 'ACTIVE'");
        $stmt->execute([':id' => $product_id]);
        if (!$stmt->fetch()) sendResponse(false, 'Product not found', null, 404);
        
        $stmt = $db->prepare("SELECT cart_id, quantity FROM cart WHERE user_id = :user_id AND product_id = :product_id");
        $stmt->execute([':user_id' => $_SESSION['user_id'], ':product_id' => $product_id]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($existing) {
            $stmt = $db->prepare("UPDATE cart SET quantity = :qty WHERE cart_id = :id");
            $stmt->execute([':qty' => $existing['quantity'] + $quantity, ':id' => $existing['cart_id']]);
        } else {
            $stmt = $db->prepare("INSERT INTO cart (user_id, product_id, quantity, added_at) VALUES (:uid, :pid, :qty, NOW())");
            $stmt->execute([':uid' => $_SESSION['user_id'], ':pid' => $product_id, ':qty' => $quantity]);
        }
        sendResponse(true, 'Added to cart');
    } catch (PDOException $e) {
        sendResponse(false, 'Error: ' . $e->getMessage(), null, 500);
    }
}

function updateCart($db) {
    try {
        $data = getRequestBody();
        if (empty($data['product_id']) || empty($data['quantity'])) sendResponse(false, 'Missing fields', null, 400);
        
        $stmt = $db->prepare("UPDATE cart SET quantity = :qty WHERE user_id = :uid AND product_id = :pid");
        $stmt->execute([':qty' => intval($data['quantity']), ':uid' => $_SESSION['user_id'], ':pid' => intval($data['product_id'])]);
        sendResponse(true, 'Cart updated');
    } catch (PDOException $e) {
        sendResponse(false, 'Error: ' . $e->getMessage(), null, 500);
    }
}

function removeFromCart($db) {
    try {
        $cart_id = isset($_GET['cart_id']) ? intval($_GET['cart_id']) : null;
        if (!$cart_id) sendResponse(false, 'Cart ID required', null, 400);
        
        $stmt = $db->prepare("DELETE FROM cart WHERE cart_id = :id AND user_id = :uid");
        $stmt->execute([':id' => $cart_id, ':uid' => $_SESSION['user_id']]);
        sendResponse(true, 'Item removed');
    } catch (PDOException $e) {
        sendResponse(false, 'Error: ' . $e->getMessage(), null, 500);
    }
}

function clearCart($db) {
    try {
        $stmt = $db->prepare("DELETE FROM cart WHERE user_id = :uid");
        $stmt->execute([':uid' => $_SESSION['user_id']]);
        sendResponse(true, 'Cart cleared');
    } catch (PDOException $e) {
        sendResponse(false, 'Error: ' . $e->getMessage(), null, 500);
    }
}


header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Start session
session_start();

// Check authentication
if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

try {
    $database = new Database();
    $db = $database->getConnection();

    if (!$db) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database connection failed']);
        exit();
    }

    switch ($method) {
        case 'GET':
            if ($action === 'get') {
                getCart($db);
            } else {
                sendResponse(false, 'Invalid action', null, 400);
            }
            break;

        case 'POST':
            if ($action === 'add') {
                addToCart($db);
            } else {
                sendResponse(false, 'Invalid action', null, 400);
            }
            break;

        case 'PUT':
            if ($action === 'update') {
                updateCart($db);
            } else {
                sendResponse(false, 'Invalid action', null, 400);
            }
            break;

        case 'DELETE':
            if ($action === 'remove') {
                removeFromCart($db);
            } elseif ($action === 'clear') {
                clearCart($db);
            } else {
                sendResponse(false, 'Invalid action', null, 400);
            }
            break;

        default:
            sendResponse(false, 'Method not allowed', null, 405);
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    exit();
}
?>
