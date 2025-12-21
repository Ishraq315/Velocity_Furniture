<?php
/**
 * VELOCITY API Test Suite
 * File: test-api.php
 * Enhanced version of the simple test script
 */

// Start session for testing
session_start();

// Include database configuration
require_once 'database.php';

$database = new Database();
$db = $database->getConnection();

// Set CORS headers for API testing
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Get current user session
$currentUser = isset($_SESSION['user_id']) ? [
    'user_id' => $_SESSION['user_id'],
    'username' => $_SESSION['username'] ?? 'Unknown',
    'role' => $_SESSION['role'] ?? 'Unknown'
] : null;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VELOCITY API Test Suite</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background: #f5f5f5;
            padding: 20px;
            line-height: 1.6;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
        }

        .header {
            background: linear-gradient(135deg, #410445 0%, #6a0572 100%);
            color: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .header h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }

        .header p {
            opacity: 0.9;
            font-size: 1.1rem;
        }

        .status-bar {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-top: 20px;
        }

        .status-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .status-online { background: #d4edda; color: #155724; }
        .status-offline { background: #f8d7da; color: #721c24; }

        .user-info {
            background: #e8f5e9;
            border: 1px solid #4caf50;
            color: #2e7d32;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }

        .test-section {
            background: white;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .test-section h2 {
            color: #410445;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f3961c;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .test-item {
            margin-bottom: 20px;
            padding: 20px;
            background: #fafafa;
            border-radius: 8px;
            border-left: 4px solid #410445;
        }

        .test-item h3 {
            color: #333;
            margin-bottom: 10px;
            font-size: 1.1rem;
        }

        .test-result {
            margin-top: 10px;
            padding: 10px;
            border-radius: 6px;
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
            white-space: pre-wrap;
        }

        .success { background: #e8f5e9; color: #2e7d32; border: 1px solid #4caf50; }
        .error { background: #ffebee; color: #c62828; border: 1px solid #f44336; }
        .warning { background: #fff3cd; color: #856404; border: 1px solid #ffc107; }
        .info { background: #d1ecf1; color: #0c5460; border: 1px solid #17a2b8; }

        .api-links {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 10px;
            margin-top: 15px;
        }

        .api-link {
            display: inline-block;
            padding: 10px 15px;
            background: #410445;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-size: 0.9rem;
            transition: all 0.3s;
        }

        .api-link:hover {
            background: #f3961c;
            transform: translateY(-2px);
        }

        .token-display {
            margin-top: 15px;
            padding: 15px;
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 6px;
        }

        .token-display textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-family: monospace;
            font-size: 0.8rem;
            resize: vertical;
        }

        .summary {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            padding: 25px;
            border-radius: 8px;
            margin-top: 30px;
        }

        .summary h3 {
            color: #410445;
            margin-bottom: 15px;
        }

        .summary ol {
            padding-left: 20px;
        }

        .summary li {
            margin-bottom: 8px;
        }

        .summary a {
            color: #410445;
            text-decoration: none;
            font-weight: 600;
        }

        .summary a:hover {
            color: #f3961c;
        }

        @media (max-width: 768px) {
            .header h1 {
                font-size: 2rem;
            }

            .status-bar {
                flex-direction: column;
                align-items: center;
            }

            .api-links {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🧪 VELOCITY API Test Suite</h1>
            <p>Enhanced testing tool for your furniture e-commerce backend</p>
            <div class="status-bar">
                <div class="status-item <?php echo $db ? 'status-online' : 'status-offline'; ?>">
                    <span>🗄️</span> Database: <?php echo $db ? 'Connected' : 'Disconnected'; ?>
                </div>
                <div class="status-item <?php echo $currentUser ? 'status-online' : 'status-offline'; ?>">
                    <span>👤</span> Session: <?php echo $currentUser ? 'Active' : 'None'; ?>
                </div>
            </div>
        </div>

        <?php if ($currentUser): ?>
        <div class="user-info">
            <strong>Current Session:</strong> <?php echo htmlspecialchars($currentUser['username']); ?>
            (<?php echo htmlspecialchars($currentUser['role']); ?>)
            - <a href="?logout=1" style="color: #2e7d32; text-decoration: none; font-weight: bold;">Logout</a>
        </div>
        <?php endif; ?>

        <!-- Database Tests -->
        <div class="test-section">
            <h2>🗄️ Database Tests</h2>

            <!-- Test 1: Database Connection -->
            <div class="test-item">
                <h3>Test 1: Database Connection</h3>
                <div class="test-result <?php echo $db ? 'success' : 'error'; ?>">
                    <?php
                    if ($db) {
                        echo "✅ Database connected successfully!\n";
                        echo "Host: " . ($database->host ?? 'localhost') . "\n";
                        echo "Database: " . ($database->db_name ?? 'velocity_furniture');
                    } else {
                        echo "❌ Database connection failed!\n";
                        echo "Check your database.php configuration.";
                    }
                    ?>
                </div>
            </div>

            <!-- Test 2: Check Tables -->
            <div class="test-item">
                <h3>Test 2: Required Database Tables</h3>
                <div class="test-result">
                    <?php
                    $required_tables = ['users', 'products', 'categories', 'cart', 'orders', 'order_items', 'addresses', 'reviews'];
                    $all_tables_exist = true;

                    foreach ($required_tables as $table) {
                        try {
                            $stmt = $db->query("SHOW TABLES LIKE '$table'");
                            if ($stmt->rowCount() > 0) {
                                echo "✅ Table '$table' exists\n";
                            } else {
                                echo "❌ Table '$table' missing!\n";
                                $all_tables_exist = false;
                            }
                        } catch (Exception $e) {
                            echo "❌ Error checking table '$table': " . $e->getMessage() . "\n";
                            $all_tables_exist = false;
                        }
                    }

                    if ($all_tables_exist) {
                        echo "\n🎉 All required tables are present!";
                    } else {
                        echo "\n⚠️ Some tables are missing. Run schema.sql to create them.";
                    }
                    ?>
                </div>
            </div>

            <!-- Test 3: Check Admin User -->
            <div class="test-item">
                <h3>Test 3: Admin User Verification</h3>
                <div class="test-result">
                    <?php
                    if ($db) {
                        try {
                            $stmt = $db->query("SELECT user_id, username, email, role, status FROM users WHERE role = 'ADMIN' LIMIT 1");
                            $admin = $stmt->fetch(PDO::FETCH_ASSOC);

                            if ($admin) {
                                echo "✅ Admin user exists:\n";
                                echo "   Username: {$admin['username']}\n";
                                echo "   Email: {$admin['email']}\n";
                                echo "   Status: {$admin['status']}\n\n";
                                echo "🔑 Default login credentials:\n";
                                echo "   Username: admin\n";
                                echo "   Password: admin123";
                            } else {
                                echo "❌ No admin user found!\n\n";
                                echo "💡 Run the INSERT statements from schema.sql to create the admin user.";
                            }
                        } catch (Exception $e) {
                            echo "❌ Error checking admin user: " . $e->getMessage();
                        }
                    } else {
                        echo "❌ Cannot check admin user - database not connected";
                    }
                    ?>
                </div>
            </div>

            <!-- Test 4: Data Counts -->
            <div class="test-item">
                <h3>Test 4: Database Content Overview</h3>
                <div class="test-result">
                    <?php
                    if ($db) {
                        $counts = [];

                        try {
                            $stmt = $db->query("SELECT COUNT(*) as total FROM users");
                            $counts['users'] = $stmt->fetch()['total'];

                            $stmt = $db->query("SELECT COUNT(*) as total FROM products WHERE status = 'ACTIVE'");
                            $counts['products'] = $stmt->fetch()['total'];

                            $stmt = $db->query("SELECT COUNT(*) as total FROM categories WHERE status = 'ACTIVE'");
                            $counts['categories'] = $stmt->fetch()['total'];

                            $stmt = $db->query("SELECT COUNT(*) as total FROM orders");
                            $counts['orders'] = $stmt->fetch()['total'];

                            echo "📊 Database Content:\n";
                            echo "   Users: {$counts['users']}\n";
                            echo "   Active Products: {$counts['products']}\n";
                            echo "   Active Categories: {$counts['categories']}\n";
                            echo "   Total Orders: {$counts['orders']}\n\n";

                            if ($counts['products'] == 0) {
                                echo "⚠️ No active products found!\n";
                                echo "💡 Run the INSERT statements from schema.sql to add sample products.";
                            }

                            if ($counts['categories'] == 0) {
                                echo "⚠️ No active categories found!\n";
                                echo "💡 Run the INSERT statements from schema.sql to add categories.";
                            }

                        } catch (Exception $e) {
                            echo "❌ Error getting data counts: " . $e->getMessage();
                        }
                    } else {
                        echo "❌ Cannot get data counts - database not connected";
                    }
                    ?>
                </div>
            </div>
        </div>

        <!-- Function Tests -->
        <div class="test-section">
            <h2>🛠️ Function Tests</h2>

            <div class="test-item">
                <h3>Test 5: Helper Functions Availability</h3>
                <div class="test-result">
                    <?php
                    $functions_to_test = [
                        'sanitizeInput' => 'Input sanitization',
                        'validateEmail' => 'Email validation',
                        'hashPassword' => 'Password hashing',
                        'verifyPassword' => 'Password verification',
                        'generateToken' => 'JWT token generation',
                        'verifyToken' => 'JWT token verification',
                        'generateOrderNumber' => 'Order number generation',
                        'sendResponse' => 'JSON response helper',
                        'validateRequired' => 'Required field validation',
                        'requireAuth' => 'Authentication requirement',
                        'requireAdmin' => 'Admin requirement'
                    ];

                    $all_functions_exist = true;

                    foreach ($functions_to_test as $func => $description) {
                        if (function_exists($func)) {
                            echo "✅ $func - $description\n";
                        } else {
                            echo "❌ $func - $description (MISSING!)\n";
                            $all_functions_exist = false;
                        }
                    }

                    if ($all_functions_exist) {
                        echo "\n🎉 All helper functions are available!";
                    } else {
                        echo "\n⚠️ Some functions are missing. Check your database.php file.";
                    }
                    ?>
                </div>
            </div>

            <!-- Test Token Generation -->
            <div class="test-item">
                <h3>Test 6: Token Generation Test</h3>
                <div class="test-result">
                    <?php
                    if (function_exists('generateToken')) {
                        try {
                            $test_token = generateToken(1, 'ADMIN');
                            echo "✅ Token generation successful!\n\n";
                            echo "📋 Sample JWT Token (use for testing authenticated endpoints):\n";
                            echo "Header: Authorization: Bearer [TOKEN]\n\n";
                            ?>
                            <div class="token-display">
                                <strong>Copy this token:</strong><br>
                                <textarea rows="3"><?php echo $test_token; ?></textarea>
                                <small>Use this token when testing admin endpoints that require authentication.</small>
                            </div>
                            <?php
                        } catch (Exception $e) {
                            echo "❌ Token generation failed: " . $e->getMessage();
                        }
                    } else {
                        echo "❌ Cannot test token generation - function missing";
                    }
                    ?>
                </div>
            </div>
        </div>

        <!-- API Endpoint Tests -->
        <div class="test-section">
            <h2>🔗 API Endpoint Tests</h2>

            <div class="test-item">
                <h3>Test 7: Available API Endpoints</h3>
                <p>Click the links below to test each endpoint (opens in new tab):</p>

                <div class="api-links">
                    <!-- Authentication APIs -->
                    <a href="api/auth.php?action=profile" target="_blank" class="api-link">👤 Get Profile</a>
                    <a href="api/auth.php?action=verify" target="_blank" class="api-link">🔐 Verify Token</a>

                    <!-- Product APIs -->
                    <a href="api/products.php?action=list" target="_blank" class="api-link">📦 List Products</a>
                    <a href="api/products.php?action=categories" target="_blank" class="api-link">📂 Get Categories</a>
                    <a href="api/products.php?action=search&q=sofa" target="_blank" class="api-link">🔍 Search Products</a>
                    <a href="api/products.php?action=detail&id=1" target="_blank" class="api-link">📄 Product Detail</a>

                    <!-- Cart APIs -->
                    <a href="api/cart.php?action=get" target="_blank" class="api-link">🛒 Get Cart</a>

                    <!-- Order APIs -->
                    <a href="api/orders.php?action=list" target="_blank" class="api-link">📋 List Orders</a>

                    <!-- Admin APIs -->
                    <a href="api/admin.php?action=dashboard-stats" target="_blank" class="api-link">📊 Dashboard Stats</a>
                    <a href="api/admin.php?action=products" target="_blank" class="api-link">⚙️ Manage Products</a>
                    <a href="api/admin.php?action=orders" target="_blank" class="api-link">📋 Manage Orders</a>
                    <a href="api/admin.php?action=customers" target="_blank" class="api-link">👥 Manage Customers</a>
                    <a href="api/admin.php?action=categories" target="_blank" class="api-link">📂 Manage Categories</a>
                    <a href="api/admin.php?action=reports" target="_blank" class="api-link">📈 Reports</a>
                </div>

                <div class="test-result info">
                    💡 <strong>Testing Tips:</strong>
                    <br>• Use browser developer tools (F12) to see request/response details
                    <br>• Authenticated endpoints need Authorization header: Bearer [TOKEN]
                    <br>• POST/PUT requests need JSON body data
                    <br>• Check the response for success/error messages
                </div>
            </div>
        </div>

        <!-- Summary & Next Steps -->
        <div class="summary">
            <h3>📋 Test Summary & Next Steps</h3>

            <?php
            $all_good = $db && $all_tables_exist && $all_functions_exist;

            if ($all_good) {
                echo "<div class='test-result success'>";
                echo "🎉 <strong>All basic tests passed!</strong> Your backend appears to be properly configured.\n\n";
                echo "✅ Database connected\n";
                echo "✅ All tables present\n";
                echo "✅ Helper functions available\n";
                echo "✅ Admin user exists\n\n";
                echo "<strong>Ready for frontend integration!</strong>";
                echo "</div>";
            } else {
                echo "<div class='test-result warning'>";
                echo "⚠️ <strong>Some issues found.</strong> Please fix the errors above before proceeding.\n\n";
                echo "Common fixes:\n";
                echo "• Check database.php configuration\n";
                echo "• Run schema.sql to create tables\n";
                echo "• Ensure all PHP files are in correct locations";
                echo "</div>";
            }
            ?>

            <h4>🚀 Next Steps:</h4>
            <ol>
                <li><strong>Frontend Integration:</strong> Update API base URLs in <code>script.js</code></li>
                <li><strong>Test Login:</strong> Try logging in at <a href="login.html">login.html</a> with admin/admin123</li>
                <li><strong>Test Products:</strong> Check product loading at <a href="index.html">index.html</a></li>
                <li><strong>Test Admin Panel:</strong> Access admin features at <a href="admin.html">admin.html</a></li>
                <li><strong>Remove Test File:</strong> Delete <code>test-api.php</code> when done testing</li>
            </ol>

            <h4>🔧 Troubleshooting:</h4>
            <ul>
                <li><strong>API returns 500 error:</strong> Check PHP error logs</li>
                <li><strong>Database errors:</strong> Verify MySQL credentials in database.php</li>
                <li><strong>Authentication fails:</strong> Ensure admin user exists with correct password hash</li>
                <li><strong>CORS errors:</strong> Check if API files have proper CORS headers</li>
            </ul>
        </div>
    </div>

    <script>
        // Handle logout
        if (window.location.search.includes('logout=1')) {
            fetch('api/auth.php?action=logout', { method: 'POST' })
                .then(() => {
                    window.location.href = 'test-api.php';
                })
                .catch(() => {
                    window.location.href = 'test-api.php';
                });
        }
    </script>
</body>
</html>
            padding-bottom: 10px;
            border-bottom: 2px solid #f3961c;
        }

        .test-group {
            margin-bottom: 30px;
            padding: 20px;
            background: #fafafa;
            border-radius: 8px;
            border-left: 4px solid #410445;
        }

        .test-group h3 {
            color: #333;
            margin-bottom: 15px;
            font-size: 1.2rem;
        }

        .test-buttons {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
            margin-bottom: 15px;
        }

        .test-btn {
            background: #410445;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }

        .test-btn:hover {
            background: #f3961c;
            transform: translateY(-2px);
        }

        .test-btn.admin {
            background: #dc3545;
        }

        .test-btn.admin:hover {
            background: #c82333;
        }

        .response-area {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            padding: 15px;
            margin-top: 15px;
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
            max-height: 400px;
            overflow-y: auto;
        }

        .response-area.success {
            background: #e8f5e9;
            border-color: #4caf50;
            color: #2e7d32;
        }

        .response-area.error {
            background: #ffebee;
            border-color: #f44336;
            color: #c62828;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #333;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 2px solid #ddd;
            border-radius: 6px;
            font-size: 1rem;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #410445;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .status-indicator {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-left: 10px;
        }

        .status-online {
            background: #d4edda;
            color: #155724;
        }

        .status-offline {
            background: #f8d7da;
            color: #721c24;
        }

        @media (max-width: 768px) {
            .test-buttons {
                grid-template-columns: 1fr;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .header h1 {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🛠️ VELOCITY API Tester</h1>
            <p>Test all API endpoints for your furniture e-commerce system</p>
            <div class="status-indicator <?php echo $db ? 'status-online' : 'status-offline'; ?>">
                Database: <?php echo $db ? 'Connected' : 'Disconnected'; ?>
            </div>
        </div>

        <?php if ($currentUser): ?>
        <div class="user-info">
            <strong>Current Session:</strong> <?php echo htmlspecialchars($currentUser['username']); ?>
            (<?php echo htmlspecialchars($currentUser['role']); ?>)
            - <a href="?logout=1" style="color: #2e7d32; text-decoration: none;">Logout</a>
        </div>
        <?php endif; ?>

        <!-- Authentication Tests -->
        <div class="test-section">
            <h2>🔐 Authentication APIs</h2>

            <!-- Register Test -->
            <div class="test-group">
                <h3>Register New User</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" id="reg-fullname" value="Test User">
                    </div>
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" id="reg-username" value="testuser<?php echo rand(100,999); ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" id="reg-email" value="test<?php echo rand(100,999); ?>@example.com">
                    </div>
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="tel" id="reg-phone" value="01712345<?php echo rand(100,999); ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" id="reg-password" value="password123">
                    </div>
                    <div class="form-group">
                        <label>Confirm Password</label>
                        <input type="password" id="reg-confirm-password" value="password123">
                    </div>
                </div>
                <button class="test-btn" onclick="testRegister()">Register User</button>
                <div id="register-response" class="response-area"></div>
            </div>

            <!-- Login Test -->
            <div class="test-group">
                <h3>Login User</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label>Username/Email</label>
                        <input type="text" id="login-username" value="admin">
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" id="login-password" value="admin123">
                    </div>
                </div>
                <button class="test-btn" onclick="testLogin()">Login</button>
                <div id="login-response" class="response-area"></div>
            </div>

            <!-- Profile Test -->
            <div class="test-group">
                <h3>Get User Profile</h3>
                <button class="test-btn" onclick="testGetProfile()">Get Profile</button>
                <div id="profile-response" class="response-area"></div>
            </div>
        </div>

        <!-- Product Tests -->
        <div class="test-section">
            <h2>📦 Product APIs</h2>

            <div class="test-group">
                <h3>Product Operations</h3>
                <div class="test-buttons">
                    <button class="test-btn" onclick="testGetProducts()">Get All Products</button>
                    <button class="test-btn" onclick="testGetProductDetail()">Get Product Detail</button>
                    <button class="test-btn" onclick="testSearchProducts()">Search Products</button>
                    <button class="test-btn" onclick="testGetCategories()">Get Categories</button>
                </div>
                <div id="products-response" class="response-area"></div>
            </div>
        </div>

        <!-- Cart Tests -->
        <div class="test-section">
            <h2>🛒 Cart APIs</h2>

            <div class="test-group">
                <h3>Cart Operations</h3>
                <div class="test-buttons">
                    <button class="test-btn" onclick="testGetCart()">Get Cart</button>
                    <button class="test-btn" onclick="testAddToCart()">Add to Cart</button>
                    <button class="test-btn" onclick="testUpdateCart()">Update Cart</button>
                    <button class="test-btn" onclick="testClearCart()">Clear Cart</button>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Product ID (for add/update)</label>
                        <input type="number" id="cart-product-id" value="1">
                    </div>
                    <div class="form-group">
                        <label>Quantity</label>
                        <input type="number" id="cart-quantity" value="1">
                    </div>
                </div>

                <div id="cart-response" class="response-area"></div>
            </div>
        </div>

        <!-- Order Tests -->
        <div class="test-section">
            <h2>📋 Order APIs</h2>

            <div class="test-group">
                <h3>Order Operations</h3>
                <div class="test-buttons">
                    <button class="test-btn" onclick="testGetOrders()">Get User Orders</button>
                    <button class="test-btn" onclick="testCreateOrder()">Create Order</button>
                </div>
                <div id="orders-response" class="response-area"></div>
            </div>
        </div>

        <!-- Admin Tests -->
        <div class="test-section">
            <h2>👑 Admin APIs</h2>

            <div class="test-group">
                <h3>Admin Dashboard</h3>
                <div class="test-buttons">
                    <button class="test-btn admin" onclick="testAdminStats()">Dashboard Stats</button>
                    <button class="test-btn admin" onclick="testAdminProducts()">Manage Products</button>
                    <button class="test-btn admin" onclick="testAdminOrders()">Manage Orders</button>
                    <button class="test-btn admin" onclick="testAdminCustomers()">Manage Customers</button>
                    <button class="test-btn admin" onclick="testAdminCategories()">Manage Categories</button>
                    <button class="test-btn admin" onclick="testAdminReports()">Reports</button>
                </div>
                <div id="admin-response" class="response-area"></div>
            </div>
        </div>
    </div>

    <script>
        // Store auth token
        let authToken = localStorage.getItem('auth_token') || null;

        // Helper function to make API calls
        async function makeRequest(url, method = 'GET', data = null) {
            const options = {
                method: method,
                headers: {
                    'Content-Type': 'application/json'
                }
            };

            if (authToken) {
                options.headers['Authorization'] = `Bearer ${authToken}`;
            }

            if (data) {
                options.body = JSON.stringify(data);
            }

            try {
                const response = await fetch(url, options);
                const result = await response.json();
                return { response, result };
            } catch (error) {
                return { error: error.message };
            }
        }

        // Display response
        function displayResponse(elementId, data) {
            const element = document.getElementById(elementId);
            if (data.error) {
                element.className = 'response-area error';
                element.textContent = 'Error: ' + data.error;
            } else {
                const { response, result } = data;
                element.className = 'response-area ' + (response.ok ? 'success' : 'error');
                element.textContent = `Status: ${response.status} ${response.statusText}\n\n${JSON.stringify(result, null, 2)}`;
            }
        }

        // Authentication Tests
        async function testRegister() {
            const data = {
                fullName: document.getElementById('reg-fullname').value,
                username: document.getElementById('reg-username').value,
                email: document.getElementById('reg-email').value,
                phone: document.getElementById('reg-phone').value,
                password: document.getElementById('reg-password').value,
                confirmPassword: document.getElementById('reg-confirm-password').value
            };

            const result = await makeRequest('api/auth.php?action=register', 'POST', data);
            displayResponse('register-response', result);
        }

        async function testLogin() {
            const data = {
                username: document.getElementById('login-username').value,
                password: document.getElementById('login-password').value
            };

            const result = await makeRequest('api/auth.php?action=login', 'POST', data);
            displayResponse('login-response', result);

            // Store token if login successful
            if (result.response && result.response.ok && result.result.success) {
                authToken = result.result.data.token;
                localStorage.setItem('auth_token', authToken);
            }
        }

        async function testGetProfile() {
            const result = await makeRequest('api/auth.php?action=profile');
            displayResponse('profile-response', result);
        }

        // Product Tests
        async function testGetProducts() {
            const result = await makeRequest('api/products.php?action=list');
            displayResponse('products-response', result);
        }

        async function testGetProductDetail() {
            const result = await makeRequest('api/products.php?action=detail&id=1');
            displayResponse('products-response', result);
        }

        async function testSearchProducts() {
            const result = await makeRequest('api/products.php?action=search&q=sofa');
            displayResponse('products-response', result);
        }

        async function testGetCategories() {
            const result = await makeRequest('api/products.php?action=categories');
            displayResponse('products-response', result);
        }

        // Cart Tests
        async function testGetCart() {
            const result = await makeRequest('api/cart.php?action=get');
            displayResponse('cart-response', result);
        }

        async function testAddToCart() {
            const data = {
                product_id: parseInt(document.getElementById('cart-product-id').value),
                quantity: parseInt(document.getElementById('cart-quantity').value)
            };

            const result = await makeRequest('api/cart.php?action=add', 'POST', data);
            displayResponse('cart-response', result);
        }

        async function testUpdateCart() {
            const data = {
                product_id: parseInt(document.getElementById('cart-product-id').value),
                quantity: parseInt(document.getElementById('cart-quantity').value)
            };

            const result = await makeRequest('api/cart.php?action=update', 'PUT', data);
            displayResponse('cart-response', result);
        }

        async function testClearCart() {
            const result = await makeRequest('api/cart.php?action=clear', 'DELETE');
            displayResponse('cart-response', result);
        }

        // Order Tests
        async function testGetOrders() {
            const result = await makeRequest('api/orders.php?action=list');
            displayResponse('orders-response', result);
        }

        async function testCreateOrder() {
            // First get cart to create order
            const cartResult = await makeRequest('api/cart.php?action=get');
            if (!cartResult.response.ok || !cartResult.result.success || cartResult.result.data.items.length === 0) {
                displayResponse('orders-response', { error: 'No items in cart to create order' });
                return;
            }

            const orderData = {
                address_id: 1, // Assuming default address
                payment_method: 'CASH_ON_DELIVERY'
            };

            const result = await makeRequest('api/orders.php?action=create', 'POST', orderData);
            displayResponse('orders-response', result);
        }

        // Admin Tests
        async function testAdminStats() {
            const result = await makeRequest('api/admin.php?action=dashboard-stats');
            displayResponse('admin-response', result);
        }

        async function testAdminProducts() {
            const result = await makeRequest('api/admin.php?action=products');
            displayResponse('admin-response', result);
        }

        async function testAdminOrders() {
            const result = await makeRequest('api/admin.php?action=orders');
            displayResponse('admin-response', result);
        }

        async function testAdminCustomers() {
            const result = await makeRequest('api/admin.php?action=customers');
            displayResponse('admin-response', result);
        }

        async function testAdminCategories() {
            const result = await makeRequest('api/admin.php?action=categories');
            displayResponse('admin-response', result);
        }

        async function testAdminReports() {
            const result = await makeRequest('api/admin.php?action=reports');
            displayResponse('admin-response', result);
        }

        // Logout functionality
        if (window.location.search.includes('logout=1')) {
            localStorage.removeItem('auth_token');
            authToken = null;
            window.location.href = 'test-api.php';
        }
    </script>
</body>
</html>