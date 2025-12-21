// ============================================================
// AUTHENTICATION MANAGER FOR VELOCITY FURNITURE SHOP
// Add this script to all pages that need user authentication
// ============================================================

// Check if user is logged in
function isLoggedIn() {
  const userSession = localStorage.getItem('userSession');
  return userSession !== null;
}

// Get current user data
function getCurrentUser() {
  const userSession = localStorage.getItem('userSession');
  return userSession ? JSON.parse(userSession) : null;
}

// Logout function
function logout() {
  Swal.fire({
    title: 'Logout?',
    text: 'Are you sure you want to logout?',
    icon: 'question',
    showCancelButton: true,
    confirmButtonColor: '#dc3545',
    cancelButtonColor: '#6c757d',
    confirmButtonText: 'Yes, logout!',
    cancelButtonText: 'Cancel'
  }).then((result) => {
    if (result.isConfirmed) {
      localStorage.removeItem('userSession');
      Swal.fire({
        icon: 'success',
        title: 'Logged Out!',
        text: 'You have been logged out successfully.',
        timer: 1500,
        showConfirmButton: false
      }).then(() => {
        window.location.href = 'index.html';
      });
    }
  });
}

// Update navigation bar based on login status
function updateNavigationBar() {
  const authSection = document.getElementById('auth-section');
  
  if (!authSection) return; // Exit if auth section doesn't exist
  
  const user = getCurrentUser();
  
  if (user) {
    // User is logged in
    if (user.role === 'ADMIN') {
      // Admin user
      authSection.innerHTML = `
        <a href="admin.html" class="nav-link" style="background: #f3961c; color: #410445; font-weight: 600;">
          <i class="fas fa-user-shield"></i> Admin Panel
        </a>
        <a href="#" class="nav-link" onclick="logout()" style="background: #dc3545; color: white;">
          <i class="fas fa-sign-out-alt"></i> Logout
        </a>
      `;
    } else {
      // Regular customer
      authSection.innerHTML = `
        <a href="dashboard.html" class="nav-link">
          <i class="fas fa-user"></i> ${user.fullName || user.username}
        </a>
        <a href="#" class="nav-link" onclick="logout()">
          <i class="fas fa-sign-out-alt"></i> Logout
        </a>
      `;
    }
  } else {
    // User is not logged in
    authSection.innerHTML = `
      <a href="login.html" class="nav-link">
        <i class="fas fa-sign-in-alt"></i> Login
      </a>
      <a href="register.html" class="nav-link" style="background: #f3961c; color: #410445;">
        <i class="fas fa-user-plus"></i> Register
      </a>
    `;
  }
}

// Check if user must be logged in for this action
function requireLogin(action = 'perform this action') {
  if (!isLoggedIn()) {
    Swal.fire({
      title: 'Login Required',
      text: `You must be logged in to ${action}. Go to login page?`,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#410445',
      cancelButtonColor: '#6c757d',
      confirmButtonText: 'Yes, go to login!',
      cancelButtonText: 'Cancel'
    }).then((result) => {
      if (result.isConfirmed) {
        // Save current page to return after login
        localStorage.setItem('returnUrl', window.location.href);
        window.location.href = 'login.html';
      }
    });
    return false;
  }
  return true;
}

// Check if user is admin
function isAdmin() {
  const user = getCurrentUser();
  return user && user.role === 'ADMIN';
}

// Require admin access (redirect if not admin)
function requireAdmin() {
  if (!isLoggedIn()) {
    Swal.fire({
      icon: 'warning',
      title: 'Login Required',
      text: 'You must be logged in to access this page.',
      confirmButtonText: 'Go to Login',
      confirmButtonColor: '#410445'
    }).then(() => {
      window.location.href = 'login.html';
    });
    return false;
  }
  
  if (!isAdmin()) {
    Swal.fire({
      icon: 'error',
      title: 'Access Denied',
      text: 'Admin privileges required.',
      confirmButtonText: 'Go to Home',
      confirmButtonColor: '#410445'
    }).then(() => {
      window.location.href = 'index.html';
    });
    return false;
  }
  
  return true;
}

// Display welcome message
function showWelcomeMessage() {
  const user = getCurrentUser();
  if (user) {
    // Check if this is a new login (within last 5 seconds)
    const loginTime = new Date(user.loginTime);
    const now = new Date();
    const timeDiff = (now - loginTime) / 1000; // seconds
    
    if (timeDiff < 5) {
      const welcomeDiv = document.createElement('div');
      welcomeDiv.style.cssText = `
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
      welcomeDiv.innerHTML = `
        <i class="fas fa-check-circle"></i> Welcome back, ${user.fullName || user.username}!
      `;
      document.body.appendChild(welcomeDiv);
      
      // Remove after 3 seconds
      setTimeout(() => {
        welcomeDiv.style.animation = 'slideOut 0.5s ease';
        setTimeout(() => welcomeDiv.remove(), 500);
      }, 3000);
    }
  }
}

// Initialize authentication on page load
document.addEventListener('DOMContentLoaded', function() {
  // Update navigation bar
  updateNavigationBar();
  
  // Show welcome message if just logged in
  showWelcomeMessage();
  
  // Update cart badge (if exists)
  if (typeof updateCartBadge === 'function') {
    updateCartBadge();
  }
});

// Add CSS animations
const style = document.createElement('style');
style.textContent = `
  @keyframes slideIn {
    from {
      transform: translateX(400px);
      opacity: 0;
    }
    to {
      transform: translateX(0);
      opacity: 1;
    }
  }
  
  @keyframes slideOut {
    from {
      transform: translateX(0);
      opacity: 1;
    }
    to {
      transform: translateX(400px);
      opacity: 0;
    }
  }
`;
document.head.appendChild(style);