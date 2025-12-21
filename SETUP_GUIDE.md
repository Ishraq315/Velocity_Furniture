## 🚀 VELOCITY Furniture - Setup Instructions

### Step 1: Start XAMPP Services
1. Open XAMPP Control Panel
2. Click **Start** for **Apache**
3. Click **Start** for **MySQL**

### Step 2: Create Database
1. Open browser and go to: `http://localhost/Web_furniture/setup.php`
2. Wait for database setup to complete
3. You should see "✅ Database setup completed!"

### Step 3: Test the API
1. Go to: `http://localhost/Web_furniture/test-api.php`
2. Check if all tests pass (Database, Tables, Admin User, etc.)

### Step 4: Test Registration
1. Go to: `http://localhost/Web_furniture/register.html`
2. Fill in the registration form with:
   - Full Name: Your Name
   - Username: testuser (unique)
   - Email: test@example.com
   - Phone: 01712345678 (Bangladesh format)
   - Password: password123 (min 8 characters)
3. Click "Create Account"

### Step 5: Login
1. Go to: `http://localhost/Web_furniture/login.html`
2. Use credentials:
   - Username/Email: admin
   - Password: admin123

### Step 6: Browse Products
1. Go to: `http://localhost/Web_furniture/index.html`
2. Products will load from database
3. You can add items to cart (must be logged in)

### Step 7: Admin Panel
1. Login as admin (username: admin, password: admin123)
2. Go to: `http://localhost/Web_furniture/admin.html`
3. Manage products, orders, customers, etc.

---

## 📝 Default Admin Account
- **Username:** admin
- **Password:** admin123
- **Email:** admin@velocity.com
- **Role:** ADMIN

## 🛒 Test Customer Account (after registration)
Create your own account through the registration page.

## ⚠️ Important URLs
- **Main Site:** http://localhost/Web_furniture/
- **API Test:** http://localhost/Web_furniture/test-api.php
- **Registration:** http://localhost/Web_furniture/register.html
- **Login:** http://localhost/Web_furniture/login.html
- **Dashboard:** http://localhost/Web_furniture/dashboard.html (after login)
- **Admin Panel:** http://localhost/Web_furniture/admin.html (admin only)

## 🔧 Database Info
- **Host:** localhost
- **Database:** velocity_furniture
- **Username:** root
- **Password:** (empty)

## 🐛 Troubleshooting

### Issue: "Database connection failed"
- Check if MySQL is running in XAMPP
- Verify database credentials in `database.php`
- Run `setup.php` again

### Issue: "Table not found"
- Run `setup.php` to create tables
- Check if schema.sql is in the root directory

### Issue: API returns 405 error
- Make sure you're accessing through http://localhost (not Live Server)
- Apache must be running

### Issue: Registration fails
- Check browser console (F12) for error messages
- Verify all fields are filled correctly
- Phone must be in Bangladesh format: 01XXXXXXXXX
