/**
 * SweetAlert2 Helper - SIMBIM
 * Wrapper functions untuk SweetAlert2
 */

const Swal2 = {
    /**
     * Toast notification (pojok kanan atas)
     */
    Toast: Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true,
        didOpen: (toast) => {
            toast.addEventListener('mouseenter', Swal.stopTimer);
            toast.addEventListener('mouseleave', Swal.resumeTimer);
        }
    }),

    /**
     * Show success message
     * @param {string} message - Message to display
     * @param {string} title - Optional title
     */
    success: function(message, title = 'Berhasil!') {
        return Swal.fire({
            icon: 'success',
            title: title,
            text: message,
            confirmButtonColor: '#198754'
        });
    },

    /**
     * Show error message
     * @param {string} message - Message to display
     * @param {string} title - Optional title
     */
    error: function(message, title = 'Error!') {
        return Swal.fire({
            icon: 'error',
            title: title,
            text: message,
            confirmButtonColor: '#dc3545'
        });
    },

    /**
     * Show warning message
     * @param {string} message - Message to display
     * @param {string} title - Optional title
     */
    warning: function(message, title = 'Peringatan!') {
        return Swal.fire({
            icon: 'warning',
            title: title,
            text: message,
            confirmButtonColor: '#ffc107'
        });
    },

    /**
     * Show info message
     * @param {string} message - Message to display
     * @param {string} title - Optional title
     */
    info: function(message, title = 'Informasi') {
        return Swal.fire({
            icon: 'info',
            title: title,
            text: message,
            confirmButtonColor: '#0dcaf0'
        });
    },

    /**
     * Show success toast
     * @param {string} message - Message to display
     */
    toastSuccess: function(message) {
        return this.Toast.fire({
            icon: 'success',
            title: message
        });
    },

    /**
     * Show error toast
     * @param {string} message - Message to display
     */
    toastError: function(message) {
        return this.Toast.fire({
            icon: 'error',
            title: message
        });
    },

    /**
     * Show warning toast
     * @param {string} message - Message to display
     */
    toastWarning: function(message) {
        return this.Toast.fire({
            icon: 'warning',
            title: message
        });
    },

    /**
     * Show info toast
     * @param {string} message - Message to display
     */
    toastInfo: function(message) {
        return this.Toast.fire({
            icon: 'info',
            title: message
        });
    },

    /**
     * Confirm dialog
     * @param {string} message - Confirmation message
     * @param {string} title - Dialog title
     * @param {string} confirmText - Confirm button text
     * @param {string} cancelText - Cancel button text
     * @returns {Promise}
     */
    confirm: function(message, title = 'Apakah Anda yakin?', confirmText = 'Ya, Lanjutkan', cancelText = 'Batal') {
        return Swal.fire({
            title: title,
            text: message,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#198754',
            cancelButtonColor: '#6c757d',
            confirmButtonText: confirmText,
            cancelButtonText: cancelText
        });
    },

    /**
     * Delete confirmation
     * @param {string} itemName - Name of item to delete
     * @returns {Promise}
     */
    confirmDelete: function(itemName = 'data ini') {
        return Swal.fire({
            title: 'Hapus Data?',
            text: `Apakah Anda yakin ingin menghapus ${itemName}? Tindakan ini tidak dapat dibatalkan!`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '<i class="fa fa-trash"></i> Ya, Hapus!',
            cancelButtonText: 'Batal'
        });
    },

    /**
     * Cancel confirmation (for appointment cancellation)
     * @param {string} itemName - Name of item to cancel
     * @returns {Promise}
     */
    confirmCancel: function(itemName = 'bimbingan ini') {
        return Swal.fire({
            title: 'Batalkan?',
            text: `Apakah Anda yakin ingin membatalkan ${itemName}?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Batalkan!',
            cancelButtonText: 'Tidak'
        });
    },

    /**
     * Input dialog
     * @param {string} title - Dialog title
     * @param {string} inputPlaceholder - Input placeholder
     * @param {string} inputLabel - Label for input
     * @returns {Promise}
     */
    input: function(title, inputPlaceholder = '', inputLabel = '') {
        return Swal.fire({
            title: title,
            input: 'text',
            inputLabel: inputLabel,
            inputPlaceholder: inputPlaceholder,
            showCancelButton: true,
            confirmButtonColor: '#0d6efd',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Submit',
            cancelButtonText: 'Batal',
            inputValidator: (value) => {
                if (!value) {
                    return 'Field ini harus diisi!';
                }
            }
        });
    },

    /**
     * Textarea input dialog
     * @param {string} title - Dialog title
     * @param {string} inputPlaceholder - Input placeholder
     * @param {string} inputLabel - Label for input
     * @returns {Promise}
     */
    textarea: function(title, inputPlaceholder = '', inputLabel = '') {
        return Swal.fire({
            title: title,
            input: 'textarea',
            inputLabel: inputLabel,
            inputPlaceholder: inputPlaceholder,
            showCancelButton: true,
            confirmButtonColor: '#0d6efd',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Submit',
            cancelButtonText: 'Batal',
            inputValidator: (value) => {
                if (!value) {
                    return 'Field ini harus diisi!';
                }
            }
        });
    },

    /**
     * Loading indicator
     * @param {string} title - Loading title
     * @param {string} text - Loading text
     */
    loading: function(title = 'Memproses...', text = 'Mohon tunggu sebentar') {
        return Swal.fire({
            title: title,
            text: text,
            allowOutsideClick: false,
            allowEscapeKey: false,
            showConfirmButton: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });
    },

    /**
     * Close any open Swal
     */
    close: function() {
        Swal.close();
    },

    /**
     * Session expired alert
     */
    sessionExpired: function() {
        return Swal.fire({
            icon: 'warning',
            title: 'Sesi Berakhir',
            text: 'Sesi Anda telah berakhir. Silakan login kembali.',
            confirmButtonColor: '#0d6efd',
            confirmButtonText: 'Login',
            allowOutsideClick: false,
            allowEscapeKey: false
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = BASE_URL + 'auth/login';
            }
        });
    },

    /**
     * Show event details in modal (for calendar)
     * @param {object} event - Event object
     */
    showEventDetails: function(event) {
        let statusBadge = '';
        switch(event.status) {
            case 'available':
                statusBadge = '<span class="badge bg-success">Tersedia</span>';
                break;
            case 'blocked':
                statusBadge = '<span class="badge bg-danger">Libur/Cuti</span>';
                break;
            case 'booked':
                statusBadge = '<span class="badge bg-warning">Sudah Dipesan</span>';
                break;
            case 'my-booking':
                statusBadge = '<span class="badge bg-primary">Booking Saya</span>';
                break;
            default:
                statusBadge = '<span class="badge bg-secondary">' + event.status + '</span>';
        }

        return Swal.fire({
            title: event.title || 'Detail',
            html: `
                <div class="text-start">
                    <p><strong>Tanggal:</strong> ${event.date || '-'}</p>
                    <p><strong>Waktu:</strong> ${event.time || '-'}</p>
                    <p><strong>Status:</strong> ${statusBadge}</p>
                    ${event.reason ? '<p><strong>Alasan:</strong> ' + event.reason + '</p>' : ''}
                    ${event.quota ? '<p><strong>Sisa Kuota:</strong> ' + event.quota + '</p>' : ''}
                </div>
            `,
            confirmButtonColor: '#0d6efd',
            confirmButtonText: 'Tutup'
        });
    }
};

// Make it globally available
window.Swal2 = Swal2;
