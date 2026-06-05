// Authentication functionality
class AuthManager {
    constructor() {
        this.token = localStorage.getItem('wemakestudio_token');
        this.user = null;
        this.init();
    }

    init() {
        if (this.token) {
            this.verifyToken();
        }
        this.setupEventListeners();
    }

    setupEventListeners() {
        const loginForm = document.getElementById('loginForm');
        const logoutBtn = document.getElementById('logoutBtn');

        if (loginForm) {
            loginForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.handleLogin();
            });
        }

        if (logoutBtn) {
            logoutBtn.addEventListener('click', () => {
                this.logout();
            });
        }
    }

    async handleLogin() {
        const username = document.getElementById('username').value;
        const password = document.getElementById('password').value;
        const errorDiv = document.getElementById('loginError');

        try {
            const response = await fetch('backend/api/auth.php?action=login', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ username, password })
            });

            const result = await response.json();

            if (result.success) {
                this.token = result.token;
                this.user = result.user;
                localStorage.setItem('wemakestudio_token', this.token);
                localStorage.setItem('wemakestudio_user', JSON.stringify(this.user));
                this.showDashboard();
            } else {
                errorDiv.textContent = result.message;
                errorDiv.classList.remove('hidden');
            }
        } catch (error) {
            errorDiv.textContent = 'Login failed. Please try again.';
            errorDiv.classList.remove('hidden');
            console.error('Login error:', error);
        }
    }

    async verifyToken() {
        try {
            const response = await fetch('backend/api/auth.php?action=verify', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ token: this.token })
            });

            const result = await response.json();

            if (result.success) {
                this.user = result.user;
                this.showDashboard();
            } else {
                this.logout();
            }
        } catch (error) {
            console.error('Token verification error:', error);
            this.logout();
        }
    }

    showDashboard() {
        document.getElementById('loginSection').classList.add('hidden');
        document.getElementById('dashboardSection').classList.remove('hidden');
        
        // Update user info in navigation
        const userName = document.getElementById('userName');
        const userRole = document.getElementById('userRole');
        
        if (userName && this.user) {
            userName.textContent = this.user.full_name;
            userRole.textContent = this.user.role.charAt(0).toUpperCase() + this.user.role.slice(1);
        }

        // Initialize dashboard
        if (window.dashboardManager) {
            window.dashboardManager.loadDashboard();
        }

        // Initialize Lucide icons
        lucide.createIcons();
    }

    logout() {
        localStorage.removeItem('wemakestudio_token');
        localStorage.removeItem('wemakestudio_user');
        this.token = null;
        this.user = null;
        
        document.getElementById('loginSection').classList.remove('hidden');
        document.getElementById('dashboardSection').classList.add('hidden');
        
        // Reset form
        const loginForm = document.getElementById('loginForm');
        if (loginForm) {
            loginForm.reset();
        }
        
        // Hide error message
        const errorDiv = document.getElementById('loginError');
        if (errorDiv) {
            errorDiv.classList.add('hidden');
        }
    }

    getAuthHeaders() {
        return {
            'Content-Type': 'application/json',
            'Authorization': `Bearer ${this.token}`
        };
    }

    async makeAuthenticatedRequest(url, options = {}) {
        const defaultOptions = {
            headers: this.getAuthHeaders()
        };

        const response = await fetch(url, { ...defaultOptions, ...options });

        if (response.status === 401) {
            this.logout();
            throw new Error('Authentication expired');
        }

        return response;
    }

    getCurrentUser() {
        if (!this.user) {
            const storedUser = localStorage.getItem('wemakestudio_user');
            if (storedUser) {
                this.user = JSON.parse(storedUser);
            }
        }
        return this.user;
    }

    hasRole(requiredRole) {
        const user = this.getCurrentUser();
        if (!user) return false;

        const roleHierarchy = {
            'staff': 1,
            'manager': 2,
            'admin': 3
        };

        return roleHierarchy[user.role] >= roleHierarchy[requiredRole];
    }
}

// Initialize auth manager
window.authManager = new AuthManager();
