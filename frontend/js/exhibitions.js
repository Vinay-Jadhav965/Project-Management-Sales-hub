// Exhibition management functionality
class ExhibitionManager {
    constructor() {
        this.exhibitions = [];
        this.currentExhibition = null;
    }

    async renderExhibitionsPage() {
        await this.loadExhibitions();
        
        return `
            <div class="space-y-6">
                <div class="flex justify-between items-center">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900">Exhibitions</h1>
                        <p class="mt-2 text-gray-600">Manage your exhibition shows and track leads</p>
                    </div>
                    <div class="flex space-x-3">
                        <button onclick="exhibitionManager.showCreateModal()" class="flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                            <i data-lucide="plus" class="w-4 h-4 mr-2"></i>
                            New Exhibition
                        </button>
                    </div>
                </div>

                <!-- Filters -->
                <div class="glass-effect p-4 rounded-xl shadow-lg">
                    <div class="flex flex-wrap gap-4">
                        <select id="statusFilter" onchange="exhibitionManager.filterExhibitions()" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">All Status</option>
                            <option value="upcoming">Upcoming</option>
                            <option value="active">Active</option>
                            <option value="completed">Completed</option>
                        </select>
                        <input type="text" id="searchInput" placeholder="Search exhibitions..." onkeyup="exhibitionManager.searchExhibitions()" 
                            class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    </div>
                </div>

                <!-- Exhibitions Grid -->
                <div id="exhibitionsGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <!-- Exhibition cards will be rendered here -->
                </div>
            </div>
        `;
    }

    initializePage() {
        this.renderExhibitionCards();
    }

    async loadExhibitions() {
        try {
            const response = await window.authManager.makeAuthenticatedRequest('backend/api/exhibitions.php?action=list');
            const result = await response.json();
            
            if (result.success) {
                this.exhibitions = result.exhibitions;
            } else {
                throw new Error(result.message);
            }
        } catch (error) {
            console.error('Failed to load exhibitions:', error);
            window.app.showToast('Failed to load exhibitions', 'error');
        }
    }

    renderExhibitionCards() {
        const grid = document.getElementById('exhibitionsGrid');
        if (!grid) return;

        if (this.exhibitions.length === 0) {
            grid.innerHTML = `
                <div class="col-span-full text-center py-12">
                    <i data-lucide="calendar-x" class="w-12 h-12 text-gray-300 mx-auto mb-4"></i>
                    <h3 class="text-lg font-medium text-gray-900">No exhibitions found</h3>
                    <p class="text-gray-600 mt-2">Get started by creating your first exhibition</p>
                    <button onclick="exhibitionManager.showCreateModal()" class="mt-4 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                        Create Exhibition
                    </button>
                </div>
            `;
            lucide.createIcons();
            return;
        }

        grid.innerHTML = this.exhibitions.map(exhibition => this.renderExhibitionCard(exhibition)).join('');
        lucide.createIcons();
    }

    renderExhibitionCard(exhibition) {
        const statusColors = {
            upcoming: 'blue',
            active: 'green',
            completed: 'gray'
        };

        const statusColor = statusColors[exhibition.status] || 'gray';
        const startDate = new Date(exhibition.start_date).toLocaleDateString();
        const endDate = new Date(exhibition.end_date).toLocaleDateString();

        return `
            <div class="glass-effect p-6 rounded-xl shadow-lg hover:shadow-xl transition-shadow cursor-pointer" onclick="exhibitionManager.viewExhibition(${exhibition.id})">
                <div class="flex items-start justify-between mb-4">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">${exhibition.name}</h3>
                        <p class="text-sm text-gray-600">${exhibition.venue || 'Venue TBD'}</p>
                    </div>
                    <span class="px-2 py-1 text-xs font-medium bg-${statusColor}-100 text-${statusColor}-800 rounded-full">
                        ${exhibition.status}
                    </span>
                </div>

                <div class="space-y-3">
                    <div class="flex items-center text-sm text-gray-600">
                        <i data-lucide="calendar" class="w-4 h-4 mr-2"></i>
                        ${startDate} - ${endDate}
                    </div>
                    
                    <div class="flex items-center text-sm text-gray-600">
                        <i data-lucide="map-pin" class="w-4 h-4 mr-2"></i>
                        ${exhibition.city || 'City TBD'}, ${exhibition.country || 'Country TBD'}
                    </div>

                    <div class="flex items-center text-sm text-gray-600">
                        <i data-lucide="users" class="w-4 h-4 mr-2"></i>
                        ${exhibition.total_stands || 0} stands
                    </div>
                </div>

                <div class="mt-4 pt-4 border-t border-gray-200">
                    <div class="flex justify-between text-sm">
                        <div class="flex items-center">
                            <div class="w-2 h-2 bg-green-500 rounded-full mr-2"></div>
                            <span class="text-gray-600">Won: ${exhibition.won_stands || 0}</span>
                        </div>
                        <div class="flex items-center">
                            <div class="w-2 h-2 bg-blue-500 rounded-full mr-2"></div>
                            <span class="text-gray-600">Contacted: ${exhibition.contacted || 0}</span>
                        </div>
                        <div class="flex items-center">
                            <div class="w-2 h-2 bg-gray-500 rounded-full mr-2"></div>
                            <span class="text-gray-600">Lost: ${exhibition.lost_stands || 0}</span>
                        </div>
                    </div>
                </div>

                <div class="mt-4 flex space-x-2">
                    <button onclick="event.stopPropagation(); exhibitionManager.viewExhibition(${exhibition.id})" 
                        class="flex-1 px-3 py-2 bg-blue-50 text-blue-600 rounded-lg hover:bg-blue-100 transition-colors text-sm font-medium">
                        View Details
                    </button>
                    <button onclick="event.stopPropagation(); exhibitionManager.editExhibition(${exhibition.id})" 
                        class="px-3 py-2 bg-gray-50 text-gray-600 rounded-lg hover:bg-gray-100 transition-colors">
                        <i data-lucide="edit" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>
        `;
    }

    async viewExhibition(id) {
        try {
            const response = await window.authManager.makeAuthenticatedRequest(`backend/api/exhibitions.php?action=view&id=${id}`);
            const result = await response.json();
            
            if (result.success) {
                this.currentExhibition = result.exhibition;
                this.showExhibitionDetails();
            } else {
                throw new Error(result.message);
            }
        } catch (error) {
            console.error('Failed to load exhibition details:', error);
            window.app.showToast('Failed to load exhibition details', 'error');
        }
    }

    showExhibitionDetails() {
        const exhibition = this.currentExhibition;
        const startDate = new Date(exhibition.start_date).toLocaleDateString();
        const endDate = new Date(exhibition.end_date).toLocaleDateString();

        const content = `
            <div class="space-y-6">
                <div>
                    <h4 class="text-lg font-semibold text-gray-900 mb-2">${exhibition.name}</h4>
                    <p class="text-gray-600">${exhibition.description || 'No description available'}</p>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Venue</label>
                        <p class="mt-1 text-gray-900">${exhibition.venue || 'TBD'}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Location</label>
                        <p class="mt-1 text-gray-900">${exhibition.city || 'TBD'}, ${exhibition.country || 'TBD'}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Dates</label>
                        <p class="mt-1 text-gray-900">${startDate} - ${endDate}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Status</label>
                        <p class="mt-1">
                            <span class="px-2 py-1 text-xs font-medium bg-${exhibition.status === 'upcoming' ? 'blue' : exhibition.status === 'active' ? 'green' : 'gray'}-100 text-${exhibition.status === 'upcoming' ? 'blue' : exhibition.status === 'active' ? 'green' : 'gray'}-800 rounded-full">
                                ${exhibition.status}
                            </span>
                        </p>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Statistics</label>
                    <div class="grid grid-cols-3 gap-4">
                        <div class="text-center p-3 bg-gray-50 rounded-lg">
                            <p class="text-2xl font-bold text-gray-900">${exhibition.statistics?.total_stands || 0}</p>
                            <p class="text-sm text-gray-600">Total Stands</p>
                        </div>
                        <div class="text-center p-3 bg-green-50 rounded-lg">
                            <p class="text-2xl font-bold text-green-600">${exhibition.statistics?.won || 0}</p>
                            <p class="text-sm text-gray-600">Projects Won</p>
                        </div>
                        <div class="text-center p-3 bg-blue-50 rounded-lg">
                            <p class="text-2xl font-bold text-blue-600">${exhibition.statistics?.contacted || 0}</p>
                            <p class="text-sm text-gray-600">Contacted</p>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Actions</label>
                    <div class="flex flex-wrap gap-2">
                        <button onclick="exhibitionManager.uploadFloorplan(${exhibition.id})" class="px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition-colors">
                            <i data-lucide="upload" class="w-4 h-4 mr-2"></i>
                            Upload Floorplan
                        </button>
                        <button onclick="exhibitionManager.manageStands(${exhibition.id})" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                            <i data-lucide="grid" class="w-4 h-4 mr-2"></i>
                            Manage Stands
                        </button>
                        <button onclick="exhibitionManager.createCampaign(${exhibition.id})" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors">
                            <i data-lucide="send" class="w-4 h-4 mr-2"></i>
                            Create Campaign
                        </button>
                    </div>
                </div>
            </div>
        `;

        window.app.showModal(content, exhibition.name, 'large');
    }

    showCreateModal() {
        const content = `
            <form id="createExhibitionForm" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Exhibition Name *</label>
                    <input type="text" name="name" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Description</label>
                    <textarea name="description" rows="3" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"></textarea>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Venue</label>
                        <input type="text" name="venue" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">City</label>
                        <input type="text" name="city" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Country</label>
                        <input type="text" name="country" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Start Date *</label>
                        <input type="date" name="start_date" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">End Date *</label>
                        <input type="date" name="end_date" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Website URL</label>
                        <input type="url" name="website_url" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    </div>
                </div>

                <div class="flex justify-end space-x-3 pt-4">
                    <button type="button" onclick="app.closeModal(app.modalContainer.querySelector('[id^=\"modal-\"]').id)" class="px-4 py-2 text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition-colors">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                        Create Exhibition
                    </button>
                </div>
            </form>
        `;

        const modalId = window.app.showModal(content, 'Create New Exhibition', 'large');
        
        // Setup form submission
        const form = document.getElementById('createExhibitionForm');
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            this.createExhibition(new FormData(form), modalId);
        });
    }

    async createExhibition(formData, modalId) {
        try {
            const data = Object.fromEntries(formData.entries());
            
            const response = await window.authManager.makeAuthenticatedRequest('backend/api/exhibitions.php?action=create', {
                method: 'POST',
                body: JSON.stringify(data)
            });

            const result = await response.json();

            if (result.success) {
                window.app.closeModal(modalId);
                window.app.showToast('Exhibition created successfully', 'success');
                this.loadExhibitions();
                this.renderExhibitionCards();
            } else {
                throw new Error(result.message);
            }
        } catch (error) {
            console.error('Failed to create exhibition:', error);
            window.app.showToast('Failed to create exhibition: ' + error.message, 'error');
        }
    }

    async editExhibition(id) {
        // Load exhibition data and show edit modal
        await this.viewExhibition(id);
        // TODO: Implement edit modal
        window.app.showToast('Edit functionality coming soon', 'info');
    }

    uploadFloorplan(exhibitionId) {
        window.app.closeModal(window.app.modalContainer.querySelector('[id^="modal-"]').id);
        if (window.floorplanManager) {
            window.floorplanManager.showUploadModal(exhibitionId);
        }
    }

    manageStands(exhibitionId) {
        window.app.closeModal(window.app.modalContainer.querySelector('[id^="modal-"]').id);
        window.app.navigateTo('leads');
        // TODO: Filter leads by exhibition
    }

    createCampaign(exhibitionId) {
        window.app.closeModal(window.app.modalContainer.querySelector('[id^="modal-"]').id);
        if (window.campaignManager) {
            window.campaignManager.showCreateModal(exhibitionId);
        }
    }

    filterExhibitions() {
        const status = document.getElementById('statusFilter').value;
        // TODO: Implement filtering
        console.log('Filter by status:', status);
    }

    searchExhibitions() {
        const query = document.getElementById('searchInput').value.toLowerCase();
        // TODO: Implement search
        console.log('Search:', query);
    }
}

// Initialize exhibition manager
window.exhibitionManager = new ExhibitionManager();
