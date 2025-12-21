<?php
/**
 * Database Setup Script
 * File: setup.php
 * Run this once to initialize the database
 */

$host = "localhost";
$username = "root";
$password = "";
$dbname = "velocity_furniture";

// Create connection without database
$conn = new mysqli($host, $username, $password);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<h2>Setting up VELOCITY Furniture Database...</h2><br>";

// Create database
$sql = "CREATE DATABASE IF NOT EXISTS $dbname";
if ($conn->query($sql) === TRUE) {
    echo "✅ Database created successfully<br>";
} else {
    echo "❌ Error creating database: " . $conn->error . "<br>";
}

// Select database
$conn->select_db($dbname);

// Read schema file
$schema = file_get_contents('schema.sql');

// Execute schema queries
$queries = array_filter(array_map('trim', explode(';', $schema)));

foreach ($queries as $query) {
    if (!empty($query)) {
        if ($conn->query($query) === TRUE) {
            echo "✅ Query executed successfully<br>";
        } else {
            echo "❌ Error executing query: " . $conn->error . "<br>";
        }
    }
}

echo "<h3 style='color: green;'>✅ Database setup completed!</h3>";
echo "<p><a href='http://localhost/Web_furniture/test-api.php'>Go to API Test Page</a></p>";

$conn->close();
?>
