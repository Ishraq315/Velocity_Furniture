// Additional JavaScript functions for VELOCITY Furniture Shop
// Most cart functionality is now embedded in HTML files for simplicity

// Smooth scroll for navigation links
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
  anchor.addEventListener('click', function (e) {
    e.preventDefault();
    const target = document.querySelector(this.getAttribute('href'));
    if (target) {
      target.scrollIntoView({
        behavior: 'smooth',
        block: 'start'
      });
    }
  });
});

// Update cart badge helper (can be called from anywhere)
function updateCartBadge() {
  const cart = JSON.parse(localStorage.getItem('cart')) || [];
  const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
  const badge = document.getElementById('cart-badge');
  if (badge) {
    badge.textContent = totalItems;
    badge.style.display = totalItems > 0 ? 'inline-block' : 'none';
  }
}

// Close mobile menu when clicking outside
document.addEventListener('click', function(event) {
  const navMenu = document.querySelector('.nav-menu');
  const menuButton = document.querySelector('#menu-open-button');
  const body = document.body;
  
  if (body.classList.contains('show-mobile-menu')) {
    if (!navMenu.contains(event.target) && !menuButton.contains(event.target)) {
      body.classList.remove('show-mobile-menu');
    }
  }
});

// Form validation (for future contact form)
function validateEmail(email) {
  const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  return re.test(email);
}

// Format price helper
function formatPrice(price) {
  return '৳' + price.toLocaleString();
}

// Log for debugging (remove in production)
console.log('VELOCITY Furniture Shop - Script Loaded');
console.log('Current cart:', localStorage.getItem('cart'));


/**
 * VELOCITY Furniture Shop - API Integration
 * Modern JavaScript API client for backend communication
 * File: js/api.js
 */

// ============================================================
// Configuration
// ============================================================
const API_CONFIG = {
  baseUrl: 'api', // Relative path to API directory
  timeout: 30000, // 30 seconds
  retryAttempts: 3
};

// ============================================================
// Authentication Helper
// ============================================================
class AuthManager {
  static getToken() {
    const session = localStorage.getItem('userSession');
    if (!session) return null;
    
    try {
      const user = JSON.parse(session);
      return user.token || null;
    } catch (e) {
      return null;
    }
  }

  static getUser() {
    const session = localStorage.getItem('userSession');
    if (!session) return null;
    
    try {
      return JSON.parse(session);
    } catch (e) {
      return null;
    }
  }

  static setUser(userData) {
    localStorage.setItem('userSession', JSON.stringify(userData));
  }

  static clearUser() {
    localStorage.removeItem('userSession');
  }

  static isLoggedIn() {
    return this.getToken() !== null;
  }

  static isAdmin() {
    const user = this.getUser();
    return user && user.role === 'ADMIN';
  }
}

// ============================================================
// API Client
// ============================================================
class APIClient {
  /**
   * Make API request
   */
  static async request(endpoint, options = {}) {
    const {
      method = 'GET',
      data = null,
      requireAuth = false,
      params = {}
    } = options;

    // Build URL with query parameters
    const url = new URL(`${API_CONFIG.baseUrl}${endpoint}`);
    Object.keys(params).forEach(key => {
      if (params[key] !== null && params[key] !== undefined) {
        url.searchParams.append(key, params[key]);
      }
    });

    // Prepare request options
    const fetchOptions = {
      method: method,
      headers: {
        'Content-Type': 'application/json',
      }
    };

    // Add authorization header if required
    if (requireAuth) {
      const token = AuthManager.getToken();
      if (!token) {
        throw new Error('Authentication required. Please login.');
      }
      fetchOptions.headers['Authorization'] = `Bearer ${token}`;
    }

    // Add body for POST/PUT/PATCH
    if (data && ['POST', 'PUT', 'PATCH'].includes(method)) {
      fetchOptions.body = JSON.stringify(data);
    }

    try {
      const response = await fetch(url.toString(), fetchOptions);
      const result = await response.json();

      // Handle authentication errors
      if (response.status === 401) {
        AuthManager.clearUser();
        Swal.fire({
          icon: 'warning',
          title: 'Session Expired',
          text: 'Your session has expired. Please login again.',
          confirmButtonText: 'Go to Login',
          confirmButtonColor: '#410445'
        }).then(() => {
          window.location.href = 'login.html';
        });
        throw new Error('Authentication failed');
      }

      return result;

    } catch (error) {
      console.error('API Request Error:', error);
      throw error;
    }
  }

  /**
   * GET request
   */
  static async get(endpoint, params = {}, requireAuth = false) {
    return this.request(endpoint, { method: 'GET', params, requireAuth });
  }

  /**
   * POST request
   */
  static async post(endpoint, data, requireAuth = false) {
    return this.request(endpoint, { method: 'POST', data, requireAuth });
  }

  /**
   * PUT request
   */
  static async put(endpoint, data, requireAuth = false) {
    return this.request(endpoint, { method: 'PUT', data, requireAuth });
  }

  /**
   * DELETE request
   */
  static async delete(endpoint, params = {}, requireAuth = false) {
    return this.request(endpoint, { method: 'DELETE', params, requireAuth });
  }
}

// ============================================================
// Authentication API
// ============================================================
class AuthAPI {
  /**
   * Register new user
   */
  static async register(userData) {
    const response = await APIClient.post('/auth.php?action=register', userData);
    
    if (response.success) {
      AuthManager.setUser(response.data);
    }
    
    return response;
  }

  /**
   * Login user
   */
  static async login(username, password) {
    const response = await APIClient.post('/auth.php?action=login', {
      username,
      password
    });
    
    if (response.success) {
      AuthManager.setUser(response.data);
    }
    
    return response;
  }

  /**
   * Logout user
   */
  static logout() {
    AuthManager.clearUser();
    window.location.href = 'index.html';
  }

  /**
   * Get user profile
   */
  static async getProfile() {
    return await APIClient.get('/auth.php?action=profile', {}, true);
  }

  /**
   * Update profile
   */
  static async updateProfile(profileData) {
    return await APIClient.put('/auth.php?action=update-profile', profileData, true);
  }

  /**
   * Change password
   */
  static async changePassword(currentPassword, newPassword) {
    return await APIClient.put('/auth.php?action=change-password', {
      current_password: currentPassword,
      new_password: newPassword
    }, true);
  }

  /**
   * Verify token
   */
  static async verifyToken() {
    return await APIClient.get('/auth.php?action=verify', {}, true);
  }
}

// ============================================================
// Products API
// ============================================================
class ProductAPI {
  /**
   * Get all products with filters
   */
  static async getAll(filters = {}) {
    const params = {
      action: 'list',
      category_id: filters.categoryId || null,
      min_price: filters.minPrice || null,
      max_price: filters.maxPrice || null,
      sort_by: filters.sortBy || 'product_id',
      sort_order: filters.sortOrder || 'ASC',
      limit: filters.limit || 50,
      offset: filters.offset || 0
    };
    
    return await APIClient.get('/products.php', params);
  }

  /**
   * Get product by ID
   */
  static async getById(productId) {
    return await APIClient.get('/products.php', {
      action: 'detail',
      id: productId
    });
  }

  /**
   * Search products
   */
  static async search(query) {
    return await APIClient.get('/products.php', {
      action: 'search',
      q: query
    });
  }

  /**
   * Get all categories
   */
  static async getCategories() {
    return await APIClient.get('/products.php', {
      action: 'categories'
    });
  }

  /**
   * Create product (Admin only)
   */
  static async create(productData) {
    return await APIClient.post('/products.php?action=create', productData, true);
  }

  /**
   * Update product (Admin only)
   */
  static async update(productId, productData) {
    return await APIClient.put('/products.php?action=update', {
      product_id: productId,
      ...productData
    }, true);
  }

  /**
   * Delete product (Admin only)
   */
  static async delete(productId) {
    return await APIClient.delete('/products.php', {
      action: 'delete',
      id: productId
    }, true);
  }
}

// ============================================================
// Cart API (To be implemented with backend)
// ============================================================
class CartAPI {
  /**
   * Get user cart
   */
  static async getCart() {
    // For now, use localStorage, later connect to backend
    const cart = localStorage.getItem('cart');
    return cart ? JSON.parse(cart) : [];
  }

  /**
   * Add item to cart
   */
  static async addItem(productId, quantity = 1) {
    // This will call backend API once cart.php is created
    // For now, use localStorage
    let cart = await this.getCart();
    
    const existingItem = cart.find(item => item.id === productId.toString());
    
    if (existingItem) {
      existingItem.quantity += quantity;
    } else {
      // Get product details
      const productResponse = await ProductAPI.getById(productId);
      if (productResponse.success) {
        const product = productResponse.data;
        cart.push({
          id: product.product_id.toString(),
          name: product.product_name,
          price: parseFloat(product.price),
          image: product.image_url,
          quantity: quantity
        });
      }
    }
    
    localStorage.setItem('cart', JSON.stringify(cart));
    this.updateCartBadge();
    
    return { success: true, message: 'Added to cart' };
  }

  /**
   * Update item quantity
   */
  static async updateQuantity(productId, quantity) {
    let cart = await this.getCart();
    const item = cart.find(item => item.id === productId.toString());
    
    if (item) {
      item.quantity = quantity;
      if (item.quantity <= 0) {
        cart = cart.filter(item => item.id !== productId.toString());
      }
    }
    
    localStorage.setItem('cart', JSON.stringify(cart));
    this.updateCartBadge();
    
    return { success: true, message: 'Cart updated' };
  }

  /**
   * Remove item from cart
   */
  static async removeItem(productId) {
    let cart = await this.getCart();
    cart = cart.filter(item => item.id !== productId.toString());
    
    localStorage.setItem('cart', JSON.stringify(cart));
    this.updateCartBadge();
    
    return { success: true, message: 'Item removed' };
  }

  /**
   * Clear cart
   */
  static async clearCart() {
    localStorage.removeItem('cart');
    this.updateCartBadge();
    return { success: true, message: 'Cart cleared' };
  }

  /**
   * Get cart total
   */
  static async getTotal() {
    const cart = await this.getCart();
    return cart.reduce((total, item) => total + (item.price * item.quantity), 0);
  }

  /**
   * Update cart badge in UI
   */
  static updateCartBadge() {
    const cart = JSON.parse(localStorage.getItem('cart')) || [];
    const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
    const badge = document.getElementById('cart-badge');
    
    if (badge) {
      badge.textContent = totalItems;
      badge.style.display = totalItems > 0 ? 'inline-block' : 'none';
    }
  }
}

// ============================================================
// UI Helper Functions
// ============================================================
class UIHelper {
  /**
   * Show loading spinner
   */
  static showLoading(element) {
    if (element) {
      element.innerHTML = '<div class="loading-spinner">Loading...</div>';
    }
  }

  /**
   * Show error message
   */
  static showError(message, duration = 5000) {
    const errorDiv = document.createElement('div');
    errorDiv.className = 'alert alert-error';
    errorDiv.textContent = message;
    errorDiv.style.cssText = `
      position: fixed;
      top: 80px;
      right: 20px;
      background: #f44336;
      color: white;
      padding: 15px 25px;
      border-radius: 8px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.2);
      z-index: 9999;
      animation: slideIn 0.5s ease;
    `;
    
    document.body.appendChild(errorDiv);
    
    setTimeout(() => {
      errorDiv.style.animation = 'slideOut 0.5s ease';
      setTimeout(() => errorDiv.remove(), 500);
    }, duration);
  }

  /**
   * Show success message
   */
  static showSuccess(message, duration = 3000) {
    const successDiv = document.createElement('div');
    successDiv.className = 'alert alert-success';
    successDiv.textContent = message;
    successDiv.style.cssText = `
      position: fixed;
      top: 80px;
      right: 20px;
      background: #4caf50;
      color: white;
      padding: 15px 25px;
      border-radius: 8px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.2);
      z-index: 9999;
      animation: slideIn 0.5s ease;
    `;
    
    document.body.appendChild(successDiv);
    
    setTimeout(() => {
      successDiv.style.animation = 'slideOut 0.5s ease';
      setTimeout(() => successDiv.remove(), 500);
    }, duration);
  }

  /**
   * Format price
   */
  static formatPrice(price) {
    return `৳${parseFloat(price).toLocaleString()}`;
  }

  /**
   * Format date
   */
  static formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-GB', {
      day: '2-digit',
      month: 'short',
      year: 'numeric'
    });
  }
}

// ============================================================
// Initialize on page load
// ============================================================
document.addEventListener('DOMContentLoaded', function() {
  // Update cart badge
  CartAPI.updateCartBadge();
  
  // Add global error handler
  window.addEventListener('unhandledrejection', function(event) {
    console.error('Unhandled promise rejection:', event.reason);
    UIHelper.showError('An unexpected error occurred. Please try again.');
  });
});

// ============================================================
// Export to window object for global access
// ============================================================
window.API = {
  Auth: AuthManager,
  AuthAPI: AuthAPI,
  ProductAPI: ProductAPI,
  CartAPI: CartAPI,
  UI: UIHelper
};

console.log('✅ VELOCITY API Client loaded successfully');