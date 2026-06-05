// Campaign management functionality
class CampaignManager {
    constructor() {
        this.campaigns = [];
        this.templates = {};
        this.currentExhibition = null;
    }

    async renderCampaignsPage() {
        await this.loadCampaigns();
        await this.loadTemplates();
        
        return `
            <div class="space-y-6">
                <div class="flex justify-between items-center">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900">Email Campaigns</h1>
                        <p class="mt-2 text-gray-600">Create and manage automated email campaigns</p>
                    </div>
                    <div class="flex space-x-3">
                        <button onclick="campaignManager.showCreateModal()" class="flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                            <i data-lucide="plus" class="w-4 h-4 mr-2"></i>
                            New Campaign
                        </button>
                        <button onclick="campaignManager.processResponses()" class="flex items-center px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors">
                            <i data-lucide="refresh-cw" class="w-4 h-4 mr-2"></i>
                            Process Responses
                        </button>
                    </div>
                </div>

                <!-- Campaign Stats -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                    <div class="glass-effect p-6 rounded-xl shadow-lg">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 bg-blue-100 rounded-lg p-3">
                                <i data-lucide="send" class="w-6 h-6 text-blue-600"></i>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm font-medium text-gray-600">Total Campaigns</p>
                                <p id="totalCampaignsCount" class="text-2xl font-bold text-gray-900">0</p>
                            </div>
                        </div>
                    </div>

                    <div class="glass-effect p-6 rounded-xl shadow-lg">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 bg-green-100 rounded-lg p-3">
                                <i data-lucide="mail" class="w-6 h-6 text-green-600"></i>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm font-medium text-gray-600">Emails Sent</p>
                                <p id="emailsSentCount" class="text-2xl font-bold text-gray-900">0</p>
                            </div>
                        </div>
                    </div>

                    <div class="glass-effect p-6 rounded-xl shadow-lg">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 bg-purple-100 rounded-lg p-3">
                                <i data-lucide="eye" class="w-6 h-6 text-purple-600"></i>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm font-medium text-gray-600">Open Rate</p>
                                <p id="openRate" class="text-2xl font-bold text-gray-900">0%</p>
                            </div>
                        </div>
                    </div>

                    <div class="glass-effect p-6 rounded-xl shadow-lg">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 bg-yellow-100 rounded-lg p-3">
                                <i data-lucide="message-square" class="w-6 h-6 text-yellow-600"></i>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm font-medium text-gray-600">Responses</p>
                                <p id="responsesCount" class="text-2xl font-bold text-gray-900">0</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Campaign List -->
                <div class="glass-effect rounded-xl shadow-lg overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <div class="flex items-center justify-between">
                            <h2 class="text-lg font-semibold text-gray-900">Active Campaigns</h2>
                            <div class="flex items-center space-x-4">
                                <select id="exhibitionFilter" onchange="campaignManager.filterCampaigns()" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                    <option value="">All Exhibitions</option>
                                    <!-- Exhibition options will be loaded here -->
                                </select>
                                <select id="statusFilter" onchange="campaignManager.filterCampaigns()" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                    <option value="">All Status</option>
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Campaign</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Exhibition</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Performance</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="campaignsTableBody" class="bg-white divide-y divide-gray-200">
                                <!-- Campaign rows will be rendered here -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        `;
    }

    initializePage() {
        this.loadExhibitionOptions();
        this.renderCampaignsTable();
        this.updateStatistics();
    }

    async loadCampaigns() {
        try {
            const response = await window.authManager.makeAuthenticatedRequest('backend/api/campaigns.php?action=list');
            const result = await response.json();
            
            if (result.success) {
                this.campaigns = result.campaigns;
            } else {
                throw new Error(result.message);
            }
        } catch (error) {
            console.error('Failed to load campaigns:', error);
            window.app.showToast('Failed to load campaigns', 'error');
        }
    }

    async loadTemplates() {
        try {
            const response = await window.authManager.makeAuthenticatedRequest('backend/api/campaigns.php?action=templates');
            const result = await response.json();
            
            if (result.success) {
                this.templates = result.templates;
            }
        } catch (error) {
            console.error('Failed to load templates:', error);
        }
    }

    async loadExhibitionOptions() {
        try {
            const response = await window.authManager.makeAuthenticatedRequest('backend/api/exhibitions.php?action=list');
            const result = await response.json();
            
            if (result.success) {
                const select = document.getElementById('exhibitionFilter');
                if (select) {
                    result.exhibitions.forEach(exhibition => {
                        const option = document.createElement('option');
                        option.value = exhibition.id;
                        option.textContent = exhibition.name;
                        select.appendChild(option);
                    });
                }
            }
        } catch (error) {
            console.error('Failed to load exhibitions:', error);
        }
    }

    renderCampaignsTable() {
        const tbody = document.getElementById('campaignsTableBody');
        if (!tbody) return;

        const filteredCampaigns = this.getFilteredCampaigns();

        if (filteredCampaigns.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                        <i data-lucide="send" class="w-12 h-12 text-gray-300 mx-auto mb-4"></i>
                        <p class="text-lg font-medium">No campaigns found</p>
                        <p class="text-sm mt-1">Create your first email campaign to get started</p>
                    </td>
                </tr>
            `;
            lucide.createIcons();
            return;
        }

        tbody.innerHTML = filteredCampaigns.map(campaign => this.renderCampaignRow(campaign)).join('');
        lucide.createIcons();
    }

    renderCampaignRow(campaign) {
        const performance = this.calculatePerformance(campaign);
        const statusColor = campaign.is_active ? 'green' : 'gray';
        const typeLabel = this.getCampaignTypeLabel(campaign.campaign_type);

        return `
            <tr class="hover:bg-gray-50">
                <td class="px-6 py-4 whitespace-nowrap">
                    <div>
                        <div class="text-sm font-medium text-gray-900">${campaign.campaign_name}</div>
                        <div class="text-sm text-gray-500">Created ${new Date(campaign.created_at).toLocaleDateString()}</div>
                    </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">
                        ${typeLabel}
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                    ${campaign.exhibition_name}
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="text-sm text-gray-900">
                        <div>${performance.sent} sent</div>
                        <div class="text-gray-500">${performance.opened} opened (${performance.openRate}%)</div>
                        <div class="text-gray-500">${performance.replied} replied</div>
                    </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-${statusColor}-100 text-${statusColor}-800">
                        ${campaign.is_active ? 'Active' : 'Inactive'}
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                    <div class="flex space-x-2">
                        <button onclick="campaignManager.viewCampaign(${campaign.id})" class="text-blue-600 hover:text-blue-900">
                            <i data-lucide="eye" class="w-4 h-4"></i>
                        </button>
                        <button onclick="campaignManager.executeCampaign(${campaign.id})" class="text-green-600 hover:text-green-900">
                            <i data-lucide="play" class="w-4 h-4"></i>
                        </button>
                        <button onclick="campaignManager.editCampaign(${campaign.id})" class="text-gray-600 hover:text-gray-900">
                            <i data-lucide="edit" class="w-4 h-4"></i>
                        </button>
                        <button onclick="campaignManager.toggleCampaign(${campaign.id})" class="text-yellow-600 hover:text-yellow-900">
                            <i data-lucide="${campaign.is_active ? 'pause' : 'play'}" class="w-4 h-4"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
    }

    getCampaignTypeLabel(type) {
        const labels = {
            'pre_show_6mo': 'Pre-Show (6mo)',
            'pre_show_3mo': 'Pre-Show (3mo)',
            'post_show': 'Post-Show',
            'custom': 'Custom'
        };
        return labels[type] || type;
    }

    calculatePerformance(campaign) {
        const sent = parseInt(campaign.emails_sent || 0);
        const delivered = parseInt(campaign.emails_delivered || 0);
        const opened = parseInt(campaign.emails_opened || 0);
        const replied = parseInt(campaign.emails_replied || 0);
        
        const openRate = delivered > 0 ? Math.round((opened / delivered) * 100) : 0;
        
        return { sent, delivered, opened, replied, openRate };
    }

    getFilteredCampaigns() {
        const exhibitionFilter = document.getElementById('exhibitionFilter')?.value || '';
        const statusFilter = document.getElementById('statusFilter')?.value || '';

        return this.campaigns.filter(campaign => {
            if (exhibitionFilter && campaign.exhibition_id != exhibitionFilter) {
                return false;
            }
            
            if (statusFilter === 'active' && !campaign.is_active) {
                return false;
            }
            
            if (statusFilter === 'inactive' && campaign.is_active) {
                return false;
            }
            
            return true;
        });
    }

    filterCampaigns() {
        this.renderCampaignsTable();
        this.updateStatistics();
    }

    updateStatistics() {
        const filteredCampaigns = this.getFilteredCampaigns();
        
        let totalSent = 0;
        let totalOpened = 0;
        let totalDelivered = 0;
        let totalReplied = 0;
        
        filteredCampaigns.forEach(campaign => {
            const stats = this.calculatePerformance(campaign);
            totalSent += stats.sent;
            totalOpened += stats.opened;
            totalDelivered += stats.delivered;
            totalReplied += stats.replied;
        });
        
        const overallOpenRate = totalDelivered > 0 ? Math.round((totalOpened / totalDelivered) * 100) : 0;
        
        document.getElementById('totalCampaignsCount').textContent = filteredCampaigns.length;
        document.getElementById('emailsSentCount').textContent = totalSent;
        document.getElementById('openRate').textContent = overallOpenRate + '%';
        document.getElementById('responsesCount').textContent = totalReplied;
    }

    showCreateModal(exhibitionId = null) {
        const content = `
            <form id="createCampaignForm" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Campaign Name</label>
                    <input type="text" name="campaign_name" required 
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                        placeholder="e.g., Tech Expo 2024 - Pre-Show Email">
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Exhibition</label>
                        <select name="exhibition_id" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">Select exhibition...</option>
                            <!-- Exhibition options will be loaded here -->
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Campaign Type</label>
                        <select name="campaign_type" required onchange="campaignManager.updateTemplateFields()" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">Select type...</option>
                            <option value="pre_show_6mo">Pre-Show (6 Months)</option>
                            <option value="pre_show_3mo">Pre-Show (3 Months)</option>
                            <option value="post_show">Post-Show Follow-up</option>
                            <option value="custom">Custom Campaign</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Subject Template</label>
                    <input type="text" name="subject_template" 
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                        placeholder="Use {exhibition_name}, {company_name} as variables">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">AI Prompt Template</label>
                    <textarea name="ai_prompt_template" rows="4" 
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                        placeholder="Instructions for AI to personalize emails..."></textarea>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Schedule (Optional)</label>
                    <input type="date" name="send_date" 
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                </div>

                <div class="flex justify-end space-x-3 pt-4">
                    <button type="button" onclick="app.closeModal(app.modalContainer.querySelector('[id^=\"modal-\"]').id)" class="px-4 py-2 text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition-colors">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                        Create Campaign
                    </button>
                </div>
            </form>
        `;

        const modalId = window.app.showModal(content, 'Create Email Campaign', 'large');
        
        // Load exhibition options
        this.loadExhibitionOptionsInModal(modalId);
        
        // Setup form submission
        const form = document.getElementById('createCampaignForm');
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            this.createCampaign(new FormData(form), modalId);
        });

        // Pre-fill exhibition if provided
        if (exhibitionId) {
            const exhibitionSelect = form.querySelector('select[name="exhibition_id"]');
            exhibitionSelect.value = exhibitionId;
        }
    }

    async loadExhibitionOptionsInModal(modalId) {
        try {
            const response = await window.authManager.makeAuthenticatedRequest('backend/api/exhibitions.php?action=list');
            const result = await response.json();
            
            if (result.success) {
                const select = document.querySelector('select[name="exhibition_id"]');
                if (select) {
                    result.exhibitions.forEach(exhibition => {
                        const option = document.createElement('option');
                        option.value = exhibition.id;
                        option.textContent = `${exhibition.name} (${new Date(exhibition.start_date).toLocaleDateString()})`;
                        select.appendChild(option);
                    });
                }
            }
        } catch (error) {
            console.error('Failed to load exhibitions:', error);
        }
    }

    updateTemplateFields() {
        const campaignType = document.querySelector('select[name="campaign_type"]').value;
        const template = this.templates[campaignType];
        
        if (template) {
            document.querySelector('input[name="subject_template"]').value = template.subject_template;
            document.querySelector('textarea[name="ai_prompt_template"]').value = template.ai_prompt_template;
        }
    }

    async createCampaign(formData, modalId) {
        try {
            const data = Object.fromEntries(formData.entries());
            
            const response = await window.authManager.makeAuthenticatedRequest('backend/api/campaigns.php?action=create', {
                method: 'POST',
                body: JSON.stringify(data)
            });

            const result = await response.json();

            if (result.success) {
                window.app.closeModal(modalId);
                window.app.showToast('Campaign created successfully', 'success');
                this.loadCampaigns();
                this.renderCampaignsTable();
                this.updateStatistics();
            } else {
                throw new Error(result.message);
            }
        } catch (error) {
            console.error('Failed to create campaign:', error);
            window.app.showToast('Failed to create campaign: ' + error.message, 'error');
        }
    }

    async viewCampaign(id) {
        try {
            const response = await window.authManager.makeAuthenticatedRequest(`backend/api/campaigns.php?action=view&id=${id}`);
            const result = await response.json();
            
            if (result.success) {
                this.showCampaignDetails(result.campaign);
            } else {
                throw new Error(result.message);
            }
        } catch (error) {
            console.error('Failed to load campaign details:', error);
            window.app.showToast('Failed to load campaign details', 'error');
        }
    }

    showCampaignDetails(campaign) {
        const performance = this.calculatePerformance(campaign);
        
        const content = `
            <div class="space-y-6">
                <div>
                    <h4 class="text-lg font-semibold text-gray-900 mb-2">${campaign.campaign_name}</h4>
                    <p class="text-gray-600">${this.getCampaignTypeLabel(campaign.campaign_type)} for ${campaign.exhibition_name}</p>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Status</label>
                        <p class="mt-1">
                            <span class="px-2 py-1 text-xs font-medium rounded-full ${campaign.is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'}">
                                ${campaign.is_active ? 'Active' : 'Inactive'}
                            </span>
                        </p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Created</label>
                        <p class="mt-1 text-gray-900">${new Date(campaign.created_at).toLocaleDateString()}</p>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Performance</label>
                    <div class="grid grid-cols-4 gap-4">
                        <div class="text-center p-3 bg-gray-50 rounded-lg">
                            <p class="text-2xl font-bold text-gray-900">${performance.sent}</p>
                            <p class="text-sm text-gray-600">Sent</p>
                        </div>
                        <div class="text-center p-3 bg-blue-50 rounded-lg">
                            <p class="text-2xl font-bold text-blue-600">${performance.opened}</p>
                            <p class="text-sm text-gray-600">Opened</p>
                        </div>
                        <div class="text-center p-3 bg-green-50 rounded-lg">
                            <p class="text-2xl font-bold text-green-600">${performance.replied}</p>
                            <p class="text-sm text-gray-600">Replied</p>
                        </div>
                        <div class="text-center p-3 bg-purple-50 rounded-lg">
                            <p class="text-2xl font-bold text-purple-600">${performance.openRate}%</p>
                            <p class="text-sm text-gray-600">Open Rate</p>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Actions</label>
                    <div class="flex flex-wrap gap-2">
                        <button onclick="campaignManager.executeCampaign(${campaign.id})" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors">
                            <i data-lucide="play" class="w-4 h-4 mr-2"></i>
                            Execute Now
                        </button>
                        <button onclick="campaignManager.editCampaign(${campaign.id})" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                            <i data-lucide="edit" class="w-4 h-4 mr-2"></i>
                            Edit Campaign
                        </button>
                        <button onclick="campaignManager.duplicateCampaign(${campaign.id})" class="px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition-colors">
                            <i data-lucide="copy" class="w-4 h-4 mr-2"></i>
                            Duplicate
                        </button>
                        <button onclick="campaignManager.viewEmailLogs(${campaign.id})" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors">
                            <i data-lucide="file-text" class="w-4 h-4 mr-2"></i>
                            View Logs
                        </button>
                    </div>
                </div>
            </div>
        `;

        window.app.showModal(content, campaign.campaign_name, 'large');
    }

    async executeCampaign(id) {
        if (!confirm('Are you sure you want to execute this campaign? This will send emails to all target leads.')) {
            return;
        }

        try {
            const response = await window.authManager.makeAuthenticatedRequest('backend/api/campaigns.php?action=execute', {
                method: 'POST',
                body: JSON.stringify({ 
                    campaign_id: id,
                    options: {
                        delay_between_emails: true
                    }
                })
            });

            const result = await response.json();

            if (result.success) {
                window.app.showToast(`Campaign executed: ${result.results.sent} emails sent, ${result.results.failed} failed`, 'success');
                this.loadCampaigns();
                this.renderCampaignsTable();
                this.updateStatistics();
            } else {
                throw new Error(result.message);
            }
        } catch (error) {
            console.error('Campaign execution failed:', error);
            window.app.showToast('Campaign execution failed: ' + error.message, 'error');
        }
    }

    async processResponses() {
        try {
            const response = await window.authManager.makeAuthenticatedRequest('backend/api/campaigns.php?action=process-responses', {
                method: 'POST'
            });

            const result = await response.json();

            if (result.success) {
                window.app.showToast(result.message, 'success');
            } else {
                throw new Error(result.message);
            }
        } catch (error) {
            console.error('Failed to process responses:', error);
            window.app.showToast('Failed to process responses: ' + error.message, 'error');
        }
    }

    editCampaign(id) {
        window.app.showToast('Campaign editing coming soon', 'info');
    }

    toggleCampaign(id) {
        window.app.showToast('Toggle campaign status coming soon', 'info');
    }

    duplicateCampaign(id) {
        window.app.showToast('Campaign duplication coming soon', 'info');
    }

    viewEmailLogs(id) {
        window.app.showToast('Email logs viewer coming soon', 'info');
    }
}

// Initialize campaign manager
window.campaignManager = new CampaignManager();
