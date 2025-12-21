<?php
require_once 'database.php';

try {
    $db = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $products = [
        ['Office Table', 'Furniture', 'Professional office table', 11000, 'image/officetable.png', 10],
        ['King Size Bed', 'Furniture', 'Comfortable king size bed', 19000, 'image/bed.png', 8],
        ['Queen Size Bed', 'Furniture', 'Elegant queen size bed', 18000, 'image/bed1.png', 12],
        ['Single Bed', 'Furniture', 'Cozy single bed', 17000, 'image/bed3.png', 15],
        ['Book Shelf', 'Furniture', 'Modern book shelf', 12000, 'image/shelf1.png', 20],
        ['Wardrobe Standard', 'Furniture', 'Standard wardrobe cabinet', 18000, 'image/wardrop.png', 7],
        ['Wardrobe Premium', 'Furniture', 'Premium wardrobe cabinet', 20000, 'image/wardrop1.png', 5]
    ];

    $stmt = $db->prepare("INSERT INTO products (product_name, category, description, price, main_image, stock_quantity) VALUES (?, ?, ?, ?, ?, ?)");
    
    foreach ($products as $product) {
        $stmt->execute($product);
    }

    echo "✅ 7টি products database এ add হয়েছে! সব 15টি products এখন show হবে।";

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>
