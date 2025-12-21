Z<?php
/**
 * Reset Admin Password
 */

require_once 'database.php';

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    die('Database connection failed');
}

$username = 'admin';
$newPassword = 'Admin@123';
$passwordHash = password_hash($newPassword, PASSWORD_BCRYPT);

$query = "UPDATE users SET password_hash = :password_hash WHERE username = :username";
$stmt = $db->prepare($query);
$stmt->bindParam(':username', $username);
$stmt->bindParam(':password_hash', $passwordHash);

if ($stmt->execute()) {
    echo "<h2 style='color: green;'>✅ Admin password reset successfully!</h2>";
    echo "<p><strong>Username:</strong> admin</p>";
    echo "<p><strong>New Password:</strong> Admin@123</p>";
    echo "<p><a href='login.html'>Go to Login</a></p>";
} else {
    echo "<h2 style='color: red;'>❌ Error resetting password</h2>";
}
?>
