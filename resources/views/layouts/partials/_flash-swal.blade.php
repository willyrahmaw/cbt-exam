@if (session('success') || session('error') || session('warning') || session('info'))
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const payload = @js([
                'success' => session('success'),
                'error' => session('error'),
                'warning' => session('warning'),
                'info' => session('info'),
            ]);
            const showFlash = () => {
                if (!window.notify) {
                    return;
                }
                if (payload.success) {
                    window.notify.success('Berhasil', payload.success);
                } else if (payload.error) {
                    window.notify.error('Gagal', payload.error);
                } else if (payload.warning) {
                    window.notify.warning('Peringatan', payload.warning);
                } else if (payload.info) {
                    window.notify.info('Informasi', payload.info);
                }
            };
            if (window.notify) {
                showFlash();
            } else {
                setTimeout(showFlash, 150);
            }
        });
    </script>
@endif
