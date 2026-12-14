# PROJECT CONSTITUTION (`constitution.md`) — TEKNOPLAN

Dokumen ini menetapkan prinsip arsitektur, batasan teknis, dan standar keamanan yang wajib dipatuhi pada seluruh pengembangan aplikasi **Teknoplan** (`teknotama.com/plan`).

---

## 1. Arsitektur & Penyebaran VPS (Zero Build-Step)
- **Teknologi Inti:** Backend menggunakan **PHP 8.1+ Modular** (ekstensi standar: `pdo`, `pdo_pgsql` / `pdo_mysql` / `pdo_sqlite`, `curl`, `json`, `mbstring`, `fileinfo`) dan frontend menggunakan **HTML5, CSS3, dan Vanilla JavaScript ES6+**.
- **Tanpa Kompilasi:** Dilarang menggunakan Node.js, Next.js, React, Webpack, Vite, Tailwind CLI, atau dependensi Composer wajib. Seluruh berkas di dalam proyek harus dapat diunggah langsung melalui **FileZilla** ke `htdocs/plan/` pada VPS Apache.
- **Konfigurasi Base Path Terpusat:** Jalur dasar aplikasi (`APP_BASE_PATH`) dan versi cache-busting (`APP_VERSION`) dikelola di `config/env.php` agar mudah disesuaikan dengan struktur `htdocs` VPS.

## 2. Isolasi Basis Data Bersama (`games`)
- **Prefix Wajib:** Seluruh tabel milik Teknoplan pada basis data bersama portal **Teknogames** (`games`) wajib menggunakan awalan `teknoplan_*` (total 19 tabel).
- **Non-Destructive Policy:** Dilarang keras mengubah, mengunci, atau menghapus tabel milik portal `games`.
- **Prepared Statements:** Seluruh kueri SQL wajib menggunakan *Prepared Statements* dengan parameter terikat untuk mencegah SQL Injection.

## 3. Keamanan Aplikasi & Kontrol Akses (RBAC)
- **Session Hardening:** Sesi PHP wajib mengaktifkan `session.use_strict_mode = 1`, `cookie_httponly = 1`, `cookie_samesite = 'Lax'`, dan memanggil `session_regenerate_id(true)` saat autentikasi.
- **Proteksi CSRF:** Setiap permintaan mutasi (`POST`, `PUT`, `PATCH`, `DELETE`) pada endpoint `api/*.php` wajib memvalidasi header `X-CSRF-Token` terhadap `$_SESSION['csrf_token']`.
- **RBAC Server-Side:** Setiap endpoint wajib memeriksa peran pengguna (`admin`, `member`, `observer`) pada tingkat Workspace maupun Board sebelum memproses permintaan. Peran `observer` hanya diizinkan membaca dan mengirim komentar.
- **Keamanan Unggahan Berkas:** Seluruh berkas unggahan divalidasi ukuran (`<= 2 MB` avatar, `<= 10 MB` lampiran kartu) dan tipe MIME asli menggunakan `finfo_file()`, disimpan dengan nama acak di dalam `uploads/` yang dilindungi oleh `uploads/.htaccess` (`php_flag engine off`, `Options -Indexes`).
- **Sanitasi Output:** Seluruh teks pengguna yang dirender ke HTML wajib disanitasi (`htmlspecialchars` di PHP dan escaping teks aman di JavaScript) untuk mencegah XSS.

## 4. Standar Visual, Aksesibilitas & Zero-Emoji Policy
- **Kepatuhan `Design.md`:** Wajib menerapkan palet warna Mode Terang (default) dan Mode Gelap dengan penyimpanan `localStorage` key `teknoplan-theme` serta sinkronisasi antar-tab.
- **Tipografi:** `Bahnschrift` / `'Arial Narrow'` untuk judul, `Georgia` untuk deskripsi panjang, dan `monospace` dengan `tabular-nums` untuk kode kartu, rasio checklist, serta pintasan keyboard.
- **Zero-Emoji Policy:** Dilarang keras menggunakan karakter emoji pada seluruh elemen UI, teks notifikasi, label bawaan, kode sumber, dokumentasi, maupun balasan chat. Seluruh ikon wajib menggunakan SVG inline (`views/partials/svg_icons.php`).
- **Responsivitas:** Antarmuka wajib berfungsi baik pada layar seluler (`360x800`) dan desktop (`1920x1080`) tanpa pergeseran horizontal yang tidak terkendali.

## 5. Kinerja & Pengalaman Pengguna
- **Tanpa N+1 Query:** Pemuatan papan (`api/boards.php?action=get_full`) wajib menggunakan kueri agregasi terkelompok agar seluruh struktur papan dimuat efisien dalam satu respons JSON.
- **Fractional Indexing:** Urutan horizontal List dan urutan vertikal Card menggunakan posisi pecahan (`(prev + next) / 2.0`) dengan auto-rebalance otomatis saat selisih `< 0.0001`.
- **Optimistic UI:** Aksi *drag-and-drop* dan pencentangan checklist memperbarui DOM secara instan dan melakukan *rollback* otomatis bila server mengembalikan galat.
