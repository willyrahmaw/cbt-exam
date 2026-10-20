# DOKUMENTASI KEAMANAN SISTEM CBT TERPADU (SECURITY.MD)

> **Dokumen Arsitektur & Kebijakan Keamanan Aplikasi**  
> **Framework:** Laravel 13 (PHP 8.2+)  
> **Reactivity & Frontend:** Livewire v4, Alpine.js, Tailwind CSS v4, KaTeX + mhchem  
> **Standar Kepatuhan:** OWASP Top 10, Secure Coding Guidelines, Least Privilege Principle

---

## 1. DAFTAR MIDDLEWARE KEAMANAN

Aplikasi menerapkan sistem pertahanan berlapis (*defense-in-depth*) dengan middleware modular yang terpisah berdasarkan tanggung jawabnya:

| Nama Middleware | Berkas Class | Tanggung Jawab Utama | Titik Registrasi |
|---|---|---|---|
| **SecurityHeaders** | `App\Http\Middleware\SecurityHeaders` | Mengatur HTTP Security Headers Grade-A (CSP, HSTS aman, X-Content-Type-Options, X-Frame-Options, Permissions-Policy, Referrer-Policy) dan menghapus header pengenal server. | `bootstrap/app.php` (`$middleware->web(append: [...])`) |
| **AuditSuspiciousRequests** | `App\Http\Middleware\AuditSuspiciousRequests` | Mendeteksi dan mencatat upaya scanning otomatis (`.env`, `wp-admin`, `phpmyadmin`, `.git`), injeksi null-byte (`%00`), dan path traversal (`../`) pada URI/Query. | `bootstrap/app.php` (`$middleware->web(prepend: [...])`) |
| **EnsureRole** | `App\Http\Middleware\EnsureRole` | Otorisasi berbasis peran tingkat rute (`role:admin`, `role:guru`, `role:siswa`), mencegah akses silang antar peran. | `bootstrap/app.php` (Alias `'role'`) |
| **EnsureRbac** | `App\Http\Middleware\EnsureRbac` | Otorisasi berbasis izin spesifik granuler (`permission:exams.manage`, `permission:users.manage`). | `bootstrap/app.php` (Alias `'rbac'`, `'permission'`) |

---

## 2. DETAIL IMPLEMENTASI & KONFIGURASI KEAMANAN

### A. HTTP Security Headers (`SecurityHeaders`)
- **`X-Content-Type-Options: nosniff`**: Mencegah browser melakukan eksekusi file berbasis inferensi MIME sniffing.
- **`X-Frame-Options: SAMEORIGIN`**: Mencegah serangan *Clickjacking* dan embedding frame dari origin luar, namun tetap mengizinkan dialog cetak internal origin yang sama.
- **`Referrer-Policy: strict-origin-when-cross-origin`**: Menghindari kebocoran data sensitif pada URL saat pengguna mengklik tautan keluar.
- **`X-Permitted-Cross-Domain-Policies: none`**: Memblokir pembacaan dokumen oleh Adobe Flash dan pembaca PDF lintas-domain.
- **`Permissions-Policy`**: Menonaktifkan akses peramban terhadap sensor dan API perangkat yang tidak diperlukan dalam aplikasi CBT:
  `camera=(), microphone=(), geolocation=(), payment=(), usb=(), accelerometer=(), gyroscope=(), magnetometer=(), midi=(), sync-xhr=()`
- **`Content-Security-Policy (CSP)`**: Disesuaikan secara ketat untuk kebutuhan Laravel 13, Livewire v4, Alpine.js, KaTeX, dan font lokal/Google Fonts:
  - `default-src 'self'`
  - `script-src 'self' 'unsafe-inline' 'unsafe-eval'` *(diperlukan oleh reaktivitas Alpine.js & Livewire)*
  - `style-src 'self' 'unsafe-inline' https://fonts.googleapis.com`
  - `font-src 'self' data: https://fonts.gstatic.com`
  - `img-src 'self' data: blob:` *(mengizinkan aset gambar ujian, data URI KaTeX, dan preview blob)*
  - `connect-src 'self' ws: wss:` *(ditambah http/https lokal saat development)*
  - `frame-ancestors 'self'`
  - `object-src 'none'`
  - `base-uri 'self'`
  - `form-action 'self'`
- **`Strict-Transport-Security (HSTS)`**: Hanya dikirimkan apabila koneksi benar-benar menggunakan HTTPS (`$request->isSecure()`) dan konfigurasi `SECURITY_HSTS_ENABLED=true` aktif.
- **Pembersihan Server Header**: Otomatis menghapus header `X-Powered-By` dan `Server` untuk meminimalkan *information disclosure*.

---

### B. Audit & Proteksi Permintaan Mencurigakan (`AuditSuspiciousRequests`)
- **Deteksi Scanner / Probe Otomatis**: Memeriksa upaya probe ke jalur sensitif seperti `/.env`, `/wp-login.php`, `/wp-admin`, `/phpmyadmin`, `/.git/HEAD`, `/shell.php`, dll. Permintaan langsung dihentikan dengan status HTTP 404 tanpa mengekspos jejak internal, dan dicatat ke log keamanan.
- **Deteksi Path Traversal & Null Byte**: Menolak karakter `..`, `%2e%2e`, `\0`, atau `%00` pada URI/Query String dengan respons HTTP 400 Bad Request.
- **Bebas False-Positive**: Middleware **tidak memindai body form secara sembarangan** untuk kata kunci SQL atau tag script, sehingga formula matematika KaTeX (`$x < 5$`, `\frac{a}{b}`) dan persamaan reaksi kimia (`\ce{2H2 + O2 -> 2H2O}`) tetap berfungsi 100% normal.

---

### C. Rate Limiting Terpusat (`AppServiceProvider`)
Didaftarkan secara terpusat menggunakan Laravel RateLimiter API:
1. **`auth`**: Diterapkan pada proses autentikasi login (maksimal 5 percobaan gagal per IP + identitas login per menit).
2. **`exports`**: Diterapkan pada rute unduhan berkas PDF dan Excel (`/admin/rekap/export/*`, `/guru/nilai/*/export*`, `/siswa/riwayat-nilai/export/*`) dengan batas maksimal 15 permintaan/menit per user/IP guna mencegah serangan *Denial of Service (DoS)* terhadap generator DomPDF / PhpSpreadsheet.
3. **`token-input`**: Membatasi verifikasi token ujian siswa maksimal 6 kali per menit.
4. **`api`**: Batas 60 request/menit untuk API publik/internal.

---

### D. Autentikasi & Keamanan Sesi
- **Anti-User-Enumeration**: Pesan kegagalan login diseragamkan menjadi `Email/Nomor Induk atau kata sandi tidak sesuai.` baik saat email/NISN tidak ditemukan di database maupun saat kata sandi keliru. Penyerang tidak dapat membedakan keberadaan suatu akun di sistem.
- **Session ID Regeneration**: `session()->regenerate()` dipanggil seketika saat autentikasi berhasil, dan `session()->invalidate()` serta `session()->regenerateToken()` dipanggil saat pengguna keluar (logout).
- **Session Cookie Flags**:
  - `http_only`: `true` (mencegah pencurian cookie sesi via JavaScript XSS).
  - `same_site`: `'lax'` (mitigasi serangan CSRF cross-origin).
  - `secure`: Aktif otomatis saat koneksi menggunakan HTTPS.
- **Hashing Sandi**: Menggunakan algoritma Bcrypt bawaan Laravel dengan cost 12.

---

### E. Otorisasi & Pencegahan IDOR (Insecure Direct Object Reference)
- Menggunakan **Laravel Policies** terpusat:
  - `UjianPolicy`: Guru hanya dapat mengedit, menghapus, meregenerasi token, dan memonitor ujian miliknya. Siswa hanya dapat melihat ujian aktif yang ditugaskan untuk kelasnya.
  - `SoalPolicy`: Guru hanya dapat melihat, mengedit, dan menghapus butir bank soal miliknya.
  - `ExamAttemptPolicy`: Siswa hanya dapat mengakses dan mengerjakan sesi attempt miliknya sendiri (`user_id === $user->id`). Guru hanya dapat mengoreksi attempt dari ujian yang diampunya.
- **Scoped Queries**: Controller ekspor nilai siswa selalu mengunci query `where('user_id', $user->id)` langsung dari sesi terotentikasi, bukan dari parameter URL pengguna.

---

### F. Keamanan Unggah Berkas (File Upload Security)
- Validasi MIME type, ekstensi berkas, dan ukuran maksimal:
  - Gambar Soal: `['nullable', 'image', 'mimes:jpeg,png,jpg,webp,gif', 'max:3072']` (Maksimal 3MB).
  - Impor Excel/CSV: `['required', 'file', 'mimes:xlsx,csv,xls', 'max:5120']` (Maksimal 5MB).
- Nama berkas disimpan dengan hash acak yang dihasilkan server (`store('soal_images', 'public')`), mencegah eksploitasi nama file asli dari pengguna.
- Blade template dilindungi dengan pemeriksaan `method_exists($file, 'isPreviewable') && $file->isPreviewable()` sehingga unggahan ilegal tidak memicu fatal exception.

---

### G. Proteksi SSRF (Server-Side Request Forgery)
Diimplementasikan melalui service class [`App\Services\Security\SafeUrlService`](file:///c:/LiveEnv/www/cbtv2/app/Services/Security/SafeUrlService.php):
- Validasi format dan protokol URL (hanya HTTP / HTTPS).
- Resolusi DNS otomatis untuk memvalidasi alamat IP tujuan.
- Blokir ketat terhadap seluruh rentang IP internal, private network RFC 1918 (`10.0.0.0/8`, `172.16.0.0/12`, `192.168.0.0/16`), loopback (`127.0.0.0/8`, `::1`), link-local (`169.254.0.0/16`), serta endpoint metadata cloud provider (`169.254.169.254`).
- Client HTTP aman dengan batas maksimal timeout 5 detik dan maksimal 2 redirect.

---

### H. Konfigurasi CORS (`config/cors.php`)
- Larangan origin wildcard (`*`) saat bertransaksi dengan kredensial.
- Origin dibatasi berdasarkan environment variable `CORS_ALLOWED_ORIGINS` (default: kosong / tidak ada cross-origin di luar domain sendiri).
- Metode HTTP dibatasi hanya untuk `GET, POST, PUT, PATCH, DELETE, OPTIONS`.

---

### I. Logging Keamanan Terstruktur (`config/logging.php`)
- Channel harian khusus `security` (`storage/logs/security.log`) dengan retensi rotasi 30 hari.
- Log mencakup: timestamp ISO-8601, jenis event keamanan, IP penyerang, HTTP method, URI, User Agent, dan User ID (jika terautentikasi).
- Informasi rahasia (password, token, cookie) otomatis diredaksi sebelum dicatat ke storage.

---

## 3. VARIABEL ENVIRONMENT KEAMANAN (.env)

Tambahkan atau sesuaikan variabel berikut pada berkas `.env` server produksi:

```dotenv
# Nonaktifkan debug saat produksi (WAJIB)
APP_DEBUG=false
APP_ENV=production

# Konfigurasi Session & Cookies
SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

# Konfigurasi Security Headers & HSTS
SECURITY_HSTS_ENABLED=true
SECURITY_HSTS_MAX_AGE=31536000

# Konfigurasi CORS (pisahkan dengan koma jika ada domain frontend terpisah)
CORS_ALLOWED_ORIGINS=https://cbt.sekolah.sch.id
```

---

## 4. CARA MENJALANKAN PENGUJIAN KEAMANAN

Jalankan suite pengujian keamanan terdedikasi menggunakan PHPUnit / Artisan:

```bash
# Menjalankan seluruh pengujian keamanan khusus
php artisan test --filter=SecurityMiddlewareTest

# Menjalankan pengujian otentikasi & RBAC
php artisan test --filter=SecurityHeadersAndRbacTest

# Menjalankan seluruh rangkaian tes otomatis aplikasi (118 Tests, 593 Assertions)
php artisan test
```

---

## 5. CHECKLIST DEPLOYMENT KE PRODUKSI (VPS / SHARED HOSTING)

- [ ] Pastikan `APP_DEBUG=false` pada berkas `.env`.
- [ ] Buat dan terapkan sertifikat SSL/TLS (HTTPS) menggunakan Let's Encrypt / Certbot.
- [ ] Pastikan Web Server (Nginx / Apache) mengarahkan *Document Root* ke folder `/public`, bukan ke root aplikasi.
- [ ] Atur izin berkas (permissions):
  - Direktori aplikasi: `chmod 755`
  - Berkas kode: `chmod 644`
  - `storage` dan `bootstrap/cache`: `chmod -R 775` (dapat ditulisi oleh user web server `www-data` / `nginx`).
- [ ] Jalankan optimasi cache Laravel:
  ```bash
  php artisan config:cache
  php artisan route:cache
  php artisan view:cache
  php artisan event:cache
  ```
- [ ] Pastikan tautan penyimpanan publik telah dibuat:
  ```bash
  php artisan storage:link
  ```
- [ ] Konfigurasikan firewall (UFW / AWS Security Group) untuk hanya membuka port 80 (HTTP redirect) dan 443 (HTTPS), serta port SSH dengan autentikasi public key.

---

## 6. BATASAN & REKOMENDASI INFRASTRUKTUR LANJUTAN

1. **Web Application Firewall (WAF)**: Middleware tingkat aplikasi merupakan lapisan pertahanan kedua. Untuk proteksi terhadap serangan DDoS skala besar pada jaringan, disarankan menempatkan Cloudflare atau WAF reverse proxy (seperti ModSecurity / AWS WAF) di depan server origin.
2. **Alpine.js & Livewire CSP**: Framework reaktif modern Livewire v4 dan Alpine.js membutuhkan direktif `unsafe-eval` dan `unsafe-inline` untuk evaluasi ekspresi reaktif di browser. Isolasi dilakukan dengan melarang sumber daya skrip dari domain pihak ketiga (`script-src 'self'`).
3. **Database Failover**: Pada instalasi skala ribuan siswa serentak di laboratorium sekolah, gunakan Redis untuk session driver dan cache rate-limiting agar tidak membebani I/O disk.
