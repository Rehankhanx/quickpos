        </div><!-- End Content Area -->
    </div><!-- End Main Content -->

    <!-- Notification Toast -->
    <div class="toast-container position-fixed bottom-0 end-0 p-3">
        <div id="notificationToast" class="toast" role="alert">
            <div class="toast-header">
                <i class="bi bi-bell me-2"></i>
                <strong class="me-auto" id="toastTitle">Notification</strong>
                <button type="button" class="btn-close" data-bs-dismiss="toast"></button>
            </div>
            <div class="toast-body" id="toastMessage"></div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Global variables
        const CURRENCY = '<?php echo $currency; ?>';
        const TAX_RATE = <?php echo $settings['tax_rate'] ?? 10; ?>;
        
        // Update datetime
        function updateDateTime() {
            const now = new Date();
            const options = { 
                weekday: 'short', 
                year: 'numeric', 
                month: 'short', 
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            };
            document.getElementById('currentDateTime').textContent = now.toLocaleDateString('en-US', options);
        }
        updateDateTime();
        setInterval(updateDateTime, 60000);

        // Format currency
        function formatCurrency(amount) {
            return CURRENCY + parseFloat(amount).toFixed(2);
        }

        // Show notification toast
        function showNotification(message, type = 'success') {
            const toast = document.getElementById('notificationToast');
            const toastTitle = document.getElementById('toastTitle');
            const toastMessage = document.getElementById('toastMessage');
            
            toastTitle.textContent = type.charAt(0).toUpperCase() + type.slice(1);
            toastMessage.textContent = message;
            
            toast.className = 'toast';
            if (type === 'success') {
                toast.classList.add('bg-success', 'text-white');
            } else if (type === 'error') {
                toast.classList.add('bg-danger', 'text-white');
            } else if (type === 'warning') {
                toast.classList.add('bg-warning');
            }
            
            const bsToast = new bootstrap.Toast(toast);
            bsToast.show();
        }

        // Logout handler
        async function handleLogout() {
            if (confirm('Are you sure you want to logout?')) {
                try {
                    const response = await fetch('../ajax/logout.php');
                    const data = await response.json();
                    if (data.success) {
                        window.location.href = '../index.php';
                    }
                } catch (error) {
                    console.error('Logout error:', error);
                    window.location.href = '../index.php';
                }
            }
        }

        document.getElementById('logoutBtn')?.addEventListener('click', function(e) {
            e.preventDefault();
            handleLogout();
        });

        document.getElementById('logoutBtn2')?.addEventListener('click', function(e) {
            e.preventDefault();
            handleLogout();
        });

        // Sidebar toggle for mobile
        document.getElementById('sidebarToggle')?.addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('show');
        });

        // AJAX helper function
        async function ajaxRequest(url, method = 'GET', data = null) {
            const options = {
                method: method,
                headers: {}
            };
            
            if (data) {
                if (data instanceof FormData) {
                    options.body = data;
                } else {
                    options.headers['Content-Type'] = 'application/json';
                    options.body = JSON.stringify(data);
                }
            }
            
            try {
                const response = await fetch(url, options);
                return await response.json();
            } catch (error) {
                console.error('AJAX Error:', error);
                return { success: false, message: 'Connection error. Please try again.' };
            }
        }
    </script>
    <?php if (isset($extraScripts)) echo $extraScripts; ?>
</body>
</html>
