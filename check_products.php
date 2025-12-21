<?php
require_once 'database.php';

try {
    $db = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Check total products
    $stmt = $db->query("SELECT COUNT(*) as total FROM products");
    $count = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "Total products in database: " . $count['total'] . "<br>";

    // List all products
    echo "<br>All products:<br>";
    $stmt = $db->query("SELECT product_id, product_name, price FROM products ORDER BY product_id");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($products as $p) {
        echo $p['product_id'] . ". " . $p['product_name'] . " - ৳" . $p['price'] . "<br>";
    }

    // Now add missing products if any
    echo "<br><br>Adding missing products...<br>";
    
    $missing = [
        ['Office Table', 'Furniture', 'Professional office table', 11000, 'image/officetable.png', 10],
        ['King Size Bed', 'Furniture', 'Comfortable king size bed', 19000, 'image/bed.png', 8],
        ['Queen Size Bed', 'Furniture', 'Elegant queen size bed', 18000, 'image/bed1.png', 12],
        ['Single Bed', 'Furniture', 'Cozy single bed', 17000, 'image/bed3.png', 15],
        ['Book Shelf', 'Furniture', 'Modern book shelf', 12000, 'image/shelf1.png', 20],
        ['Wardrobe Standard', 'Furniture', 'Standard wardrobe cabinet', 18000, 'image/wardrop.png', 7],
        ['Wardrobe Premium', 'Furniture', 'Premium wardrobe cabinet', 20000, 'image/wardrop1.png', 5]
    ];

    $stmt = $db->prepare("INSERT INTO products (product_name, category, description, price, main_image, stock_quantity) VALUES (?, ?, ?, ?, ?, ?)");
    
    $added = 0;
    foreach ($missing as $product) {
        try {
            $stmt->execute($product);
            $added++;
            echo "✅ Added: " . $product[0] . "<br>";
        } catch (Exception $e) {
            echo "⚠️ Already exists or error: " . $product[0] . "<br>";
        }
    }

    echo "<br>Total added: " . $added . "<br>";

    // Final count
    $stmt = $db->query("SELECT COUNT(*) as total FROM products");
    $count = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<br>✅ Total products now: " . $count['total'];

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>
