// Lead management functionality
class LeadManager {
    constructor() {
        this.leads = [];
        this.currentExhibition = null;
        this.filters = {
            status: '',
            exhibition: '',
            search: ''
        };
    }

    async renderLeadsPage() {
        await this.loadLeads();
        
        return `
            <div class="space-y-6">
                <div class="flex justify-between items-center">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900">Lead Management</h1>
                        <p class="mt-2 text-gray-600">Track and manage your exhibition leads</p>
                    </div>
                    <div class="flex space-x-3">
                        <button onclick="leadManager.showImportModal()" class="flex items-center px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors">
                            <i data-lucide="upload" class="w-4 h-4 mr-2"></i>
                            Import Leads
                        </button>
                        <button onclick="leadManager.extractContacts()" class="flex items-center px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition-colors">
                            <i data-lucide="search" class="w-4 h-4 mr-2"></i>
                            Extract Contacts
                        </button>
                    </div>
                </div>

                <!-- Filters and Stats -->
                <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
                    <!-- Filters -->
                    <div class="lg:col-span-3 glass-effect p-4 rounded-xl shadow-lg">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <select id="exhibitionFilter" onchange="leadManager.filterLeads()" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                <option value="">All Exhibitions</option>
                                <!-- Exhibition options will be loaded here -->
                            </select>
                            <select id="statusFilter" onchange="leadManager.filterLeads()" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                <option value="">All Status</option>
                                <option value="uncontacted">Uncontacted</option>
                                <option value="contacted">Contacted</option>
                                <option value="responded">Responded</option>
                                <option value="brief_sent">Brief Sent</option>
                                <option value="won">Won</option>
                                <option value="lost">Lost</option>
                                <option value="not_interested">Not Interested</option>
                            </select>
                            <input type="text" id="searchInput" placeholder="Search leads..." onkeyup="leadManager.searchLeads()" 
                                class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>
                    </div>

                    <!-- Quick Stats -->
                    <div class="glass-effect p-4 rounded-xl shadow-lg">
                        <div class="text-center">
                            <p class="text-sm font-medium text-gray-600">Total Leads</p>
                            <p id="totalLeadsCount" class="text-2xl font-bold text-gray-900">0</p>
                        </div>
                    </div>
                </div>

                <!-- Lead Table -->
                <div class="glass-effect rounded-xl shadow-lg overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Company</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Contact</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Exhibition</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Last Contact</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="leadsTableBody" class="bg-white divide-y divide-gray-200">
                                <!-- Lead rows will be rendered here -->
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Review Queue Section -->
                <div class="glass-effect p-6 rounded-xl shadow-lg">
                    <div class="flex justify-between items-center mb-4">
                        <h2 class="text-lg font-semibold text-gray-900">Human Review Queue</h2>
                        <button onclick="leadManager.showReviewQueue()" class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                            View All
                        </button>
                    </div>
                    <div id="reviewQueuePreview" class="space-y-2">
                        <!-- Review queue items will be loaded here -->
                    </div>
                </div>
            </div>
        `;
    }

    initializePage() {
        this.loadExhibitionOptions();
        this.renderLeadsTable();
        this.loadReviewQueuePreview();
    }

    async loadLeads() {
        try {
            const response = await window.authManager.makeAuthenticatedRequest('backend/api/leads.php?action=list');
            const result = await response.json();
            
            if (result.success) {
                this.leads = result.leads;
            } else {
                throw new Error(result.message);
            }
        } catch (error) {
            console.error('Failed to load leads:', error);
            window.app.showToast('Failed to load leads', 'error');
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

    renderLeadsTable() {
        const tbody = document.getElementById('leadsTableBody');
        const totalLeadsCount = document.getElementById('totalLeadsCount');
        
        if (!tbody) return;

        const filteredLeads = this.getFilteredLeads();
        
        // Update total count
        if (totalLeadsCount) {
            totalLeadsCount.textContent = filteredLeads.length;
        }

        if (filteredLeads.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                        <i data-lucide="users" class="w-12 h-12 text-gray-300 mx-auto mb-4"></i>
                        <p class="text-lg font-medium">No leads found</p>
                        <p class="text-sm mt-1">Try adjusting your filters or import new leads</p>
                    </td>
                </tr>
            `;
            lucide.createIcons();
            return;
        }

        tbody.innerHTML = filteredLeads.map(lead => this.renderLeadRow(lead)).join('');
        lucide.createIcons();
    }

    renderLeadRow(lead) {
        const statusColors = {
            uncontacted: 'gray',
            contacted: 'blue',
            responded: 'purple',
            brief_sent: 'yellow',
            won: 'green',
            lost: 'red',
            not_interested: 'gray'
        };

        const statusColor = statusColors[lead.status] || 'gray';
        const lastContact = lead.last_contacted ? new Date(lead.last_contacted).toLocaleDateString() : 'Never';

        return `
            <tr class="hover:bg-gray-50">
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="flex items-center">
                        <div class="flex-shrink-0 h-10 w-10">
                            <div class="h-10 w-10 rounded-full bg-gray-200 flex items-center justify-center">
                                <i data-lucide="building" class="w-5 h-5 text-gray-500"></i>
                            </div>
                        </div>
                        <div class="ml-4">
                            <div class="text-sm font-medium text-gray-900">${lead.company_name}</div>
                            <div class="text-sm text-gray-500">${lead.stand_number}</div>
                        </div>
                    </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="text-sm text-gray-900">${lead.contact_email || 'N/A'}</div>
                    <div class="text-sm text-gray-500">${lead.contact_phone || 'N/A'}</div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                    ${lead.exhibition_name}
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-${statusColor}-100 text-${statusColor}-800">
                        ${lead.status.replace('_', ' ')}
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                    ${lastContact}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                    <div class="flex space-x-2">
                        <button onclick="leadManager.viewLead(${lead.id})" class="text-blue-600 hover:text-blue-900">
                            <i data-lucide="eye" class="w-4 h-4"></i>
                        </button>
                        <button onclick="leadManager.editLead(${lead.id})" class="text-gray-600 hover:text-gray-900">
                            <i data-lucide="edit" class="w-4 h-4"></i>
                        </button>
                        <button onclick="leadManager.sendEmail(${lead.id})" class="text-green-600 hover:text-green-900">
                            <i data-lucide="mail" class="w-4 h-4"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
    }

    getFilteredLeads() {
        return this.leads.filter(lead => {
            // Filter by exhibition
            if (this.filters.exhibition && lead.exhibition_id != this.filters.exhibition) {
                return false;
            }
            
            // Filter by status
            if (this.filters.status && lead.status !== this.filters.status) {
                return false;
            }
            
            // Filter by search
            if (this.filters.search) {
                const searchLower = this.filters.search.toLowerCase();
                return lead.company_name.toLowerCase().includes(searchLower) ||
                       lead.contact_email.toLowerCase().includes(searchLower) ||
                       lead.stand_number.toLowerCase().includes(searchLower);
            }
            
            return true;
        });
    }

    filterLeads() {
        this.filters.exhibition = document.getElementById('exhibitionFilter').value;
        this.filters.status = document.getElementById('statusFilter').value;
        this.renderLeadsTable();
    }

    searchLeads() {
        this.filters.search = document.getElementById('searchInput').value;
        this.renderLeadsTable();
    }

    async viewLead(id) {
        try {
            const response = await window.authManager.makeAuthenticatedRequest(`backend/api/leads.php?action=view&id=${id}`);
            const result = await response.json();
            
            if (result.success) {
                this.showLeadDetails(result.lead);
            } else {
                throw new Error(result.message);
            }
        } catch (error) {
            console.error('Failed to load lead details:', error);
            window.app.showToast('Failed to load lead details', 'error');
        }
    }

    showLeadDetails(lead) {
        const content = `
            <div class="space-y-6">
                <div>
                    <h4 class="text-lg font-semibold text-gray-900 mb-2">${lead.company_name}</h4>
                    <p class="text-gray-600">Stand ${lead.stand_number} at ${lead.exhibition_name}</p>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Contact Email</label>
                        <p class="mt-1 text-gray-900">${lead.contact_email || 'N/A'}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Contact Phone</label>
                        <p class="mt-1 text-gray-900">${lead.contact_phone || 'N/A'}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Website</label>
                        <p class="mt-1 text-gray-900">
                            ${lead.website ? `<a href="${lead.website}" target="_blank" class="text-blue-600 hover:underline">${lead.website}</a>` : 'N/A'}
                        </p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Status</label>
                        <p class="mt-1">
                            <span class="px-2 py-1 text-xs font-medium bg-gray-100 text-gray-800 rounded-full">
                                ${lead.status.replace('_', ' ')}
                            </span>
                        </p>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Notes</label>
                    <div class="p-3 bg-gray-50 rounded-lg">
                        <p class="text-gray-900">${lead.notes || 'No notes available'}</p>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Actions</label>
                    <div class="flex flex-wrap gap-2">
                        <button onclick="leadManager.sendEmail(${lead.id})" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                            <i data-lucide="mail" class="w-4 h-4 mr-2"></i>
                            Send Email
                        </button>
                        <button onclick="leadManager.updateStatus(${lead.id})" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors">
                            <i data-lucide="refresh-cw" class="w-4 h-4 mr-2"></i>
                            Update Status
                        </button>
                        <button onclick="leadManager.extractContactsForLead(${lead.id})" class="px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition-colors">
                            <i data-lucide="search" class="w-4 h-4 mr-2"></i>
                            Extract Contacts
                        </button>
                    </div>
                </div>
            </div>
        `;

        window.app.showModal(content, lead.company_name, 'medium');
    }

    showImportModal() {
        const content = `
            <form id="importLeadsForm" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Import Method</label>
                    <div class="mt-2 space-y-2">
                        <label class="flex items-center">
                            <input type="radio" name="import_method" value="csv" checked class="mr-2">
                            <span>Import from CSV file</span>
                        </label>
                        <label class="flex items-center">
                            <input type="radio" name="import_method" value="exhibition" class="mr-2">
                            <span>Import from exhibition website</span>
                        </label>
                    </div>
                </div>

                <div id="csvImportSection">
                    <label class="block text-sm font-medium text-gray-700">CSV File</label>
                    <input type="file" name="csv_file" accept=".csv" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg">
                    <p class="mt-1 text-sm text-gray-500">CSV should contain: company_name, contact_email, contact_phone, website, exhibition_id</p>
                </div>

                <div id="exhibitionImportSection" class="hidden">
                    <label class="block text-sm font-medium text-gray-700">Exhibition</label>
                    <select name="exhibition_id" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg">
                        <option value="">Select exhibition</option>
                        <!-- Exhibition options will be loaded here -->
                    </select>
                </div>

                <div class="flex justify-end space-x-3 pt-4">
                    <button type="button" onclick="app.closeModal(app.modalContainer.querySelector('[id^=\"modal-\"]').id)" class="px-4 py-2 text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition-colors">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                        Import Leads
                    </button>
                </div>
            </form>
        `;

        const modalId = window.app.showModal(content, 'Import Leads', 'medium');
        
        // Setup form interactions
        this.setupImportForm(modalId);
    }

    setupImportForm(modalId) {
        const form = document.getElementById('importLeadsForm');
        const importMethodRadios = form.querySelectorAll('input[name="import_method"]');
        const csvSection = document.getElementById('csvImportSection');
        const exhibitionSection = document.getElementById('exhibitionImportSection');

        importMethodRadios.forEach(radio => {
            radio.addEventListener('change', (e) => {
                if (e.target.value === 'csv') {
                    csvSection.classList.remove('hidden');
                    exhibitionSection.classList.add('hidden');
                } else {
                    csvSection.classList.add('hidden');
                    exhibitionSection.classList.remove('hidden');
                }
            });
        });

        form.addEventListener('submit', (e) => {
            e.preventDefault();
            this.importLeads(new FormData(form), modalId);
        });
    }

    async importLeads(formData, modalId) {
        try {
            const importMethod = formData.get('import_method');
            
            if (importMethod === 'csv') {
                // Handle CSV import
                const fileInput = document.querySelector('input[name="csv_file"]');
                const file = fileInput.files[0];
                
                if (!file) {
                    window.app.showToast('Please select a CSV file', 'error');
                    return;
                }
                
                // TODO: Implement CSV parsing and import
                window.app.showToast('CSV import coming soon', 'info');
            } else {
                // Handle exhibition import
                const exhibitionId = formData.get('exhibition_id');
                if (!exhibitionId) {
                    window.app.showToast('Please select an exhibition', 'error');
                    return;
                }
                
                // TODO: Implement exhibition website scraping
                window.app.showToast('Exhibition import coming soon', 'info');
            }
            
        } catch (error) {
            console.error('Import failed:', error);
            window.app.showToast('Import failed: ' + error.message, 'error');
        }
    }

    async extractContacts() {
        window.app.showToast('Contact extraction feature coming soon', 'info');
    }

    async sendEmail(leadId) {
        window.app.showToast('Email composer coming soon', 'info');
    }

    async updateStatus(leadId) {
        window.app.showToast('Status update coming soon', 'info');
    }

    async extractContactsForLead(leadId) {
        window.app.showToast('Contact extraction for lead coming soon', 'info');
    }

    async loadReviewQueuePreview() {
        try {
            const response = await window.authManager.makeAuthenticatedRequest('backend/api/leads.php?action=review-queue&limit=3');
            const result = await response.json();
            
            if (result.success) {
                this.renderReviewQueuePreview(result.items);
            }
        } catch (error) {
            console.error('Failed to load review queue:', error);
        }
    }

    renderReviewQueuePreview(items) {
        const container = document.getElementById('reviewQueuePreview');
        if (!container) return;

        if (items.length === 0) {
            container.innerHTML = `
                <div class="text-center py-4 text-gray-500">
                    <i data-lucide="check-circle" class="w-8 h-8 text-green-500 mx-auto mb-2"></i>
                    <p class="text-sm">All caught up! No items need review.</p>
                </div>
            `;
            lucide.createIcons();
            return;
        }

        container.innerHTML = items.map(item => `
            <div class="flex items-center justify-between p-3 bg-yellow-50 rounded-lg">
                <div class="flex-1">
                    <p class="text-sm font-medium text-gray-900">${item.company_name}</p>
                    <p class="text-xs text-gray-600">${item.question}</p>
                </div>
                <button onclick="leadManager.reviewItem(${item.id})" class="px-3 py-1 bg-yellow-600 text-white text-xs rounded hover:bg-yellow-700 transition-colors">
                    Review
                </button>
            </div>
        `).join('');
    }

    showReviewQueue() {
        window.app.showToast('Full review queue coming soon', 'info');
    }

    editLead(leadId) {
        window.app.showToast('Lead editing coming soon', 'info');
    }

    reviewItem(itemId) {
        window.app.showToast('Review interface coming soon', 'info');
    }
}

// Initialize lead manager
window.leadManager = new LeadManager();
