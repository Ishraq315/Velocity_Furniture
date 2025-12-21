<?php
/**
 * Create Admin User
 */

require_once 'database.php';

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    die('Database connection failed');
}

// Check if admin already exists
$query = "SELECT user_id FROM users WHERE username = 'admin' LIMIT 1";
$stmt = $db->prepare($query);
$stmt->execute();

if ($stmt->rowCount() > 0) {
    echo "Admin user already exists!";
    exit;
}

// Create admin user
$username = 'admin';
$email = 'admin@velocity.com';
$password = 'Admin@123';
$full_name = 'Administrator';
$phone = '01000000000';
$role = 'ADMIN';
$status = 'ACTIVE';

$password_hash = password_hash($password, PASSWORD_BCRYPT);

$query = "INSERT INTO users (username, email, password_hash, full_name, phone, role, status) 
          VALUES (:username, :email, :password_hash, :full_name, :phone, :role, :status)";

$stmt = $db->prepare($query);
$stmt->bindParam(':username', $username);
$stmt->bindParam(':email', $email);
$stmt->bindParam(':password_hash', $password_hash);
$stmt->bindParam(':full_name', $full_name);
$stmt->bindParam(':phone', $phone);
$stmt->bindParam(':role', $role);
$stmt->bindParam(':status', $status);

if ($stmt->execute()) {
    echo "<h2 style='color: green;'>✅ Admin user created successfully!</h2>";
    echo "<p><strong>Username:</strong> admin</p>";
    echo "<p><strong>Password:</strong> Admin@123</p>";
    echo "<p><a href='login.html'>Go to Login</a></p>";
} else {
    echo "<h2 style='color: red;'>❌ Error creating admin user</h2>";
}
?>
