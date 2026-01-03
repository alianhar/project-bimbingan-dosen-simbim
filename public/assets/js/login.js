// Login Page JavaScript

document.addEventListener('DOMContentLoaded', function() {
    
    // Form validation
    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', function(e) {
            const identifier = document.getElementById('identifier').value.trim();
            const password = document.getElementById('password').value;
            
            if (!identifier || !password) {
                e.preventDefault();
                // Check if SweetAlert2 is available
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Validasi Gagal',
                        text: 'Semua field harus diisi!',
                        confirmButtonColor: '#0d6efd'
                    });
                } else {
                    alert('Semua field harus diisi!');
                }
                return false;
            }
            
            if (password.length < 6) {
                e.preventDefault();
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Validasi Gagal',
                        text: 'Password minimal 6 karakter!',
                        confirmButtonColor: '#0d6efd'
                    });
                } else {
                    alert('Password minimal 6 karakter!');
                }
                return false;
            }
        });
    }
    
    // Auto-dismiss alerts after 5 seconds
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        });
    }, 5000);
});