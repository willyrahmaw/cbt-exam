@once
<script>
window.cbtOpenExtraTimeModal = function (wire, attemptId, studentName, currentExtra) {
    const safeExtra = parseInt(currentExtra || 0, 10);
    const esc = (s) => {
        const d = document.createElement('div');
        d.textContent = s;
        return d.innerHTML;
    };

    const html = `
        <div class="text-left space-y-3 text-xs">
            <div class="text-neutral-600">
                Peserta: <strong class="text-neutral-900">${esc(studentName)}</strong>
                ${safeExtra > 0 ? `<span class="ml-1.5 px-2 py-0.5 rounded bg-sky-100 text-sky-800 font-bold">Saat ini: +${safeExtra} mnt</span>` : ''}
            </div>
            ${safeExtra > 0 ? `
                <div class="flex gap-2">
                    <button type="button" id="cbt-mode-add" class="flex-1 py-1.5 rounded-lg border border-sky-600 bg-sky-600 text-white font-bold cursor-pointer">Tambah (+)</button>
                    <button type="button" id="cbt-mode-set" class="flex-1 py-1.5 rounded-lg border border-neutral-300 bg-white text-neutral-700 font-bold cursor-pointer">Koreksi Total</button>
                </div>
            ` : ''}
            <div>
                <div class="font-semibold text-neutral-600 mb-1.5">Pilih Cepat (Menit):</div>
                <div class="grid grid-cols-4 gap-2">
                    ${[5, 10, 15, 30].map((m) => `<button type="button" data-cbt-min="${m}" class="cbt-quick-min py-1.5 rounded-lg border border-neutral-300 bg-neutral-50 hover:bg-sky-50 hover:border-sky-400 font-bold text-neutral-800 cursor-pointer">+${m} mnt</button>`).join('')}
                </div>
            </div>
            <div>
                <label class="block font-semibold text-neutral-600 mb-1" id="cbt-extra-label">Jumlah Menit Tambahan (1–1440):</label>
                <input id="cbt-extra-input" type="number" min="0" max="1440" value="10" class="w-full px-3 py-2 rounded-lg border border-neutral-300 text-sm font-bold text-neutral-900" />
            </div>
            ${safeExtra > 0 ? `
                <div class="pt-1">
                    <button type="button" id="cbt-reset-extra" class="w-full py-1.5 rounded-lg border border-rose-300 bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold cursor-pointer">
                        Reset Tambahan Waktu ke 0 Menit
                    </button>
                </div>
            ` : ''}
        </div>
    `;

    let mode = 'add';

    Swal.fire({
        title: 'Pengaturan Tambahan Waktu',
        html: html,
        showCancelButton: true,
        confirmButtonText: 'Simpan Waktu',
        cancelButtonText: 'Batal',
        didOpen: () => {
            const input = document.getElementById('cbt-extra-input');
            const label = document.getElementById('cbt-extra-label');
            const btnAdd = document.getElementById('cbt-mode-add');
            const btnSet = document.getElementById('cbt-mode-set');
            const btnReset = document.getElementById('cbt-reset-extra');

            document.querySelectorAll('.cbt-quick-min').forEach((btn) => {
                btn.addEventListener('click', () => {
                    input.value = btn.getAttribute('data-cbt-min');
                });
            });

            if (btnAdd && btnSet) {
                btnAdd.addEventListener('click', () => {
                    mode = 'add';
                    btnAdd.className = 'flex-1 py-1.5 rounded-lg border border-sky-600 bg-sky-600 text-white font-bold cursor-pointer';
                    btnSet.className = 'flex-1 py-1.5 rounded-lg border border-neutral-300 bg-white text-neutral-700 font-bold cursor-pointer';
                    label.textContent = 'Jumlah Menit Tambahan (1–1440):';
                    input.value = 10;
                });
                btnSet.addEventListener('click', () => {
                    mode = 'set';
                    btnSet.className = 'flex-1 py-1.5 rounded-lg border border-sky-600 bg-sky-600 text-white font-bold cursor-pointer';
                    btnAdd.className = 'flex-1 py-1.5 rounded-lg border border-neutral-300 bg-white text-neutral-700 font-bold cursor-pointer';
                    label.textContent = 'Total Tambahan Waktu Baru (0–1440 menit):';
                    input.value = safeExtra;
                });
            }

            if (btnReset) {
                btnReset.addEventListener('click', () => {
                    Swal.close();
                    wire.setExtraTime(attemptId, 0);
                });
            }
        },
        preConfirm: () => {
            const val = parseInt(document.getElementById('cbt-extra-input').value, 10);
            if (Number.isNaN(val) || (mode === 'add' && (val < 1 || val > 1440)) || (mode === 'set' && (val < 0 || val > 1440))) {
                Swal.showValidationMessage(mode === 'add' ? 'Masukkan angka 1 sampai 1440 menit.' : 'Masukkan angka 0 sampai 1440 menit.');
                return false;
            }
            return { mode, val };
        }
    }).then((result) => {
        if (result.isConfirmed && result.value) {
            if (result.value.mode === 'set') {
                wire.setExtraTime(attemptId, result.value.val);
            } else {
                wire.addExtraTime(attemptId, result.value.val);
            }
        }
    });
};
</script>
@endonce
