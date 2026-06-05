// Dashboard functionality
class DashboardManager {
    constructor() {
        this.exhibitions = [];
        this.stats = {};
        this.recentActivity = [];
    }

    async loadDashboard() {
        try {
            await Promise.all([
                this.loadStats(),
                this.loadRecentActivity()
            ]);
            this.renderDashboard();
        } catch (error) {
            console.error('Failed to load dashboard:', error);
        }
    }

    async loadStats() {
        try {
            const response = await window.authManager.makeAuthenticatedRequest('backend/api/exhibitions.php?action=list');
            const result = await response.json();

            if (result.success) {
                this.exhibitions = result.exhibitions;
                this.calculateStats();
            }
        } catch (error) {
            console.error('Failed to load exhibitions:', error);
        }
    }

    calculateStats() {
        let activeExhibitions = 0;
        let totalLeads = 0;
        let projectsWon = 0;

        this.exhibitions.forEach(exhibition => {
            if (exhibition.status === 'active' || exhibition.status === 'upcoming') {
                activeExhibitions++;
            }
            totalLeads += parseInt(exhibition.total_stands || 0);
            projectsWon += parseInt(exhibition.won_stands || 0);
        });

        this.stats = {
            activeExhibitions,
            totalLeads,
            projectsWon,
            emailsSent: this.calculateEmailsSent()
        };
    }

    calculateEmailsSent() {
        // This would typically come from a dedicated API endpoint
        // For now, we'll estimate based on contacted stands
        let emailsSent = 0;
        this.exhibitions.forEach(exhibition => {
            emailsSent += parseInt(exhibition.contacted || 0);
        });
        return emailsSent;
    }

    async loadRecentActivity() {
        try {
            // This would typically come from a dedicated activity log API
            // For now, we'll create sample activity based on exhibitions
            this.recentActivity = this.generateSampleActivity();
        } catch (error) {
            console.error('Failed to load recent activity:', error);
        }
    }

    generateSampleActivity() {
        const activities = [];
        const now = new Date();

        // Generate sample activities based on recent exhibitions
        this.exhibitions.slice(0, 5).forEach((exhibition, index) => {
            const date = new Date(now.getTime() - (index * 24 * 60 * 60 * 1000));
            
            activities.push({
                type: 'exhibition_created',
                title: `New exhibition added: ${exhibition.name}`,
                description: `Exhibition scheduled for ${new Date(exhibition.start_date).toLocaleDateString()}`,
                timestamp: date,
                icon: 'calendar-plus',
                color: 'blue'
            });

            if (exhibition.total_stands > 0) {
                activities.push({
                    type: 'leads_generated',
                    title: `${exhibition.total_stands} leads generated`,
                    description: `Floor plan processed for ${exhibition.name}`,
                    timestamp: new Date(date.getTime() + 2 * 60 * 60 * 1000),
                    icon: 'users',
                    color: 'green'
                });
            }
        });

        return activities.sort((a, b) => b.timestamp - a.timestamp);
    }

    renderDashboard() {
        this.renderStats();
        this.renderRecentActivity();
    }

    renderStats() {
        const statsElements = {
            activeExhibitionsCount: this.stats.activeExhibitions,
            totalLeadsCount: this.stats.totalLeads,
            emailsSentCount: this.stats.emailsSent,
            projectsWonCount: this.stats.projectsWon
        };

        Object.entries(statsElements).forEach(([id, value]) => {
            const element = document.getElementById(id);
            if (element) {
                this.animateNumber(element, 0, value, 1000);
            }
        });
    }

    animateNumber(element, start, end, duration) {
        const startTime = performance.now();
        const updateNumber = (currentTime) => {
            const elapsed = currentTime - startTime;
            const progress = Math.min(elapsed / duration, 1);
            
            const current = Math.floor(start + (end - start) * progress);
            element.textContent = current.toLocaleString();
            
            if (progress < 1) {
                requestAnimationFrame(updateNumber);
            }
        };
        
        requestAnimationFrame(updateNumber);
    }

    renderRecentActivity() {
        const container = document.getElementById('recentActivity');
        if (!container) return;

        if (this.recentActivity.length === 0) {
            container.innerHTML = `
                <div class="text-center py-8 text-gray-500">
                    <i data-lucide="inbox" class="w-12 h-12 mx-auto mb-2 text-gray-300"></i>
                    <p>No recent activity</p>
                </div>
            `;
            lucide.createIcons();
            return;
        }

        container.innerHTML = this.recentActivity.slice(0, 5).map(activity => `
            <div class="flex items-start space-x-3 p-3 hover:bg-gray-50 rounded-lg transition-colors">
                <div class="flex-shrink-0">
                    <div class="bg-${activity.color}-100 rounded-lg p-2">
                        <i data-lucide="${activity.icon}" class="w-4 h-4 text-${activity.color}-600"></i>
                    </div>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-gray-900">${activity.title}</p>
                    <p class="text-xs text-gray-500">${activity.description}</p>
                    <p class="text-xs text-gray-400 mt-1">${this.formatTime(activity.timestamp)}</p>
                </div>
            </div>
        `).join('');

        lucide.createIcons();
    }

    formatTime(timestamp) {
        const now = new Date();
        const diff = now - timestamp;
        const minutes = Math.floor(diff / (1000 * 60));
        const hours = Math.floor(diff / (1000 * 60 * 60));
        const days = Math.floor(diff / (1000 * 60 * 60 * 24));

        if (minutes < 1) return 'Just now';
        if (minutes < 60) return `${minutes} minute${minutes > 1 ? 's' : ''} ago`;
        if (hours < 24) return `${hours} hour${hours > 1 ? 's' : ''} ago`;
        if (days < 7) return `${days} day${days > 1 ? 's' : ''} ago`;
        
        return timestamp.toLocaleDateString();
    }

    refreshDashboard() {
        this.loadDashboard();
    }
}

// Initialize dashboard manager
window.dashboardManager = new DashboardManager();
