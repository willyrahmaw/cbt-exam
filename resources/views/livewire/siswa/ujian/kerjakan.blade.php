<div
    class="min-h-screen flex flex-col bg-neutral-100 dark:bg-neutral-950 text-neutral-800 dark:text-neutral-100 transition-colors duration-200"
    :class="{
        'exam-high-contrast': highContrast,
        'exam-font-sm': fontSize === 'sm',
        'exam-font-md': fontSize === 'md',
        'exam-font-lg': fontSize === 'lg',
        'exam-font-xl': fontSize === 'xl'
    }"
    x-data="{
        timeLeft: {{ (int) $remainingSeconds }},
        timerInterval: null,
        fontSize: (typeof localStorage !== 'undefined' && localStorage.getItem('cbt_exam_font_size')) || 'md',
        highContrast: typeof localStorage !== 'undefined' && localStorage.getItem('cbt_exam_high_contrast') === 'true',
        hideTimer: typeof localStorage !== 'undefined' && localStorage.getItem('cbt_exam_hide_timer') === 'true',
        navFilter: 'all',
        isOnline: typeof navigator !== 'undefined' ? navigator.onLine : true,
        lastSeenPengumumanId: parseInt((typeof localStorage !== 'undefined' && localStorage.getItem('cbt_announcement_seen_{{ $attemptId }}')) || '0'),
        warned10Min: false,
        warned5Min: false,
        showShortcutModal: false,
        showMobileNav: false,
        showImageModal: false,
        modalImageUrl: '',
        modalImageTitle: '',
        openImageZoom(url, title = 'Gambar Soal') {
            this.modalImageUrl = url;
            this.modalImageTitle = title;
            this.showImageModal = true;
        },
        closeImageZoom() {
            this.showImageModal = false;
        },
        setFontSize(size) {
            this.fontSize = size;
            localStorage.setItem('cbt_exam_font_size', size);
        },
        toggleHighContrast() {
            this.highContrast = !this.highContrast;
            localStorage.setItem('cbt_exam_high_contrast', this.highContrast);
        },
        toggleHideTimer() {
            this.hideTimer = !this.hideTimer;
            localStorage.setItem('cbt_exam_hide_timer', this.hideTimer);
        },
        showSpecialChars: false,
        specialCharTab: '{{ \App\Models\MataPelajaran::isModuleEnabled('JPN') ? 'ja' : (\App\Models\MataPelajaran::isModuleEnabled('DEU') ? 'de' : (\App\Models\MataPelajaran::isModuleEnabled('FRA') ? 'fr' : 'jv')) }}',
        insertStudentChar(char, targetSelector) {
            let el = document.querySelector(targetSelector);
            if (!el) return;
            let start = el.selectionStart ?? el.value.length;
            let end = el.selectionEnd ?? el.value.length;
            let text = el.value || '';
            el.value = text.substring(0, start) + char + text.substring(end);
            el.focus();
            el.selectionStart = el.selectionEnd = start + char.length;
            el.dispatchEvent(new Event('input', { bubbles: true }));
        },
        handleOffline() {
            this.isOnline = false;
            if (window.Swal) {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'warning',
                    title: 'Koneksi Terputus (Mode Offline)',
                    text: 'Jawaban Anda tetap tersimpan di browser dan akan disinkronkan otomatis saat online kembali.',
                    showConfirmButton: false,
                    timer: 6000,
                    timerProgressBar: true,
                    background: this.highContrast ? '#000000' : '#1e293b',
                    color: '#ffffff'
                });
            }
        },
        bufferOfflineAnswer(opsiIds = null, jawabanTeks = null, isRagu = null) {
            const soalId = @this.get('currentSoalId');
            if (!soalId) return;
            const key = 'cbt_offline_queue_{{ $attemptId }}';
            const queue = JSON.parse(localStorage.getItem(key) || '[]');
            const filtered = queue.filter((item) => item.soal_id !== soalId);
            filtered.push({
                soal_id: soalId,
                selected_opsi_ids: opsiIds ?? @this.get('selectedOpsiIds') ?? [],
                jawaban_teks: jawabanTeks ?? @this.get('jawabanTeks') ?? '',
                is_ragu: isRagu ?? @this.get('isRagu') ?? false,
            });
            localStorage.setItem(key, JSON.stringify(filtered));
        },
        handleOnline() {
            this.isOnline = true;
            const queue = JSON.parse(localStorage.getItem('cbt_offline_queue_{{ $attemptId }}') || '[]');
            if (queue.length > 0) {
                $wire.syncOfflineAnswers(queue).then(() => {
                    localStorage.removeItem('cbt_offline_queue_{{ $attemptId }}');
                    if (window.Swal) {
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            title: 'Koneksi Kembali Online',
                            text: 'Seluruh jawaban offline telah disinkronkan ke server.',
                            showConfirmButton: false,
                            timer: 4000,
                            background: this.highContrast ? '#000000' : '#1e293b',
                            color: '#ffffff'
                        });
                    }
                });
            } else {
                if (window.Swal) {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: 'Koneksi Kembali Online',
                        showConfirmButton: false,
                        timer: 3000,
                        background: this.highContrast ? '#000000' : '#1e293b',
                        color: '#ffffff'
                    });
                }
            }
        },
        formatTime(seconds) {
            if (seconds <= 0) return '00:00:00';
            const h = Math.floor(seconds / 3600);
            const m = Math.floor((seconds % 3600) / 60);
            const s = seconds % 60;
            return [h, m, s].map(v => v < 10 ? '0' + v : v).join(':');
        },
        initTimer() {
            this.timerInterval = setInterval(() => {
                if (this.timeLeft > 0) {
                    this.timeLeft--;

                    // Pengingat Waktu Santai (Stress-Free Gentle Toast)
                    if (this.timeLeft === 600 && !this.warned10Min) {
                        this.warned10Min = true;
                        this.showGentleToast('Waktu Ujian 10 Menit Lagi', 'Periksa kembali butir soal yang masih ragu-ragu dengan tenang.', 'info');
                    } else if (this.timeLeft === 300 && !this.warned5Min) {
                        this.warned5Min = true;
                        this.showGentleToast('Waktu Ujian 5 Menit Lagi', 'Pastikan semua jawaban terisi sebelum waktu berakhir.', 'warning');
                    }
                } else {
                    clearInterval(this.timerInterval);
                    $wire.timeExpired();
                }
            }, 1000);
        },
        showGentleToast(title, message, icon = 'info') {
            if (window.Swal) {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: icon,
                    title: title,
                    text: message,
                    showConfirmButton: false,
                    timer: 5000,
                    timerProgressBar: true,
                    background: this.highContrast ? '#000000' : '#1e293b',
                    color: '#ffffff'
                });
            }
        },
        handleKeyboard(e) {
            if (window.innerWidth < 640) return;

            const tag = (e.target && e.target.tagName) ? e.target.tagName.toLowerCase() : '';
            if (tag === 'input' || tag === 'textarea' || (e.target && e.target.isContentEditable)) {
                return;
            }

            if (e.key === '?' || (e.shiftKey && e.key === '/') || e.key === 'h' || e.key === 'H') {
                e.preventDefault();
                this.showShortcutModal = !this.showShortcutModal;
                return;
            }

            if (e.key === 'Escape') {
                this.closeImageZoom();
                this.showShortcutModal = false;
                this.showMobileNav = false;
                return;
            }

            if (e.key === 'm' || e.key === 'M') {
                e.preventDefault();
                this.showMobileNav = !this.showMobileNav;
                return;
            }

            if (e.key === 'ArrowRight' || e.key === 'n' || e.key === 'N') {
                e.preventDefault();
                $wire.nextQuestion();
                return;
            }

            if (e.key === 'ArrowLeft' || e.key === 'p' || e.key === 'P') {
                e.preventDefault();
                $wire.prevQuestion();
                return;
            }

            if (e.key === 'r' || e.key === 'R' || e.key === ' ') {
                e.preventDefault();
                $wire.toggleRagu();
                return;
            }

            const keyUpper = e.key.toUpperCase();
            const numToLetter = { '1': 'A', '2': 'B', '3': 'C', '4': 'D', '5': 'E' };
            const effectiveKey = numToLetter[e.key] || keyUpper;

            let targetBtn = document.querySelector('[data-opsi-label=\'' + effectiveKey + '\']');
            if (!targetBtn && (keyUpper === 'B' || keyUpper === 'S')) {
                // Alternatif untuk tipe Benar / Salah: B untuk Benar, S untuk Salah
                const labelTarget = (keyUpper === 'B') ? 'Benar' : 'Salah';
                targetBtn = document.querySelector('[data-opsi-label=\'' + labelTarget + '\']');
            }

            if (targetBtn) {
                e.preventDefault();
                targetBtn.click();
            }
        }
    }"
    @keydown.window="handleKeyboard($event)"
    x-init="
        initTimer();
        window.addEventListener('online', () => handleOnline());
        window.addEventListener('offline', () => handleOffline());
        window.addEventListener('exam:finished', () => {
            if (typeof window.exitExamFullscreen === 'function') {
                window.exitExamFullscreen();
            } else if (document.fullscreenElement && document.exitFullscreen) {
                document.exitFullscreen().catch(() => {});
            }
        }, { once: true });
        @if ($isAntiCheat)
        const launchAntiCheat = () => {
            if (window._cbtAntiCheatStarted) return;
            if (typeof window.initAntiCheat === 'function') {
                window._cbtAntiCheatStarted = true;
                try {
                    window.initAntiCheat($wire);
                } catch (e) {
                    console.error('Anti-cheat init warning:', e);
                }
            }
        };

        if (typeof window.initAntiCheat === 'function') {
            launchAntiCheat();
        } else {
            window.addEventListener('anticheat:ready', launchAntiCheat, { once: true });
            let pollCount = 0;
            const pollTimer = setInterval(() => {
                pollCount++;
                if (typeof window.initAntiCheat === 'function') {
                    clearInterval(pollTimer);
                    launchAntiCheat();
                } else if (pollCount > 40) {
                    clearInterval(pollTimer);
                }
            }, 100);
        }
        @endif

        $nextTick(() => {
            try {
                if (window.renderKatex) window.renderKatex($el);
            } catch (e) {}
        });
        @if ($activePengumuman)
            if (lastSeenPengumumanId < {{ $activePengumuman->id }}) {
                lastSeenPengumumanId = {{ $activePengumuman->id }};
                localStorage.setItem('cbt_announcement_seen_{{ $attemptId }}', {{ $activePengumuman->id }});
                if (window.Swal) {
                    Swal.fire({
                        icon: 'info',
                        title: 'Pengumuman Pengawas Ujian',
                        text: '{{ addslashes($activePengumuman->pesan) }}',
                        confirmButtonText: 'Saya Mengerti',
                        confirmButtonColor: '#0f766e'
                    });
                }
            }
        @endif
    "
>
    <!-- TOP APP HEADER: NAMA SOAL/UJIAN, STATUS KONEKSI, & PROFIL (COMPACT & RESPONSIVE) -->
    <header class="sticky top-0 z-30 bg-neutral-900 border-b border-neutral-800 text-white shadow-md">
        <div class="max-w-[1440px] mx-auto px-3 sm:px-6 lg:px-8 h-14 sm:h-16 lg:h-18 flex items-center justify-between gap-2 sm:gap-4">
            
            <!-- Sisi Kiri: Branding CBT & Judul Ujian Ringkas & Rapi -->
            <div class="flex items-center gap-2.5 sm:gap-3.5 overflow-hidden min-w-0">
                <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-xl bg-primary text-white flex items-center justify-center font-black text-xs sm:text-sm tracking-wider shadow-xs shrink-0 border border-primary-400/30">
                    CBT
                </div>

                <div class="truncate">
                    <div class="flex items-center gap-2">
                        <h1 class="text-xs sm:text-base lg:text-lg font-black text-white tracking-wide truncate">
                            {{ $ujianJudul }}
                        </h1>
                        <span class="hidden md:inline-flex text-xs px-2.5 py-0.5 rounded-full font-bold bg-neutral-800 text-primary-300 border border-neutral-700 uppercase tracking-wider shrink-0">
                            {{ $ujianMapelNama }}
                        </span>
                    </div>
                    <div class="flex items-center gap-1.5 text-[10px] text-neutral-400 md:hidden font-medium">
                        <span class="truncate max-w-[160px]">{{ $ujianMapelNama }}</span>
                    </div>
                </div>
            </div>

            <!-- Sisi Kanan: Status Koneksi Internet & Profil Peserta -->
            <div class="flex items-center gap-1.5 sm:gap-2.5 shrink-0">
                <!-- Status Mode Ujian (Anti-Cheat / Fleksibel) -->
                @if ($isAntiCheat)
                    <div class="hidden sm:flex items-center gap-1.5 px-2.5 py-1 sm:py-1.5 rounded-xl text-xs font-bold border select-none bg-amber-950/40 border-amber-500/40 text-amber-300" title="Proteksi Anti-Cheat Aktif: Layar Penuh Wajib & Pemblokiran Tab">
                        <svg class="w-3.5 h-3.5 text-amber-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        <span class="text-[10px] sm:text-[11px] font-mono tracking-wider">LOCKDOWN</span>
                    </div>
                @else
                    <div class="hidden sm:flex items-center gap-1.5 px-2.5 py-1 sm:py-1.5 rounded-xl text-xs font-bold border select-none bg-neutral-800 border-neutral-700 text-neutral-300" title="Mode Fleksibel: Tanpa Penguncian Layar & Batasan Tab">
                        <svg class="w-3.5 h-3.5 text-neutral-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z"/></svg>
                        <span class="text-[10px] sm:text-[11px] font-mono tracking-wider">FLEKSIBEL</span>
                    </div>
                @endif

                <!-- Indikator Status Koneksi Internet Real-Time -->
                <div
                    class="flex items-center gap-1 px-2 py-1 sm:px-2.5 sm:py-1.5 rounded-xl text-xs font-bold border transition select-none bg-emerald-950/40 border-emerald-500/40 text-emerald-400"
                    :class="isOnline ? 'bg-emerald-950/40 border-emerald-500/40 text-emerald-400' : 'bg-rose-950/50 border-rose-500 text-rose-300 animate-pulse'"
                    :title="isOnline ? 'Terhubung ke server CBT' : 'Koneksi terputus! Mode penyimpanan lokal aktif'"
                >
                    <span class="w-2 h-2 rounded-full shrink-0 bg-emerald-400" :class="isOnline ? 'bg-emerald-400' : 'bg-rose-500'"></span>
                    <span class="text-[10px] sm:text-[11px] font-mono tracking-wider" x-text="isOnline ? 'ONLINE' : 'OFFLINE'">ONLINE</span>
                </div>

                <!-- Card Profil Peserta Siswa Modern & Compact -->
                <div class="flex items-center gap-2 sm:gap-3 bg-neutral-800/90 border border-neutral-700/80 rounded-xl sm:rounded-2xl py-1 px-2 sm:py-1.5 sm:px-3.5 shrink-0 shadow-xs">
                    <!-- Avatar Foto atau Inisial Bulat -->
                    @if (Auth::user()->foto)
                        <img src="{{ asset('storage/' . Auth::user()->foto) }}" alt="{{ Auth::user()->name }}" class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg sm:rounded-xl object-cover border border-primary-500/40 shrink-0">
                    @else
                        <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg sm:rounded-xl bg-primary/20 text-primary-300 border border-primary-500/30 flex items-center justify-center font-black text-xs shrink-0">
                            {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
                        </div>
                    @endif

                    <!-- Informasi Nama & Identitas (Sembunyikan teks di mobile agar hemat tempat) -->
                    <div class="hidden sm:block text-right leading-tight">
                        <div class="flex items-center justify-end gap-1.5">
                            <span class="block text-xs sm:text-sm font-bold text-white truncate max-w-[120px] sm:max-w-[180px]">
                                {{ Auth::user()->name }}
                            </span>
                            <span class="inline-block w-2 h-2 rounded-full bg-success-400 animate-pulse" title="Sesi Ujian Aktif"></span>
                        </div>
                        <span class="block text-[11px] text-neutral-400 font-mono">
                            {{ Auth::user()->nomor_induk ?? Auth::user()->email }} • {{ Auth::user()->kelas->nama ?? 'Umum' }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- MAIN CBT CANVAS: TWO-COLUMN PROPORTIONAL LAYOUT -->
    <main class="flex-1 max-w-[1440px] mx-auto w-full p-3 sm:p-6 lg:p-8 pb-28 sm:pb-32 lg:pb-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-6 items-start">
            
            <!-- ================= KOLOM KIRI: AREA SOAL UTAMA (8 / 12) ================= -->
            <div class="lg:col-span-8 xl:col-span-9 space-y-4">
                
                <!-- KARTU SOAL MODERN (ELEVATED EXAM CARD) -->
                <div class="exam-card bg-white dark:bg-neutral-900 rounded-2xl sm:rounded-3xl shadow-sm border border-neutral-200 dark:border-neutral-800 p-4 sm:p-6 lg:p-8 space-y-5 sm:space-y-6">
                    
                    <!-- HEADER KARTU SOAL: NOMOR SOAL, AKSESIBILITAS FONT/KONTRAS, & TIMER DIGITAL -->
                    <div class="space-y-3 pb-4 sm:pb-5 border-b border-neutral-200 dark:border-neutral-800">
                        
                        <!-- Baris 1: Nomor Soal & Timer Digital (Bersebelahan Rapi) -->
                        <div class="flex items-center justify-between gap-2">
                            <!-- Kiri: Nomor Soal HUD -->
                            <div class="flex items-center gap-2">
                                <span class="exam-question-number px-3 py-1 sm:px-3.5 sm:py-1.5 rounded-xl bg-primary text-white font-black text-xs sm:text-sm tracking-wide shadow-xs border border-primary-500/30">
                                    SOAL NO. {{ $currentQuestionIndex + 1 }}
                                </span>
                                @if ($isRagu)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[11px] font-bold bg-warning-100 text-warning-800 border border-warning-300 dark:bg-warning-950/60 dark:text-warning-300 dark:border-warning-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-warning-500"></span>
                                        Ragu
                                    </span>
                                @elseif ($navigationList[$currentQuestionIndex]['is_answered'] ?? false)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[11px] font-bold bg-success-100 text-success-800 border border-success-300 dark:bg-success-950/60 dark:text-success-300 dark:border-success-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-success-500"></span>
                                        Terjawab
                                    </span>
                                @endif
                            </div>

                            <!-- Kanan: VISUAL STRESS-FREE TIMER -->
                            <div class="flex items-center gap-2">
                                <div
                                    class="exam-timer-box flex items-center gap-1.5 sm:gap-2 px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-xl border font-mono font-bold tracking-wider text-xs sm:text-sm shadow-2xs transition-all select-none bg-neutral-50 dark:bg-neutral-800/90 border-neutral-200 dark:border-neutral-700 text-neutral-800 dark:text-neutral-100"
                                    :class="timeLeft <= 300
                                        ? 'bg-rose-50 dark:bg-rose-950/40 border-rose-300 dark:border-rose-700 text-rose-800 dark:text-rose-200'
                                        : (timeLeft <= 600
                                            ? 'bg-amber-50 dark:bg-amber-950/40 border-amber-300 dark:border-amber-700 text-amber-800 dark:text-amber-200'
                                            : 'bg-neutral-50 dark:bg-neutral-800/90 border-neutral-200 dark:border-neutral-700 text-neutral-800 dark:text-neutral-100')"
                                >
                                    <span
                                        class="w-2 h-2 rounded-full shrink-0 transition bg-emerald-500"
                                        :class="timeLeft <= 300
                                            ? 'bg-rose-500 animate-pulse'
                                            : (timeLeft <= 600
                                                ? 'bg-amber-500'
                                                : 'bg-emerald-500')"
                                    ></span>

                                    <svg
                                        class="exam-timer-svg w-3.5 h-3.5 sm:w-4 sm:h-4 shrink-0 transition text-primary dark:text-primary-400"
                                        :class="timeLeft <= 300
                                            ? 'text-rose-600 dark:text-rose-400'
                                            : (timeLeft <= 600
                                                ? 'text-amber-600 dark:text-amber-400'
                                                : 'text-primary dark:text-primary-400')"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    
                                    <span class="hidden md:inline text-[11px] font-sans font-bold uppercase text-neutral-500 dark:text-neutral-400 tracking-wider">Waktu:</span>

                                    <span
                                        x-show="!hideTimer"
                                        class="exam-timer-text font-black tracking-wider text-neutral-900 dark:text-white"
                                        x-text="formatTime(timeLeft)"
                                    >{{ gmdate('H:i:s', $remainingSeconds) }}</span>

                                    <span
                                        x-show="hideTimer"
                                        x-cloak
                                        class="text-xs font-sans font-semibold text-neutral-600 dark:text-neutral-300 italic"
                                    >Disembunyikan</span>

                                    <button
                                        type="button"
                                        @click="toggleHideTimer()"
                                        :title="hideTimer ? 'Tampilkan Detik Waktu' : 'Sembunyikan Detik (Mode Tenang)'"
                                        class="ml-0.5 p-1 rounded-md text-neutral-400 hover:text-neutral-700 dark:hover:text-neutral-200 hover:bg-neutral-200/60 dark:hover:bg-neutral-700/60 transition cursor-pointer"
                                    >
                                        <svg x-show="!hideTimer" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        <svg x-show="hideTimer" x-cloak class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Baris 2: Tipe & Bobot Soal + Toolbar Aksesibilitas Font & Kontras -->
                        <div class="flex flex-wrap sm:flex-nowrap items-center justify-between gap-2 pt-0.5">
                            <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                                <span class="exam-question-type text-[10px] sm:text-xs font-bold uppercase px-2 py-0.5 sm:px-2.5 sm:py-1 rounded-lg bg-neutral-100 dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 border border-neutral-200 dark:border-neutral-700 whitespace-nowrap">
                                    {{ \App\Models\Soal::typeLabel($currentTipe) }}
                                </span>
                                <span class="exam-point-label text-[10px] sm:text-xs font-semibold px-2 py-0.5 sm:px-2.5 sm:py-1 rounded-lg bg-neutral-50 dark:bg-neutral-800/80 border border-neutral-200 dark:border-neutral-700 text-neutral-600 dark:text-neutral-400 whitespace-nowrap">
                                    <strong class="text-neutral-900 dark:text-white">{{ number_format($currentPoin, 1) }}</strong> Poin
                                </span>
                            </div>

                            <!-- Toolbar Aksesibilitas Font & Kontras -->
                            <div class="flex items-center gap-1 bg-neutral-100 dark:bg-neutral-800 p-0.5 sm:p-1 rounded-xl border border-neutral-200 dark:border-neutral-700 shrink-0">
                                <div class="flex items-center bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-700 rounded-lg p-0.5">
                                    <button
                                        type="button"
                                        @click="setFontSize('sm')"
                                        title="Ukuran Font Kecil (A-)"
                                        class="h-7 sm:h-6 px-2 sm:px-2 rounded text-[11px] sm:text-xs font-bold cursor-pointer select-none transition flex items-center justify-center active:scale-95"
                                        :class="fontSize === 'sm' ? 'bg-primary text-white shadow-2xs' : 'text-neutral-600 dark:text-neutral-400 hover:text-neutral-900 dark:hover:text-white'"
                                    >A-</button>
                                    <button
                                        type="button"
                                        @click="setFontSize('md')"
                                        title="Ukuran Font Normal (A)"
                                        class="h-7 sm:h-6 px-2 sm:px-2 rounded text-[11px] sm:text-xs font-bold cursor-pointer select-none transition flex items-center justify-center active:scale-95"
                                        :class="fontSize === 'md' ? 'bg-primary text-white shadow-2xs' : 'text-neutral-600 dark:text-neutral-400 hover:text-neutral-900 dark:hover:text-white'"
                                    >A</button>
                                    <button
                                        type="button"
                                        @click="setFontSize('lg')"
                                        title="Ukuran Font Besar (A+)"
                                        class="h-7 sm:h-6 px-2 sm:px-2 rounded text-[11px] sm:text-xs font-bold cursor-pointer select-none transition flex items-center justify-center active:scale-95"
                                        :class="fontSize === 'lg' ? 'bg-primary text-white shadow-2xs' : 'text-neutral-600 dark:text-neutral-400 hover:text-neutral-900 dark:hover:text-white'"
                                    >A+</button>
                                    <button
                                        type="button"
                                        @click="setFontSize('xl')"
                                        title="Ukuran Font Ekstra Besar (A++)"
                                        class="hidden sm:inline-flex h-6 px-2 rounded text-xs font-bold cursor-pointer select-none transition items-center justify-center active:scale-95"
                                        :class="fontSize === 'xl' ? 'bg-primary text-white shadow-2xs' : 'text-neutral-600 dark:text-neutral-400 hover:text-neutral-900 dark:hover:text-white'"
                                    >A++</button>
                                </div>

                                <button
                                    type="button"
                                    @click="toggleHighContrast()"
                                    title="Mode Kontras Tinggi"
                                    class="h-7 sm:h-7 px-2 sm:px-2.5 rounded-lg text-[11px] sm:text-xs font-bold border cursor-pointer select-none transition flex items-center justify-center gap-1 active:scale-95"
                                    :class="highContrast ? 'bg-yellow-400 text-black border-yellow-500 font-black ring-2 ring-yellow-400/50' : 'bg-white dark:bg-neutral-900 border-neutral-200 dark:border-neutral-700 text-neutral-700 dark:text-neutral-300 hover:text-neutral-900 dark:hover:text-white'"
                                >
                                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8zm0-14v12c3.31 0 6-2.69 6-6s-2.69-6-6-6z"/>
                                    </svg>
                                    <span class="hidden sm:inline">Kontras</span>
                                </button>

                                <!-- Tombol Bantuan Pintasan Keyboard (Hanya Desktop) -->
                                <button
                                    type="button"
                                    @click="showShortcutModal = true"
                                    title="Pintasan Keyboard (Tekan ?)"
                                    class="hidden sm:flex px-2 py-1 rounded-lg text-xs font-bold border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-neutral-700 dark:text-neutral-300 hover:text-neutral-900 dark:hover:text-white items-center gap-1 cursor-pointer select-none transition shadow-2xs"
                                >
                                    <svg class="w-3.5 h-3.5 text-neutral-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                                    </svg>
                                    <kbd class="px-1 py-0.2 rounded bg-neutral-100 dark:bg-neutral-800 text-[10px] font-mono border border-neutral-300 dark:border-neutral-600">?</kbd>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- BANNER PENGUMUMAN DARI PENGAWAS (JIKA ADA) -->
                    @if ($activePengumuman)
                        <div wire:poll.45s class="p-3.5 rounded-2xl border text-xs sm:text-sm font-semibold flex items-start gap-3 shadow-xs {{ $activePengumuman->tipe === 'danger' ? 'bg-rose-50 dark:bg-rose-950/60 border-rose-300 dark:border-rose-700 text-rose-900 dark:text-rose-200' : ($activePengumuman->tipe === 'warning' ? 'bg-amber-50 dark:bg-amber-950/60 border-amber-300 dark:border-amber-700 text-amber-900 dark:text-amber-200' : 'bg-sky-50 dark:bg-sky-950/60 border-sky-300 dark:border-sky-700 text-sky-900 dark:text-sky-200') }}">
                            <div class="p-1.5 rounded-lg shrink-0 {{ $activePengumuman->tipe === 'danger' ? 'bg-rose-200 dark:bg-rose-800 text-rose-700 dark:text-rose-100' : ($activePengumuman->tipe === 'warning' ? 'bg-amber-200 dark:bg-amber-800 text-amber-700 dark:text-amber-100' : 'bg-sky-200 dark:bg-sky-800 text-sky-700 dark:text-sky-100') }}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
                            </div>
                            <div class="flex-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-black uppercase tracking-wider text-[11px]">Pengumuman Pengawas Ujian</span>
                                    <span class="font-mono text-[10px] opacity-75">{{ $activePengumuman->created_at->format('H:i') }} WIB</span>
                                </div>
                                <p class="mt-0.5 leading-relaxed">{{ $activePengumuman->pesan }}</p>
                            </div>
                        </div>
                    @endif

                    <!-- PANEL WACANA TERPADU MULTISOAL (JIKA SOAL MEMILIKI WACANA INDUK) -->
                    @if ($currentWacana)
                        <div
                            x-data="{ openWacana: true }"
                            wire:key="wacana-panel-{{ $currentWacana['id'] }}-{{ $currentQuestionIndex }}"
                            x-init="$nextTick(() => { if (window.renderKatex) window.renderKatex($el); })"
                            class="rounded-2xl border-2 border-sky-200 dark:border-sky-800/80 bg-sky-50/60 dark:bg-sky-950/30 overflow-hidden shadow-2xs"
                        >
                            <div class="px-4 py-3 bg-sky-100/80 dark:bg-sky-900/50 border-b border-sky-200 dark:border-sky-800 flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="px-2 py-0.5 rounded-md bg-sky-600 text-white text-[10px] font-black uppercase tracking-wider shrink-0">
                                        Wacana Terpadu
                                    </span>
                                    <h3 class="text-xs sm:text-sm font-bold text-sky-950 dark:text-sky-100 truncate">
                                        {{ $currentWacana['judul'] }}
                                    </h3>
                                </div>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if (count($wacanaSiblingNavs) > 1)
                                        <span class="text-[11px] font-semibold text-sky-800 dark:text-sky-300 hidden sm:inline">Soal terkait:</span>
                                        @foreach ($wacanaSiblingNavs as $sib)
                                            <button
                                                type="button"
                                                wire:click="goToQuestion({{ $sib['index'] }})"
                                                class="px-2 py-0.5 rounded-md text-[11px] font-bold transition cursor-pointer {{ $sib['index'] === $currentQuestionIndex ? 'bg-sky-700 text-white shadow-2xs' : 'bg-white dark:bg-neutral-900 text-sky-800 dark:text-sky-200 border border-sky-300 dark:border-sky-700 hover:bg-sky-100' }}"
                                            >
                                                No. {{ $sib['no'] }}
                                            </button>
                                        @endforeach
                                    @endif
                                    <button
                                        type="button"
                                        @click="openWacana = !openWacana"
                                        class="px-2 py-0.5 rounded-md bg-white/80 dark:bg-neutral-900/80 border border-sky-300 dark:border-sky-700 text-[11px] font-bold text-sky-800 dark:text-sky-200 cursor-pointer"
                                        x-text="openWacana ? 'Tutup Bacaan ▲' : 'Buka Bacaan ▼'"
                                    ></button>
                                </div>
                            </div>
                            <div x-show="openWacana" class="p-4 sm:p-5 space-y-3 max-h-72 overflow-y-auto">
                                @if (!empty($currentWacana['gambar']))
                                    @if (\App\Support\MediaHelper::isAudio($currentWacana['gambar']))
                                        <div class="max-w-lg mx-auto p-3 rounded-xl bg-sky-50 dark:bg-sky-950/50 border border-sky-200 dark:border-sky-800">
                                            <span class="block text-[11px] font-bold uppercase tracking-wider text-sky-700 dark:text-sky-300 mb-1.5">Audio Wacana (Listening)</span>
                                            <audio controls controlsList="nodownload" preload="metadata" class="w-full h-10">
                                                <source src="{{ asset('storage/' . $currentWacana['gambar']) }}" type="{{ \App\Support\MediaHelper::audioMimeType($currentWacana['gambar']) }}">
                                                Browser Anda tidak mendukung pemutar audio.
                                            </audio>
                                        </div>
                                    @else
                                        <div class="max-w-lg mx-auto">
                                            <img
                                                src="{{ asset('storage/' . $currentWacana['gambar']) }}"
                                                alt="Gambar Wacana"
                                                @click="openImageZoom('{{ asset('storage/' . $currentWacana['gambar']) }}', '{{ addslashes($currentWacana['judul']) }}')"
                                                class="max-h-56 w-auto mx-auto object-contain rounded-xl border border-sky-200 dark:border-sky-700 bg-white p-1 cursor-zoom-in"
                                            >
                                        </div>
                                    @endif
                                @endif
                                <div dir="auto" class="text-sm sm:text-base text-neutral-800 dark:text-neutral-100 leading-relaxed math-content">
                                    {!! nl2br(e($currentWacana['konten'])) !!}
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- KONTEN STIMULUS & PERTANYAAN -->
                    <div class="space-y-4 sm:space-y-5">
                        <!-- Lampiran Audio / Gambar Soal (Jika ada) -->
                        @if ($currentGambar)
                            @if (\App\Support\MediaHelper::isAudio($currentGambar))
                                <div class="border border-sky-200 dark:border-sky-800 rounded-xl sm:rounded-2xl p-3 sm:p-4 bg-sky-50/80 dark:bg-sky-950/40 max-w-xl mx-auto">
                                    <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-sky-800 dark:text-sky-300 mb-2">
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z"/></svg>
                                        <span>Audio Soal (Listening)</span>
                                    </div>
                                    <audio controls controlsList="nodownload" preload="metadata" class="w-full h-10" wire:key="audio-soal-{{ $currentQuestionIndex }}">
                                        <source src="{{ asset('storage/' . $currentGambar) }}" type="{{ \App\Support\MediaHelper::audioMimeType($currentGambar) }}">
                                        Browser Anda tidak mendukung pemutar audio.
                                    </audio>
                                </div>
                            @else
                                <div class="exam-image-box border border-neutral-200 dark:border-neutral-700 rounded-xl sm:rounded-2xl p-2 sm:p-2.5 bg-neutral-50 dark:bg-neutral-800/40 max-w-xl mx-auto overflow-hidden">
                                    <img
                                        src="{{ asset('storage/' . $currentGambar) }}"
                                        alt="Lampiran Soal"
                                        @click="openImageZoom('{{ asset('storage/' . $currentGambar) }}', 'Gambar Soal No. {{ $currentQuestionIndex + 1 }}')"
                                        class="w-full h-auto object-contain max-h-64 sm:max-h-80 mx-auto rounded-lg sm:rounded-xl cursor-pointer hover:opacity-95 transition"
                                    >
                                </div>
                            @endif
                        @endif

                        <!-- Teks Pertanyaan (KaTeX Math Render & Dukungan Bahasa Arab dir=auto) -->
                        <div
                            wire:key="pertanyaan-{{ $currentQuestionIndex }}"
                            x-init="$nextTick(() => { if (window.renderKatex) window.renderKatex($el); })"
                            dir="auto"
                            class="exam-question-text text-sm sm:text-base lg:text-lg text-neutral-900 dark:text-neutral-100 leading-relaxed math-content pl-3 sm:pl-4 border-l-4 border-primary py-0.5 sm:py-1"
                        >
                            {!! nl2br(e($currentPertanyaan)) !!}
                        </div>
                    </div>

                    <!-- GARIS PEMISAH HALUS -->
                    <div class="relative py-1">
                        <div class="absolute inset-0 flex items-center"><div class="w-full border-t border-neutral-200 dark:border-neutral-800"></div></div>
                        <div class="relative flex justify-center text-xs uppercase"><span class="bg-white dark:bg-neutral-900 px-3 text-neutral-400 font-bold tracking-wider text-[11px]">Pilihan Jawaban</span></div>
                    </div>

                    <!-- DAFTAR OPSI JAWABAN SESUAI TIPE SOAL -->
                    <div
                        wire:key="opsis-container-{{ $currentQuestionIndex }}"
                        x-init="$nextTick(() => { if (window.renderKatex) window.renderKatex($el); })"
                        class="space-y-2.5 sm:space-y-3 pt-1"
                    >
                        @if ($currentTipe === 'benar_salah')
                            <!-- Benar / Salah: Dedicated Two-Card Buttons (Green for Benar, Rose/Red for Salah) -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4 pt-1">
                                @foreach ($currentOpsis as $opsi)
                                    @php
                                        $isSelected = in_array($opsi['id'], $selectedOpsiIds);
                                        $isBenarOption = (stripos($opsi['label'], 'benar') !== false || stripos($opsi['teks'], 'benar') !== false || $loop->first);
                                    @endphp
                                    <div
                                        wire:key="single-opsi-{{ $opsi['id'] }}"
                                        wire:click="selectSingleOpsi({{ $opsi['id'] }})"
                                        @click="if (!isOnline) bufferOfflineAnswer([{{ $opsi['id'] }}])"
                                        data-opsi-label="{{ $opsi['label'] }}"
                                        class="exam-option-item group flex items-center gap-3 sm:gap-4 p-4 sm:p-5 rounded-2xl border-2 cursor-pointer select-none transition-all duration-150 active:scale-[0.98] {{ $isBenarOption ? ($isSelected ? 'border-success-600 bg-success-50 dark:bg-success-950/40 text-success-950 dark:text-success-100 ring-2 ring-success-500/50 shadow-sm' : 'border-neutral-200 dark:border-neutral-700/80 hover:border-success-400 dark:hover:border-success-600 hover:bg-success-50/40 dark:hover:bg-success-950/20 bg-white dark:bg-neutral-900 text-neutral-800 dark:text-neutral-200') : ($isSelected ? 'border-danger-600 bg-danger-50 dark:bg-danger-950/40 text-danger-950 dark:text-danger-100 ring-2 ring-danger-500/50 shadow-sm' : 'border-neutral-200 dark:border-neutral-700/80 hover:border-danger-400 dark:hover:border-danger-600 hover:bg-danger-50/40 dark:hover:bg-danger-950/20 bg-white dark:bg-neutral-900 text-neutral-800 dark:text-neutral-200') }}"
                                    >
                                        <!-- Icon Bulat (Checkmark untuk Benar, X untuk Salah) -->
                                        <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl border-2 flex items-center justify-center shrink-0 transition-all font-bold {{ $isBenarOption ? ($isSelected ? 'border-success-600 bg-success-600 text-white shadow-sm' : 'border-neutral-300 dark:border-neutral-600 bg-neutral-100 dark:bg-neutral-800 text-success-600 dark:text-success-400 group-hover:border-success-400 group-hover:bg-success-100 dark:group-hover:bg-success-950/40') : ($isSelected ? 'border-danger-600 bg-danger-600 text-white shadow-sm' : 'border-neutral-300 dark:border-neutral-600 bg-neutral-100 dark:bg-neutral-800 text-danger-600 dark:text-danger-400 group-hover:border-danger-400 group-hover:bg-danger-100 dark:group-hover:bg-danger-950/40') }}">
                                            @if ($isBenarOption)
                                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                                </svg>
                                            @else
                                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                                                </svg>
                                            @endif
                                        </div>

                                        <!-- Teks Pilihan -->
                                        <div class="flex-1 min-w-0">
                                            <div class="flex items-center gap-2">
                                                <span class="text-base sm:text-lg font-black tracking-tight {{ $isBenarOption ? ($isSelected ? 'text-success-700 dark:text-success-300' : 'text-neutral-900 dark:text-white') : ($isSelected ? 'text-danger-700 dark:text-danger-300' : 'text-neutral-900 dark:text-white') }}">
                                                    {{ $isBenarOption ? 'BENAR' : 'SALAH' }}
                                                </span>
                                                @if ($isSelected)
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $isBenarOption ? 'bg-success-200 dark:bg-success-900/60 text-success-800 dark:text-success-200' : 'bg-danger-200 dark:bg-danger-900/60 text-danger-800 dark:text-danger-200' }}">
                                                        Dipilih
                                                    </span>
                                                @endif
                                            </div>
                                            @if (!empty($opsi['teks']) && !in_array(strtolower(trim($opsi['teks'])), ['benar', 'salah']))
                                                <div class="text-xs sm:text-sm text-neutral-600 dark:text-neutral-400 mt-0.5 math-content">
                                                    {!! nl2br(e($opsi['teks'])) !!}
                                                </div>
                                            @else
                                                <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">
                                                    {{ $isBenarOption ? 'Pernyataan pada soal ini bernilai Benar' : 'Pernyataan pada soal ini bernilai Salah' }}
                                                </p>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                        @elseif ($currentTipe === 'pilihan_ganda')
                            <!-- Pilihan Ganda: Radio Cards Ber-border Tegas & Modern -->
                            <div class="space-y-2.5 sm:space-y-3">
                                @foreach ($currentOpsis as $opsi)
                                    @php
                                        $isSelected = in_array($opsi['id'], $selectedOpsiIds);
                                    @endphp
                                    <div
                                        wire:key="single-opsi-{{ $opsi['id'] }}"
                                        wire:click="selectSingleOpsi({{ $opsi['id'] }})"
                                        @click="if (!isOnline) bufferOfflineAnswer([{{ $opsi['id'] }}])"
                                        data-opsi-label="{{ $opsi['label'] }}"
                                        class="exam-option-item flex items-start gap-3 sm:gap-4 p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border-2 cursor-pointer select-none transition active:scale-[0.99] {{ $isSelected ? 'exam-option-selected border-primary bg-primary-50/70 dark:bg-primary-950/40 text-neutral-900 dark:text-white shadow-xs ring-1 ring-primary/40' : 'border-neutral-200 dark:border-neutral-700/80 hover:border-neutral-300 dark:hover:border-neutral-600 hover:bg-neutral-50/80 dark:hover:bg-neutral-800/40 bg-white dark:bg-neutral-900 text-neutral-800 dark:text-neutral-200' }}"
                                    >
                                        <!-- Badge Huruf Opsi (A, B, C, D, E) Bulat Solid Modern -->
                                        <div class="exam-option-badge w-7 h-7 sm:w-8 sm:h-8 rounded-lg sm:rounded-xl border-2 flex items-center justify-center shrink-0 mt-0.5 font-bold text-xs sm:text-sm transition {{ $isSelected ? 'border-primary bg-primary text-white shadow-2xs' : 'border-neutral-300 dark:border-neutral-600 bg-neutral-100 dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300' }}">
                                            {{ $opsi['label'] }}
                                        </div>

                                        <!-- Teks Opsi Jawaban -->
                                        <div dir="auto" class="exam-option-text flex-1 text-sm sm:text-base math-content pt-0.5 sm:pt-1 leading-normal">
                                            @if (! empty($opsi['teks']))
                                                {!! nl2br(e($opsi['teks'])) !!}
                                            @endif
                                            @if (! empty($opsi['gambar']))
                                                @if (\App\Support\MediaHelper::isAudio($opsi['gambar']))
                                                    <div class="mt-2 max-w-sm rounded-xl border border-sky-200 dark:border-sky-800 bg-sky-50/70 dark:bg-sky-950/40 p-2" @click.stop>
                                                        <span class="block text-[10px] font-bold uppercase tracking-wider text-sky-700 dark:text-sky-300 mb-1">Audio Opsi {{ $opsi['label'] }}</span>
                                                        <audio controls controlsList="nodownload" preload="metadata" class="w-full h-9">
                                                            <source src="{{ asset('storage/' . $opsi['gambar']) }}" type="{{ \App\Support\MediaHelper::audioMimeType($opsi['gambar']) }}">
                                                            Browser Anda tidak mendukung pemutar audio.
                                                        </audio>
                                                    </div>
                                                @else
                                                    <div class="mt-2 inline-block cursor-zoom-in" @click.stop="openImageZoom('{{ asset('storage/' . $opsi['gambar']) }}', 'Gambar Opsi {{ $opsi['label'] }}')">
                                                        <img src="{{ asset('storage/' . $opsi['gambar']) }}" alt="Opsi {{ $opsi['label'] }}" class="max-h-40 sm:max-h-52 rounded-xl border border-neutral-200 dark:border-neutral-700 bg-white p-1.5 hover:opacity-90 transition shadow-2xs object-contain">
                                                        <span class="inline-flex items-center gap-1 text-[11px] text-neutral-400 dark:text-neutral-500 mt-1">
                                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7"/></svg>
                                                            Klik untuk perbesar gambar
                                                        </span>
                                                    </div>
                                                @endif
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                        @elseif ($currentTipe === 'pilihan_ganda_kompleks')
                            <!-- Pilihan Ganda Kompleks: Checkbox Cards Modern -->
                            <div class="space-y-2.5 sm:space-y-3">
                                <div class="p-3 sm:p-3.5 rounded-xl bg-accent-50 dark:bg-accent-950/40 border border-accent-200 dark:border-accent-800/60 text-accent-900 dark:text-accent-300 text-xs font-semibold flex items-center gap-2">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    <span>Pilihan Ganda Kompleks: Anda dapat memilih lebih dari satu jawaban yang benar.</span>
                                </div>

                                @foreach ($currentOpsis as $opsi)
                                    @php
                                        $isSelected = in_array($opsi['id'], $selectedOpsiIds);
                                    @endphp
                                    <div
                                        wire:key="complex-opsi-{{ $opsi['id'] }}"
                                        wire:click="toggleComplexOpsi({{ $opsi['id'] }})"
                                        @click="if (!isOnline) { const cur = [...(@this.get('selectedOpsiIds') || [])]; const idx = cur.indexOf({{ $opsi['id'] }}); if (idx > -1) cur.splice(idx, 1); else cur.push({{ $opsi['id'] }}); bufferOfflineAnswer(cur); }"
                                        data-opsi-label="{{ $opsi['label'] }}"
                                        class="exam-option-item flex items-start gap-3 sm:gap-4 p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border-2 cursor-pointer select-none transition active:scale-[0.99] {{ $isSelected ? 'exam-option-selected border-primary bg-primary-50/70 dark:bg-primary-950/40 text-neutral-900 dark:text-white shadow-xs ring-1 ring-primary/40' : 'border-neutral-200 dark:border-neutral-700/80 hover:border-neutral-300 dark:hover:border-neutral-600 hover:bg-neutral-50/80 dark:hover:bg-neutral-800/40 bg-white dark:bg-neutral-900 text-neutral-800 dark:text-neutral-200' }}"
                                    >
                                        <div class="exam-checkbox-box w-6 h-6 sm:w-7 sm:h-7 rounded-lg sm:rounded-xl border-2 flex items-center justify-center shrink-0 mt-0.5 transition {{ $isSelected ? 'exam-checkbox-selected border-primary bg-primary text-white shadow-2xs' : 'border-neutral-300 dark:border-neutral-600 bg-neutral-100 dark:bg-neutral-800 text-neutral-600 dark:text-neutral-300' }}">
                                            @if ($isSelected)
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                                                </svg>
                                            @else
                                                <span class="text-xs font-bold">{{ $opsi['label'] }}</span>
                                            @endif
                                        </div>

                                        <div dir="auto" class="exam-option-text flex-1 text-sm sm:text-base math-content pt-0.5 sm:pt-1 leading-normal">
                                            @if (! empty($opsi['teks']))
                                                {!! nl2br(e($opsi['teks'])) !!}
                                            @endif
                                            @if (! empty($opsi['gambar']))
                                                @if (\App\Support\MediaHelper::isAudio($opsi['gambar']))
                                                    <div class="mt-2 max-w-sm rounded-xl border border-sky-200 dark:border-sky-800 bg-sky-50/70 dark:bg-sky-950/40 p-2" @click.stop>
                                                        <span class="block text-[10px] font-bold uppercase tracking-wider text-sky-700 dark:text-sky-300 mb-1">Audio Opsi {{ $opsi['label'] }}</span>
                                                        <audio controls controlsList="nodownload" preload="metadata" class="w-full h-9">
                                                            <source src="{{ asset('storage/' . $opsi['gambar']) }}" type="{{ \App\Support\MediaHelper::audioMimeType($opsi['gambar']) }}">
                                                            Browser Anda tidak mendukung pemutar audio.
                                                        </audio>
                                                    </div>
                                                @else
                                                    <div class="mt-2 inline-block cursor-zoom-in" @click.stop="openImageZoom('{{ asset('storage/' . $opsi['gambar']) }}', 'Gambar Opsi {{ $opsi['label'] }}')">
                                                        <img src="{{ asset('storage/' . $opsi['gambar']) }}" alt="Opsi {{ $opsi['label'] }}" class="max-h-40 sm:max-h-52 rounded-xl border border-neutral-200 dark:border-neutral-700 bg-white p-1.5 hover:opacity-90 transition shadow-2xs object-contain">
                                                        <span class="inline-flex items-center gap-1 text-[11px] text-neutral-400 dark:text-neutral-500 mt-1">
                                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7"/></svg>
                                                            Klik untuk perbesar gambar
                                                        </span>
                                                    </div>
                                                @endif
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                        @elseif ($currentTipe === 'isian_singkat')
                            <div class="space-y-2">
                                @php
                                    $hasAnyMulok = \App\Models\MataPelajaran::isModuleEnabled('JPN')
                                        || \App\Models\MataPelajaran::isModuleEnabled('DEU')
                                        || \App\Models\MataPelajaran::isModuleEnabled('FRA')
                                        || \App\Models\MataPelajaran::isModuleEnabled('JAW');
                                @endphp
                                <div class="flex items-center justify-between">
                                    <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 dark:text-neutral-300">Tuliskan Jawaban Singkat Anda:</label>
                                    @if ($hasAnyMulok)
                                    <button
                                        type="button"
                                        @click="showSpecialChars = !showSpecialChars"
                                        class="text-xs font-semibold text-primary hover:text-primary-700 flex items-center gap-1 cursor-pointer transition select-none"
                                    >
                                        <span>⌨️ Karakter Khusus (Jepang / Jerman / Prancis / Jawa)</span>
                                        <svg class="w-3.5 h-3.5 transition-transform" :class="showSpecialChars ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    </button>
                                    @endif
                                </div>
                                <input
                                    id="input-isian-siswa"
                                    type="text"
                                    dir="auto"
                                    wire:model.live.debounce.650ms="jawabanTeks"
                                    @input="if (!isOnline) bufferOfflineAnswer([], $event.target.value)"
                                    placeholder="Ketik jawaban di sini (mendukung 日本語, Deutsch, Français, Aksara Jawa, dll)..."
                                    class="exam-input-text w-full px-4 py-3 sm:py-3.5 rounded-xl sm:rounded-2xl border-2 border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white focus:outline-none focus:border-primary text-base font-semibold"
                                >

                                @if ($hasAnyMulok)
                                <!-- Panel Bantuan Karakter Khusus untuk Isian Singkat -->
                                <div x-show="showSpecialChars" x-cloak class="p-3 rounded-xl border border-neutral-200 dark:border-neutral-700 bg-neutral-50 dark:bg-neutral-850 space-y-2.5">
                                    <div class="flex items-center justify-between border-b border-neutral-200 dark:border-neutral-700 pb-2">
                                        <span class="text-[11px] font-bold text-neutral-500 uppercase tracking-wider">Pilih Karakter untuk Disisipkan:</span>
                                        <div class="inline-flex rounded-lg p-0.5 bg-neutral-200 dark:bg-neutral-700 text-xs font-semibold">
                                            @if (\App\Models\MataPelajaran::isModuleEnabled('JPN'))
                                            <button type="button" @click="specialCharTab = 'ja'" :class="specialCharTab === 'ja' ? 'bg-white dark:bg-neutral-900 text-primary font-bold shadow-2xs' : 'text-neutral-600 dark:text-neutral-300'" class="px-2.5 py-1 rounded-md transition cursor-pointer">🇯🇵 日本語</button>
                                            @endif
                                            @if (\App\Models\MataPelajaran::isModuleEnabled('DEU'))
                                            <button type="button" @click="specialCharTab = 'de'" :class="specialCharTab === 'de' ? 'bg-white dark:bg-neutral-900 text-primary font-bold shadow-2xs' : 'text-neutral-600 dark:text-neutral-300'" class="px-2.5 py-1 rounded-md transition cursor-pointer">🇩🇪 Deutsch</button>
                                            @endif
                                            @if (\App\Models\MataPelajaran::isModuleEnabled('FRA'))
                                            <button type="button" @click="specialCharTab = 'fr'" :class="specialCharTab === 'fr' ? 'bg-white dark:bg-neutral-900 text-primary font-bold shadow-2xs' : 'text-neutral-600 dark:text-neutral-300'" class="px-2.5 py-1 rounded-md transition cursor-pointer">🇫🇷 Français</button>
                                            @endif
                                            @if (\App\Models\MataPelajaran::isModuleEnabled('JAW'))
                                            <button type="button" @click="specialCharTab = 'jv'" :class="specialCharTab === 'jv' ? 'bg-white dark:bg-neutral-900 text-primary font-bold shadow-2xs' : 'text-neutral-600 dark:text-neutral-300'" class="px-2.5 py-1 rounded-md transition cursor-pointer">ꦗ Basa Jawa</button>
                                            @endif
                                        </div>
                                    </div>
                                    @if (\App\Models\MataPelajaran::isModuleEnabled('JPN'))
                                    <!-- 日本語 (Japanese) -->
                                    <div x-show="specialCharTab === 'ja'" class="space-y-1.5 text-xs">
                                        <div class="flex flex-wrap gap-1">
                                            <template x-for="ch in ['あ', 'い', 'う', 'え', 'お', 'か', 'き', 'く', 'け', 'こ', 'さ', 'し', 'す', 'せ', 'そ', 'た', 'ち', 'つ', 'て', 'と', 'な', 'に', 'ぬ', 'ね', 'の', 'は', 'ひ', 'ふ', 'へ', 'ほ', 'ま', 'み', 'む', 'め', 'も', 'や', 'ゆ', 'よ', 'ら', 'り', 'る', 'れ', 'ろ', 'わ', 'を', 'ん', 'っ']">
                                                <button type="button" @click="insertStudentChar(ch, '#input-isian-siswa')" class="px-2 py-1 bg-white dark:bg-neutral-800 border border-neutral-300 dark:border-neutral-600 rounded-md hover:bg-neutral-100 font-bold text-xs shadow-2xs cursor-pointer" x-text="ch"></button>
                                            </template>
                                        </div>
                                        <div class="flex flex-wrap gap-1">
                                            <template x-for="ch in ['ア', 'イ', 'ウ', 'エ', 'オ', 'カ', 'サ', 'タ', 'ナ', 'ハ', 'マ', 'ヤ', 'ラ', 'ワ', 'ン', 'ッ', 'ー', '「', '」', '、', '。', '〜', '¥']">
                                                <button type="button" @click="insertStudentChar(ch, '#input-isian-siswa')" class="px-2 py-1 bg-neutral-100 dark:bg-neutral-800 border border-neutral-300 dark:border-neutral-600 rounded-md hover:bg-neutral-200 font-bold text-xs shadow-2xs cursor-pointer" x-text="ch"></button>
                                            </template>
                                        </div>
                                    </div>
                                    @endif
                                    @if (\App\Models\MataPelajaran::isModuleEnabled('DEU'))
                                    <!-- Deutsch -->
                                    <div x-show="specialCharTab === 'de'" class="flex flex-wrap gap-1 text-xs">
                                        <template x-for="ch in ['ä', 'ö', 'ü', 'ß', 'Ä', 'Ö', 'Ü', 'ẞ', '„', '“', '»', '«', '€']">
                                            <button type="button" @click="insertStudentChar(ch, '#input-isian-siswa')" class="px-2.5 py-1 bg-white dark:bg-neutral-800 border border-neutral-300 dark:border-neutral-600 rounded-md hover:bg-neutral-100 font-bold text-sm shadow-2xs cursor-pointer" x-text="ch"></button>
                                        </template>
                                    </div>
                                    @endif
                                    @if (\App\Models\MataPelajaran::isModuleEnabled('FRA'))
                                    <!-- Français -->
                                    <div x-show="specialCharTab === 'fr'" class="flex flex-wrap gap-1 text-xs">
                                        <template x-for="ch in ['é', 'è', 'ê', 'ë', 'à', 'â', 'î', 'ï', 'ô', 'ù', 'û', 'ü', 'ç', 'œ', 'æ', 'É', 'È', 'Ê', 'À', 'Ç', '«', '»']">
                                            <button type="button" @click="insertStudentChar(ch, '#input-isian-siswa')" class="px-2.5 py-1 bg-white dark:bg-neutral-800 border border-neutral-300 dark:border-neutral-600 rounded-md hover:bg-neutral-100 font-bold text-sm shadow-2xs cursor-pointer" x-text="ch"></button>
                                        </template>
                                    </div>
                                    @endif
                                    @if (\App\Models\MataPelajaran::isModuleEnabled('JAW'))
                                    <!-- Basa Jawa -->
                                    <div x-show="specialCharTab === 'jv'" class="space-y-1.5 text-xs">
                                        <div class="flex flex-wrap gap-1">
                                            <template x-for="ch in ['ꦲ', 'ꦤ', 'ꦕ', 'ꦫ', 'ꦏ', 'ꦢ', 'ꦠ', 'ꦱ', 'ꦮ', 'ꦭ', 'ꦥ', 'ꦝ', 'ꦪ', 'ꦚ', 'ꦩ', 'ꦒ', 'ꦧ', 'ꦛ', 'ꦔ']">
                                                <button type="button" @click="insertStudentChar(ch, '#input-isian-siswa')" class="char-btn char-btn-javanese bg-white dark:bg-neutral-800 border-neutral-300 dark:border-neutral-600" x-text="ch"></button>
                                            </template>
                                            <template x-for="ch in ['ꦶ', 'ꦸ', 'ꦺ', 'ꦼ', 'ꦺꦴ', 'ꦂ', 'ꦃ', 'ꦁ', '꧀', 'ꦿ', 'ꦽ', 'ꦾ', '꧈', '꧉']">
                                                <button type="button" @click="insertStudentChar(ch, '#input-isian-siswa')" class="char-btn char-btn-javanese bg-amber-50/50 dark:bg-neutral-800 border-amber-300 dark:border-neutral-600" x-text="ch"></button>
                                            </template>
                                            <template x-for="ch in ['é', 'è', 'ê', 'å', 'th', 'dh', 'ng', 'ny']">
                                                <button type="button" @click="insertStudentChar(ch, '#input-isian-siswa')" class="px-2 py-1 bg-white dark:bg-neutral-800 border border-neutral-300 dark:border-neutral-600 rounded-md font-bold text-xs" x-text="ch"></button>
                                            </template>
                                        </div>
                                    </div>
                                    @endif
                                </div>
                                @endif
                            </div>

                        @elseif ($currentTipe === 'essay')
                            <div class="space-y-2">
                                <div class="flex items-center justify-between">
                                    <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 dark:text-neutral-300">Tuliskan Uraian Lengkap Jawaban Anda:</label>
                                    @if ($hasAnyMulok)
                                    <button
                                        type="button"
                                        @click="showSpecialChars = !showSpecialChars"
                                        class="text-xs font-semibold text-primary hover:text-primary-700 flex items-center gap-1 cursor-pointer transition select-none"
                                    >
                                        <span>⌨️ Karakter Khusus (Jepang / Jerman / Prancis / Jawa)</span>
                                        <svg class="w-3.5 h-3.5 transition-transform" :class="showSpecialChars ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    </button>
                                    @endif
                                </div>
                                <textarea
                                    id="textarea-essay-siswa"
                                    dir="auto"
                                    wire:model.live.debounce.650ms="jawabanTeks"
                                    @input="if (!isOnline) bufferOfflineAnswer([], $event.target.value)"
                                    rows="6"
                                    placeholder="Tuliskan uraian atau langkah-langkah di sini (mendukung 日本語, Deutsch, Français, Aksara Jawa, dll)..."
                                    class="exam-input-text w-full p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border-2 border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white focus:outline-none focus:border-primary text-base leading-relaxed"
                                ></textarea>

                                @if ($hasAnyMulok)
                                <!-- Panel Bantuan Karakter Khusus untuk Essay -->
                                <div x-show="showSpecialChars" x-cloak class="p-3 rounded-xl border border-neutral-200 dark:border-neutral-700 bg-neutral-50 dark:bg-neutral-850 space-y-2.5">
                                    <div class="flex items-center justify-between border-b border-neutral-200 dark:border-neutral-700 pb-2">
                                        <span class="text-[11px] font-bold text-neutral-500 uppercase tracking-wider">Pilih Karakter untuk Disisipkan:</span>
                                        <div class="inline-flex rounded-lg p-0.5 bg-neutral-200 dark:bg-neutral-700 text-xs font-semibold">
                                            @if (\App\Models\MataPelajaran::isModuleEnabled('JPN'))
                                            <button type="button" @click="specialCharTab = 'ja'" :class="specialCharTab === 'ja' ? 'bg-white dark:bg-neutral-900 text-primary font-bold shadow-2xs' : 'text-neutral-600 dark:text-neutral-300'" class="px-2.5 py-1 rounded-md transition cursor-pointer">🇯🇵 日本語</button>
                                            @endif
                                            @if (\App\Models\MataPelajaran::isModuleEnabled('DEU'))
                                            <button type="button" @click="specialCharTab = 'de'" :class="specialCharTab === 'de' ? 'bg-white dark:bg-neutral-900 text-primary font-bold shadow-2xs' : 'text-neutral-600 dark:text-neutral-300'" class="px-2.5 py-1 rounded-md transition cursor-pointer">🇩🇪 Deutsch</button>
                                            @endif
                                            @if (\App\Models\MataPelajaran::isModuleEnabled('FRA'))
                                            <button type="button" @click="specialCharTab = 'fr'" :class="specialCharTab === 'fr' ? 'bg-white dark:bg-neutral-900 text-primary font-bold shadow-2xs' : 'text-neutral-600 dark:text-neutral-300'" class="px-2.5 py-1 rounded-md transition cursor-pointer">🇫🇷 Français</button>
                                            @endif
                                            @if (\App\Models\MataPelajaran::isModuleEnabled('JAW'))
                                            <button type="button" @click="specialCharTab = 'jv'" :class="specialCharTab === 'jv' ? 'bg-white dark:bg-neutral-900 text-primary font-bold shadow-2xs' : 'text-neutral-600 dark:text-neutral-300'" class="px-2.5 py-1 rounded-md transition cursor-pointer">ꦗ Basa Jawa</button>
                                            @endif
                                        </div>
                                    </div>
                                    @if (\App\Models\MataPelajaran::isModuleEnabled('JPN'))
                                    <!-- 日本語 (Japanese) -->
                                    <div x-show="specialCharTab === 'ja'" class="space-y-1.5 text-xs">
                                        <div class="flex flex-wrap gap-1">
                                            <template x-for="ch in ['あ', 'い', 'う', 'え', 'お', 'か', 'き', 'く', 'け', 'こ', 'さ', 'し', 'す', 'せ', 'そ', 'た', 'ち', 'つ', 'て', 'と', 'な', 'に', 'ぬ', 'ね', 'の', 'は', 'ひ', 'ふ', 'へ', 'ほ', 'ま', 'み', 'む', 'め', 'も', 'や', 'ゆ', 'よ', 'ら', 'り', 'る', 'れ', 'ろ', 'わ', 'を', 'ん', 'っ']">
                                                <button type="button" @click="insertStudentChar(ch, '#textarea-essay-siswa')" class="px-2 py-1 bg-white dark:bg-neutral-800 border border-neutral-300 dark:border-neutral-600 rounded-md hover:bg-neutral-100 font-bold text-xs shadow-2xs cursor-pointer" x-text="ch"></button>
                                            </template>
                                        </div>
                                        <div class="flex flex-wrap gap-1">
                                            <template x-for="ch in ['ア', 'イ', 'ウ', 'エ', 'オ', 'カ', 'サ', 'タ', 'ナ', 'ハ', 'マ', 'ヤ', 'ラ', 'ワ', 'ン', 'ッ', 'ー', '「', '」', '、', '。', '〜', '¥']">
                                                <button type="button" @click="insertStudentChar(ch, '#textarea-essay-siswa')" class="px-2 py-1 bg-neutral-100 dark:bg-neutral-800 border border-neutral-300 dark:border-neutral-600 rounded-md hover:bg-neutral-200 font-bold text-xs shadow-2xs cursor-pointer" x-text="ch"></button>
                                            </template>
                                        </div>
                                    </div>
                                    @endif
                                    @if (\App\Models\MataPelajaran::isModuleEnabled('DEU'))
                                    <!-- Deutsch -->
                                    <div x-show="specialCharTab === 'de'" class="flex flex-wrap gap-1 text-xs">
                                        <template x-for="ch in ['ä', 'ö', 'ü', 'ß', 'Ä', 'Ö', 'Ü', 'ẞ', '„', '“', '»', '«', '€']">
                                            <button type="button" @click="insertStudentChar(ch, '#textarea-essay-siswa')" class="px-2.5 py-1 bg-white dark:bg-neutral-800 border border-neutral-300 dark:border-neutral-600 rounded-md hover:bg-neutral-100 font-bold text-sm shadow-2xs cursor-pointer" x-text="ch"></button>
                                        </template>
                                    </div>
                                    @endif
                                    @if (\App\Models\MataPelajaran::isModuleEnabled('FRA'))
                                    <!-- Français -->
                                    <div x-show="specialCharTab === 'fr'" class="flex flex-wrap gap-1 text-xs">
                                        <template x-for="ch in ['é', 'è', 'ê', 'ë', 'à', 'â', 'î', 'ï', 'ô', 'ù', 'û', 'ü', 'ç', 'œ', 'æ', 'É', 'È', 'Ê', 'À', 'Ç', '«', '»']">
                                            <button type="button" @click="insertStudentChar(ch, '#textarea-essay-siswa')" class="px-2.5 py-1 bg-white dark:bg-neutral-800 border border-neutral-300 dark:border-neutral-600 rounded-md hover:bg-neutral-100 font-bold text-sm shadow-2xs cursor-pointer" x-text="ch"></button>
                                        </template>
                                    </div>
                                    @endif
                                    @if (\App\Models\MataPelajaran::isModuleEnabled('JAW'))
                                    <!-- Basa Jawa -->
                                    <div x-show="specialCharTab === 'jv'" class="space-y-1.5 text-xs">
                                        <div class="flex flex-wrap gap-1">
                                            <template x-for="ch in ['ꦲ', 'ꦤ', 'ꦕ', 'ꦫ', 'ꦏ', 'ꦢ', 'ꦠ', 'ꦱ', 'ꦮ', 'ꦭ', 'ꦥ', 'ꦝ', 'ꦪ', 'ꦚ', 'ꦩ', 'ꦒ', 'ꦧ', 'ꦛ', 'ꦔ']">
                                                <button type="button" @click="insertStudentChar(ch, '#textarea-essay-siswa')" class="char-btn char-btn-javanese bg-white dark:bg-neutral-800 border-neutral-300 dark:border-neutral-600" x-text="ch"></button>
                                            </template>
                                            <template x-for="ch in ['ꦶ', 'ꦸ', 'ꦺ', 'ꦼ', 'ꦺꦴ', 'ꦂ', 'ꦃ', 'ꦁ', '꧀', 'ꦿ', 'ꦽ', 'ꦾ', '꧈', '꧉']">
                                                <button type="button" @click="insertStudentChar(ch, '#textarea-essay-siswa')" class="char-btn char-btn-javanese bg-amber-50/50 dark:bg-neutral-800 border-amber-300 dark:border-neutral-600" x-text="ch"></button>
                                            </template>
                                            <template x-for="ch in ['é', 'è', 'ê', 'å', 'th', 'dh', 'ng', 'ny']">
                                                <button type="button" @click="insertStudentChar(ch, '#textarea-essay-siswa')" class="px-2 py-1 bg-white dark:bg-neutral-800 border border-neutral-300 dark:border-neutral-600 rounded-md font-bold text-xs" x-text="ch"></button>
                                            </template>
                                        </div>
                                    </div>
                                    @endif
                                </div>
                                @endif
                            </div>

                        @elseif ($currentTipe === 'penjodohan')
                            <!-- Penjodohan Interactive 2-Column Matching UI -->
                            @php
                                $pairPalettes = [
                                    ['border' => 'border-indigo-500', 'bg' => 'bg-indigo-50/70 dark:bg-indigo-950/40', 'badge' => 'bg-indigo-600 text-white', 'chip' => 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/70 dark:text-indigo-200'],
                                    ['border' => 'border-emerald-500', 'bg' => 'bg-emerald-50/70 dark:bg-emerald-950/40', 'badge' => 'bg-emerald-600 text-white', 'chip' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/70 dark:text-emerald-200'],
                                    ['border' => 'border-sky-500', 'bg' => 'bg-sky-50/70 dark:bg-sky-950/40', 'badge' => 'bg-sky-600 text-white', 'chip' => 'bg-sky-100 text-sky-800 dark:bg-sky-900/70 dark:text-sky-200'],
                                    ['border' => 'border-amber-500', 'bg' => 'bg-amber-50/70 dark:bg-amber-950/40', 'badge' => 'bg-amber-600 text-white', 'chip' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/70 dark:text-amber-200'],
                                    ['border' => 'border-rose-500', 'bg' => 'bg-rose-50/70 dark:bg-rose-950/40', 'badge' => 'bg-rose-600 text-white', 'chip' => 'bg-rose-100 text-rose-800 dark:bg-rose-900/70 dark:text-rose-200'],
                                    ['border' => 'border-violet-500', 'bg' => 'bg-violet-50/70 dark:bg-violet-950/40', 'badge' => 'bg-violet-600 text-white', 'chip' => 'bg-violet-100 text-violet-800 dark:bg-violet-900/70 dark:text-violet-200'],
                                ];
                                $rightByToken = collect($matchRightItems)->keyBy('token');
                                $leftColorById = [];
                                $rightColorByToken = [];
                                $linkedLeftByToken = [];
                                foreach ($matchLeftItems as $liIdx => $li) {
                                    $lid = (int) $li['id'];
                                    $pal = $pairPalettes[$liIdx % count($pairPalettes)];
                                    $leftColorById[$lid] = $pal;
                                    if (! empty($selectedPairs[$lid])) {
                                        $tok = $selectedPairs[$lid];
                                        $rightColorByToken[$tok] = $pal;
                                        $linkedLeftByToken[$tok] = $li['label'];
                                    }
                                }
                            @endphp

                            <div class="space-y-4">
                                <div class="p-3 sm:p-3.5 rounded-xl bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-800/60 text-indigo-900 dark:text-indigo-200 text-xs font-semibold flex items-center gap-2">
                                    <svg class="w-4 h-4 shrink-0 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                                    </svg>
                                    <span>Soal Penjodohan: Klik item <strong>Kolom Kiri</strong> lalu klik pasangannya di <strong>Kolom Kanan</strong>, atau pilih langsung lewat dropdown pasangan.</span>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start">
                                    <!-- Kolom Kiri (Premis / Soal) -->
                                    <div class="space-y-2.5">
                                        <div class="text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:text-neutral-400 px-1">
                                            Kolom Kiri &bull; Premis / Pertanyaan
                                        </div>
                                        @foreach ($matchLeftItems as $leftItem)
                                            @php
                                                $leftId = (int) $leftItem['id'];
                                                $isActive = ($activeMatchLeftId === $leftId);
                                                $pairedToken = $selectedPairs[$leftId] ?? null;
                                                $pairedRight = $pairedToken ? ($rightByToken->get($pairedToken) ?? null) : null;
                                                $pal = $leftColorById[$leftId] ?? $pairPalettes[0];
                                            @endphp
                                            <div
                                                wire:key="match-left-{{ $leftId }}"
                                                wire:click="selectMatchLeft({{ $leftId }})"
                                                class="p-3.5 rounded-xl border-2 cursor-pointer transition select-none space-y-2.5 {{ $isActive ? $pal['border'] . ' ' . $pal['bg'] . ' ring-2 ring-primary/40 shadow-sm' : ($pairedRight ? $pal['border'] . ' ' . $pal['bg'] : 'border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900 hover:border-neutral-300 dark:hover:border-neutral-600') }}"
                                            >
                                                <div class="flex items-start gap-3">
                                                    <span class="w-7 h-7 rounded-lg flex items-center justify-center font-black text-xs shrink-0 {{ ($isActive || $pairedRight) ? $pal['badge'] : 'bg-neutral-100 dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 border border-neutral-300 dark:border-neutral-600' }}">
                                                        {{ $leftItem['label'] }}
                                                    </span>
                                                    <div dir="auto" class="flex-1 min-w-0 text-sm sm:text-base math-content text-neutral-900 dark:text-neutral-100 leading-snug pt-0.5">
                                                        {!! nl2br(e($leftItem['teks'])) !!}
                                                    </div>
                                                </div>

                                                <div class="flex flex-wrap items-center justify-between gap-2 pt-1.5 border-t border-neutral-200/70 dark:border-neutral-700/60" @click.stop>
                                                    @if ($pairedRight)
                                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold {{ $pal['chip'] }} max-w-full">
                                                            <span>&harr; {{ $pairedRight['code'] }}.</span>
                                                            <span class="truncate max-w-[170px]">{{ $pairedRight['teks'] }}</span>
                                                            <button
                                                                type="button"
                                                                wire:click="clearMatchPair({{ $leftId }})"
                                                                class="ml-1 opacity-75 hover:opacity-100 cursor-pointer font-black"
                                                                title="Lepas pasangan"
                                                            >&times;</button>
                                                        </span>
                                                    @else
                                                        <span class="text-[11px] font-medium {{ $isActive ? 'text-primary font-bold animate-pulse' : 'text-neutral-400' }}">
                                                            {{ $isActive ? 'Pilih pasangan di kolom kanan →' : 'Belum dipasangkan' }}
                                                        </span>
                                                    @endif

                                                    <select
                                                        aria-label="Pilih pasangan untuk nomor {{ $leftItem['label'] }}"
                                                        wire:change="setMatchPairFromDropdown({{ $leftId }}, $event.target.value)"
                                                        class="px-2 py-1 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs font-semibold text-neutral-800 dark:text-neutral-200 cursor-pointer"
                                                    >
                                                        <option value="">-- Pilih --</option>
                                                        @foreach ($matchRightItems as $optR)
                                                            <option value="{{ $optR['token'] }}" @selected($pairedToken === $optR['token'])>
                                                                {{ $optR['code'] }}. {{ \Illuminate\Support\Str::limit($optR['teks'], 32) }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>

                                    <!-- Kolom Kanan (Pilihan Jawaban Acak) -->
                                    <div class="space-y-2.5">
                                        <div class="text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:text-neutral-400 px-1">
                                            Kolom Kanan &bull; Pilihan Pasangan
                                        </div>
                                        @foreach ($matchRightItems as $rightItem)
                                            @php
                                                $tok = $rightItem['token'];
                                                $linkedLabel = $linkedLeftByToken[$tok] ?? null;
                                                $rPal = $rightColorByToken[$tok] ?? null;
                                            @endphp
                                            <div
                                                wire:key="match-right-{{ $tok }}"
                                                wire:click="selectMatchRight('{{ $tok }}')"
                                                class="p-3.5 rounded-xl border-2 cursor-pointer transition select-none flex items-start gap-3 active:scale-[0.99] {{ $rPal ? $rPal['border'] . ' ' . $rPal['bg'] . ' shadow-xs' : ($activeMatchLeftId ? 'border-neutral-200 dark:border-neutral-700 hover:border-primary dark:hover:border-primary-500 bg-white dark:bg-neutral-900' : 'border-neutral-200 dark:border-neutral-700 hover:border-neutral-300 bg-white dark:bg-neutral-900') }}"
                                            >
                                                <span class="w-7 h-7 rounded-lg flex items-center justify-center font-black text-xs shrink-0 {{ $rPal ? $rPal['badge'] : 'bg-neutral-100 dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 border border-neutral-300 dark:border-neutral-600' }}">
                                                    {{ $rightItem['code'] }}
                                                </span>
                                                <div class="flex-1 min-w-0">
                                                    <div dir="auto" class="text-sm sm:text-base math-content text-neutral-900 dark:text-neutral-100 leading-snug pt-0.5">
                                                        {!! nl2br(e($rightItem['teks'])) !!}
                                                    </div>
                                                    @if ($linkedLabel && $rPal)
                                                        <span class="mt-2 inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold {{ $rPal['chip'] }}">
                                                            &harr; Dipasangkan dengan #{{ $linkedLabel }}
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @elseif ($currentTipe === 'matrik_benar_salah')
                            <!-- Matrik Benar / Salah -->
                            <div class="space-y-3">
                                <div class="p-3 rounded-xl bg-sky-50 dark:bg-sky-950/40 border border-sky-200 dark:border-sky-800 text-sky-900 dark:text-sky-200 text-xs font-semibold">
                                    Matrik Benar / Salah: Tentukan apakah setiap pernyataan di bawah ini bernilai <strong>Benar</strong> atau <strong>Salah</strong>.
                                </div>
                                <div class="overflow-hidden rounded-2xl border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900">
                                    <div class="hidden sm:grid sm:grid-cols-12 bg-neutral-100 dark:bg-neutral-800 px-4 py-2.5 text-xs font-bold uppercase tracking-wider text-neutral-600 dark:text-neutral-300 border-b border-neutral-200 dark:border-neutral-700">
                                        <div class="col-span-8">Pernyataan</div>
                                        <div class="col-span-2 text-center">Benar</div>
                                        <div class="col-span-2 text-center">Salah</div>
                                    </div>
                                    <div class="divide-y divide-neutral-200 dark:divide-neutral-800">
                                        @foreach ($currentOpsis as $mIdx => $opsi)
                                            @php
                                                $oid = (int) $opsi['id'];
                                                $chosen = $matrixSelections[$oid] ?? null;
                                            @endphp
                                            <div wire:key="matrix-bs-{{ $oid }}" class="p-3.5 sm:px-4 sm:py-3 grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
                                                <div dir="auto" class="sm:col-span-8 flex items-start gap-2.5 text-sm sm:text-base math-content text-neutral-900 dark:text-neutral-100">
                                                    <span class="font-bold text-neutral-500 shrink-0">{{ $mIdx + 1 }}.</span>
                                                    <div class="flex-1">{!! nl2br(e($opsi['teks'])) !!}</div>
                                                </div>
                                                <div class="sm:col-span-2 flex sm:justify-center">
                                                    <button
                                                        type="button"
                                                        wire:click="setMatrixChoice({{ $oid }}, 'benar')"
                                                        class="w-full sm:w-auto px-4 py-2 rounded-xl border-2 text-xs font-black uppercase tracking-wide cursor-pointer transition {{ $chosen === 'benar' ? 'border-success-600 bg-success-600 text-white shadow-xs' : 'border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-700 dark:text-neutral-200 hover:border-success-400' }}"
                                                    >
                                                        ✓ Benar
                                                    </button>
                                                </div>
                                                <div class="sm:col-span-2 flex sm:justify-center">
                                                    <button
                                                        type="button"
                                                        wire:click="setMatrixChoice({{ $oid }}, 'salah')"
                                                        class="w-full sm:w-auto px-4 py-2 rounded-xl border-2 text-xs font-black uppercase tracking-wide cursor-pointer transition {{ $chosen === 'salah' ? 'border-danger-600 bg-danger-600 text-white shadow-xs' : 'border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-700 dark:text-neutral-200 hover:border-danger-400' }}"
                                                    >
                                                        ✕ Salah
                                                    </button>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                        @elseif ($currentTipe === 'pg_kategori')
                            <!-- Pilihan Ganda Kategori -->
                            <div class="space-y-3">
                                <div class="p-3 rounded-xl bg-violet-50 dark:bg-violet-950/40 border border-violet-200 dark:border-violet-800 text-violet-900 dark:text-violet-200 text-xs font-semibold">
                                    Pilihan Ganda Kategori: Pilih kategori yang sesuai untuk setiap pernyataan berikut.
                                </div>
                                <div class="overflow-x-auto rounded-2xl border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900">
                                    <table class="w-full text-left border-collapse">
                                        <thead>
                                            <tr class="bg-neutral-100 dark:bg-neutral-800 border-b border-neutral-200 dark:border-neutral-700 text-xs font-bold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">
                                                <th class="px-4 py-3">Pernyataan</th>
                                                @foreach ($currentCategories as $catName)
                                                    <th class="px-3 py-3 text-center whitespace-nowrap">{{ $catName }}</th>
                                                @endforeach
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-neutral-200 dark:divide-neutral-800">
                                            @foreach ($currentOpsis as $cIdx => $opsi)
                                                @php
                                                    $oid = (int) $opsi['id'];
                                                    $chosen = $matrixSelections[$oid] ?? null;
                                                @endphp
                                                <tr wire:key="pg-kat-{{ $oid }}">
                                                    <td class="px-4 py-3 text-sm sm:text-base math-content text-neutral-900 dark:text-neutral-100">
                                                        <span class="font-bold text-neutral-500 mr-1.5">{{ $cIdx + 1 }}.</span>
                                                        <span>{!! nl2br(e($opsi['teks'])) !!}</span>
                                                    </td>
                                                    @foreach ($currentCategories as $catName)
                                                        <td class="px-3 py-3 text-center">
                                                            <button
                                                                type="button"
                                                                wire:click="setMatrixChoice({{ $oid }}, '{{ addslashes($catName) }}')"
                                                                class="px-3 py-1.5 rounded-xl border-2 text-xs font-bold cursor-pointer transition {{ $chosen === $catName ? 'border-primary bg-primary text-white shadow-xs' : 'border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-600 dark:text-neutral-300 hover:border-primary/60' }}"
                                                            >
                                                                {{ $chosen === $catName ? '● ' : '○ ' }}{{ $catName }}
                                                            </button>
                                                        </td>
                                                    @endforeach
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                        @elseif ($currentTipe === 'mengurutkan')
                            <!-- Mengurutkan (Drag & Drop + Tombol Naik/Turun) -->
                            <div
                                class="space-y-3"
                                x-data="{
                                    draggingId: null,
                                    reorderDrop(targetId) {
                                        if (!this.draggingId || this.draggingId === targetId) return;
                                        const ids = Array.from($el.querySelectorAll('[data-order-id]')).map(el => parseInt(el.dataset.orderId, 10));
                                        const fromIdx = ids.indexOf(this.draggingId);
                                        const toIdx = ids.indexOf(targetId);
                                        if (fromIdx === -1 || toIdx === -1) return;
                                        const [moved] = ids.splice(fromIdx, 1);
                                        ids.splice(toIdx, 0, moved);
                                        this.draggingId = null;
                                        $wire.reorderItems(ids);
                                    }
                                }"
                            >
                                <div class="p-3 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-amber-900 dark:text-amber-200 text-xs font-semibold flex flex-wrap items-center justify-between gap-2">
                                    <span>Mengurutkan: Seret (drag &amp; drop) kartu atau gunakan tombol panah &uarr; &darr; untuk menyusun urutan yang benar.</span>
                                    @if (empty($selectedOpsiIds))
                                        <button
                                            type="button"
                                            wire:click="confirmCurrentOrder"
                                            class="px-2.5 py-1 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-[11px] font-bold cursor-pointer"
                                        >
                                            Simpan Urutan Ini
                                        </button>
                                    @endif
                                </div>

                                <div class="space-y-2.5">
                                    @foreach ($orderItems as $pos => $item)
                                        @php $oid = (int) $item['id']; @endphp
                                        <div
                                            wire:key="order-row-{{ $oid }}-{{ $pos }}"
                                            data-order-id="{{ $oid }}"
                                            draggable="true"
                                            @dragstart="draggingId = {{ $oid }}"
                                            @dragover.prevent
                                            @drop.prevent="reorderDrop({{ $oid }})"
                                            class="p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border-2 border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900 hover:border-primary/60 flex items-center gap-3 cursor-grab active:cursor-grabbing transition shadow-2xs"
                                        >
                                            <div class="w-8 h-8 rounded-xl bg-primary text-white font-black text-xs flex items-center justify-center shrink-0">
                                                {{ $pos + 1 }}
                                            </div>
                                            <div dir="auto" class="flex-1 text-sm sm:text-base math-content text-neutral-900 dark:text-neutral-100">
                                                {!! nl2br(e($item['teks'])) !!}
                                            </div>
                                            <div class="flex items-center gap-1.5 shrink-0">
                                                <button
                                                    type="button"
                                                    wire:click="moveOrderUp({{ $pos }})"
                                                    @disabled($pos === 0)
                                                    class="w-8 h-8 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-neutral-50 dark:bg-neutral-800 hover:bg-neutral-100 disabled:opacity-30 font-bold cursor-pointer"
                                                    title="Naik"
                                                >&uarr;</button>
                                                <button
                                                    type="button"
                                                    wire:click="moveOrderDown({{ $pos }})"
                                                    @disabled($pos === count($orderItems) - 1)
                                                    class="w-8 h-8 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-neutral-50 dark:bg-neutral-800 hover:bg-neutral-100 disabled:opacity-30 font-bold cursor-pointer"
                                                    title="Turun"
                                                >&darr;</button>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                        @elseif ($currentTipe === 'isian_angka')
                            <!-- Isian Angka Toleransi -->
                            <div class="space-y-2.5">
                                <label for="input-isian-angka" class="block text-xs font-bold uppercase tracking-wider text-neutral-700 dark:text-neutral-300">
                                    Masukkan Jawaban Angka Numerik:
                                </label>
                                <input
                                    id="input-isian-angka"
                                    type="text"
                                    inputmode="decimal"
                                    wire:model.live.debounce.500ms="jawabanTeks"
                                    @input="if (!isOnline) bufferOfflineAnswer([], $event.target.value)"
                                    placeholder="Ketik angka saja, contoh: 12.5 atau 12,5 atau -4..."
                                    class="exam-input-text w-full px-4 py-3.5 rounded-xl sm:rounded-2xl border-2 border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white focus:outline-none focus:border-primary text-lg font-mono font-bold"
                                >
                                <p class="text-xs text-neutral-500">
                                    Gunakan tanda titik (<code>.</code>) atau koma (<code>,</code>) untuk bilangan desimal (tanpa satuan huruf).
                                </p>
                            </div>

                        @elseif ($currentTipe === 'klasifikasi')
                            <!-- Tarik dan Letakkan Klasifikasi (Drag & Drop + Tap Fallback) -->
                            @php
                                $unassignedCards = [];
                                $bucketCards = [];
                                foreach ($currentCategories as $catName) {
                                    $bucketCards[$catName] = [];
                                }
                                foreach ($currentOpsis as $op) {
                                    $oid = (int) $op['id'];
                                    $assignedCat = $matrixSelections[$oid] ?? null;
                                    if ($assignedCat !== null && isset($bucketCards[$assignedCat])) {
                                        $bucketCards[$assignedCat][] = $op;
                                    } else {
                                        $unassignedCards[] = $op;
                                    }
                                }
                            @endphp
                            <div class="space-y-4" x-data="{ dragCardId: null }">
                                <div class="p-3 rounded-xl bg-teal-50 dark:bg-teal-950/40 border border-teal-200 dark:border-teal-800 text-teal-900 dark:text-teal-200 text-xs font-semibold">
                                    Klasifikasi: Seret (drag &amp; drop) kartu ke kotak kategori yang sesuai, atau klik kartu lalu klik kotak kategori tujuan.
                                </div>

                                <!-- Pool Kartu Belum Dikelompokkan -->
                                <div class="p-4 rounded-2xl border-2 border-dashed border-neutral-300 dark:border-neutral-700 bg-neutral-50/70 dark:bg-neutral-800/40 space-y-2.5">
                                    <span class="text-xs font-bold uppercase tracking-wider text-neutral-500 block">
                                        Kartu Belum Ditempatkan ({{ count($unassignedCards) }})
                                    </span>
                                    <div class="flex flex-wrap gap-2">
                                        @forelse ($unassignedCards as $card)
                                            @php
                                                $cid = (int) $card['id'];
                                                $isCardActive = ($activeClassifyOpsiId === $cid);
                                            @endphp
                                            <button
                                                type="button"
                                                wire:key="unassigned-card-{{ $cid }}"
                                                draggable="true"
                                                @dragstart="dragCardId = {{ $cid }}"
                                                wire:click="selectClassifyItem({{ $cid }})"
                                                class="px-3.5 py-2 rounded-xl border-2 text-xs sm:text-sm font-semibold cursor-grab active:cursor-grabbing transition math-content {{ $isCardActive ? 'border-primary bg-primary text-white shadow-sm ring-2 ring-primary/40' : 'border-neutral-300 dark:border-neutral-600 bg-white dark:bg-neutral-900 text-neutral-900 dark:text-neutral-100 hover:border-primary' }}"
                                            >
                                                {{ $card['teks'] }}
                                            </button>
                                        @empty
                                            <span class="text-xs text-neutral-400 italic">Semua kartu sudah dimasukkan ke kotak kategori.</span>
                                        @endforelse
                                    </div>
                                </div>

                                <!-- Wadah Kategori (Drop Zones) -->
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                                    @foreach ($currentCategories as $catName)
                                        <div
                                            wire:key="classify-bucket-{{ md5($catName) }}"
                                            @dragover.prevent
                                            @drop.prevent="if (dragCardId) { $wire.setMatrixChoice(dragCardId, '{{ addslashes($catName) }}'); dragCardId = null; }"
                                            wire:click="assignClassifyItemToCategory('{{ addslashes($catName) }}')"
                                            class="p-4 rounded-2xl border-2 min-h-[130px] flex flex-col gap-2.5 transition {{ $activeClassifyOpsiId ? 'border-primary/70 bg-primary-50/30 dark:bg-primary-950/20 cursor-pointer hover:bg-primary-50/60' : 'border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900' }}"
                                        >
                                            <div class="flex items-center justify-between border-b border-neutral-200/80 dark:border-neutral-700 pb-2">
                                                <span class="text-xs sm:text-sm font-black uppercase tracking-wide text-neutral-800 dark:text-white">{{ $catName }}</span>
                                                <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-neutral-100 dark:bg-neutral-800 text-neutral-600 dark:text-neutral-300">
                                                    {{ count($bucketCards[$catName] ?? []) }}
                                                </span>
                                            </div>
                                            <div class="flex flex-wrap gap-2">
                                                @foreach ($bucketCards[$catName] ?? [] as $placed)
                                                    @php $pid = (int) $placed['id']; @endphp
                                                    <div
                                                        wire:key="placed-card-{{ $pid }}"
                                                        draggable="true"
                                                        @dragstart.stop="dragCardId = {{ $pid }}"
                                                        @click.stop
                                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-primary-50 dark:bg-primary-950/60 border border-primary-300 dark:border-primary-700 text-xs font-semibold text-primary-900 dark:text-primary-100 math-content"
                                                    >
                                                        <span>{{ $placed['teks'] }}</span>
                                                        <button
                                                            type="button"
                                                            wire:click.stop="clearClassifyItem({{ $pid }})"
                                                            class="ml-1 text-primary-600 hover:text-danger font-black cursor-pointer"
                                                            title="Keluarkan dari kategori ini"
                                                        >&times;</button>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                        @elseif ($currentTipe === 'penjodohan_banyak')
                            <!-- Menjodohkan Banyak Pasangan (Many-to-Many) -->
                            @php
                                $multiRightByToken = collect($multiMatchRightItems)->keyBy('token');
                            @endphp
                            <div class="space-y-4">
                                <div class="p-3 sm:p-3.5 rounded-xl bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-800/60 text-indigo-900 dark:text-indigo-200 text-xs font-semibold">
                                    Menjodohkan Banyak Pasangan: Klik premis di <strong>Kolom Kiri</strong>, lalu klik <strong>satu atau lebih</strong> pilihan di <strong>Kolom Kanan</strong> untuk menandai pasangannya.
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start">
                                    <!-- Kolom Kiri -->
                                    <div class="space-y-2.5">
                                        <div class="text-[11px] font-bold uppercase tracking-wider text-neutral-500 px-1">
                                            Kolom Kiri &bull; Pilih Premis Aktif
                                        </div>
                                        @foreach ($multiMatchLeftItems as $leftItem)
                                            @php
                                                $lid = (int) $leftItem['id'];
                                                $isActive = ($activeMultiMatchLeftId === $lid);
                                                $chosenTokens = (array) ($multiMatchSelections[$lid] ?? []);
                                            @endphp
                                            <div
                                                wire:key="mm-left-{{ $lid }}"
                                                wire:click="selectMultiMatchLeft({{ $lid }})"
                                                class="p-3.5 rounded-xl border-2 cursor-pointer transition space-y-2 {{ $isActive ? 'border-primary bg-primary-50/50 dark:bg-primary-950/30 ring-2 ring-primary/30' : ($chosenTokens !== [] ? 'border-indigo-300 bg-indigo-50/30 dark:border-indigo-700' : 'border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900') }}"
                                            >
                                                <div class="flex items-start gap-2.5">
                                                    <span class="w-7 h-7 rounded-lg flex items-center justify-center font-black text-xs shrink-0 {{ $isActive ? 'bg-primary text-white' : 'bg-neutral-100 dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300' }}">
                                                        {{ $leftItem['label'] }}
                                                    </span>
                                                    <div dir="auto" class="flex-1 text-sm sm:text-base math-content pt-0.5">{!! nl2br(e($leftItem['teks'])) !!}</div>
                                                </div>
                                                @if ($chosenTokens !== [])
                                                    <div class="flex flex-wrap gap-1.5 pt-1 border-t border-neutral-200/70 dark:border-neutral-700" @click.stop>
                                                        @foreach ($chosenTokens as $tok)
                                                            @php $rInfo = $multiRightByToken->get($tok); @endphp
                                                            @if ($rInfo)
                                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-indigo-100 dark:bg-indigo-900 text-indigo-800 dark:text-indigo-200 text-xs font-bold">
                                                                    <span>{{ $rInfo['code'] }}. {{ \Illuminate\Support\Str::limit($rInfo['teks'], 20) }}</span>
                                                                    <button
                                                                        type="button"
                                                                        wire:click="toggleMultiMatchPair({{ $lid }}, '{{ $tok }}')"
                                                                        class="ml-0.5 hover:text-danger font-black cursor-pointer"
                                                                    >&times;</button>
                                                                </span>
                                                            @endif
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>

                                    <!-- Kolom Kanan (Toggleable Checklist untuk Premis Aktif) -->
                                    <div class="space-y-2.5">
                                        <div class="text-[11px] font-bold uppercase tracking-wider text-neutral-500 px-1">
                                            Kolom Kanan &bull; Klik untuk Pasangkan ke #{{ collect($multiMatchLeftItems)->firstWhere('id', $activeMultiMatchLeftId)['label'] ?? '1' }}
                                        </div>
                                        @foreach ($multiMatchRightItems as $rItem)
                                            @php
                                                $tok = $rItem['token'];
                                                $activeTokens = (array) ($multiMatchSelections[$activeMultiMatchLeftId] ?? []);
                                                $isCheckedForActive = in_array($tok, $activeTokens, true);
                                            @endphp
                                            <div
                                                wire:key="mm-right-{{ $tok }}"
                                                wire:click="toggleMultiMatchRight('{{ $tok }}')"
                                                class="p-3.5 rounded-xl border-2 cursor-pointer transition flex items-start gap-3 {{ $isCheckedForActive ? 'border-primary bg-primary-50/70 dark:bg-primary-950/40 ring-1 ring-primary/40' : 'border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900 hover:border-primary/50' }}"
                                            >
                                                <div class="w-7 h-7 rounded-lg border-2 flex items-center justify-center font-black text-xs shrink-0 {{ $isCheckedForActive ? 'border-primary bg-primary text-white' : 'border-neutral-300 dark:border-neutral-600 bg-neutral-100 dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300' }}">
                                                    {{ $isCheckedForActive ? '✓' : $rItem['code'] }}
                                                </div>
                                                <div dir="auto" class="flex-1 text-sm sm:text-base math-content pt-0.5">{!! nl2br(e($rItem['teks'])) !!}</div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>

                    <!-- STATUS AUTOSAVE FOOTER -->
                    <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] sm:text-xs text-neutral-400 pt-2 border-t border-neutral-100 dark:border-neutral-800">
                        <span class="flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-success-500 shrink-0"></span>
                            <span>Autosave aktif • Tersimpan otomatis</span>
                        </span>
                        <span wire:loading wire:target="selectSingleOpsi,toggleComplexOpsi,selectMatchRight,setMatchPairFromDropdown,clearMatchPair,setMatrixChoice,assignClassifyItemToCategory,clearClassifyItem,moveOrderUp,moveOrderDown,reorderItems,confirmCurrentOrder,toggleMultiMatchRight,toggleMultiMatchPair,saveTextAnswer,toggleRagu" class="text-warning-500 font-bold flex items-center gap-1">
                            <svg class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span>Menyimpan ke server...</span>
                        </span>
                    </div>
                </div>

                <!-- ================= ACTION BAR NAVIGASI BAWAH ERGONOMIS & MOBILE FRIENDLY ================= -->
                <!-- Di Mobile: Fixed Sticky di bagian bawah layar. Di Desktop: Baris rapi di bawah kartu soal -->
                <div class="fixed bottom-0 left-0 right-0 z-40 bg-white/95 dark:bg-neutral-900/95 backdrop-blur-md border-t border-neutral-200 dark:border-neutral-800 px-3 pt-2 pb-2.5 sm:px-6 safe-bottom shadow-xl lg:static lg:bg-transparent lg:border-0 lg:p-0 lg:shadow-none lg:backdrop-blur-none">
                    <div class="max-w-[1440px] mx-auto grid grid-cols-4 lg:grid-cols-3 gap-2 sm:gap-3">
                        
                        <!-- 1. Tombol Sebelumnya -->
                        <button
                            type="button"
                            wire:click="prevQuestion"
                            @disabled($currentQuestionIndex === 0)
                            class="exam-btn-nav h-11 sm:h-12 px-2 sm:px-5 rounded-xl sm:rounded-2xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 hover:bg-neutral-100 dark:hover:bg-neutral-800 disabled:opacity-40 disabled:pointer-events-none text-neutral-700 dark:text-neutral-200 font-bold text-xs sm:text-sm tracking-wide transition cursor-pointer shadow-xs flex items-center justify-center gap-1 sm:gap-2 select-none active:scale-95"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/>
                            </svg>
                            <span class="hidden sm:inline">Sebelumnya</span>
                            <span class="sm:hidden text-[11px]">Prev</span>
                        </button>

                        <!-- 2. Tombol Buka Peta Soal (HANYA MUNCUL DI MOBILE / TABLET UNTUK AKSES INSTAN DENGAN JEMPOL) -->
                        <button
                            type="button"
                            @click="showMobileNav = true"
                            class="lg:hidden h-11 px-2 rounded-xl border border-primary-200 dark:border-primary-800/80 bg-primary-50/70 dark:bg-primary-950/60 text-primary-700 dark:text-primary-300 hover:bg-primary-100 font-bold text-[11px] sm:text-xs flex items-center justify-center gap-1 select-none active:scale-95 cursor-pointer"
                            title="Buka Peta Soal"
                        >
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                            </svg>
                            <span class="font-mono">{{ $currentQuestionIndex + 1 }}/{{ $totalSoal }}</span>
                        </button>

                        <!-- 3. Tombol Ragu-Ragu (Amber Solid Modern) -->
                        <button
                            type="button"
                            wire:click="toggleRagu"
                            class="h-11 sm:h-12 px-2 sm:px-5 rounded-xl sm:rounded-2xl font-bold text-xs sm:text-sm tracking-wide transition cursor-pointer shadow-xs flex items-center justify-center gap-1 sm:gap-2 select-none active:scale-95 {{ $isRagu ? 'exam-btn-ragu-active bg-warning-500 hover:bg-warning-600 text-white ring-2 ring-warning-400/50' : 'exam-btn-ragu-inactive border border-warning-400/80 dark:border-warning-600/70 bg-warning-50 dark:bg-warning-950/40 text-warning-800 dark:text-warning-300 hover:bg-warning-100 dark:hover:bg-warning-900/50' }}"
                        >
                            <div class="w-3.5 h-3.5 sm:w-4 sm:h-4 border-2 rounded-md flex items-center justify-center shrink-0 {{ $isRagu ? 'border-white bg-warning-600' : 'border-warning-500' }}">
                                @if ($isRagu)
                                    <svg class="w-3 h-3 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                                    </svg>
                                @endif
                            </div>
                            <span class="hidden sm:inline">{{ $isRagu ? 'Tandai Yakin' : 'Ragu-Ragu' }}</span>
                            <span class="sm:hidden text-[11px]">{{ $isRagu ? 'Yakin' : 'Ragu' }}</span>
                        </button>

                        <!-- 4. Tombol Selanjutnya ATAU Kumpulkan Lembar Jawaban -->
                        @if ($currentQuestionIndex < count($navigationList) - 1)
                            <button
                                type="button"
                                wire:click="nextQuestion"
                                class="exam-btn-nav h-11 sm:h-12 px-2 sm:px-5 rounded-xl sm:rounded-2xl bg-primary hover:bg-primary-700 text-white font-bold text-xs sm:text-sm tracking-wide transition cursor-pointer shadow-xs flex items-center justify-center gap-1 sm:gap-2 select-none active:scale-95"
                            >
                                <span class="hidden sm:inline">Selanjutnya</span>
                                <span class="sm:hidden text-[11px]">Next</span>
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                                </svg>
                            </button>
                        @else
                            @php
                                $isAllAnswered = ($answeredCount >= $totalSoal);
                                $canSubmit = $isAllAnswered && ($raguCount === 0);
                            @endphp
                            <button
                                type="button"
                                @disabled(!$isAllAnswered || $raguCount > 0)
                                @click="window.confirmSubmitExam({{ $raguCount }}, {{ $answeredCount }}, {{ $totalSoal }}, highContrast, $wire)"
                                class="exam-btn-submit h-11 sm:h-12 px-2 sm:px-5 rounded-xl sm:rounded-2xl font-bold text-xs sm:text-sm tracking-wide transition flex items-center justify-center gap-1 sm:gap-2 select-none active:scale-95 {{ $canSubmit ? 'bg-success-600 hover:bg-success-700 text-white cursor-pointer shadow-sm' : 'bg-neutral-300 dark:bg-neutral-800 text-neutral-400 dark:text-neutral-500 cursor-not-allowed opacity-60 border border-neutral-200 dark:border-neutral-700' }}"
                                title="{{ !$isAllAnswered ? 'Jawab semua soal terlebih dahulu (' . $answeredCount . '/' . $totalSoal . ' terjawab)' : ($raguCount > 0 ? 'Masih ada butir soal bertanda ragu-ragu' : 'Kumpulkan Lembar Jawaban') }}"
                            >
                                <span class="hidden sm:inline">Kumpulkan Lembar Jawaban</span>
                                <span class="sm:hidden text-[11px] leading-tight">Kumpulkan</span>
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                </svg>
                            </button>
                        @endif
                    </div>
                </div>
            </div>

            <!-- ================= KOLOM KANAN: PANEL PETA SOAL (DESKTOP ONLY 4 / 12) ================= -->
            <div class="hidden lg:block lg:col-span-4 xl:col-span-3 space-y-4">
                
                <!-- KARTU PANEL PETA SOAL ELEGAN & MODERN -->
                <div class="bg-white dark:bg-neutral-900 rounded-2xl shadow-xs border border-neutral-200 dark:border-neutral-800 p-4 sm:p-5 space-y-3.5">
                    
                    <!-- Header Panel: Judul, Status Keterisian, & Progres Bar -->
                    <div class="border-b border-neutral-100 dark:border-neutral-800 pb-3">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <div class="w-6 h-6 rounded-md bg-primary-50 dark:bg-primary-950/60 text-primary flex items-center justify-center">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                                    </svg>
                                </div>
                                <h2 class="text-xs font-black text-neutral-900 dark:text-white tracking-wider uppercase">
                                    PETA SOAL
                                </h2>
                            </div>
                            <span class="text-xs font-mono font-bold px-2 py-0.5 rounded-md bg-primary-50 dark:bg-primary-950/60 text-primary border border-primary-200 dark:border-primary-800">
                                {{ $answeredCount }}/{{ $totalSoal }}
                            </span>
                        </div>

                        <!-- Progress Bar Tipis Presisi -->
                        <div class="w-full bg-neutral-100 dark:bg-neutral-800 h-1.5 rounded-full overflow-hidden mt-2.5">
                            <div class="bg-primary h-full transition-all duration-300" :style="'width: {{ $totalSoal > 0 ? round(($answeredCount / $totalSoal) * 100) : 0 }}%'"></div>
                        </div>

                        <!-- Status Keterisian Ringkas -->
                        <div class="mt-2 text-right">
                            @if ($answeredCount >= $totalSoal)
                                <span class="text-[11px] font-bold text-success-600 dark:text-success-400 inline-flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    Semua soal telah terjawab
                                </span>
                            @else
                                <span class="text-[11px] text-neutral-500 font-medium">
                                    Sisa <strong>{{ $totalSoal - $answeredCount }}</strong> soal belum terjawab
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- Filter Tabs: Semua / Belum / Ragu (Grid 3 Kolom Rapi) -->
                    <div class="grid grid-cols-3 gap-1 p-1 bg-neutral-100 dark:bg-neutral-800/80 rounded-xl text-xs font-semibold select-none border border-neutral-200/50 dark:border-neutral-700/50">
                        <button
                            type="button"
                            @click="navFilter = 'all'"
                            class="py-1.5 px-1.5 rounded-lg text-center transition cursor-pointer flex items-center justify-center gap-1"
                            :class="navFilter === 'all' ? 'bg-white dark:bg-neutral-900 text-neutral-900 dark:text-white shadow-2xs font-bold' : 'text-neutral-500 hover:text-neutral-800 dark:hover:text-neutral-200'"
                        >
                            <span>Semua</span>
                            <span class="text-[10px] font-mono opacity-75">({{ $totalSoal }})</span>
                        </button>
                        <button
                            type="button"
                            @click="navFilter = 'unanswered'"
                            class="py-1.5 px-1.5 rounded-lg text-center transition cursor-pointer flex items-center justify-center gap-1"
                            :class="navFilter === 'unanswered' ? 'bg-white dark:bg-neutral-900 text-neutral-900 dark:text-white shadow-2xs font-bold' : 'text-neutral-500 hover:text-neutral-800 dark:hover:text-neutral-200'"
                        >
                            <span>Belum</span>
                            <span class="text-[10px] font-mono opacity-75">({{ $totalSoal - $answeredCount }})</span>
                        </button>
                        <button
                            type="button"
                            @click="navFilter = 'ragu'"
                            class="py-1.5 px-1.5 rounded-lg text-center transition cursor-pointer flex items-center justify-center gap-1"
                            :class="navFilter === 'ragu' ? 'bg-warning-500 text-white shadow-2xs font-bold' : 'text-neutral-500 hover:text-neutral-800 dark:hover:text-neutral-200'"
                        >
                            <span>Ragu</span>
                            @if ($raguCount > 0)
                                <span class="text-[10px] font-mono px-1 rounded-full bg-white text-warning-700 font-bold">({{ $raguCount }})</span>
                            @endif
                        </button>
                    </div>

                    <!-- CONTAINER GRID NOMOR SOAL DENGAN PADDING AMAN & CUSTOM SCROLLBAR -->
                    <div class="p-2 rounded-xl bg-neutral-50/60 dark:bg-neutral-950/40 border border-neutral-100 dark:border-neutral-800/80 max-h-[320px] overflow-y-auto cbt-custom-scrollbar">
                        <div class="grid grid-cols-5 gap-2">
                            @foreach ($navigationList as $item)
                                @php
                                    $isCurrent = ($item['index'] === $currentQuestionIndex);
                                    $isAnswered = $item['is_answered'];
                                    $isItemRagu = $item['is_ragu'];

                                    $colorClass = 'bg-white dark:bg-neutral-800 text-neutral-700 dark:text-neutral-200 border border-neutral-200 dark:border-neutral-700 hover:border-primary hover:text-primary shadow-2xs';
                                    $contrastNavClass = '';
                                    if ($isItemRagu) {
                                        $colorClass = 'bg-warning-500 hover:bg-warning-600 text-white border border-warning-600 shadow-2xs font-extrabold';
                                        $contrastNavClass = 'exam-nav-ragu';
                                    } elseif ($isAnswered) {
                                        $colorClass = 'bg-success-600 hover:bg-success-700 text-white border border-success-700 shadow-2xs font-extrabold';
                                        $contrastNavClass = 'exam-nav-answered';
                                    }

                                    if ($isCurrent) {
                                        $colorClass .= ' ring-2 ring-primary ring-offset-2 dark:ring-offset-neutral-900 font-black z-10';
                                        $contrastNavClass .= ' exam-nav-current';
                                    }
                                @endphp
                                <button
                                    type="button"
                                    wire:key="nav-item-{{ $item['index'] }}"
                                    wire:click="goToQuestion({{ $item['index'] }})"
                                    x-show="navFilter === 'all' || (navFilter === 'unanswered' && !{{ $isAnswered ? 'true' : 'false' }}) || (navFilter === 'ragu' && {{ $isItemRagu ? 'true' : 'false' }})"
                                    class="exam-nav-box aspect-square w-full rounded-xl text-xs sm:text-sm font-bold transition-all duration-150 flex items-center justify-center cursor-pointer select-none active:scale-95 {{ $colorClass }} {{ $contrastNavClass }}"
                                >
                                    {{ $item['no'] }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <!-- PERINGATAN SOAL RAGU-RAGU (JIKA ADA) -->
                    @if ($raguCount > 0)
                        <div class="p-2.5 rounded-xl bg-warning-50 dark:bg-warning-950/60 border border-warning-200 dark:border-warning-800 text-warning-900 dark:text-warning-200 text-xs flex items-start gap-2">
                            <svg class="w-4 h-4 text-warning-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                            <div>
                                <span class="font-bold block">Masih Ada {{ $raguCount }} Soal Ragu-Ragu</span>
                                <span class="text-[11px] text-warning-800 dark:text-warning-300">Ubah status ke <strong>Tandai Yakin</strong> pada semua nomor soal untuk mengumpulkan ujian.</span>
                            </div>
                        </div>
                    @endif

                    <!-- LEGENDA STATUS WARNA (COMPACT 3-KOLOM HORIZONTAL) -->
                    <div class="border-t border-neutral-100 dark:border-neutral-800 pt-3 grid grid-cols-3 gap-1.5 text-[11px] select-none">
                        <div class="flex items-center gap-1.5 p-1.5 rounded-lg bg-neutral-50 dark:bg-neutral-800/60 border border-neutral-100 dark:border-neutral-800">
                            <span class="exam-legend-answered w-2.5 h-2.5 rounded-full bg-success-600 shrink-0"></span>
                            <span class="text-neutral-600 dark:text-neutral-400 truncate">Sudah</span>
                            <span class="ml-auto font-mono font-bold text-neutral-800 dark:text-neutral-200">{{ $answeredCount }}</span>
                        </div>
                        <div class="flex items-center gap-1.5 p-1.5 rounded-lg bg-neutral-50 dark:bg-neutral-800/60 border border-neutral-100 dark:border-neutral-800">
                            <span class="exam-legend-ragu w-2.5 h-2.5 rounded-full bg-warning-500 shrink-0"></span>
                            <span class="text-neutral-600 dark:text-neutral-400 truncate">Ragu</span>
                            <span class="ml-auto font-mono font-bold text-warning-600">{{ $raguCount }}</span>
                        </div>
                        <div class="flex items-center gap-1.5 p-1.5 rounded-lg bg-neutral-50 dark:bg-neutral-800/60 border border-neutral-100 dark:border-neutral-800">
                            <span class="exam-legend-unanswered w-2.5 h-2.5 rounded-full bg-neutral-200 dark:bg-neutral-700 border border-neutral-300 dark:border-neutral-600 shrink-0"></span>
                            <span class="text-neutral-600 dark:text-neutral-400 truncate">Belum</span>
                            <span class="ml-auto font-mono font-bold text-neutral-500">{{ $totalSoal - $answeredCount }}</span>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </main>

    <!-- MOBILE BOTTOM SHEET / DRAWER PETA SOAL -->
    <div
        x-show="showMobileNav"
        x-cloak
        style="display: none;"
        class="lg:hidden fixed inset-0 z-50 flex flex-col justify-end"
    >
        <!-- Backdrop Gelap -->
        <div
            x-show="showMobileNav"
            x-transition:enter="transition-opacity ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="showMobileNav = false"
            class="fixed inset-0 bg-neutral-950/70 backdrop-blur-xs"
        ></div>

        <!-- Panel Konten Sheet -->
        <div
            x-show="showMobileNav"
            x-transition:enter="transition ease-out duration-200 transform"
            x-transition:enter-start="translate-y-full"
            x-transition:enter-end="translate-y-0"
            x-transition:leave="transition ease-in duration-150 transform"
            x-transition:leave-start="translate-y-0"
            x-transition:leave-end="translate-y-full"
            class="relative z-10 bg-white dark:bg-neutral-900 rounded-t-3xl border-t border-neutral-200 dark:border-neutral-800 p-4 sm:p-5 max-h-[85vh] flex flex-col space-y-3 shadow-2xl"
        >
            <!-- Drag Handle Bar Indicator -->
            <div class="w-12 h-1.5 bg-neutral-300 dark:bg-neutral-700 rounded-full mx-auto shrink-0 -mt-1 mb-0.5"></div>

            <!-- Handle Bar & Header Sheet -->
            <div class="flex items-center justify-between pb-2 border-b border-neutral-100 dark:border-neutral-800">
                <div class="flex items-center gap-2">
                    <div class="w-6 h-6 rounded-md bg-primary-50 dark:bg-primary-950/60 text-primary flex items-center justify-center">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-xs font-black text-neutral-900 dark:text-white uppercase tracking-wider">
                            Peta Soal ({{ $answeredCount }}/{{ $totalSoal }})
                        </h3>
                        <p class="text-[10px] text-neutral-500 font-medium">Klik nomor untuk melompat ke soal</p>
                    </div>
                </div>

                <button
                    type="button"
                    @click="showMobileNav = false"
                    class="p-1.5 rounded-xl text-neutral-400 hover:text-neutral-700 dark:hover:text-neutral-200 hover:bg-neutral-100 dark:hover:bg-neutral-800 cursor-pointer active:scale-95"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <!-- Filter Tabs Mobile -->
            <div class="grid grid-cols-3 gap-1 p-1 bg-neutral-100 dark:bg-neutral-800/80 rounded-xl text-xs font-semibold select-none border border-neutral-200/50 dark:border-neutral-700/50">
                <button
                    type="button"
                    @click="navFilter = 'all'"
                    class="py-1.5 px-1.5 rounded-lg text-center transition cursor-pointer flex items-center justify-center gap-1"
                    :class="navFilter === 'all' ? 'bg-white dark:bg-neutral-900 text-neutral-900 dark:text-white shadow-2xs font-bold' : 'text-neutral-500 hover:text-neutral-800 dark:hover:text-neutral-200'"
                >
                    <span>Semua</span>
                    <span class="text-[10px] font-mono opacity-75">({{ $totalSoal }})</span>
                </button>
                <button
                    type="button"
                    @click="navFilter = 'unanswered'"
                    class="py-1.5 px-1.5 rounded-lg text-center transition cursor-pointer flex items-center justify-center gap-1"
                    :class="navFilter === 'unanswered' ? 'bg-white dark:bg-neutral-900 text-neutral-900 dark:text-white shadow-2xs font-bold' : 'text-neutral-500 hover:text-neutral-800 dark:hover:text-neutral-200'"
                >
                    <span>Belum</span>
                    <span class="text-[10px] font-mono opacity-75">({{ $totalSoal - $answeredCount }})</span>
                </button>
                <button
                    type="button"
                    @click="navFilter = 'ragu'"
                    class="py-1.5 px-1.5 rounded-lg text-center transition cursor-pointer flex items-center justify-center gap-1"
                    :class="navFilter === 'ragu' ? 'bg-warning-500 text-white shadow-2xs font-bold' : 'text-neutral-500 hover:text-neutral-800 dark:hover:text-neutral-200'"
                >
                    <span>Ragu</span>
                    @if ($raguCount > 0)
                        <span class="text-[10px] font-mono px-1 rounded-full bg-white text-warning-700 font-bold">({{ $raguCount }})</span>
                    @endif
                </button>
            </div>

            <!-- Grid Nomor Soal Mobile -->
            <div class="p-2 rounded-xl bg-neutral-50/70 dark:bg-neutral-950/40 border border-neutral-100 dark:border-neutral-800/80 overflow-y-auto max-h-[45vh] cbt-custom-scrollbar">
                <div class="grid grid-cols-5 gap-2">
                    @foreach ($navigationList as $item)
                        @php
                            $isCurrent = ($item['index'] === $currentQuestionIndex);
                            $isAnswered = $item['is_answered'];
                            $isItemRagu = $item['is_ragu'];

                            $colorClass = 'bg-white dark:bg-neutral-800 text-neutral-700 dark:text-neutral-200 border border-neutral-200 dark:border-neutral-700 hover:border-primary shadow-2xs';
                            if ($isItemRagu) {
                                $colorClass = 'bg-warning-500 hover:bg-warning-600 text-white border border-warning-600 shadow-2xs font-extrabold';
                            } elseif ($isAnswered) {
                                $colorClass = 'bg-success-600 hover:bg-success-700 text-white border border-success-700 shadow-2xs font-extrabold';
                            }

                            if ($isCurrent) {
                                $colorClass .= ' ring-2 ring-primary ring-offset-2 dark:ring-offset-neutral-900 font-black z-10';
                            }
                        @endphp
                        <button
                            type="button"
                            wire:click="goToQuestion({{ $item['index'] }})"
                            @click="showMobileNav = false"
                            x-show="navFilter === 'all' || (navFilter === 'unanswered' && !{{ $isAnswered ? 'true' : 'false' }}) || (navFilter === 'ragu' && {{ $isItemRagu ? 'true' : 'false' }})"
                            class="aspect-square w-full rounded-xl text-xs sm:text-sm font-bold transition-all flex items-center justify-center cursor-pointer select-none active:scale-95 {{ $colorClass }}"
                        >
                            {{ $item['no'] }}
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- Legenda Warna Mobile -->
            <div class="grid grid-cols-3 gap-1.5 text-[11px] pt-1">
                <div class="flex items-center gap-1.5 p-1.5 rounded-lg bg-neutral-50 dark:bg-neutral-800/60 border border-neutral-100 dark:border-neutral-800">
                    <span class="w-2.5 h-2.5 rounded-full bg-success-600 shrink-0"></span>
                    <span class="text-neutral-600 dark:text-neutral-400 truncate">Sudah</span>
                    <span class="ml-auto font-mono font-bold text-neutral-800 dark:text-neutral-200">{{ $answeredCount }}</span>
                </div>
                <div class="flex items-center gap-1.5 p-1.5 rounded-lg bg-neutral-50 dark:bg-neutral-800/60 border border-neutral-100 dark:border-neutral-800">
                    <span class="w-2.5 h-2.5 rounded-full bg-warning-500 shrink-0"></span>
                    <span class="text-neutral-600 dark:text-neutral-400 truncate">Ragu</span>
                    <span class="ml-auto font-mono font-bold text-warning-600">{{ $raguCount }}</span>
                </div>
                <div class="flex items-center gap-1.5 p-1.5 rounded-lg bg-neutral-50 dark:bg-neutral-800/60 border border-neutral-100 dark:border-neutral-800">
                    <span class="w-2.5 h-2.5 rounded-full bg-neutral-200 dark:bg-neutral-700 border border-neutral-300 dark:border-neutral-600 shrink-0"></span>
                    <span class="text-neutral-600 dark:text-neutral-400 truncate">Belum</span>
                    <span class="ml-auto font-mono font-bold text-neutral-500">{{ $totalSoal - $answeredCount }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL PANDUAN PINTASAN KEYBOARD (KEYBOARD SHORTCUT CHEAT SHEET) -->
    <div
        x-show="showShortcutModal"
        x-cloak
        style="display: none;"
        class="hidden sm:flex fixed inset-0 z-50 items-center justify-center p-4"
    >
        <!-- Backdrop Gelap -->
        <div
            x-show="showShortcutModal"
            x-transition:enter="transition-opacity ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="showShortcutModal = false"
            class="fixed inset-0 bg-neutral-950/70 backdrop-blur-xs"
        ></div>

        <!-- Kotak Modal Card -->
        <div
            x-show="showShortcutModal"
            x-transition:enter="transition ease-out duration-200 transform"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-150 transform"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            class="relative z-10 w-full max-w-md bg-white dark:bg-neutral-900 rounded-3xl border border-neutral-200 dark:border-neutral-800 p-6 shadow-2xl space-y-4"
        >
            <div class="flex items-center justify-between pb-3 border-b border-neutral-100 dark:border-neutral-800">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-primary-50 dark:bg-primary-950/60 text-primary flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-black text-neutral-900 dark:text-white uppercase tracking-wider">
                            Pintasan Keyboard
                        </h3>
                        <p class="text-[11px] text-neutral-500">Navigasi ujian lebih cepat tanpa mouse</p>
                    </div>
                </div>

                <button
                    type="button"
                    @click="showShortcutModal = false"
                    class="p-1 rounded-lg text-neutral-400 hover:text-neutral-700 dark:hover:text-neutral-200 hover:bg-neutral-100 dark:hover:bg-neutral-800 cursor-pointer"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <!-- Daftar Shortcut -->
            <div class="space-y-2 text-xs">
                <div class="flex items-center justify-between p-2 rounded-xl bg-neutral-50 dark:bg-neutral-800/60 border border-neutral-100 dark:border-neutral-800">
                    <span class="text-neutral-700 dark:text-neutral-300 font-medium">Soal Berikutnya</span>
                    <div class="flex items-center gap-1">
                        <kbd class="px-2 py-1 rounded-md bg-white dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-700 font-mono font-bold text-neutral-900 dark:text-white shadow-2xs">→</kbd>
                        <span class="text-neutral-400">/</span>
                        <kbd class="px-2 py-1 rounded-md bg-white dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-700 font-mono font-bold text-neutral-900 dark:text-white shadow-2xs">N</kbd>
                    </div>
                </div>

                <div class="flex items-center justify-between p-2 rounded-xl bg-neutral-50 dark:bg-neutral-800/60 border border-neutral-100 dark:border-neutral-800">
                    <span class="text-neutral-700 dark:text-neutral-300 font-medium">Soal Sebelumnya</span>
                    <div class="flex items-center gap-1">
                        <kbd class="px-2 py-1 rounded-md bg-white dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-700 font-mono font-bold text-neutral-900 dark:text-white shadow-2xs">←</kbd>
                        <span class="text-neutral-400">/</span>
                        <kbd class="px-2 py-1 rounded-md bg-white dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-700 font-mono font-bold text-neutral-900 dark:text-white shadow-2xs">P</kbd>
                    </div>
                </div>

                <div class="flex items-center justify-between p-2 rounded-xl bg-neutral-50 dark:bg-neutral-800/60 border border-neutral-100 dark:border-neutral-800">
                    <span class="text-neutral-700 dark:text-neutral-300 font-medium">Pilih Opsi Jawaban</span>
                    <div class="flex items-center gap-1">
                        <kbd class="px-1.5 py-0.5 rounded-md bg-white dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-700 font-mono font-bold text-neutral-900 dark:text-white shadow-2xs">A</kbd>
                        <kbd class="px-1.5 py-0.5 rounded-md bg-white dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-700 font-mono font-bold text-neutral-900 dark:text-white shadow-2xs">B</kbd>
                        <kbd class="px-1.5 py-0.5 rounded-md bg-white dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-700 font-mono font-bold text-neutral-900 dark:text-white shadow-2xs">C</kbd>
                        <kbd class="px-1.5 py-0.5 rounded-md bg-white dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-700 font-mono font-bold text-neutral-900 dark:text-white shadow-2xs">D</kbd>
                        <kbd class="px-1.5 py-0.5 rounded-md bg-white dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-700 font-mono font-bold text-neutral-900 dark:text-white shadow-2xs">E</kbd>
                    </div>
                </div>

                <div class="flex items-center justify-between p-2 rounded-xl bg-neutral-50 dark:bg-neutral-800/60 border border-neutral-100 dark:border-neutral-800">
                    <span class="text-neutral-700 dark:text-neutral-300 font-medium">Tandai Ragu / Yakin</span>
                    <div class="flex items-center gap-1">
                        <kbd class="px-2 py-1 rounded-md bg-white dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-700 font-mono font-bold text-neutral-900 dark:text-white shadow-2xs">R</kbd>
                        <span class="text-neutral-400">/</span>
                        <kbd class="px-2 py-1 rounded-md bg-white dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-700 font-mono text-[10px] text-neutral-900 dark:text-white shadow-2xs">Space</kbd>
                    </div>
                </div>

                <div class="flex items-center justify-between p-2 rounded-xl bg-neutral-50 dark:bg-neutral-800/60 border border-neutral-100 dark:border-neutral-800">
                    <span class="text-neutral-700 dark:text-neutral-300 font-medium">Buka Peta Soal (Mobile)</span>
                    <kbd class="px-2 py-1 rounded-md bg-white dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-700 font-mono font-bold text-neutral-900 dark:text-white shadow-2xs">M</kbd>
                </div>

                <div class="flex items-center justify-between p-2 rounded-xl bg-neutral-50 dark:bg-neutral-800/60 border border-neutral-100 dark:border-neutral-800">
                    <span class="text-neutral-700 dark:text-neutral-300 font-medium">Tutup Jendela Ini</span>
                    <kbd class="px-2 py-1 rounded-md bg-white dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-700 font-mono font-bold text-neutral-900 dark:text-white shadow-2xs">Esc</kbd>
                </div>
            </div>

            <div class="pt-2">
                <button
                    type="button"
                    @click="showShortcutModal = false"
                    class="w-full py-2.5 rounded-xl bg-primary text-white font-bold text-xs hover:bg-primary-700 transition cursor-pointer shadow-xs"
                >
                    Mengerti & Lanjutkan Ujian
                </button>
            </div>
        </div>
    </div>

    <!-- LIGHTBOX GAMBAR BIASA (BERSIH, MINIMALIS, LAYAR PENUH, TANPA KARTU/HEADER/TOMBOL ZOOM) -->
    <div
        x-show="showImageModal"
        x-cloak
        style="display: none;"
        class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-6"
        @keydown.window.escape="closeImageZoom()"
    >
        <!-- Backdrop Gelap Pekat -->
        <div
            x-show="showImageModal"
            x-transition:enter="transition-opacity ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="closeImageZoom()"
            class="fixed inset-0 bg-black/90 backdrop-blur-xs cursor-zoom-out"
        ></div>

        <!-- Tombol Tutup Bersih di Pojok Kanan Atas Layar -->
        <button
            type="button"
            @click="closeImageZoom()"
            class="fixed top-4 right-4 z-20 w-10 h-10 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center backdrop-blur-md transition cursor-pointer select-none"
            title="Tutup (Esc)"
        >
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>

        <!-- Gambar Langsung Muncul Bersih di Tengah Layar -->
        <div
            x-show="showImageModal"
            x-transition:enter="transition ease-out duration-200 transform"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-150 transform"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            class="relative z-10 max-w-full max-h-[92vh] flex items-center justify-center select-none"
            @click="closeImageZoom()"
        >
            <img
                :src="modalImageUrl"
                :alt="modalImageTitle"
                class="max-w-full max-h-[90vh] object-contain rounded-xl shadow-2xl cursor-zoom-out bg-white p-2"
                @click.stop="closeImageZoom()"
            >
        </div>
    </div>

    <!-- SCRIPT SWEETALERT2 UNTUK KONFIRMASI PENGUMPULAN UJIAN -->
    <script>
        window.confirmSubmitExam = function(raguCount, answeredCount, totalSoal, isHighContrast, wire) {
            if (answeredCount < totalSoal) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Belum Dapat Mengumpulkan',
                    html: '<div class="text-sm text-neutral-600 dark:text-neutral-300 space-y-2 text-left p-3.5 bg-neutral-50 dark:bg-neutral-800 rounded-xl border border-neutral-200 dark:border-neutral-700">' +
                          '<p class="text-warning-600 dark:text-warning-400 font-bold">Anda baru menjawab ' + answeredCount + ' dari ' + totalSoal + ' butir soal.</p>' +
                          '<p>Sistem mewajibkan seluruh butir soal dijawab terlebih dahulu sebelum lembar ujian dapat dikumpulkan.</p>' +
                          '<p class="text-xs text-neutral-500 dark:text-neutral-400">Silakan periksa nomor soal yang masih berwarna abu-abu pada Peta Soal.</p>' +
                          '</div>',
                    confirmButtonText: 'Lanjutkan Mengerjakan',
                    confirmButtonColor: '#0f766e',
                    customClass: {
                        popup: isHighContrast ? 'exam-swal-contrast' : ''
                    }
                });
                return;
            }

            if (raguCount > 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Tidak Dapat Mengumpulkan Ujian',
                    html: '<div class="text-sm text-neutral-600 dark:text-neutral-300 space-y-2 text-left p-3.5 bg-neutral-50 dark:bg-neutral-800 rounded-xl border border-neutral-200 dark:border-neutral-700">' +
                          '<p class="text-danger-600 dark:text-danger-400 font-bold">Terdapat ' + raguCount + ' butir soal bertanda Ragu-Ragu.</p>' +
                          '<p>Sistem mewajibkan seluruh butir soal berstatus yakin sebelum lembar ujian dapat dikumpulkan.</p>' +
                          '<p class="text-xs text-neutral-500 dark:text-neutral-400">Silakan periksa kotak nomor berwarna kuning dan klik tombol <strong>Tandai Yakin</strong>.</p>' +
                          '</div>',
                    confirmButtonText: 'Kembali Periksa Soal',
                    confirmButtonColor: '#eab308',
                    customClass: {
                        popup: isHighContrast ? 'exam-swal-contrast' : ''
                    }
                });
                return;
            }

            Swal.fire({
                title: 'Kumpulkan Ujian?',
                html: '<div class="text-sm text-neutral-600 dark:text-neutral-300 space-y-2 text-left p-3 bg-neutral-50 dark:bg-neutral-800 rounded-xl border border-neutral-200 dark:border-neutral-700">' +
                      '<p>Seluruh <strong>' + totalSoal + '</strong> butir soal telah berhasil Anda jawab.</p>' +
                      '<p class="text-xs text-neutral-500 dark:text-neutral-400">Setelah menekan tombol kirim, jawaban akan disimpan permanen dan sesi ujian Anda selesai.</p>' +
                      '</div>',
                showCancelButton: true,
                confirmButtonText: 'Ya, Kumpulkan Ujian',
                cancelButtonText: 'Periksa Kembali',
                confirmButtonColor: '#16a34a',
                cancelButtonColor: '#6b7280',
                customClass: {
                    popup: isHighContrast ? 'exam-swal-contrast' : ''
                }
            }).then(res => {
                if (res.isConfirmed) {
                    if (typeof window.exitExamFullscreen === 'function') {
                        window.exitExamFullscreen();
                    } else if (document.fullscreenElement && document.exitFullscreen) {
                        document.exitFullscreen().catch(() => {});
                    }
                    wire.submitExam();
                }
            });
        };
    </script>
</div>
