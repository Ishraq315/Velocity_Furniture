<?php
/**
 * Database Configuration for VELOCITY Furniture Shop
 */

class Database {
    private $host = "localhost";
    private $db_name = "velocity_furniture";
    private $username = "root";
    private $password = "";
    private $charset = "utf8mb4";
    
    public $conn;
    
    public function getConnection() {
        $this->conn = null;
        
        try {
            $dsn = "mysql:host={$this->host};dbname={$this->db_name};charset={$this->charset}";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            
            $this->conn = new PDO($dsn, $this->username, $this->password, $options);
            
        } catch(PDOException $exception) {
            error_log("Connection error: " . $exception->getMessage());
            return null;
        }
        
        return $this->conn;
    }
    
    public function closeConnection() {
        $this->conn = null;
    }
}

/**
 * Set CORS headers
 */
function setCorsHeaders() {
    header("Access-Control-Allow-Origin: *");
    header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type, Authorization");
    header("Content-Type: application/json");

    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(200);
        exit();
    }
}

// Call it by default to ensure all API requests have correct headers
setCorsHeaders();

/**
 * Send JSON response
 */
function sendResponse($success, $message, $data = null, $statusCode = 200) {
    http_response_code($statusCode);
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    exit();
}

/**
 * Validate required fields
 */
function validateRequired($data, $fields) {
    $missing = [];
    foreach ($fields as $field) {
        if (!isset($data[$field]) || empty(trim($data[$field]))) {
            $missing[] = $field;
        }
    }
    return $missing;
}

/**
 * Sanitize input
 */
function sanitizeInput($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Validate email
 */
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Hash password
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT);
}

/**
 * Verify password
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Generate token
 */
function generateToken($userId, $role) {
    $payload = [
        'user_id' => $userId,
        'role' => $role,
        'exp' => time() + (24 * 60 * 60)
    ];
    return base64_encode(json_encode($payload));
}

/**
 * Verify token
 */
function verifyToken($token) {
    try {
        $decoded = json_decode(base64_decode($token), true);
        if ($decoded['exp'] < time()) {
            return false;
        }
        return $decoded;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Get request body
 */
function getRequestBody() {
    return json_decode(file_get_contents("php://input"), true);
}

/**
 * Require authenticated user from Bearer token
 * Returns decoded payload or exits with 401
 */
function requireAuth() {
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? null;

    if (!$authHeader || stripos($authHeader, 'Bearer ') !== 0) {
        sendResponse(false, 'Unauthorized', null, 401);
    }

    $token = trim(str_ireplace('Bearer', '', $authHeader));
    $user = verifyToken($token);

    if (!$user || !isset($user['user_id'])) {
        sendResponse(false, 'Invalid or expired token', null, 401);
    }

    return $user;
}

/**
 * Require admin role
 */
function requireAdmin() {
    $user = requireAuth();
    if (!isset($user['role']) || strtoupper($user['role']) !== 'ADMIN') {
        sendResponse(false, 'Admin access required', null, 403);
    }
    return $user;
}

/**
 * Generate unique order number
 */
function generateOrderNumber() {
    $random = bin2hex(random_bytes(3));
    return 'ORD-' . date('Ymd') . '-' . strtoupper($random);
}
?>