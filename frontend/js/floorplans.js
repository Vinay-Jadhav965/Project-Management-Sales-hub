// Floor plan visualization functionality
class FloorplanManager {
    constructor() {
        this.exhibitions = [];
        this.currentFloorplan = null;
        this.canvas = null;
        this.ctx = null;
        this.stands = [];
        this.scale = 1;
        this.offset = { x: 0, y: 0 };
        this.isDragging = false;
        this.dragStart = { x: 0, y: 0 };
        this.selectedStand = null;
    }

    async renderFloorplansPage() {
        await this.loadExhibitions();
        
        return `
            <div class="space-y-6">
                <div class="flex justify-between items-center">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900">Floor Plans</h1>
                        <p class="mt-2 text-gray-600">Visualize exhibition layouts and track lead progress</p>
                    </div>
                    <div class="flex space-x-3">
                        <button onclick="floorplanManager.showUploadModal()" class="flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                            <i data-lucide="upload" class="w-4 h-4 mr-2"></i>
                            Upload Floorplan
                        </button>
                    </div>
                </div>

                <!-- Exhibition Selector -->
                <div class="glass-effect p-4 rounded-xl shadow-lg">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Select Exhibition</label>
                    <select id="exhibitionSelector" onchange="floorplanManager.loadExhibitionFloorplan()" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        <option value="">Choose an exhibition...</option>
                        <!-- Exhibition options will be loaded here -->
                    </select>
                </div>

                <!-- Floorplan Viewer -->
                <div id="floorplanContainer" class="hidden">
                    <div class="glass-effect rounded-xl shadow-lg overflow-hidden">
                        <!-- Toolbar -->
                        <div class="bg-gray-50 border-b border-gray-200 p-4">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-4">
                                    <button onclick="floorplanManager.zoomIn()" class="p-2 bg-white border border-gray-300 rounded hover:bg-gray-50">
                                        <i data-lucide="zoom-in" class="w-4 h-4"></i>
                                    </button>
                                    <button onclick="floorplanManager.zoomOut()" class="p-2 bg-white border border-gray-300 rounded hover:bg-gray-50">
                                        <i data-lucide="zoom-out" class="w-4 h-4"></i>
                                    </button>
                                    <button onclick="floorplanManager.resetView()" class="p-2 bg-white border border-gray-300 rounded hover:bg-gray-50">
                                        <i data-lucide="maximize-2" class="w-4 h-4"></i>
                                    </button>
                                    <span class="text-sm text-gray-600">Zoom: <span id="zoomLevel">100%</span></span>
                                </div>
                                
                                <div class="flex items-center space-x-4">
                                    <!-- Status Legend -->
                                    <div class="flex items-center space-x-2">
                                        <span class="text-sm text-gray-600">Legend:</span>
                                        <div class="flex items-center space-x-1">
                                            <div class="w-3 h-3 bg-gray-400 rounded"></div>
                                            <span class="text-xs">Uncontacted</span>
                                        </div>
                                        <div class="flex items-center space-x-1">
                                            <div class="w-3 h-3 bg-blue-500 rounded"></div>
                                            <span class="text-xs">Contacted</span>
                                        </div>
                                        <div class="flex items-center space-x-1">
                                            <div class="w-3 h-3 bg-purple-500 rounded"></div>
                                            <span class="text-xs">Responded</span>
                                        </div>
                                        <div class="flex items-center space-x-1">
                                            <div class="w-3 h-3 bg-yellow-500 rounded"></div>
                                            <span class="text-xs">Brief Sent</span>
                                        </div>
                                        <div class="flex items-center space-x-1">
                                            <div class="w-3 h-3 bg-green-500 rounded"></div>
                                            <span class="text-xs">Won</span>
                                        </div>
                                        <div class="flex items-center space-x-1">
                                            <div class="w-3 h-3 bg-red-500 rounded"></div>
                                            <span class="text-xs">Lost</span>
                                        </div>
                                    </div>
                                    
                                    <button onclick="floorplanManager.toggleEditMode()" class="p-2 bg-white border border-gray-300 rounded hover:bg-gray-50">
                                        <i data-lucide="edit" class="w-4 h-4"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Canvas Container -->
                        <div class="relative bg-gray-100" style="height: 600px;">
                            <canvas id="floorplanCanvas" class="absolute inset-0 cursor-move"></canvas>
                            
                            <!-- Stand Details Panel -->
                            <div id="standDetailsPanel" class="absolute top-4 right-4 w-80 glass-effect p-4 rounded-lg shadow-lg hidden">
                                <div class="flex justify-between items-center mb-3">
                                    <h3 class="font-semibold text-gray-900">Stand Details</h3>
                                    <button onclick="floorplanManager.closeStandDetails()" class="text-gray-400 hover:text-gray-600">
                                        <i data-lucide="x" class="w-4 h-4"></i>
                                    </button>
                                </div>
                                <div id="standDetailsContent">
                                    <!-- Stand details will be loaded here -->
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Statistics -->
                <div id="floorplanStats" class="hidden">
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <div class="glass-effect p-4 rounded-lg text-center">
                            <p class="text-2xl font-bold text-gray-900" id="totalStandsCount">0</p>
                            <p class="text-sm text-gray-600">Total Stands</p>
                        </div>
                        <div class="glass-effect p-4 rounded-lg text-center">
                            <p class="text-2xl font-bold text-blue-600" id="contactedStandsCount">0</p>
                            <p class="text-sm text-gray-600">Contacted</p>
                        </div>
                        <div class="glass-effect p-4 rounded-lg text-center">
                            <p class="text-2xl font-bold text-green-600" id="wonStandsCount">0</p>
                            <p class="text-sm text-gray-600">Projects Won</p>
                        </div>
                        <div class="glass-effect p-4 rounded-lg text-center">
                            <p class="text-2xl font-bold text-purple-600" id="conversionRate">0%</p>
                            <p class="text-sm text-gray-600">Conversion Rate</p>
                        </div>
                    </div>
                </div>
            </div>
        `;
    }

    initializePage() {
        this.loadExhibitionOptions();
        this.setupCanvas();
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

    loadExhibitionOptions() {
        const selector = document.getElementById('exhibitionSelector');
        if (!selector) return;

        this.exhibitions.forEach(exhibition => {
            const option = document.createElement('option');
            option.value = exhibition.id;
            option.textContent = `${exhibition.name} (${exhibition.start_date})`;
            selector.appendChild(option);
        });
    }

    setupCanvas() {
        this.canvas = document.getElementById('floorplanCanvas');
        if (!this.canvas) return;

        this.ctx = this.canvas.getContext('2d');
        
        // Set canvas size
        const container = this.canvas.parentElement;
        this.canvas.width = container.offsetWidth;
        this.canvas.height = container.offsetHeight;

        // Setup event listeners
        this.setupCanvasEvents();
        
        // Initial render
        this.render();
    }

    setupCanvasEvents() {
        // Mouse events
        this.canvas.addEventListener('mousedown', (e) => this.handleMouseDown(e));
        this.canvas.addEventListener('mousemove', (e) => this.handleMouseMove(e));
        this.canvas.addEventListener('mouseup', (e) => this.handleMouseUp(e));
        this.canvas.addEventListener('wheel', (e) => this.handleWheel(e));
        this.canvas.addEventListener('dblclick', (e) => this.handleDoubleClick(e));

        // Touch events for mobile
        this.canvas.addEventListener('touchstart', (e) => this.handleTouchStart(e));
        this.canvas.addEventListener('touchmove', (e) => this.handleTouchMove(e));
        this.canvas.addEventListener('touchend', (e) => this.handleTouchEnd(e));
    }

    async loadExhibitionFloorplan() {
        const selector = document.getElementById('exhibitionSelector');
        const exhibitionId = selector.value;
        
        if (!exhibitionId) {
            this.hideFloorplan();
            return;
        }

        try {
            // Load exhibition details
            const response = await window.authManager.makeAuthenticatedRequest(`backend/api/exhibitions.php?action=view&id=${exhibitionId}`);
            const result = await response.json();
            
            if (result.success) {
                this.currentFloorplan = result.exhibition;
                await this.loadStands(exhibitionId);
                this.showFloorplan();
                this.render();
                this.updateStatistics();
            } else {
                throw new Error(result.message);
            }
        } catch (error) {
            console.error('Failed to load floorplan:', error);
            window.app.showToast('Failed to load floorplan', 'error');
        }
    }

    async loadStands(exhibitionId) {
        try {
            const response = await window.authManager.makeAuthenticatedRequest(`backend/api/leads.php?action=list&exhibition_id=${exhibitionId}`);
            const result = await response.json();
            
            if (result.success) {
                this.stands = result.leads.map(stand => ({
                    ...stand,
                    x: Math.random() * 600 + 50, // Random positioning for demo
                    y: Math.random() * 400 + 50,
                    width: 60,
                    height: 40,
                    color: this.getStandColor(stand.status)
                }));
            }
        } catch (error) {
            console.error('Failed to load stands:', error);
        }
    }

    getStandColor(status) {
        const colors = {
            uncontacted: '#9CA3AF',
            contacted: '#3B82F6',
            responded: '#8B5CF6',
            brief_sent: '#EAB308',
            won: '#10B981',
            lost: '#EF4444',
            not_interested: '#6B7280'
        };
        return colors[status] || '#9CA3AF';
    }

    showFloorplan() {
        document.getElementById('floorplanContainer').classList.remove('hidden');
        document.getElementById('floorplanStats').classList.remove('hidden');
    }

    hideFloorplan() {
        document.getElementById('floorplanContainer').classList.add('hidden');
        document.getElementById('floorplanStats').classList.add('hidden');
    }

    render() {
        if (!this.ctx) return;

        // Clear canvas
        this.ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);

        // Save context state
        this.ctx.save();

        // Apply transformations
        this.ctx.translate(this.offset.x, this.offset.y);
        this.ctx.scale(this.scale, this.scale);

        // Draw floorplan image if available
        if (this.currentFloorplan?.floorplan_image_path) {
            this.drawFloorplanImage();
        } else {
            this.drawPlaceholderFloorplan();
        }

        // Draw stands
        this.drawStands();

        // Restore context state
        this.ctx.restore();

        // Update zoom level display
        document.getElementById('zoomLevel').textContent = Math.round(this.scale * 100) + '%';
    }

    drawFloorplanImage() {
        const img = new Image();
        img.onload = () => {
            this.ctx.drawImage(img, 0, 0, 800, 600);
        };
        img.src = `assets/floorplans/${this.currentFloorplan.floorplan_image_path}`;
    }

    drawPlaceholderFloorplan() {
        // Draw exhibition hall outline
        this.ctx.strokeStyle = '#E5E7EB';
        this.ctx.lineWidth = 2;
        this.ctx.strokeRect(50, 50, 700, 500);

        // Draw grid
        this.ctx.strokeStyle = '#F3F4F6';
        this.ctx.lineWidth = 1;
        for (let x = 100; x < 750; x += 50) {
            this.ctx.beginPath();
            this.ctx.moveTo(x, 50);
            this.ctx.lineTo(x, 550);
            this.ctx.stroke();
        }
        for (let y = 100; y < 550; y += 50) {
            this.ctx.beginPath();
            this.ctx.moveTo(50, y);
            this.ctx.lineTo(750, y);
            this.ctx.stroke();
        }

        // Draw exhibition name
        this.ctx.fillStyle = '#111827';
        this.ctx.font = 'bold 24px Inter';
        this.ctx.textAlign = 'center';
        this.ctx.fillText(this.currentFloorplan?.name || 'Exhibition Floorplan', 400, 30);
    }

    drawStands() {
        this.stands.forEach(stand => {
            // Draw stand rectangle
            this.ctx.fillStyle = stand.color;
            this.ctx.fillRect(stand.x, stand.y, stand.width, stand.height);
            
            // Draw stand border
            this.ctx.strokeStyle = '#000000';
            this.ctx.lineWidth = 1;
            this.ctx.strokeRect(stand.x, stand.y, stand.width, stand.height);
            
            // Draw stand number
            this.ctx.fillStyle = '#FFFFFF';
            this.ctx.font = 'bold 12px Inter';
            this.ctx.textAlign = 'center';
            this.ctx.textBaseline = 'middle';
            this.ctx.fillText(stand.stand_number, stand.x + stand.width/2, stand.y + stand.height/2);
            
            // Highlight selected stand
            if (this.selectedStand && this.selectedStand.id === stand.id) {
                this.ctx.strokeStyle = '#FBBF24';
                this.ctx.lineWidth = 3;
                this.ctx.strokeRect(stand.x - 2, stand.y - 2, stand.width + 4, stand.height + 4);
            }
        });
    }

    handleMouseDown(e) {
        const rect = this.canvas.getBoundingClientRect();
        const x = e.clientX - rect.left;
        const y = e.clientY - rect.top;

        // Check if clicking on a stand
        const clickedStand = this.getStandAtPosition(x, y);
        if (clickedStand) {
            this.selectedStand = clickedStand;
            this.showStandDetails(clickedStand);
            this.render();
        } else {
            // Start dragging
            this.isDragging = true;
            this.dragStart = { x: e.clientX - this.offset.x, y: e.clientY - this.offset.y };
            this.canvas.style.cursor = 'grabbing';
        }
    }

    handleMouseMove(e) {
        const rect = this.canvas.getBoundingClientRect();
        const x = e.clientX - rect.left;
        const y = e.clientY - rect.top;

        if (this.isDragging) {
            this.offset.x = e.clientX - this.dragStart.x;
            this.offset.y = e.clientY - this.dragStart.y;
            this.render();
        } else {
            // Update cursor based on hover
            const stand = this.getStandAtPosition(x, y);
            this.canvas.style.cursor = stand ? 'pointer' : 'grab';
        }
    }

    handleMouseUp(e) {
        this.isDragging = false;
        this.canvas.style.cursor = 'grab';
    }

    handleWheel(e) {
        e.preventDefault();
        
        const rect = this.canvas.getBoundingClientRect();
        const x = e.clientX - rect.left;
        const y = e.clientY - rect.top;
        
        const scaleFactor = e.deltaY > 0 ? 0.9 : 1.1;
        const newScale = Math.max(0.1, Math.min(5, this.scale * scaleFactor));
        
        // Adjust offset to zoom towards mouse position
        this.offset.x = x - (x - this.offset.x) * (newScale / this.scale);
        this.offset.y = y - (y - this.offset.y) * (newScale / this.scale);
        
        this.scale = newScale;
        this.render();
    }

    handleDoubleClick(e) {
        const rect = this.canvas.getBoundingClientRect();
        const x = e.clientX - rect.left;
        const y = e.clientY - rect.top;
        
        const stand = this.getStandAtPosition(x, y);
        if (stand) {
            this.editStand(stand);
        }
    }

    handleTouchStart(e) {
        if (e.touches.length === 1) {
            const touch = e.touches[0];
            const rect = this.canvas.getBoundingClientRect();
            const x = touch.clientX - rect.left;
            const y = touch.clientY - rect.top;
            
            const stand = this.getStandAtPosition(x, y);
            if (stand) {
                this.selectedStand = stand;
                this.showStandDetails(stand);
                this.render();
            } else {
                this.isDragging = true;
                this.dragStart = { x: touch.clientX - this.offset.x, y: touch.clientY - this.offset.y };
            }
        }
    }

    handleTouchMove(e) {
        if (e.touches.length === 1 && this.isDragging) {
            e.preventDefault();
            const touch = e.touches[0];
            this.offset.x = touch.clientX - this.dragStart.x;
            this.offset.y = touch.clientY - this.dragStart.y;
            this.render();
        }
    }

    handleTouchEnd(e) {
        this.isDragging = false;
    }

    getStandAtPosition(x, y) {
        // Transform mouse coordinates to canvas space
        const canvasX = (x - this.offset.x) / this.scale;
        const canvasY = (y - this.offset.y) / this.scale;
        
        return this.stands.find(stand => 
            canvasX >= stand.x && canvasX <= stand.x + stand.width &&
            canvasY >= stand.y && canvasY <= stand.y + stand.height
        );
    }

    showStandDetails(stand) {
        const panel = document.getElementById('standDetailsPanel');
        const content = document.getElementById('standDetailsContent');
        
        content.innerHTML = `
            <div class="space-y-3">
                <div>
                    <label class="text-sm font-medium text-gray-700">Company</label>
                    <p class="text-gray-900">${stand.company_name}</p>
                </div>
                <div>
                    <label class="text-sm font-medium text-gray-700">Stand Number</label>
                    <p class="text-gray-900">${stand.stand_number}</p>
                </div>
                <div>
                    <label class="text-sm font-medium text-gray-700">Status</label>
                    <span class="px-2 py-1 text-xs font-medium rounded-full" style="background-color: ${stand.color}20; color: ${stand.color}">
                        ${stand.status.replace('_', ' ')}
                    </span>
                </div>
                <div>
                    <label class="text-sm font-medium text-gray-700">Contact</label>
                    <p class="text-gray-900">${stand.contact_email || 'N/A'}</p>
                </div>
                <div class="flex space-x-2">
                    <button onclick="floorplanManager.editStand(${stand.id})" class="flex-1 px-3 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                        Edit
                    </button>
                    <button onclick="floorplanManager.sendEmailToStand(${stand.id})" class="flex-1 px-3 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                        Email
                    </button>
                </div>
            </div>
        `;
        
        panel.classList.remove('hidden');
    }

    closeStandDetails() {
        document.getElementById('standDetailsPanel').classList.add('hidden');
        this.selectedStand = null;
        this.render();
    }

    editStand(standId) {
        window.app.showToast('Stand editing coming soon', 'info');
    }

    sendEmailToStand(standId) {
        window.app.showToast('Email composer coming soon', 'info');
    }

    zoomIn() {
        this.scale = Math.min(5, this.scale * 1.2);
        this.render();
    }

    zoomOut() {
        this.scale = Math.max(0.1, this.scale / 1.2);
        this.render();
    }

    resetView() {
        this.scale = 1;
        this.offset = { x: 0, y: 0 };
        this.render();
    }

    toggleEditMode() {
        window.app.showToast('Edit mode coming soon', 'info');
    }

    updateStatistics() {
        const total = this.stands.length;
        const contacted = this.stands.filter(s => s.status === 'contacted').length;
        const won = this.stands.filter(s => s.status === 'won').length;
        const conversionRate = contacted > 0 ? Math.round((won / contacted) * 100) : 0;
        
        document.getElementById('totalStandsCount').textContent = total;
        document.getElementById('contactedStandsCount').textContent = contacted;
        document.getElementById('wonStandsCount').textContent = won;
        document.getElementById('conversionRate').textContent = conversionRate + '%';
    }

    showUploadModal() {
        const content = `
            <form id="uploadFloorplanForm" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Exhibition</label>
                    <select name="exhibition_id" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        <option value="">Select exhibition...</option>
                        ${this.exhibitions.map(exhibition => 
                            `<option value="${exhibition.id}">${exhibition.name}</option>`
                        ).join('')}
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700">Floorplan Image</label>
                    <input type="file" name="floorplan" accept="image/*" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg">
                    <p class="mt-1 text-sm text-gray-500">Supported formats: JPG, PNG, GIF, WebP (Max 10MB)</p>
                </div>
                
                <div class="flex justify-end space-x-3 pt-4">
                    <button type="button" onclick="app.closeModal(app.modalContainer.querySelector('[id^=\"modal-\"]').id)" class="px-4 py-2 text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition-colors">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                        Upload Floorplan
                    </button>
                </div>
            </form>
        `;

        const modalId = window.app.showModal(content, 'Upload Floorplan', 'medium');
        
        // Setup form submission
        const form = document.getElementById('uploadFloorplanForm');
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            this.uploadFloorplan(new FormData(form), modalId);
        });
    }

    async uploadFloorplan(formData, modalId) {
        try {
            const exhibitionId = formData.get('exhibition_id');
            const fileInput = document.querySelector('input[name="floorplan"]');
            const file = fileInput.files[0];
            
            if (!file) {
                window.app.showToast('Please select a floorplan image', 'error');
                return;
            }
            
            // Create FormData for file upload
            const uploadFormData = new FormData();
            uploadFormData.append('exhibition_id', exhibitionId);
            uploadFormData.append('floorplan', file);
            
            const response = await fetch('backend/api/exhibitions.php?action=upload-floorplan', {
                method: 'POST',
                headers: {
                    'Authorization': `Bearer ${window.authManager.token}`
                },
                body: uploadFormData
            });
            
            const result = await response.json();
            
            if (result.success) {
                window.app.closeModal(modalId);
                window.app.showToast('Floorplan uploaded successfully', 'success');
                
                // Ask if user wants to process the floorplan
                if (confirm('Would you like to automatically extract stand information from this floorplan?')) {
                    this.processFloorplan(exhibitionId);
                }
            } else {
                throw new Error(result.message);
            }
        } catch (error) {
            console.error('Upload failed:', error);
            window.app.showToast('Upload failed: ' + error.message, 'error');
        }
    }

    async processFloorplan(exhibitionId) {
        try {
            const response = await window.authManager.makeAuthenticatedRequest('backend/api/exhibitions.php?action=process-floorplan', {
                method: 'POST',
                body: JSON.stringify({ exhibition_id: exhibitionId })
            });
            
            const result = await response.json();
            
            if (result.success) {
                window.app.showToast(`Processed ${result.extracted_stands} stands from floorplan`, 'success');
                // Reload the current floorplan
                this.loadExhibitionFloorplan();
            } else {
                throw new Error(result.message);
            }
        } catch (error) {
            console.error('Processing failed:', error);
            window.app.showToast('Floorplan processing failed: ' + error.message, 'error');
        }
    }
}

// Initialize floorplan manager
window.floorplanManager = new FloorplanManager();
