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

window.cbtPromptExamToken = function (wire, ujianId, isAntiCheat, isRetry = false) {
    const intro = isRetry
        ? 'Masukkan <strong>token baru</strong> yang diberikan oleh pengawas (token lama tidak berlaku):'
        : 'Masukkan token 6-digit yang diberikan oleh pengawas ujian:';

    Swal.fire({
        title: isRetry ? 'Ujian Ulang (Token Baru)' : 'Mulai Ujian',
        html: `<p class="text-sm text-neutral-600 dark:text-neutral-300 mb-2">${intro}</p><p class="text-xs text-amber-700 dark:text-amber-400 font-medium bg-amber-50 dark:bg-amber-950/40 p-2 rounded-lg border border-amber-200 dark:border-amber-800 text-left mb-2">📱 <strong>Tips HP/Mobile:</strong> Gunakan fitur <em>Sematkan Aplikasi (App Pinning)</em> agar layar HP terkunci dan tidak sengaja keluar/beralih aplikasi saat ujian.</p>`,
        input: 'text',
        inputPlaceholder: isRetry ? 'TOKEN BARU' : 'TOKEN UJIAN',
        inputAttributes: {
            maxlength: '10',
            autocapitalize: 'characters',
            style: 'text-transform: uppercase; font-family: monospace; font-size: 1.25rem; font-weight: bold; text-align: center; letter-spacing: 0.2em;',
        },
        showCancelButton: true,
        confirmButtonText: isRetry ? 'Mulai Ujian Kembali' : 'Mulai Pengerjaan',
        cancelButtonText: 'Batal',
        confirmButtonColor: isRetry ? '#b91c1c' : '#0f766e',
        preConfirm: (val) => {
            if (!val || !val.trim()) {
                Swal.showValidationMessage(isRetry ? 'Token baru wajib diisi!' : 'Token ujian wajib diisi!');
            }
            return val;
        },
    }).then((res) => {
        if (res.isConfirmed && res.value) {
            if (isAntiCheat && document.documentElement.requestFullscreen) {
                document.documentElement.requestFullscreen().catch(() => {});
            }
            wire.startExam(ujianId, res.value);
        }
    });
};
