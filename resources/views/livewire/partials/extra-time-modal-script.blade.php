@once
<script>
(function () {
    const esc = (s) => {
        const d = document.createElement('div');
        d.textContent = s;
        return d.innerHTML;
    };

    const openExtraTimeModal = (wire, attemptId, targetName, currentExtra, isBulk) => {
        const safeExtra = isBulk ? 0 : parseInt(currentExtra || 0, 10);

        const html = `
            <div class="text-left space-y-3 text-xs">
                <div class="text-neutral-600">
                    ${isBulk ? 'Target' : 'Peserta'}: <strong class="text-neutral-900">${esc(targetName)}</strong>
                    ${!isBulk && safeExtra > 0 ? `<span class="ml-1.5 px-2 py-0.5 rounded bg-sky-100 text-sky-800 font-bold">Saat ini: +${safeExtra} mnt</span>` : ''}
                </div>
                ${isBulk ? `
                    <div class="p-2.5 rounded-lg bg-sky-50 border border-sky-200 text-sky-800 text-[11px] leading-relaxed">
                        Tambahan waktu akan diberikan ke seluruh peserta yang sedang mengerjakan, terkunci pelanggaran, atau baru habis waktu (peserta yang sudah selesai tidak terpengaruh).
                    </div>
                ` : ''}
                ${!isBulk && safeExtra > 0 ? `
                    <div class="flex gap-2">
                        <button type="button" id="cbt-mode-add" class="flex-1 py-1.5 rounded-lg border border-sky-600 bg-sky-600 text-white font-bold cursor-pointer">Tambah (+)</button>
                        <button type="button" id="cbt-mode-set" class="flex-1 py-1.5 rounded-lg border border-neutral-300 bg-white text-neutral-700 font-bold cursor-pointer">Koreksi Total</button>
                    </div>
                ` : ''}
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="font-semibold text-neutral-600">Tambah Cepat (klik berulang untuk menjumlah):</span>
                        <button type="button" id="cbt-clear-input" class="text-[11px] font-bold text-rose-600 hover:underline cursor-pointer">Kosongkan (0)</button>
                    </div>
                    <div class="grid grid-cols-4 gap-2">
                        ${[5, 10, 15, 30].map((m) => `<button type="button" data-cbt-min="${m}" class="cbt-quick-min py-1.5 rounded-lg border border-neutral-300 bg-neutral-50 hover:bg-sky-50 hover:border-sky-400 font-bold text-neutral-800 cursor-pointer">+${m} mnt</button>`).join('')}
                    </div>
                </div>
                <div>
                    <label class="block font-semibold text-neutral-600 mb-1" id="cbt-extra-label">Jumlah Menit Tambahan (1–1440):</label>
                    <input id="cbt-extra-input" type="number" min="0" max="1440" value="0" class="w-full px-3 py-2 rounded-lg border border-neutral-300 text-sm font-bold text-neutral-900" />
                </div>
                ${!isBulk && safeExtra > 0 ? `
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
            title: isBulk ? 'Tambah Waktu Semua Peserta' : 'Pengaturan Tambahan Waktu',
            html: html,
            showCancelButton: true,
            confirmButtonText: isBulk ? 'Tambahkan ke Semua' : 'Simpan Waktu',
            cancelButtonText: 'Batal',
            didOpen: () => {
                const input = document.getElementById('cbt-extra-input');
                const label = document.getElementById('cbt-extra-label');
                const btnAdd = document.getElementById('cbt-mode-add');
                const btnSet = document.getElementById('cbt-mode-set');
                const btnReset = document.getElementById('cbt-reset-extra');
                const btnClear = document.getElementById('cbt-clear-input');

                document.querySelectorAll('.cbt-quick-min').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const current = parseInt(input.value || '0', 10);
                        const base = Number.isNaN(current) ? 0 : current;
                        const add = parseInt(btn.getAttribute('data-cbt-min') || '0', 10);
                        input.value = Math.min(1440, Math.max(0, base + add));
                    });
                });

                if (btnClear) {
                    btnClear.addEventListener('click', () => {
                        input.value = 0;
                        input.focus();
                    });
                }

                if (btnAdd && btnSet) {
                    btnAdd.addEventListener('click', () => {
                        mode = 'add';
                        btnAdd.className = 'flex-1 py-1.5 rounded-lg border border-sky-600 bg-sky-600 text-white font-bold cursor-pointer';
                        btnSet.className = 'flex-1 py-1.5 rounded-lg border border-neutral-300 bg-white text-neutral-700 font-bold cursor-pointer';
                        label.textContent = 'Jumlah Menit Tambahan (1–1440):';
                        input.value = 0;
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
                    Swal.showValidationMessage(mode === 'add' ? 'Masukkan atau pilih minimal 1 sampai 1440 menit.' : 'Masukkan angka 0 sampai 1440 menit.');
                    return false;
                }
                return { mode, val };
            }
        }).then((result) => {
            if (result.isConfirmed && result.value) {
                if (isBulk) {
                    wire.addExtraTimeAll(result.value.val);
                } else if (result.value.mode === 'set') {
                    wire.setExtraTime(attemptId, result.value.val);
                } else {
                    wire.addExtraTime(attemptId, result.value.val);
                }
            }
        });
    };

    window.cbtOpenExtraTimeModal = function (wire, attemptId, studentName, currentExtra) {
        openExtraTimeModal(wire, attemptId, studentName, currentExtra, false);
    };

    window.cbtOpenBulkExtraTimeModal = function (wire, targetLabel) {
        openExtraTimeModal(wire, null, targetLabel || 'Semua Peserta Aktif', 0, true);
    };
})();
</script>
@endonce
