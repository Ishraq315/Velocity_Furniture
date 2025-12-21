<?php
/**
 * User Authentication API
 * File: api/auth.php
 */

require_once '../database.php';

// Set CORS headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

switch ($method) {
    case 'POST':
        if ($action === 'register') {
            registerUser($db);
        } elseif ($action === 'login') {
            loginUser($db);
        } else {
            sendResponse(false, 'Invalid action', null, 400);
        }
        break;
        
    case 'GET':
        if ($action === 'profile') {
            getUserProfile($db);
        } elseif ($action === 'verify') {
            verifyUserToken();
        } else {
            sendResponse(false, 'Invalid action', null, 400);
        }
        break;
        
    case 'PUT':
        if ($action === 'update-profile') {
            updateUserProfile($db);
        } elseif ($action === 'change-password') {
            changePassword($db);
        } else {
            sendResponse(false, 'Invalid action', null, 400);
        }
        break;
        
    default:
        sendResponse(false, 'Method not allowed', null, 405);
}

/**
 * Register new user
 */
function registerUser($db) {
    $data = getRequestBody();
    
    // Validate required fields
    $required = ['username', 'email', 'password', 'full_name', 'phone'];
    $missing = validateRequired($data, $required);
    
    if (!empty($missing)) {
        sendResponse(false, 'Missing required fields: ' . implode(', ', $missing), null, 400);
    }
    
    // Sanitize inputs
    $username = sanitizeInput($data['username']);
    $email = sanitizeInput($data['email']);
    $full_name = sanitizeInput($data['full_name']);
    $phone = sanitizeInput($data['phone']);
    $password = $data['password'];
    
    // Validate email
    if (!validateEmail($email)) {
        sendResponse(false, 'Invalid email format', null, 400);
    }
    
    // Validate password length
    if (strlen($password) < 8) {
        sendResponse(false, 'Password must be at least 8 characters', null, 400);
    }
    
    // Validate phone (Bangladesh format)
    if (!preg_match('/^01[0-9]{9}$/', $phone)) {
        sendResponse(false, 'Invalid phone number format', null, 400);
    }
    
    // Check if username already exists
    $query = "SELECT user_id FROM users WHERE username = :username";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':username', $username);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        sendResponse(false, 'Username already exists', null, 400);
    }
    
    // Check if email already exists
    $query = "SELECT user_id FROM users WHERE email = :email";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':email', $email);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        sendResponse(false, 'Email already registered', null, 400);
    }
    
    // Hash password
    $password_hash = hashPassword($password);
    
    // Insert user
    $query = "INSERT INTO users (username, email, password_hash, full_name, phone) 
              VALUES (:username, :email, :password_hash, :full_name, :phone)";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':username', $username);
    $stmt->bindParam(':email', $email);
    $stmt->bindParam(':password_hash', $password_hash);
    $stmt->bindParam(':full_name', $full_name);
    $stmt->bindParam(':phone', $phone);
    
    if ($stmt->execute()) {
        $user_id = $db->lastInsertId();
        
        // Generate token
        $token = generateToken($user_id, 'CUSTOMER');
        
        sendResponse(true, 'Registration successful', [
            'user_id' => $user_id,
            'username' => $username,
            'email' => $email,
            'full_name' => $full_name,
            'role' => 'CUSTOMER',
            'token' => $token
        ], 201);
    } else {
        sendResponse(false, 'Registration failed', null, 500);
    }
}

/**
 * Login user
 */
function loginUser($db) {
    $data = getRequestBody();
    
    // Validate required fields
    if (!isset($data['username']) || !isset($data['password'])) {
        sendResponse(false, 'Username and password are required', null, 400);
    }
    
    $username = sanitizeInput($data['username']);
    $password = $data['password'];
    
    // Get user by username or email
    $query = "SELECT user_id, username, email, password_hash, full_name, phone, role, status 
              FROM users 
              WHERE (username = :username OR email = :username_email) AND status = 'ACTIVE'";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':username', $username);
    $stmt->bindParam(':username_email', $username);
    $stmt->execute();
    
    if ($stmt->rowCount() === 0) {
        sendResponse(false, 'Invalid username or password', null, 401);
    }
    
    $user = $stmt->fetch();
    
    // Verify password
    if (!verifyPassword($password, $user['password_hash'])) {
        sendResponse(false, 'Invalid username or password', null, 401);
    }
    
    // Update last login
    $updateQuery = "UPDATE users SET last_login = NOW() WHERE user_id = :user_id";
    $updateStmt = $db->prepare($updateQuery);
    $updateStmt->bindParam(':user_id', $user['user_id']);
    $updateStmt->execute();
    
    // Generate token
    $token = generateToken($user['user_id'], $user['role']);
    
    sendResponse(true, 'Login successful', [
        'user_id' => $user['user_id'],
        'username' => $user['username'],
        'email' => $user['email'],
        'full_name' => $user['full_name'],
        'phone' => $user['phone'],
        'role' => $user['role'],
        'token' => $token
    ]);
}

/**
 * Get user profile
 */
function getUserProfile($db) {
    $user = requireAuth();
    
    $query = "SELECT user_id, username, email, full_name, phone, role, status, created_at, last_login 
              FROM users 
              WHERE user_id = :user_id";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user['user_id']);
    $stmt->execute();
    
    if ($stmt->rowCount() === 0) {
        sendResponse(false, 'User not found', null, 404);
    }
    
    $userData = $stmt->fetch();
    sendResponse(true, 'Profile retrieved successfully', $userData);
}

/**
 * Verify token
 */
function verifyUserToken() {
    $user = requireAuth();
    sendResponse(true, 'Token is valid', [
        'user_id' => $user['user_id'],
        'role' => $user['role']
    ]);
}

/**
 * Update user profile
 */
function updateUserProfile($db) {
    $user = requireAuth();
    $data = getRequestBody();
    
    $updates = [];
    $params = [':user_id' => $user['user_id']];
    
    if (isset($data['full_name'])) {
        $updates[] = "full_name = :full_name";
        $params[':full_name'] = sanitizeInput($data['full_name']);
    }
    
    if (isset($data['phone'])) {
        $phone = sanitizeInput($data['phone']);
        if (!preg_match('/^01[0-9]{9}$/', $phone)) {
            sendResponse(false, 'Invalid phone number format', null, 400);
        }
        $updates[] = "phone = :phone";
        $params[':phone'] = $phone;
    }
    
    if (isset($data['email'])) {
        $email = sanitizeInput($data['email']);
        if (!validateEmail($email)) {
            sendResponse(false, 'Invalid email format', null, 400);
        }
        
        // Check if email already exists for another user
        $checkQuery = "SELECT user_id FROM users WHERE email = :email AND user_id != :user_id";
        $checkStmt = $db->prepare($checkQuery);
        $checkStmt->bindParam(':email', $email);
        $checkStmt->bindParam(':user_id', $user['user_id']);
        $checkStmt->execute();
        
        if ($checkStmt->rowCount() > 0) {
            sendResponse(false, 'Email already registered', null, 400);
        }
        
        $updates[] = "email = :email";
        $params[':email'] = $email;
    }
    
    if (empty($updates)) {
        sendResponse(false, 'No fields to update', null, 400);
    }
    
    $query = "UPDATE users SET " . implode(', ', $updates) . " WHERE user_id = :user_id";
    $stmt = $db->prepare($query);
    
    if ($stmt->execute($params)) {
        sendResponse(true, 'Profile updated successfully');
    } else {
        sendResponse(false, 'Update failed', null, 500);
    }
}

/**
 * Change password
 */
function changePassword($db) {
    $user = requireAuth();
    $data = getRequestBody();
    
    if (!isset($data['current_password']) || !isset($data['new_password'])) {
        sendResponse(false, 'Current password and new password are required', null, 400);
    }
    
    // Get current password hash
    $query = "SELECT password_hash FROM users WHERE user_id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user['user_id']);
    $stmt->execute();
    $userData = $stmt->fetch();
    
    // Verify current password
    if (!verifyPassword($data['current_password'], $userData['password_hash'])) {
        sendResponse(false, 'Current password is incorrect', null, 400);
    }
    
    // Validate new password
    if (strlen($data['new_password']) < 8) {
        sendResponse(false, 'New password must be at least 8 characters', null, 400);
    }
    
    // Hash new password
    $new_password_hash = hashPassword($data['new_password']);
    
    // Update password
    $updateQuery = "UPDATE users SET password_hash = :password_hash WHERE user_id = :user_id";
    $updateStmt = $db->prepare($updateQuery);
    $updateStmt->bindParam(':password_hash', $new_password_hash);
    $updateStmt->bindParam(':user_id', $user['user_id']);
    
    if ($updateStmt->execute()) {
        sendResponse(true, 'Password changed successfully');
    } else {
        sendResponse(false, 'Password change failed', null, 500);
    }
}
?>