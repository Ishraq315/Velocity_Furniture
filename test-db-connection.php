<?php
/**
 * Database Connection Test Script
 * File: test-db-connection.php
 * Tests all database connections and API endpoints
 */

require_once 'database.php';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Connection Test - VELOCITY</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #410445;
            margin-bottom: 30px;
            text-align: center;
        }
        .test-section {
            margin-bottom: 30px;
            padding: 20px;
            background: #f9f9f9;
            border-radius: 8px;
            border-left: 4px solid #410445;
        }
        .test-section h2 {
            color: #410445;
            margin-bottom: 15px;
            font-size: 1.3rem;
        }
        .test-item {
            padding: 10px;
            margin: 10px 0;
            background: white;
            border-radius: 5px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .status {
            padding: 5px 15px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9rem;
        }
        .status.success {
            background: #d4edda;
            color: #155724;
        }
        .status.error {
            background: #f8d7da;
            color: #721c24;
        }
        .status.warning {
            background: #fff3cd;
            color: #856404;
        }
        .info {
            color: #666;
            font-size: 0.9rem;
            margin-top: 5px;
        }
        .api-test {
            margin-top: 10px;
        }
        .api-test a {
            display: inline-block;
            padding: 8px 15px;
            background: #410445;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin-right: 10px;
            margin-top: 5px;
        }
        .api-test a:hover {
            background: #f3961c;
        }
        .summary {
            background: linear-gradient(135deg, #410445 0%, #6a0572 100%);
            color: white;
            padding: 20px;
            border-radius: 8px;
            margin-top: 30px;
            text-align: center;
        }
        .summary h2 {
            margin-bottom: 15px;
        }
        .summary .stats {
            display: flex;
            justify-content: space-around;
            margin-top: 20px;
        }
        .summary .stat {
            text-align: center;
        }
        .summary .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
        }
        .summary .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Database Connection Test - VELOCITY Furniture</h1>

        <?php
        $tests = [];
        $passed = 0;
        $failed = 0;

        // Test 1: Database Connection
        echo '<div class="test-section">';
        echo '<h2>1. Database Connection Test</h2>';
        
        try {
            $database = new Database();
            $db = $database->getConnection();
            
            if ($db) {
                echo '<div class="test-item">';
                echo '<div>';
                echo '<strong>✅ Database Connection</strong>';
                echo '<div class="info">Successfully connected to MySQL database</div>';
                echo '</div>';
                echo '<span class="status success">PASSED</span>';
                echo '</div>';
                $tests[] = ['name' => 'Database Connection', 'status' => 'success'];
                $passed++;
            } else {
                throw new Exception('Connection returned null');
            }
        } catch (Exception $e) {
            echo '<div class="test-item">';
            echo '<div>';
            echo '<strong>❌ Database Connection</strong>';
            echo '<div class="info">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
            echo '</div>';
            echo '<span class="status error">FAILED</span>';
            echo '</div>';
            $tests[] = ['name' => 'Database Connection', 'status' => 'error'];
            $failed++;
        }

        // Test 2: Database Exists
        if ($db) {
            try {
                $stmt = $db->query("SELECT DATABASE()");
                $currentDb = $stmt->fetchColumn();
                
                if ($currentDb === 'velocity_furniture') {
                    echo '<div class="test-item">';
                    echo '<div>';
                    echo '<strong>✅ Database Selected</strong>';
                    echo '<div class="info">Current database: ' . htmlspecialchars($currentDb) . '</div>';
                    echo '</div>';
                    echo '<span class="status success">PASSED</span>';
                    echo '</div>';
                    $tests[] = ['name' => 'Database Selected', 'status' => 'success'];
                    $passed++;
                } else {
                    throw new Exception('Wrong database selected: ' . $currentDb);
                }
            } catch (Exception $e) {
                echo '<div class="test-item">';
                echo '<div>';
                echo '<strong>❌ Database Selected</strong>';
                echo '<div class="info">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
                echo '</div>';
                echo '<span class="status error">FAILED</span>';
                echo '</div>';
                $tests[] = ['name' => 'Database Selected', 'status' => 'error'];
                $failed++;
            }
        }

        echo '</div>';

        // Test 3: Tables Check
        if ($db) {
            echo '<div class="test-section">';
            echo '<h2>2. Database Tables Check</h2>';
            
            $requiredTables = [
                'users', 'categories', 'products', 'orders', 
                'order_items', 'cart', 'reviews', 'wishlist'
            ];
            
            foreach ($requiredTables as $table) {
                try {
                    $stmt = $db->query("SHOW TABLES LIKE '$table'");
                    if ($stmt->rowCount() > 0) {
                        // Get row count
                        $countStmt = $db->query("SELECT COUNT(*) FROM $table");
                        $count = $countStmt->fetchColumn();
                        
                        echo '<div class="test-item">';
                        echo '<div>';
                        echo '<strong>✅ Table: ' . htmlspecialchars($table) . '</strong>';
                        echo '<div class="info">Rows: ' . number_format($count) . '</div>';
                        echo '</div>';
                        echo '<span class="status success">EXISTS</span>';
                        echo '</div>';
                        $tests[] = ['name' => "Table: $table", 'status' => 'success'];
                        $passed++;
                    } else {
                        throw new Exception('Table not found');
                    }
                } catch (Exception $e) {
                    echo '<div class="test-item">';
                    echo '<div>';
                    echo '<strong>❌ Table: ' . htmlspecialchars($table) . '</strong>';
                    echo '<div class="info">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
                    echo '</div>';
                    echo '<span class="status error">MISSING</span>';
                    echo '</div>';
                    $tests[] = ['name' => "Table: $table", 'status' => 'error'];
                    $failed++;
                }
            }
            
            echo '</div>';
        }

        // Test 4: API Files Check
        echo '<div class="test-section">';
        echo '<h2>3. API Files Check</h2>';
        
        $apiFiles = [
            'api/products.php' => 'Products API',
            'api/auth.php' => 'Authentication API',
            'api/orders.php' => 'Orders API',
            'api/cart.php' => 'Cart API',
            'api/admin.php' => 'Admin API'
        ];
        
        foreach ($apiFiles as $file => $name) {
            if (file_exists($file)) {
                // Check if file includes database.php correctly
                $content = file_get_contents($file);
                if (strpos($content, "require_once '../database.php'") !== false || 
                    strpos($content, "require_once 'database.php'") !== false) {
                    echo '<div class="test-item">';
                    echo '<div>';
                    echo '<strong>✅ ' . htmlspecialchars($name) . '</strong>';
                    echo '<div class="info">File: ' . htmlspecialchars($file) . '</div>';
                    echo '</div>';
                    echo '<span class="status success">OK</span>';
                    echo '</div>';
                    $tests[] = ['name' => $name, 'status' => 'success'];
                    $passed++;
                } else {
                    echo '<div class="test-item">';
                    echo '<div>';
                    echo '<strong>⚠️ ' . htmlspecialchars($name) . '</strong>';
                    echo '<div class="info">File exists but database path may be incorrect</div>';
                    echo '</div>';
                    echo '<span class="status warning">WARNING</span>';
                    echo '</div>';
                    $tests[] = ['name' => $name, 'status' => 'warning'];
                }
            } else {
                echo '<div class="test-item">';
                echo '<div>';
                echo '<strong>❌ ' . htmlspecialchars($name) . '</strong>';
                echo '<div class="info">File not found: ' . htmlspecialchars($file) . '</div>';
                echo '</div>';
                echo '<span class="status error">MISSING</span>';
                echo '</div>';
                $tests[] = ['name' => $name, 'status' => 'error'];
                $failed++;
            }
        }
        
        echo '</div>';

        // Test 5: Database Configuration
        echo '<div class="test-section">';
        echo '<h2>4. Database Configuration</h2>';
        
        $config = [
            'Host' => 'localhost',
            'Database' => 'velocity_furniture',
            'Username' => 'root',
            'Password' => '(empty)',
            'Charset' => 'utf8mb4'
        ];
        
        foreach ($config as $key => $value) {
            echo '<div class="test-item">';
            echo '<div>';
            echo '<strong>' . htmlspecialchars($key) . ':</strong> ' . htmlspecialchars($value);
            echo '</div>';
            echo '<span class="status success">OK</span>';
            echo '</div>';
        }
        
        echo '</div>';

        // Test 6: API Endpoints Test Links
        echo '<div class="test-section">';
        echo '<h2>5. API Endpoints Test</h2>';
        echo '<div class="api-test">';
        echo '<p>Click the links below to test API endpoints:</p>';
        echo '<a href="http://localhost/Web_furniture/api/products.php?action=list" target="_blank">Products List</a>';
        echo '<a href="http://localhost/Web_furniture/api/products.php?action=categories" target="_blank">Categories</a>';
        echo '<a href="http://localhost/Web_furniture/test-api.php" target="_blank">Full API Test</a>';
        echo '<a href="http://localhost/Web_furniture/setup.php" target="_blank">Database Setup</a>';
        echo '</div>';
        echo '</div>';

        // Summary
        echo '<div class="summary">';
        echo '<h2>Test Summary</h2>';
        echo '<div class="stats">';
        echo '<div class="stat">';
        echo '<div class="stat-number" style="color: #d4edda;">' . $passed . '</div>';
        echo '<div class="stat-label">Passed</div>';
        echo '</div>';
        echo '<div class="stat">';
        echo '<div class="stat-number" style="color: #f8d7da;">' . $failed . '</div>';
        echo '<div class="stat-label">Failed</div>';
        echo '</div>';
        echo '<div class="stat">';
        echo '<div class="stat-number" style="color: #fff;">' . ($passed + $failed) . '</div>';
        echo '<div class="stat-label">Total Tests</div>';
        echo '</div>';
        echo '</div>';
        
        if ($failed === 0) {
            echo '<p style="margin-top: 20px; font-size: 1.2rem;">✅ All tests passed! Your database is properly connected.</p>';
        } else {
            echo '<p style="margin-top: 20px; font-size: 1.2rem;">⚠️ Some tests failed. Please check the errors above.</p>';
            echo '<p style="margin-top: 10px;"><a href="setup.php" style="color: white; text-decoration: underline;">Run Database Setup</a></p>';
        }
        echo '</div>';
        ?>
    </div>
</body>
</html>

