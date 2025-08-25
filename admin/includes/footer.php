</div> <!-- End Main Content -->

    <!-- Footer -->
    <footer class="admin-footer">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <p class="mb-0 text-muted">
                        &copy; <?= date('Y') ?> Quiz App Admin Panel. All rights reserved.
                    </p>
                </div>
                <div class="col-md-6 text-end">
                    <p class="mb-0 text-muted">
                        Version 1.0.0 | 
                        <a href="#" class="text-decoration-none">Documentation</a> | 
                        <a href="#" class="text-decoration-none">Support</a>
                    </p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- jQuery (if needed for legacy components) -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- Custom Admin JavaScript -->
    <script>
        // Global Admin JavaScript Functions
        
        // Show loading spinner
        function showLoading() {
            document.getElementById('loadingSpinner').style.display = 'block';
        }
        
        // Hide loading spinner
        function hideLoading() {
            document.getElementById('loadingSpinner').style.display = 'none';
        }
        
        // Toggle sidebar (for mobile)
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            
            if (window.innerWidth <= 768) {
                sidebar.classList.toggle('show');
            } else {
                sidebar.classList.toggle('collapsed');
                mainContent.classList.toggle('sidebar-collapsed');
            }
        }
        
        // Auto-hide alerts after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert:not(.alert-permanent)');
            alerts.forEach(function(alert) {
                setTimeout(function() {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }, 5000);
            });
        });
        
        // Confirm delete actions
        function confirmDelete(message = 'Are you sure you want to delete this item?') {
            return confirm(message);
        }
        
        // Copy text to clipboard
        function copyToClipboard(text, successMessage = 'Copied to clipboard!') {
            navigator.clipboard.writeText(text).then(function() {
                showNotification(successMessage, 'success');
            }).catch(function() {
                // Fallback for older browsers
                const textArea = document.createElement('textarea');
                textArea.value = text;
                document.body.appendChild(textArea);
                textArea.select();
                document.execCommand('copy');
                document.body.removeChild(textArea);
                showNotification(successMessage, 'success');
            });
        }
        
        // Show notification toast
        function showNotification(message, type = 'info', duration = 3000) {
            const toastContainer = document.getElementById('toastContainer') || createToastContainer();
            const toastId = 'toast-' + Date.now();
            
            const toastHTML = `
                <div class="toast align-items-center text-white bg-${type} border-0" role="alert" id="${toastId}">
                    <div class="d-flex">
                        <div class="toast-body">
                            ${message}
                        </div>
                        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                    </div>
                </div>
            `;
            
            toastContainer.insertAdjacentHTML('beforeend', toastHTML);
            const toastElement = document.getElementById(toastId);
            const toast = new bootstrap.Toast(toastElement, { delay: duration });
            toast.show();
            
            // Remove toast element after it's hidden
            toastElement.addEventListener('hidden.bs.toast', function() {
                toastElement.remove();
            });
        }
        
        // Create toast container if it doesn't exist
        function createToastContainer() {
            const container = document.createElement('div');
            container.id = 'toastContainer';
            container.className = 'toast-container position-fixed bottom-0 end-0 p-3';
            container.style.zIndex = '1055';
            document.body.appendChild(container);
            return container;
        }
        
        // Format file size
        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }
        
        // Format numbers with commas
        function numberWithCommas(x) {
            return x.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
        }
        
        // AJAX form submission with loading state
        function submitFormAjax(formElement, successCallback, errorCallback) {
            const formData = new FormData(formElement);
            const submitButton = formElement.querySelector('button[type="submit"]');
            const originalText = submitButton.innerHTML;
            
            // Show loading state
            submitButton.disabled = true;
            submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            
            fetch(formElement.action || window.location.href, {
                method: formElement.method || 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (typeof successCallback === 'function') {
                        successCallback(data);
                    } else {
                        showNotification(data.message || 'Operation completed successfully!', 'success');
                    }
                } else {
                    throw new Error(data.message || 'Operation failed');
                }
            })
            .catch(error => {
                if (typeof errorCallback === 'function') {
                    errorCallback(error);
                } else {
                    showNotification(error.message || 'An error occurred', 'danger');
                }
            })
            .finally(() => {
                // Reset button state
                submitButton.disabled = false;
                submitButton.innerHTML = originalText;
            });
        }
        
        // Initialize tooltips
        document.addEventListener('DOMContentLoaded', function() {
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
        });
        
        // Initialize popovers
        document.addEventListener('DOMContentLoaded', function() {
            var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
            var popoverList = popoverTriggerList.map(function(popoverTriggerEl) {
                return new bootstrap.Popover(popoverTriggerEl);
            });
        });
        
        // Table search functionality
        function searchTable(inputId, tableId) {
            const input = document.getElementById(inputId);
            const table = document.getElementById(tableId);
            const tbody = table.querySelector('tbody');
            const rows = tbody.querySelectorAll('tr');
            
            input.addEventListener('keyup', function() {
                const searchTerm = this.value.toLowerCase();
                
                rows.forEach(function(row) {
                    const text = row.textContent.toLowerCase();
                    if (text.includes(searchTerm)) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
                
                // Update "no results" message
                const visibleRows = tbody.querySelectorAll('tr:not([style*="display: none"])');
                const noResultsRow = tbody.querySelector('.no-results-row');
                
                if (visibleRows.length === 0 && !noResultsRow) {
                    const colspan = table.querySelectorAll('thead th').length;
                    const noResultsHTML = `
                        <tr class="no-results-row">
                            <td colspan="${colspan}" class="text-center text-muted py-4">
                                <i class="fas fa-search fa-2x mb-2"></i><br>
                                No results found for "${searchTerm}"
                            </td>
                        </tr>
                    `;
                    tbody.insertAdjacentHTML('beforeend', noResultsHTML);
                } else if (visibleRows.length > 0 && noResultsRow) {
                    noResultsRow.remove();
                }
            });
        }
        
        // Auto-resize textareas
        document.addEventListener('DOMContentLoaded', function() {
            const textareas = document.querySelectorAll('textarea[data-auto-resize]');
            textareas.forEach(function(textarea) {
                textarea.addEventListener('input', function() {
                    this.style.height = 'auto';
                    this.style.height = (this.scrollHeight) + 'px';
                });
            });
        });
        
        // Sidebar state persistence
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            const sidebarState = localStorage.getItem('sidebarCollapsed');
            
            if (sidebarState === 'true' && window.innerWidth > 768) {
                sidebar.classList.add('collapsed');
                mainContent.classList.add('sidebar-collapsed');
            }
            
            // Save sidebar state on toggle
            const originalToggle = window.toggleSidebar;
            window.toggleSidebar = function() {
                originalToggle();
                if (window.innerWidth > 768) {
                    const isCollapsed = sidebar.classList.contains('collapsed');
                    localStorage.setItem('sidebarCollapsed', isCollapsed);
                }
            };
        });
        
        // Handle responsive sidebar
        window.addEventListener('resize', function() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            
            if (window.innerWidth <= 768) {
                sidebar.classList.remove('collapsed');
                mainContent.classList.remove('sidebar-collapsed');
            }
        });
        
        // Close mobile sidebar when clicking outside
        document.addEventListener('click', function(event) {
            if (window.innerWidth <= 768) {
                const sidebar = document.getElementById('sidebar');
                const sidebarToggle = document.querySelector('.sidebar-toggle');
                
                if (!sidebar.contains(event.target) && !sidebarToggle.contains(event.target)) {
                    sidebar.classList.remove('show');
                }
            }
        });
        
        // Prevent sidebar close when clicking inside sidebar
        document.getElementById('sidebar').addEventListener('click', function(event) {
            event.stopPropagation();
        });
    </script>
    
    <!-- Page-specific JavaScript -->
    <?php if (isset($page_scripts)): ?>
        <?php foreach ($page_scripts as $script): ?>
            <script src="<?= $script ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
    
    <!-- Inline page scripts -->
    <?php if (isset($inline_scripts)): ?>
        <script>
            <?= $inline_scripts ?>
        </script>
    <?php endif; ?>

    <style>
        /* Footer Styles */
        .admin-footer {
            background-color: #f8f9fa;
            border-top: 1px solid #e9ecef;
            padding: 15px 0;
            margin-top: 50px;
            margin-left: var(--sidebar-width);
            transition: margin-left 0.3s ease;
            font-size: 0.875rem;
        }
        
        .admin-footer.sidebar-collapsed {
            margin-left: 0;
        }
        
        .admin-footer a {
            color: #6c757d;
            transition: color 0.3s ease;
        }
        
        .admin-footer a:hover {
            color: var(--primary-color);
            text-decoration: none;
        }
        
        /* Mobile footer */
        @media (max-width: 768px) {
            .admin-footer {
                margin-left: 0 !important;
                padding: 10px 15px;
                text-align: center !important;
            }
            
            .admin-footer .col-md-6 {
                text-align: center !important;
            }
            
            .admin-footer .text-end {
                text-align: center !important;
                margin-top: 5px;
            }
        }
        
        /* Back to top button */
        .back-to-top {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            cursor: pointer;
            display: none;
            z-index: 1000;
            transition: all 0.3s ease;
            box-shadow: 0 2px 10px rgba(0,123,255,0.3);
        }
        
        .back-to-top:hover {
            background-color: #0056b3;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,123,255,0.4);
        }
        
        .back-to-top.show {
            display: block;
            animation: fadeInUp 0.3s ease;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
    
    <!-- Back to Top Button -->
    <button class="back-to-top" id="backToTop" onclick="scrollToTop()" title="Back to top">
        <i class="fas fa-chevron-up"></i>
    </button>
    
    <script>
        // Back to top functionality
        function scrollToTop() {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        }
        
        // Show/hide back to top button
        window.addEventListener('scroll', function() {
            const backToTopButton = document.getElementById('backToTop');
            if (window.pageYOffset > 300) {
                backToTopButton.classList.add('show');
            } else {
                backToTopButton.classList.remove('show');
            }
        });
        
        // Update footer margin when sidebar is toggled
        const originalToggleSidebar = window.toggleSidebar;
        window.toggleSidebar = function() {
            originalToggleSidebar();
            const footer = document.querySelector('.admin-footer');
            const mainContent = document.getElementById('mainContent');
            
            if (window.innerWidth > 768) {
                if (mainContent.classList.contains('sidebar-collapsed')) {
                    footer.classList.add('sidebar-collapsed');
                } else {
                    footer.classList.remove('sidebar-collapsed');
                }
            }
        };
        
        // Initialize footer state based on sidebar
        document.addEventListener('DOMContentLoaded', function() {
            const footer = document.querySelector('.admin-footer');
            const mainContent = document.getElementById('mainContent');
            
            if (mainContent.classList.contains('sidebar-collapsed')) {
                footer.classList.add('sidebar-collapsed');
            }
        });
        
        // Handle footer responsiveness
        window.addEventListener('resize', function() {
            const footer = document.querySelector('.admin-footer');
            
            if (window.innerWidth <= 768) {
                footer.classList.remove('sidebar-collapsed');
            }
        });
        
        // Auto-submit forms with data-auto-submit attribute
        document.addEventListener('DOMContentLoaded', function() {
            const autoSubmitForms = document.querySelectorAll('form[data-auto-submit]');
            autoSubmitForms.forEach(function(form) {
                const inputs = form.querySelectorAll('input, select, textarea');
                inputs.forEach(function(input) {
                    input.addEventListener('change', function() {
                        form.submit();
                    });
                });
            });
        });
        
        // Enhanced file upload preview
        function previewUploadedFile(input, previewContainer) {
            const file = input.files[0];
            const container = document.getElementById(previewContainer);
            
            if (file) {
                const reader = new FileReader();
                const fileType = file.type.split('/')[0];
                
                reader.onload = function(e) {
                    let previewHTML = '';
                    
                    if (fileType === 'image') {
                        previewHTML = `
                            <div class="file-preview">
                                <img src="${e.target.result}" class="img-thumbnail" style="max-width: 200px; max-height: 200px;">
                                <p class="mt-2 mb-0"><strong>${file.name}</strong></p>
                                <small class="text-muted">${formatFileSize(file.size)}</small>
                            </div>
                        `;
                    } else if (fileType === 'audio') {
                        previewHTML = `
                            <div class="file-preview">
                                <audio controls class="w-100">
                                    <source src="${e.target.result}" type="${file.type}">
                                    Your browser does not support the audio element.
                                </audio>
                                <p class="mt-2 mb-0"><strong>${file.name}</strong></p>
                                <small class="text-muted">${formatFileSize(file.size)}</small>
                            </div>
                        `;
                    } else {
                        previewHTML = `
                            <div class="file-preview">
                                <i class="fas fa-file fa-3x text-secondary mb-2"></i>
                                <p class="mb-0"><strong>${file.name}</strong></p>
                                <small class="text-muted">${formatFileSize(file.size)}</small>
                            </div>
                        `;
                    }
                    
                    container.innerHTML = previewHTML;
                    container.style.display = 'block';
                };
                
                reader.readAsDataURL(file);
            } else {
                container.style.display = 'none';
            }
        }
        
        // Global error handler
        window.addEventListener('error', function(e) {
            console.error('JavaScript Error:', e.error);
            // You can add error reporting here
        });
        
        // Performance monitoring
        window.addEventListener('load', function() {
            const loadTime = performance.timing.loadEventEnd - performance.timing.navigationStart;
            console.log('Page load time:', loadTime + 'ms');
        });
        
        // Print functionality
        function printPage() {
            window.print();
        }
        
        // Export table data as CSV
        function exportTableToCSV(tableId, filename = 'data.csv') {
            const table = document.getElementById(tableId);
            const rows = table.querySelectorAll('tr');
            const csvContent = [];
            
            rows.forEach(function(row) {
                const cols = row.querySelectorAll('td, th');
                const rowData = [];
                
                cols.forEach(function(col) {
                    let cellData = col.textContent.trim();
                    // Escape quotes and wrap in quotes if contains comma
                    cellData = cellData.replace(/"/g, '""');
                    if (cellData.includes(',') || cellData.includes('"') || cellData.includes('\n')) {
                        cellData = '"' + cellData + '"';
                    }
                    rowData.push(cellData);
                });
                
                csvContent.push(rowData.join(','));
            });
            
            const csvString = csvContent.join('\n');
            const blob = new Blob([csvString], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            
            const a = document.createElement('a');
            a.href = url;
            a.download = filename;
            a.click();
            
            window.URL.revokeObjectURL(url);
        }
        
        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl+S to save (prevent default browser save)
            if (e.ctrlKey && e.key === 's') {
                e.preventDefault();
                const saveButton = document.querySelector('button[type="submit"]');
                if (saveButton) {
                    saveButton.click();
                }
            }
            
            // Ctrl+N for new item
            if (e.ctrlKey && e.key === 'n') {
                e.preventDefault();
                const newButton = document.querySelector('[data-bs-toggle="modal"]');
                if (newButton) {
                    newButton.click();
                }
            }
            
            // Escape to close modals
            if (e.key === 'Escape') {
                const openModal = document.querySelector('.modal.show');
                if (openModal) {
                    const modal = bootstrap.Modal.getInstance(openModal);
                    if (modal) {
                        modal.hide();
                    }
                }
            }
        });
        
        // Session timeout warning
        let sessionWarningShown = false;
        const sessionTimeout = 30 * 60 * 1000; // 30 minutes
        const warningTime = 5 * 60 * 1000; // 5 minutes before timeout
        
        setTimeout(function() {
            if (!sessionWarningShown) {
                sessionWarningShown = true;
                showNotification('Your session will expire in 5 minutes. Please save your work.', 'warning', 10000);
            }
        }, sessionTimeout - warningTime);
        
        // Auto-save functionality for forms
        function enableAutoSave(formId, interval = 30000) {
            const form = document.getElementById(formId);
            if (!form) return;
            
            setInterval(function() {
                const formData = new FormData(form);
                
                // Save to localStorage as backup
                const autoSaveData = {};
                for (let [key, value] of formData.entries()) {
                    autoSaveData[key] = value;
                }
                
                localStorage.setItem('autosave_' + formId, JSON.stringify(autoSaveData));
                
                // Show subtle indication of auto-save
                const indicator = document.getElementById('autosave-indicator');
                if (indicator) {
                    indicator.style.opacity = '1';
                    setTimeout(() => {
                        indicator.style.opacity = '0';
                    }, 1000);
                }
            }, interval);
        }
        
        // Restore auto-saved data
        function restoreAutoSave(formId) {
            const savedData = localStorage.getItem('autosave_' + formId);
            if (savedData) {
                const data = JSON.parse(savedData);
                const form = document.getElementById(formId);
                
                Object.keys(data).forEach(function(key) {
                    const input = form.querySelector(`[name="${key}"]`);
                    if (input) {
                        input.value = data[key];
                    }
                });
                
                showNotification('Auto-saved data restored', 'info');
            }
        }
        
        // Clear auto-save data when form is submitted successfully
        function clearAutoSave(formId) {
            localStorage.removeItem('autosave_' + formId);
        }
        
        console.log('Quiz App Admin Panel JavaScript loaded successfully');
    </script>

</body>
</html>