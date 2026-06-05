// Main application controller
class App {
    constructor() {
        this.currentPage = 'dashboard';
        this.modals = {};
        this.init();
    }

    init() {
        this.setupNavigation();
        this.setupModals();
        this.setupGlobalEventListeners();
        
        // Initialize Lucide icons
        lucide.createIcons();
    }

    setupNavigation() {
        // Handle navigation links
        document.querySelectorAll('.nav-link').forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                const target = e.target.getAttribute('href').substring(1);
                this.navigateTo(target);
            });
        });
    }

    navigateTo(page) {
        this.currentPage = page;
        
        // Update active navigation state
        document.querySelectorAll('.nav-link').forEach(link => {
            link.classList.remove('text-blue-600', 'font-semibold');
            link.classList.add('text-gray-700');
        });
        
        const activeLink = document.querySelector(`.nav-link[href="#${page}"]`);
        if (activeLink) {
            activeLink.classList.remove('text-gray-700');
            activeLink.classList.add('text-blue-600', 'font-semibold');
        }

        // Load page content
        this.loadPageContent(page);
    }

    async loadPageContent(page) {
        const contentArea = document.getElementById('contentArea');
        const dashboardSection = document.getElementById('dashboardSection');
        
        // Hide dashboard section when navigating to other pages
        if (page !== 'dashboard') {
            dashboardSection.classList.add('hidden');
            contentArea.classList.remove('hidden');
        } else {
            dashboardSection.classList.remove('hidden');
            contentArea.classList.add('hidden');
            if (window.dashboardManager) {
                window.dashboardManager.refreshDashboard();
            }
            return;
        }

        // Show loading state
        contentArea.innerHTML = `
            <div class="flex justify-center items-center py-12">
                <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
            </div>
        `;

        try {
            let content = '';
            switch (page) {
                case 'exhibitions':
                    content = await window.exhibitionManager.renderExhibitionsPage();
                    break;
                case 'leads':
                    content = await window.leadManager.renderLeadsPage();
                    break;
                case 'campaigns':
                    content = await window.campaignManager.renderCampaignsPage();
                    break;
                case 'floorplans':
                    content = await window.floorplanManager.renderFloorplansPage();
                    break;
                default:
                    content = '<div class="text-center py-12"><h2 class="text-2xl font-bold text-gray-900">Page not found</h2></div>';
            }
            
            contentArea.innerHTML = content;
            lucide.createIcons();
            
            // Initialize page-specific functionality
            this.initializePage(page);
            
        } catch (error) {
            console.error('Failed to load page:', error);
            contentArea.innerHTML = `
                <div class="text-center py-12">
                    <i data-lucide="alert-circle" class="w-12 h-12 text-red-500 mx-auto mb-4"></i>
                    <h2 class="text-xl font-semibold text-gray-900">Failed to load page</h2>
                    <p class="text-gray-600 mt-2">Please try again or contact support.</p>
                </div>
            `;
            lucide.createIcons();
        }
    }

    initializePage(page) {
        switch (page) {
            case 'exhibitions':
                window.exhibitionManager.initializePage();
                break;
            case 'leads':
                window.leadManager.initializePage();
                break;
            case 'campaigns':
                window.campaignManager.initializePage();
                break;
            case 'floorplans':
                window.floorplanManager.initializePage();
                break;
        }
    }

    setupModals() {
        // Modal container setup
        this.modalContainer = document.getElementById('modalContainer');
    }

    showModal(content, title = '', size = 'medium') {
        const modalId = 'modal-' + Date.now();
        const modalHtml = `
            <div id="${modalId}" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50 flex items-center justify-center p-4">
                <div class="glass-effect rounded-2xl shadow-2xl max-w-${size === 'large' ? '4xl' : size === 'small' ? 'md' : '2xl'} w-full slide-in">
                    <div class="flex items-center justify-between p-6 border-b border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-900">${title}</h3>
                        <button onclick="app.closeModal('${modalId}')" class="text-gray-400 hover:text-gray-600">
                            <i data-lucide="x" class="w-5 h-5"></i>
                        </button>
                    </div>
                    <div class="p-6">
                        ${content}
                    </div>
                </div>
            </div>
        `;
        
        this.modalContainer.innerHTML = modalHtml;
        lucide.createIcons();
        
        // Close modal when clicking outside
        const modal = document.getElementById(modalId);
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                this.closeModal(modalId);
            }
        });
        
        return modalId;
    }

    closeModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.remove();
        }
    }

    setupGlobalEventListeners() {
        // Handle keyboard shortcuts
        document.addEventListener('keydown', (e) => {
            // ESC to close modal
            if (e.key === 'Escape') {
                const modals = this.modalContainer.querySelectorAll('[id^="modal-"]');
                if (modals.length > 0) {
                    this.closeModal(modals[modals.length - 1].id);
                }
            }
            
            // Ctrl/Cmd + K for quick search (future feature)
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                e.preventDefault();
                // TODO: Implement quick search
            }
        });

        // Handle notifications
        const notificationBtn = document.getElementById('notificationBtn');
        if (notificationBtn) {
            notificationBtn.addEventListener('click', () => {
                this.showNotifications();
            });
        }
    }

    showNotifications() {
        const notifications = [
            {
                type: 'info',
                title: 'New leads available',
                message: '5 new leads from Tech Expo 2024',
                time: '5 minutes ago'
            },
            {
                type: 'success',
                title: 'Email campaign completed',
                message: 'Pre-show campaign sent to 150 contacts',
                time: '1 hour ago'
            },
            {
                type: 'warning',
                title: 'Review queue',
                message: '3 responses need human review',
                time: '2 hours ago'
            }
        ];

        const content = `
            <div class="space-y-3 max-h-96 overflow-y-auto">
                ${notifications.map(notification => `
                    <div class="p-4 bg-${notification.type === 'success' ? 'green' : notification.type === 'warning' ? 'yellow' : 'blue'}-50 rounded-lg">
                        <div class="flex items-start">
                            <div class="flex-shrink-0">
                                <i data-lucide="${notification.type === 'success' ? 'check-circle' : notification.type === 'warning' ? 'alert-triangle' : 'info'}" 
                                   class="w-5 h-5 text-${notification.type === 'success' ? 'green' : notification.type === 'warning' ? 'yellow' : 'blue'}-600"></i>
                            </div>
                            <div class="ml-3 flex-1">
                                <p class="text-sm font-medium text-gray-900">${notification.title}</p>
                                <p class="text-sm text-gray-600">${notification.message}</p>
                                <p class="text-xs text-gray-500 mt-1">${notification.time}</p>
                            </div>
                        </div>
                    </div>
                `).join('')}
            </div>
        `;

        this.showModal(content, 'Notifications', 'medium');
    }

    showToast(message, type = 'info') {
        const toastId = 'toast-' + Date.now();
        const toastHtml = `
            <div id="${toastId}" class="fixed top-4 right-4 z-50 flex items-center p-4 bg-${type === 'success' ? 'green' : type === 'error' ? 'red' : 'blue'}-500 text-white rounded-lg shadow-lg slide-in">
                <div class="flex-shrink-0">
                    <i data-lucide="${type === 'success' ? 'check-circle' : type === 'error' ? 'x-circle' : 'info'}" class="w-5 h-5"></i>
                </div>
                <div class="ml-3">
                    <p class="text-sm font-medium">${message}</p>
                </div>
            </div>
        `;
        
        document.body.insertAdjacentHTML('beforeend', toastHtml);
        lucide.createIcons();
        
        // Auto remove after 3 seconds
        setTimeout(() => {
            const toast = document.getElementById(toastId);
            if (toast) {
                toast.remove();
            }
        }, 3000);
    }

    // Global modal functions for easy access
    showCreateExhibitionModal() {
        if (window.exhibitionManager) {
            window.exhibitionManager.showCreateModal();
        }
    }

    showCreateCampaignModal() {
        if (window.campaignManager) {
            window.campaignManager.showCreateModal();
        }
    }

    showUploadFloorplanModal() {
        if (window.floorplanManager) {
            window.floorplanManager.showUploadModal();
        }
    }

    showHumanReviewQueue() {
        if (window.leadManager) {
            window.leadManager.showReviewQueue();
        }
    }
}

// Initialize app
window.app = new App();

// Global error handler
window.addEventListener('error', (e) => {
    console.error('Global error:', e.error);
    window.app.showToast('An unexpected error occurred', 'error');
});

// Unhandled promise rejection handler
window.addEventListener('unhandledrejection', (e) => {
    console.error('Unhandled promise rejection:', e.reason);
    window.app.showToast('A network error occurred', 'error');
});
