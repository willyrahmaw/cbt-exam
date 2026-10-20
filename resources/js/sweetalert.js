import Swal from 'sweetalert2';

window.Swal = Swal;

export const notify = {
    success(title, message = '') {
        return Swal.fire({
            icon: 'success',
            title: title,
            text: message,
            confirmButtonColor: '#1d4ed8', // primary solid
            confirmButtonText: 'OK',
        });
    },
    error(title, message = '') {
        return Swal.fire({
            icon: 'error',
            title: title,
            text: message,
            confirmButtonColor: '#dc2626', // danger solid
            confirmButtonText: 'Tutup',
        });
    },
    warning(title, message = '') {
        return Swal.fire({
            icon: 'warning',
            title: title,
            text: message,
            confirmButtonColor: '#d97706', // warning solid
            confirmButtonText: 'Mengerti',
        });
    },
    info(title, message = '') {
        return Swal.fire({
            icon: 'info',
            title: title,
            text: message,
            confirmButtonColor: '#1d4ed8',
            confirmButtonText: 'OK',
        });
    },
    confirm(options = {}) {
        return Swal.fire({
            title: options.title || 'Apakah Anda yakin?',
            text: options.text || '',
            icon: options.icon || 'warning',
            showCancelButton: true,
            confirmButtonColor: options.confirmColor || '#1d4ed8',
            cancelButtonColor: options.cancelColor || '#64748b',
            confirmButtonText: options.confirmText || 'Ya, Lanjutkan',
            cancelButtonText: options.cancelText || 'Batal',
            reverseButtons: true,
        });
    },
    toast(message, icon = 'success') {
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
        });
        return Toast.fire({
            icon: icon,
            title: message,
        });
    }
};

window.notify = notify;

export function swalConfirm(options = {}) {
    const isDanger = options.danger ?? true;
    return Swal.fire({
        title: options.title || 'Apakah Anda yakin?',
        text: options.message || options.text || '',
        icon: options.icon || (isDanger ? 'warning' : 'question'),
        showCancelButton: true,
        confirmButtonColor: options.confirmColor || (isDanger ? '#dc2626' : '#0f766e'),
        cancelButtonColor: options.cancelColor || '#64748b',
        confirmButtonText: options.confirmText || 'Ya, Lanjutkan',
        cancelButtonText: options.cancelText || 'Batal',
        reverseButtons: true,
    }).then((result) => result.isConfirmed);
}

window.swalConfirm = swalConfirm;

// Listener event SweetAlert dari Livewire
window.addEventListener('swal:alert', (event) => {
    const data = event.detail ? (Array.isArray(event.detail) ? event.detail[0] : event.detail) : {};
    const type = data.type || 'info';
    if (notify[type]) {
        notify[type](data.title || 'Pemberitahuan', data.message || '');
    } else {
        Swal.fire(data);
    }
});

window.addEventListener('swal:confirm', (event) => {
    const data = event.detail ? (Array.isArray(event.detail) ? event.detail[0] : event.detail) : {};
    notify.confirm(data).then((result) => {
        if (result.isConfirmed && data.onConfirmed) {
            window.Livewire?.dispatch(data.onConfirmed, data.params || {});
        }
    });
});
