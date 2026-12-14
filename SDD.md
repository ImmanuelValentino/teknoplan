# **SOFTWARE DESIGN DOCUMENT (SDD)**

**TEKNOPLAN — Aplikasi Manajemen Proyek & Kolaborasi Kanban Mandiri**

# **Section 1 - Project Description**

## **1.1 Project**

TEKNOPLAN — Aplikasi Manajemen Proyek & Kolaborasi Kanban Mandiri (Standalone Trello Alternative untuk Ekosistem Teknotama)

## **1.2 Description**

TEKNOPLAN adalah ekosistem aplikasi web manajemen proyek berbasis papan Kanban yang dibangun menggunakan **PHP 8.1+ Modular** dan **Vanilla JavaScript (ES6+)** tanpa memerlukan proses kompilasi (*zero build-step*). Aplikasi ini dirancang untuk diunggah langsung melalui **FileZilla** ke direktori `htdocs/plan/` pada server VPS, mewajibkan sistem autentikasi akun pengguna (*Register & Login*), menyatukan basis data dengan portal **Teknogames** (`games`) melalui isolasi prefix tabel `teknoplan_*`, serta menghadirkan paritas fitur penuh ala Trello—meliputi Multi-Workspace, Board, List, Card Drag-and-Drop berbasis *Fractional Indexing*, Multi-Checklist, Labels, Start/Due Dates, Attachments lokal VPS, Card Cover, Custom Fields, Comments `@mention` & Activity Log, Multi-View (*Board, Table, Calendar, Dashboard*), Board/Card Templates, Pencarian Global & Filter Instan, Pintasan Keyboard, Notifikasi In-App, serta Automation Rule Engine.

## **1.3 Revision History**

| Date | Comment | Author |
| :---- | :---- | :---- |
| 14 Desember 2026 | Versi 1.0 — Penyusunan lengkap SDD (Section 1–11) berdasarkan URS v1.0, SRS v1.0, `spec.md`, dan `Design.md` untuk alur Spec-Driven Development | Tim Pengembangan Teknotama |

## **Contents**

* Section 1 - Project Description (1.1 Project, 1.2 Description, 1.3 Revision History)
* Section 2 - Overview (2.1 Purpose, 2.2 Scope, 2.3 Requirements: 2.3.1 Estimates, 2.3.2 Traceability Matrix)
* Section 3 - System Architecture (3.1 Struktur Sambungan Antar-Modul, 3.2 Struktur Direktori `htdocs/plan/`, 3.3 Penjelasan Peran Tiap Bagian Sistem, 3.4 Alur Data End-to-End)
* Section 4 - Data Dictionary (Skema Lengkap 19 Tabel Shared Database `teknoplan_*` & Path Penyimpanan VPS)
* Section 5 - Software Domain Design (5.1 Software Application Domain Chart, 5.2 Software Application Domain)
* Section 6 - Data Design (6.1 Persistent/Static Data, 6.2 Transient/Dynamic Data, 6.3 External Interface Data, 6.4 Transformation of Data)
* Section 7 - User Interface Design (7.1 Overview, 7.2 Navigation Flow, 7.3 Use Cases / User Function Description)
* Section 8 - Other Interfaces (8.1 Internal PHP JSON REST API, 8.2 Autentikasi Session PHP, CSRF & Matriks RBAC, 8.3 Integrasi Shared Database `games` & Keamanan File VPS)
* Section 9 - Extra Design Features / Outstanding Issues (9.1 Extra Design Features, 9.2 Out-of-Scope v1.0, 9.3 Outstanding Issues)
* Section 10 - References
* Section 11 - Glossary

# **Section 2 - Overview**

## **2.1 Purpose**

Dokumen Software Design Document (SDD) ini menjadi cetak biru teknis utama yang menjembatani dokumen spesifikasi kebutuhan (`URS`, `SRS`, dan `spec.md`) dengan tahap perencanaan tugas (`plan.md` & `tasks.md`) serta penulisan kode program pada direktori `htdocs/plan/`. Fokus perancangan mencakup pemisahan tanggung jawab antar-berkas PHP dan modul JavaScript tanpa tahap kompilasi, isolasi skema basis data pada instans bersama portal `games`, kontrak titik akhir JSON API internal, algoritma pengurutan posisi *drag-and-drop*, serta standar antarmuka `Design.md`.

Dokumen ini ditujukan bagi:

* **Pengembang & Coding Agent (Antigravity):** Sebagai acuan teknis resmi dalam membangun skema tabel `teknoplan_*`, endpoint PHP API, pengamanan sesi/CSRF/unggah berkas VPS, mesin otomatisasi aturan, dan komponen antarmuka JavaScript.
* **Penguji (Quality Assurance / Tester):** Sebagai pedoman penyusunan skenario pengujian fungsional, pengujian RBAC multi-pengguna, pengujian *drag-and-drop* lintas perangkat (`360x800` dan `1920x1080`), keamanan unggahan berkas, serta kepatuhan *Zero-Emoji Policy*.
* **Administrator Infrastruktur VPS:** Sebagai panduan struktur folder unggahan FileZilla (`htdocs/plan/`), konfigurasi `.htaccess`, serta integrasi kredensial basis data bersama `games`.

## **2.2 Scope**

Ruang lingkup perancangan mencakup enam kapabilitas inti TEKNOPLAN:

1. **Autentikasi Akun, Manajemen Profil & RBAC Multi-Peran:** Pendaftaran akun, masuk (*Login*), pengelolaan profil dan avatar, manajemen multi-workspace, serta pembatasan hak akses berbasis peran (`admin`, `member`, `observer`) pada tingkat Workspace dan Board.
2. **Mesin Papan Kanban & Fractional Indexing:** Pengelolaan hierarki *Workspace -> Board -> List -> Card* dengan pengurutan posisi bilangan desimal (*Fractional Indexing*) dan normalisasi otomatis agar perpindahan *drag-and-drop* berjalan cepat (`O(1)` query) dan bebas konflik urutan.
3. **Panel Detail Kartu & Kolaborasi Tim:** Dialog modal komprehensif yang memuat sampul kartu (*Card Cover*), deskripsi terformat Markdown aman, penugasan multi-anggota, 8 label warna berketerangan teks (plus mode pola ramah buta warna), multi-checklist dengan bilah progres otomatis dan konversi item menjadi kartu mandiri, tanggal mulai & tenggat waktu (*Start/Due Date*), lampiran berkas lokal VPS maupun tautan URL, kolom kustom (*Custom Fields*), tombol *Watch*, komentar `@mention`, dan log aktivitas otomatis.
4. **Tampilan Multi-View & Templat Proyek:** Pergantian tampilan papan tanpa muat ulang halaman antara **Board View** (Kanban), **Table View** (tabel terurut), **Calendar View** (kalender bulanan berdasarkan tenggat waktu), dan **Dashboard View** (grafik distribusi kartu berbasis SVG murni), dilengkapi galeri **Board Templates** dan **Card Templates**.
5. **Pencarian Global, Filter Instan, Pintasan Keyboard & Automation Rule Engine:** Penyaringan kartu secara real-time di memori klien, pencarian lintas papan, pintasan produktivitas keyboard, sistem notifikasi dalam aplikasi (*In-App Notifications*), serta mesin eksekusi aturan otomatisasi sederhana (`Trigger -> Action`).
6. **Penyebaran Langsung VPS (`htdocs`) & Isolasi Shared Database (`games`):** Struktur kode siap salin via FileZilla tanpa dependensi Node.js serta lapisan abstraksi database PHP yang menyatu aman dengan basis data portal `games`.

## **2.3 Requirements**

### **2.3.1 Estimates**

| \# | Description | Hrs. Est. |
| :---- | :---- | :---- |
| 1 | Setup Struktur Direktori `htdocs/plan/`, `.htaccess`, Proteksi Folder Sensitif, & Abstraksi Shared Database (`games`) | 8 |
| 2 | Penulisan & Eksekusi Skrip Migrasi SQL `teknoplan_*` (19 Tabel + Indeks Kinerja) pada Database Bersama | 6 |
| 3 | Backend PHP Auth & Workspace (`api/auth.php`, `api/workspaces.php`, Session Hardening, CSRF Guard, & RBAC) | 14 |
| 4 | Backend PHP Board, List & Card Engine (`api/boards.php`, `api/lists.php`, `api/cards.php`, Fractional Indexing, Templates) | 18 |
| 5 | Backend PHP Card Details & Upload Aman (`api/card_details.php`, `api/attachments.php` dengan validasi MIME `finfo_file`) | 18 |
| 6 | Backend PHP Automation Rule Engine, Global Search & In-App Notifications (`api/automation.php`, `api/search_notif.php`) | 12 |
| 7 | Frontend Core (`assets/css/teknoplan.css` sesuai `Design.md` Light/Dark, `app.js`, & `drag-drop.js` Pointer Events) | 22 |
| 8 | Frontend Card Detail Modal (`card-modal.js`: Markdown, Multi-Checklist, Cover, Upload, Custom Fields, `@mention`) | 20 |
| 9 | Frontend Multi-View (`board-views.js`: Table View, Calendar View, Dashboard SVG Charts), Filter Bar & Shortcuts | 16 |
| 10 | Pengujian End-to-End (Desktop `1920x1080`, Mobile `360x800`, RBAC, Upload Security), Dokumentasi SDD, & Deploy FileZilla | 10 |
|  | TOTAL | 144 |

### **2.3.2 Traceability Matrix**

| SRS / URS Requirement | SDD Module & Section |
| :---- | :---- |
| SRS-001, SRS-002 / UR-001 (Registrasi, Login, Profil & Avatar Pengguna) | 4.1, 4.20, 5.2.1.1, 7.3 (UC-01), 8.1, 8.2 |
| SRS-003, SRS-004 / UR-002 (Manajemen Workspace & Undang Anggota) | 4.2, 4.3, 5.2.1.3, 7.3 (UC-02), 8.1 |
| SRS-005, SRS-006, SRS-007 / UR-003, UR-004 (CRUD Board, Starred, Arsip, RBAC Board) | 4.4, 4.5, 5.2.2.1, 7.3 (UC-02, UC-03), 8.1, 8.2 |
| SRS-008, SRS-009 / UR-014, UR-015 (Multi-View: Board, Table, Calendar, Dashboard & Templates) | 5.2.2.1, 5.2.5.2, 7.1, 7.2, 7.3 (UC-07) |
| SRS-010, SRS-011, SRS-012, SRS-013 / UR-005, UR-006, UR-015 (CRUD List & Card, Drag-and-Drop, Card Templates) | 4.6, 4.7, 5.2.2.2, 5.2.5.1, 6.4, 7.3 (UC-04) |
| SRS-014, SRS-015, SRS-016 / UR-007, UR-008 (Detail Kartu, Cover, Anggota, 8 Label Warna & Pola) | 4.8, 4.9, 4.10, 5.2.3.1, 7.3 (UC-05) |
| SRS-017, SRS-018 / UR-009, UR-010 (Multi-Checklist, Konversi Kartu, Start/Due Date & Indikator Warna) | 4.12, 4.13, 5.2.3.1, 6.4, 7.3 (UC-05) |
| SRS-019, SRS-020, SRS-021 / UR-011, UR-012, UR-015 (Upload Lampiran VPS, Custom Fields, Komentar `@mention` & Log) | 4.14, 4.15, 4.16, 4.17, 4.20, 5.2.3.1, 5.2.3.2, 7.3 (UC-06), 8.3 |
| SRS-022, SRS-023, SRS-024 / UR-013, UR-016 (Filter Board, Pencarian Global, Automation Rules & Notifikasi) | 4.18, 4.19, 5.2.4.1, 5.2.4.2, 7.3 (UC-08, UC-09, UC-10) |
| SRS-025, SRS-026, SRS-027 / NFR-002, NFR-005 (Optimistic UI, Fractional Indexing, Tanpa N+1 Query) | 3.4, 5.2.2.2, 6.2, 6.4 |
| SRS-028, SRS-029, SRS-030 / NFR-001, NFR-003, NFR-006 (Zero Build-Step `htdocs`, `Design.md` Theme, Zero-Emoji, Shortcuts) | 3.1, 3.2, 5.2.5, 7.1 |
| SRS-031 s.d. SRS-038 / NFR-004, NFR-005 (Password Hash, Session, CSRF, Prepared Statements, Upload Guard, Soft-Delete) | 3.2, 8.2, 8.3 |

# **Section 3 - System Architecture**

TEKNOPLAN menerapkan arsitektur **Server-Rendered App Shell + JSON REST API (SPA-Lite)** berbasis PHP 8.1+ murni di sisi server dan Vanilla JavaScript modular di sisi klien. Pendekatan ini menghilangkan kebutuhan proses kompilasi (*build step*) saat pembaruan berkas melalui FileZilla ke server VPS, namun tetap memberikan pengalaman interaksi instan tanpa muat ulang halaman saat pengguna menggeser kartu, mencentang checklist, menyaring papan, maupun berganti tampilan kerja.

## **3.1 Struktur Sambungan Antar-Modul**

    +-----------------------------------------------------------------------+
    |  Browser Klien (Desktop 1920x1080 & Mobile 360x800)                   |
    |  [Vanilla JS ES6+ Modular + CSS Custom Properties (Design.md)]        |
    |-----------------------------------------------------------------------|
    |  - Theme Engine (localStorage: 'teknoplan-theme' Light/Dark Sync)     |
    |  - Kanban Drag-and-Drop Engine (Pointer Events + Optimistic UI)       |
    |  - Card Detail Modal Controller (Markdown, Checklist, Upload, Chat)   |
    |  - Multi-View Renderer (Board, Table, Calendar, Dashboard SVG)        |
    |  - Client Filter Engine & Keyboard Shortcuts Manager                  |
    +-----------------------------------+-----------------------------------+
                                        |  HTTPS (HTML Shell + Fetch JSON API + CSRF)
                                        v
    +-----------------------------------------------------------------------+
    |  VPS Server — Apache + PHP 8.1+ (Diunggah via FileZilla ke htdocs/)   |
    |  Direktori Target: /htdocs/plan/                                      |
    |-----------------------------------------------------------------------|
    |  [Front Controller & Page Shell]       [JSON REST API Endpoints]      |
    |  - index.php (.htaccess clean URL)     - api/auth.php & workspaces    |
    |  - views/auth.php (Login/Register)     - api/boards.php & lists.php   |
    |  - views/dashboard.php (Workspace)     - api/cards.php & card_details |
    |  - views/board.php (Kanban Shell)      - api/attachments.php (Upload) |
    |                                        - api/automation.php & notif   |
    |  [Core Security & Business Logic]                                     |
    |  - Session Hardening & CSRF Token Guard                               |
    |  - RBAC Middleware (Admin / Member / Observer)                        |
    |  - Fractional Indexing Normalizer & Automation Rule Engine            |
    +-------------------+-----------------------------------+---------------+
                        |                                   |
                        v                                   v
    +-----------------------------------+   +-------------------------------+
    |  Shared Database dengan `games`   |   |  VPS Local File Storage       |
    |  (Supabase PostgreSQL / PDO DB)   |   |  /htdocs/plan/uploads/        |
    |-----------------------------------|   |-------------------------------|
    |  - Tabel terisolasi prefix:       |   |  - avatars/{user_id}.webp     |
    |    `teknoplan_*` (19 tabel)       |   |  - cards/{board_id}/{uuid}.*  |
    |  - Tabel portal `games` tetap     |   |  - .htaccess (php engine off) |
    |    utuh dan tidak tersentuh       |   +-------------------------------+
    +-----------------------------------+

## **3.2 Struktur Direktori Lengkap (`htdocs/plan/` — Siap Unggah FileZilla)**

    htdocs/plan/
    ├── .htaccess                      # Clean URL routing (/login, /dashboard, /board/slug), proteksi config/ & sql/
    ├── index.php                      # Front controller utama & router halaman berbasis sesi login
    ├── AGENTS.md                      # Aturan alur kerja 7 tahap Spec-Driven Development
    ├── constitution.md                # Prinsip mutlak & guardrails proyek Teknoplan
    ├── spec.md                        # Spesifikasi kebutuhan produk (What & Why)
    ├── plan.md                        # Rencana arsitektur & implementasi ringkas
    ├── tasks.md                       # Daftar tugas atomik berurutan
    ├── SDD.md                         # Dokumen desain perangkat lunak lengkap (dokumen ini)
    ├── Design.md                      # Panduan tema terang/gelap, tipografi, dan Zero-Emoji Policy
    ├── UPDATE.md                      # Riwayat versi Semantic Versioning (SemVer)
    ├── laporan.md                     # Log detail perubahan & troubleshooting sebelum/sesudah
    ├── config/
    │   ├── env.php                    # Kredensial DB shared (games), APP_BASE_PATH '/plan', APP_VERSION, session secret
    │   ├── database.php               # Adapter koneksi DB terpusat (PDO pgsql / Supabase REST & fallback PDO mysql)
    │   └── security.php               # Session hardening, CSRF generator/validator, RBAC helper, & XSS sanitizer
    ├── sql/
    │   └── teknoplan_schema.sql       # Skema DDL lengkap 19 tabel ber-prefix teknoplan_* + indeks kinerja
    ├── api/
    │   ├── auth.php                   # Register, login, logout, update profil, ganti password, upload avatar
    │   ├── workspaces.php             # CRUD workspace, daftar anggota, undang anggota, ubah peran, hapus anggota
    │   ├── boards.php                 # Agregasi get_full board, create/update board, starred, templates, members, custom fields
    │   ├── lists.php                  # CRUD list, inline rename, reorder posisi, copy list, sort cards, archive/restore
    │   ├── cards.php                  # CRUD card, drag-and-drop move, copy card, move lintas board, archive, card templates
    │   ├── card_details.php           # Anggota kartu, label warna, multi-checklist, item-to-card, dates, comments, watchers
    │   ├── attachments.php            # Unggah file lampiran aman (MIME check) & tambah lampiran tautan URL
    │   ├── automation.php             # CRUD & eksekusi aturan otomatisasi board (Trigger -> Action)
    │   └── search_notif.php           # Pencarian global lintas board & manajemen notifikasi dalam aplikasi
    ├── views/
    │   ├── partials/
    │   │   ├── header.php             # Tag <head>, meta viewport, inisialisasi tema anti-flash, CSS cache-buster
    │   │   ├── navbar.php             # Top bar 52px: workspace switcher, starred, global search, notif, theme toggle, profil
    │   │   ├── svg_icons.php          # Kumpulan helper ikon vektor SVG inline (Lucide-style, 0 emoji)
    │   │   └── footer.php             # Skrip JS modular dengan cache-buster & state awal JSON ter-inject
    │   ├── auth.php                   # Antarmuka halaman Login & Register
    │   ├── dashboard.php              # Antarmuka beranda Workspace, Starred Boards, Recent Boards, & Galeri Template
    │   ├── profile.php                # Antarmuka pengaturan profil akun, avatar, dan ubah kata sandi
    │   └── board.php                  # Kerangka utama halaman Board (Kanban, Table, Calendar, Dashboard, & Card Modal)
    ├── assets/
    │   ├── css/
    │   │   └── teknoplan.css          # Variabel tema Design.md (Light/Dark), grid Kanban, modal 2 kolom, responsif 360px
    │   └── js/
    │       ├── app.js                 # State store terpusat, API client dengan header CSRF, Theme sync, & Keyboard Shortcuts
    │       ├── drag-drop.js           # Mesin Pointer Events Drag-and-Drop (Desktop & Touch) + Fractional Indexing
    │       ├── card-modal.js          # Pengontrol modal detail kartu (Markdown preview, checklist, upload, komentar)
    │       └── board-views.js         # Renderer Table View, Calendar View, Dashboard SVG Charts, & Filter Bar
    └── uploads/
        ├── .htaccess                  # Blokir eksekusi PHP/CGI (php_flag engine off, Options -Indexes)
        ├── avatars/                   # Penyimpanan foto profil pengguna
        └── cards/                     # Penyimpanan lampiran berkas kartu terkelompok per sub-folder {board_id}/

## **3.3 Penjelasan Peran Tiap Bagian Sistem**

* **Browser Klien (`assets/js/*.js` & `assets/css/teknoplan.css`):** Menyimpan salinan penuh state papan aktif di memori (`window.TeknoplanState`) setelah pemuatan awal. Seluruh operasi penyaringan kartu (`Filter Bar`), pergantian tampilan kerja (*Board, Table, Calendar, Dashboard*), dan pembaruan posisi sementara (*Optimistic UI*) dieksekusi langsung di peramban dalam hitungan milidetik sebelum konfirmasi API PHP selesai.
* **Front Controller & Page Shell (`index.php` & `views/*.php`):** Menangani rute bersih tanpa ekspos ekstensi `.php` melalui aturan `.htaccess`, memeriksa status autentikasi sesi PHP, merender kerangka HTML awal beserta ikon SVG, dan menyuntikkan token CSRF serta profil pengguna aktif secara aman.
* **Backend JSON REST API (`api/*.php`):** Menyediakan layanan pemrosesan data terstruktur yang memvalidasi sesi login, token CSRF, dan izin peran RBAC sebelum mengeksekusi transaksi database, mengunggah berkas ke VPS, mencatat log aktivitas, atau memicu aturan otomatisasi.
* **Lapisan Abstraksi Shared Database (`config/database.php`):** Menjembatani aplikasi PHP di VPS dengan instans basis data yang sama dengan portal **Teknogames** (`games`), baik melalui koneksi langsung PostgreSQL (`PDO pgsql` ke Supabase) maupun antarmuka REST PostgREST / fallback `PDO mysql`, dengan menjamin seluruh tabel Teknoplan terisolasi di bawah awalan `teknoplan_*`.
* **Penyimpanan Berkas Lokal VPS (`htdocs/plan/uploads/`):** Menyimpan foto profil dan lampiran dokumen/gambar yang diunggah pengguna secara lokal di server VPS sehingga dapat dicadangkan atau dikelola langsung menggunakan FileZilla.

## **3.4 Alur Data End-to-End (Data Pipeline)**

1. **Alur Autentikasi & Pemuatan Papan:**
   * Pengguna mengirimkan kredensial melalui `/login` -> `api/auth.php` memverifikasi kata sandi dengan `password_verify()`, memanggil `session_regenerate_id(true)`, membuat `csrf_token`, dan mengarahkan ke `/dashboard`.
   * Saat pengguna membuka papan `/board/{slug}` -> `views/board.php` memuat kerangka halaman -> `app.js` memanggil `GET api/boards.php?action=get_full&slug={slug}` -> `BoardService` mengambil seluruh List, Card, Label, Anggota, progres Checklist, jumlah Lampiran, jumlah Komentar, dan nilai Custom Fields dalam satu paket JSON terstruktur -> klien merender kanvas Kanban.
2. **Alur Drag-and-Drop Kartu & Otomasi Aturan:**
   * Pengguna menyeret kartu ke posisi baru di List yang sama maupun List berbeda -> `drag-drop.js` menghitung nilai tengah desimal `(prevPos + nextPos) / 2.0`, memperbarui tampilan DOM seketika (*Optimistic UI*), dan mengirim `POST api/cards.php?action=move` beserta `X-CSRF-Token`.
   * Backend PHP memverifikasi peran `admin`/`member`, memperbarui `list_id` dan `position` kartu, mengecek kebutuhan *rebalance* posisi apabila selisih `< 0.0001`, mencatat riwayat perpindahan ke `teknoplan_comments_activities`, mengevaluasi `teknoplan_automation_rules` yang cocok (misalnya menandai kartu selesai saat masuk ke List *Done*), dan mengembalikan status sukses. Jika server gagal, klien otomatis mengembalikan kartu ke posisi semula (*rollback*).
3. **Alur Unggah Lampiran & Komentar Kolaborasi:**
   * Pengguna memilih berkas di dalam modal detail kartu -> `card-modal.js` mengirim `FormData` ke `POST api/attachments.php?action=upload_file` -> PHP memeriksa batas ukuran `<= 10 MB` dan tipe MIME asli menggunakan `finfo_file()`, membuat folder `uploads/cards/{board_id}/`, menyimpan file dengan nama UUID acak, mencatat metadata di `teknoplan_attachments`, dan mengembalikan URL pratinjau.
   * Saat pengguna mengirim komentar berisi `@username`, `api/card_details.php` mem-parsing nama pengguna yang disebut dan menyisipkan rekaman notifikasi ke `teknoplan_notifications` untuk penerima yang disebut serta seluruh pengikut kartu (*Watchers*).

# **Section 4 - Data Dictionary**

Seluruh tabel TEKNOPLAN disimpan pada instans basis data yang sama dengan portal **Teknogames** (`games`) dengan awalan wajib **`teknoplan_*`** agar terisolasi penuh dan tidak mengganggu tabel game yang sudah ada.

## **4.1 Tabel `teknoplan_users`**

| Field | Type | Constraints / Index | Notes |
| :---- | :---- | :---- | :---- |
| id | BIGSERIAL / INT | PRIMARY KEY | Identitas unik pengguna terdaftar |
| username | VARCHAR(50) | UNIQUE NOT NULL | Nama pengguna unik untuk login dan fitur penyebutan `@username` |
| email | VARCHAR(255) | UNIQUE NOT NULL | Alamat email unik pengguna |
| password_hash | VARCHAR(255) | NOT NULL | Hash kata sandi hasil `password_hash(..., PASSWORD_DEFAULT)` |
| full_name | VARCHAR(120) | NOT NULL | Nama lengkap tampilan pada kartu, komentar, dan daftar anggota |
| avatar_url | VARCHAR(255) | NULL | Path relatif foto profil di `uploads/avatars/` (null jika memakai inisial) |
| avatar_color | VARCHAR(16) | NOT NULL DEFAULT `'#ce7c8a'` | Warna latar belakang avatar inisial sesuai palet Teknotama |
| created_at | TIMESTAMPTZ | NOT NULL DEFAULT NOW() | Waktu pendaftaran akun pengguna |

## **4.2 Tabel `teknoplan_workspaces`**

| Field | Type | Constraints / Index | Notes |
| :---- | :---- | :---- | :---- |
| id | BIGSERIAL / INT | PRIMARY KEY | Identitas unik ruang kerja (*Workspace*) |
| owner_id | BIGINT | FK -> `teknoplan_users.id` | Pengguna pembuat dan pemilik utama Workspace |
| name | VARCHAR(120) | NOT NULL | Nama Workspace (misal *"Divisi Web Teknotama"*) |
| slug | VARCHAR(140) | UNIQUE NOT NULL | Pengenal URL bersih Workspace |
| description | TEXT | NULL | Deskripsi singkat tujuan ruang kerja |
| created_at | TIMESTAMPTZ | NOT NULL DEFAULT NOW() | Waktu pembuatan Workspace |

## **4.3 Tabel `teknoplan_workspace_members`**

| Field | Type | Constraints / Index | Notes |
| :---- | :---- | :---- | :---- |
| workspace_id | BIGINT | PK (Composite), FK -> `teknoplan_workspaces.id` | Referensi Workspace |
| user_id | BIGINT | PK (Composite), FK -> `teknoplan_users.id` | Referensi pengguna anggota |
| role | VARCHAR(20) | NOT NULL DEFAULT `'member'` | Peran anggota di Workspace: `'admin'` atau `'member'` |
| joined_at | TIMESTAMPTZ | NOT NULL DEFAULT NOW() | Waktu pengguna bergabung ke Workspace |

## **4.4 Tabel `teknoplan_boards`**

| Field | Type | Constraints / Index | Notes |
| :---- | :---- | :---- | :---- |
| id | BIGSERIAL / INT | PRIMARY KEY | Identitas unik papan proyek (*Board*) |
| workspace_id | BIGINT | FK -> `teknoplan_workspaces.id`, INDEX | Referensi Workspace induk |
| created_by | BIGINT | FK -> `teknoplan_users.id` | Pembuat papan proyek |
| title | VARCHAR(160) | NOT NULL | Judul papan proyek |
| slug | VARCHAR(180) | UNIQUE NOT NULL | Slug unik untuk rute `/board/{slug}` |
| description | TEXT | NULL | Penjelasan ringkas ruang lingkup papan |
| visibility | VARCHAR(20) | NOT NULL DEFAULT `'workspace'` | Tingkat visibilitas: `'private'`, `'workspace'`, atau `'public'` |
| bg_type | VARCHAR(20) | NOT NULL DEFAULT `'gradient'` | Jenis latar papan: `'color'`, `'gradient'`, atau `'image'` |
| bg_value | VARCHAR(255) | NOT NULL DEFAULT `'rose-slate'` | Kode warna hex, preset gradasi Teknoplan, atau path gambar |
| is_template | BOOLEAN | NOT NULL DEFAULT FALSE | Penanda apakah papan merupakan templat yang dapat digandakan |
| is_closed | BOOLEAN | NOT NULL DEFAULT FALSE | Penanda arsip/penutupan papan (`false` aktif, `true` tertutup) |
| created_at | TIMESTAMPTZ | NOT NULL DEFAULT NOW() | Waktu pembuatan papan |
| updated_at | TIMESTAMPTZ | NOT NULL DEFAULT NOW() | Waktu pembaruan terakhir papan |

## **4.5 Tabel `teknoplan_board_members`**

| Field | Type | Constraints / Index | Notes |
| :---- | :---- | :---- | :---- |
| board_id | BIGINT | PK (Composite), FK -> `teknoplan_boards.id` | Referensi Board |
| user_id | BIGINT | PK (Composite), FK -> `teknoplan_users.id` | Referensi pengguna anggota Board |
| role | VARCHAR(20) | NOT NULL DEFAULT `'member'` | Hak akses di Board: `'admin'`, `'member'`, atau `'observer'` |
| is_starred | BOOLEAN | NOT NULL DEFAULT FALSE | Status favorit (*Starred Board*) pribadi untuk pengguna terkait |
| last_viewed_at | TIMESTAMPTZ | NULL | Waktu terakhir pengguna membuka papan (untuk bagian *Recent Boards*) |

## **4.6 Tabel `teknoplan_lists`**

| Field | Type | Constraints / Index | Notes |
| :---- | :---- | :---- | :---- |
| id | BIGSERIAL / INT | PRIMARY KEY | Identitas unik kolom status (*List*) |
| board_id | BIGINT | FK -> `teknoplan_boards.id`, INDEX | Referensi papan induk |
| title | VARCHAR(140) | NOT NULL | Judul kolom status (misal *Backlog, To Do, In Progress, Review, Done*) |
| position | DOUBLE PRECISION | NOT NULL, INDEX | Nilai urutan horizontal kolom (*Fractional Indexing*: `1000.0`, `2000.0`, ...) |
| is_archived | BOOLEAN | NOT NULL DEFAULT FALSE | Penanda soft-delete/arsip kolom (`false` aktif, `true` terarsip) |
| created_at | TIMESTAMPTZ | NOT NULL DEFAULT NOW() | Waktu pembuatan kolom |

## **4.7 Tabel `teknoplan_cards`**

| Field | Type | Constraints / Index | Notes |
| :---- | :---- | :---- | :---- |
| id | BIGSERIAL / INT | PRIMARY KEY | Identitas unik kartu tugas (*Card*) |
| board_id | BIGINT | FK -> `teknoplan_boards.id`, INDEX | Denormalisasi referensi Board untuk pemuatan papan & filter cepat tanpa N+1 |
| list_id | BIGINT | FK -> `teknoplan_lists.id`, INDEX | Referensi kolom status tempat kartu berada |
| created_by | BIGINT | FK -> `teknoplan_users.id` | Pembuat kartu tugas |
| title | VARCHAR(255) | NOT NULL | Judul singkat kartu tugas |
| description | TEXT | NULL | Deskripsi rincian pekerjaan berformat Markdown aman |
| position | DOUBLE PRECISION | NOT NULL, INDEX | Nilai urutan vertikal kartu di dalam List (*Fractional Indexing*) |
| cover_type | VARCHAR(20) | NULL | Jenis sampul kartu: `'color'`, `'image'`, atau `NULL` |
| cover_value | VARCHAR(255) | NULL | Kode warna hex sampul atau path gambar lampiran |
| cover_size | VARCHAR(10) | NOT NULL DEFAULT `'header'` | Mode tampilan sampul: `'header'` (pita atas) atau `'full'` (sampul penuh) |
| start_date | TIMESTAMPTZ | NULL | Tanggal mulai pengerjaan tugas (opsional) |
| due_date | TIMESTAMPTZ | NULL, INDEX | Tenggat waktu penyelesaian tugas beserta jam (opsional) |
| is_completed | BOOLEAN | NOT NULL DEFAULT FALSE | Penanda apakah tenggat waktu kartu telah ditandai selesai |
| is_template | BOOLEAN | NOT NULL DEFAULT FALSE | Penanda bahwa kartu adalah *Card Template* untuk duplikasi cepat |
| is_archived | BOOLEAN | NOT NULL DEFAULT FALSE | Penanda arsip kartu (`false` aktif di kanvas, `true` di arsip) |
| created_at | TIMESTAMPTZ | NOT NULL DEFAULT NOW() | Waktu pembuatan kartu |
| updated_at | TIMESTAMPTZ | NOT NULL DEFAULT NOW() | Waktu pembaruan terakhir kartu |

## **4.8 Tabel `teknoplan_board_labels`**

| Field | Type | Constraints / Index | Notes |
| :---- | :---- | :---- | :---- |
| id | BIGSERIAL / INT | PRIMARY KEY | Identitas unik definisi label pada suatu Board |
| board_id | BIGINT | FK -> `teknoplan_boards.id`, INDEX | Referensi papan pemilik palet label |
| name | VARCHAR(60) | NOT NULL DEFAULT `''` | Teks keterangan label (misal *"Urgent"*, *"Bug"*, *"Feature"*, *"Desain"*) |
| color_hex | VARCHAR(16) | NOT NULL | Kode warna label (8 warna standar `Design.md` atau kustom) |
| pattern_type | VARCHAR(20) | NULL | Nama pola tekstur SVG opsional untuk mode ramah buta warna |

## **4.9 Tabel `teknoplan_card_labels`**

| Field | Type | Constraints / Index | Notes |
| :---- | :---- | :---- | :---- |
| card_id | BIGINT | PK (Composite), FK -> `teknoplan_cards.id` | Referensi kartu |
| label_id | BIGINT | PK (Composite), FK -> `teknoplan_board_labels.id` | Referensi label papan yang disematkan pada kartu |

## **4.10 Tabel `teknoplan_card_members`**

| Field | Type | Constraints / Index | Notes |
| :---- | :---- | :---- | :---- |
| card_id | BIGINT | PK (Composite), FK -> `teknoplan_cards.id` | Referensi kartu |
| user_id | BIGINT | PK (Composite), FK -> `teknoplan_users.id` | Referensi anggota tim yang ditugaskan pada kartu |
| assigned_at | TIMESTAMPTZ | NOT NULL DEFAULT NOW() | Waktu penugasan anggota ke kartu |

## **4.11 Tabel `teknoplan_card_watchers`**

| Field | Type | Constraints / Index | Notes |
| :---- | :---- | :---- | :---- |
| card_id | BIGINT | PK (Composite), FK -> `teknoplan_cards.id` | Referensi kartu yang diikuti |
| user_id | BIGINT | PK (Composite), FK -> `teknoplan_users.id` | Referensi pengguna penerima notifikasi perubahan kartu |

## **4.12 Tabel `teknoplan_checklists`**

| Field | Type | Constraints / Index | Notes |
| :---- | :---- | :---- | :---- |
| id | BIGSERIAL / INT | PRIMARY KEY | Identitas unik grup daftar periksa (*Checklist*) |
| card_id | BIGINT | FK -> `teknoplan_cards.id`, INDEX | Referensi kartu induk (mendukung multi-checklist per kartu) |
| title | VARCHAR(120) | NOT NULL | Judul checklist (misal *"Kriteria Selesai"* atau *"Langkah Pengujian"*) |
| position | DOUBLE PRECISION | NOT NULL DEFAULT `1000.0` | Urutan tampilan checklist di dalam modal kartu |
| created_at | TIMESTAMPTZ | NOT NULL DEFAULT NOW() | Waktu pembuatan checklist |

## **4.13 Tabel `teknoplan_checklist_items`**

| Field | Type | Constraints / Index | Notes |
| :---- | :---- | :---- | :---- |
| id | BIGSERIAL / INT | PRIMARY KEY | Identitas unik butir tugas dalam checklist |
| checklist_id | BIGINT | FK -> `teknoplan_checklists.id`, INDEX | Referensi grup checklist induk |
| content | VARCHAR(255) | NOT NULL | Teks uraian langkah tugas |
| is_checked | BOOLEAN | NOT NULL DEFAULT FALSE | Status centang item (`false` belum, `true` selesai) |
| position | DOUBLE PRECISION | NOT NULL DEFAULT `1000.0` | Urutan item di dalam checklist |
| due_date | TIMESTAMPTZ | NULL | Tenggat waktu opsional per item checklist |
| assigned_user_id | BIGINT | NULL, FK -> `teknoplan_users.id` | Penanggung jawab opsional per item checklist |

## **4.14 Tabel `teknoplan_attachments`**

| Field | Type | Constraints / Index | Notes |
| :---- | :---- | :---- | :---- |
| id | BIGSERIAL / INT | PRIMARY KEY | Identitas unik lampiran kartu |
| card_id | BIGINT | FK -> `teknoplan_cards.id`, INDEX | Referensi kartu pemilik lampiran |
| uploaded_by | BIGINT | FK -> `teknoplan_users.id` | Pengguna yang mengunggah berkas atau menempelkan tautan |
| type | VARCHAR(16) | NOT NULL | Jenis lampiran: `'file'` (berkas unggahan VPS) atau `'link'` (URL eksternal) |
| file_name | VARCHAR(255) | NOT NULL | Nama asli berkas atau judul tautan yang ditampilkan ke pengguna |
| file_path_or_url | TEXT | NOT NULL | Path relatif `uploads/cards/{board_id}/{uuid}.{ext}` atau alamat URL lengkap |
| mime_type | VARCHAR(100) | NULL | Tipe MIME terverifikasi (`image/webp`, `application/pdf`, dll.) |
| file_size_bytes | BIGINT | NULL | Ukuran berkas dalam byte (maksimal 10.485.760 byte / 10 MB) |
| created_at | TIMESTAMPTZ | NOT NULL DEFAULT NOW() | Waktu penambahan lampiran |

## **4.15 Tabel `teknoplan_comments_activities`**

| Field | Type | Constraints / Index | Notes |
| :---- | :---- | :---- | :---- |
| id | BIGSERIAL / INT | PRIMARY KEY | Identitas unik entri komentar atau log audit aktivitas |
| board_id | BIGINT | FK -> `teknoplan_boards.id`, INDEX | Referensi Board untuk tampilan feed aktivitas seluruh papan |
| card_id | BIGINT | NULL, FK -> `teknoplan_cards.id`, INDEX | Referensi kartu terkait (`NULL` jika aktivitas tingkat papan) |
| user_id | BIGINT | FK -> `teknoplan_users.id` | Pelaku komentar atau tindakan perubahan |
| entry_type | VARCHAR(20) | NOT NULL | Jenis entri: `'comment'` (komentar manual pengguna) atau `'activity'` (log sistem) |
| content | TEXT | NOT NULL | Isi komentar pengguna atau deskripsi log aktivitas (misal *"memindahkan kartu ini dari To Do ke Done"*) |
| created_at | TIMESTAMPTZ | NOT NULL DEFAULT NOW() | Waktu pencatatan entri |
| updated_at | TIMESTAMPTZ | NULL | Waktu penyuntingan komentar (khusus `entry_type = 'comment'`) |

## **4.16 Tabel `teknoplan_custom_fields`**

| Field | Type | Constraints / Index | Notes |
| :---- | :---- | :---- | :---- |
| id | BIGSERIAL / INT | PRIMARY KEY | Identitas unik definisi kolom kustom pada papan |
| board_id | BIGINT | FK -> `teknoplan_boards.id`, INDEX | Referensi papan pemilik kolom kustom |
| name | VARCHAR(80) | NOT NULL | Nama kolom kustom (misal *"Prioritas"*, *"Estimasi Jam"*, *"Nomor Tiket"*) |
| field_type | VARCHAR(20) | NOT NULL | Tipe data: `'text'`, `'number'`, `'date'`, `'checkbox'`, atau `'dropdown'` |
| options_json | TEXT | NULL | Array JSON opsi pilihan beserta warna (khusus tipe `'dropdown'`) |
| position | DOUBLE PRECISION | NOT NULL DEFAULT `1000.0` | Urutan tampilan kolom kustom di modal kartu |

## **4.17 Tabel `teknoplan_custom_field_values`**

| Field | Type | Constraints / Index | Notes |
| :---- | :---- | :---- | :---- |
| card_id | BIGINT | PK (Composite), FK -> `teknoplan_cards.id` | Referensi kartu |
| field_id | BIGINT | PK (Composite), FK -> `teknoplan_custom_fields.id` | Referensi definisi kolom kustom |
| value_text | TEXT | NULL | Nilai kolom kustom tersimpan dalam representasi string terstandar |

## **4.18 Tabel `teknoplan_automation_rules`**

| Field | Type | Constraints / Index | Notes |
| :---- | :---- | :---- | :---- |
| id | BIGSERIAL / INT | PRIMARY KEY | Identitas unik aturan otomatisasi papan (*Butler-style Rule*) |
| board_id | BIGINT | FK -> `teknoplan_boards.id`, INDEX | Referensi papan tempat aturan berlaku |
| name | VARCHAR(120) | NOT NULL | Nama ringkas aturan otomatisasi |
| trigger_type | VARCHAR(40) | NOT NULL | Jenis pemicu: `'card_moved_to_list'`, `'card_created'`, atau `'checklist_completed'` |
| trigger_config_json | TEXT | NOT NULL | Parameter JSON pemicu (misal `{"list_id": 14}`) |
| action_type | VARCHAR(40) | NOT NULL | Jenis aksi otomatis: `'mark_due_complete'`, `'add_label'`, `'assign_member'`, `'move_to_list'` |
| action_config_json | TEXT | NOT NULL | Parameter JSON aksi (misal `{"is_completed": true}` atau `{"label_id": 5}`) |
| is_active | BOOLEAN | NOT NULL DEFAULT TRUE | Status aktif/nonaktif aturan otomatisasi |

## **4.19 Tabel `teknoplan_notifications`**

| Field | Type | Constraints / Index | Notes |
| :---- | :---- | :---- | :---- |
| id | BIGSERIAL / INT | PRIMARY KEY | Identitas unik notifikasi dalam aplikasi |
| user_id | BIGINT | FK -> `teknoplan_users.id`, INDEX | Pengguna penerima notifikasi |
| actor_id | BIGINT | FK -> `teknoplan_users.id` | Pengguna pemicu notifikasi |
| board_id | BIGINT | NULL, FK -> `teknoplan_boards.id` | Referensi Board tujuan navigasi |
| card_id | BIGINT | NULL, FK -> `teknoplan_cards.id` | Referensi Card tujuan navigasi modal |
| notif_type | VARCHAR(30) | NOT NULL | Kategori notifikasi: `'mention'`, `'assigned'`, `'due_soon'`, `'card_moved'`, `'invited'` |
| message | VARCHAR(255) | NOT NULL | Ringkasan pesan notifikasi bebas emoji |
| is_read | BOOLEAN | NOT NULL DEFAULT FALSE | Status baca (`false` belum dibaca, `true` sudah dibaca) |
| created_at | TIMESTAMPTZ | NOT NULL DEFAULT NOW() | Waktu pengiriman notifikasi |

## **4.20 Struktur Path Penyimpanan Berkas Lokal VPS (`htdocs/plan/uploads/`)**

* **Foto Profil / Avatar Pengguna:** `htdocs/plan/uploads/avatars/{user_id}_{timestamp}.{ext}` (ekstensi tervalidasi: `.jpg`, `.png`, `.webp`; batas ukuran maksimal `2 MB`).
* **Lampiran Berkas Kartu:** `htdocs/plan/uploads/cards/{board_id}/{uuid_v4}.{ext}` (ekstensi tervalidasi: `.jpg`, `.png`, `.webp`, `.pdf`, `.docx`, `.xlsx`, `.txt`, `.zip`; batas ukuran maksimal `10 MB`).
* **Proteksi Direktori Unggahan:** Berkas `htdocs/plan/uploads/.htaccess` wajib berisi direktif `php_flag engine off`, `RemoveHandler .php .phtml .php3 .php4 .php5 .php7 .php8`, dan `Options -Indexes` agar berkas unggahan hanya disajikan sebagai aset statis dan tidak pernah dieksekusi oleh server PHP.

# **Section 5 - Software Domain Design**

Sistem TEKNOPLAN dibagi ke dalam lima domain perangkat lunak yang modular untuk menjaga batas tanggung jawab yang jelas antara lapisan keamanan, logika bisnis PHP, penyimpanan data bersama, dan interaksi antarmuka JavaScript.

## **5.1 Software Application Domain Chart**

* **Domain Autentikasi & Kontrol Akses (`config/security.php`, `api/auth.php`, `api/workspaces.php`)** menjadi gerbang wajib seluruh permintaan masuk untuk memvalidasi sesi pengguna, token CSRF, dan izin peran RBAC (`admin`, `member`, `observer`).
* **Domain Manajemen Board & Mesin Kanban (`api/boards.php`, `api/lists.php`, `api/cards.php`)** mengelola siklus hidup Workspace, Board, Templat, kolom List, dan Card beserta pengurutan posisi *Fractional Indexing*.
* **Domain Kolaborasi & Detail Kartu (`api/card_details.php`, `api/attachments.php`)** mengelola seluruh atribut mendalam pada kartu (anggota, label warna, multi-checklist, tanggal, lampiran berkas VPS, kolom kustom, komentar `@mention`, dan riwayat aktivitas).
* **Domain Otomasi, Pencarian & Notifikasi (`api/automation.php`, `api/search_notif.php`)** mengeksekusi aturan pemicu-aksi berbasis event, pencarian lintas papan, dan pengiriman notifikasi dalam aplikasi.
* **Domain Antarmuka Pengguna & Multi-View (`assets/js/*.js`, `assets/css/teknoplan.css`, `views/*.php`)** mengendalikan tema terang/gelap (`Design.md`), kanvas Kanban *drag-and-drop*, modal detail kartu, penyaringan instan, dan tampilan *Table / Calendar / Dashboard*.

## **5.2 Software Application Domain**

### **5.2.1 Domain Autentikasi & Kontrol Akses**

* **5.2.1.1 Component `AuthController` (`api/auth.php`):** Menangani validasi pendaftaran akun baru (`register`), verifikasi kredensial masuk (`login`), pembuatan Workspace pribadi otomatis bagi pengguna baru, pembaruan profil dan unggah avatar (`update_profile`, `upload_avatar`), serta penghancuran sesi aman (`logout`).
* **5.2.1.2 Component `SecurityAndRbacGuard` (`config/security.php`):** Menyediakan fungsi pembantu `requireAuth()`, `verifyCsrfToken()`, `requireWorkspaceRole($workspaceId, $allowedRoles)`, `requireBoardRole($boardId, $allowedRoles)`, dan `sanitizeOutput($text)` guna mencegah akses tidak sah (IDOR), CSRF, dan XSS.
* **5.2.1.3 Component `WorkspaceManager` (`api/workspaces.php`):** Menangani pembuatan Workspace tambahan, pembaruan metadata Workspace, pencarian pengguna berdasarkan username/email untuk undangan anggota, perubahan peran anggota (`admin` / `member`), serta pengeluaran anggota.

### **5.2.2 Domain Manajemen Board & Mesin Kanban**

* **5.2.2.1 Component `BoardAggregationService` (`api/boards.php`):** Mengambil seluruh struktur papan aktif (`lists`, `cards`, `board_labels`, `card_labels`, `card_members`, `checklist_summary`, `attachment_counts`, `comment_counts`, `custom_fields`, `custom_field_values`) menggunakan kueri terkelompok yang efisien tanpa *N+1 query*, serta menangani pembuatan papan dari 4 templat bawaan atau papan templat pengguna.
* **5.2.2.2 Component `KanbanPositionAndCardEngine` (`api/lists.php`, `api/cards.php`):** Mengelola operasi pembuatan, pengubahan judul, penyalinan, pengurutan otomatis, pengarsipan, dan perpindahan posisi List dan Card menggunakan *Fractional Indexing* (`(prevPos + nextPos) / 2.0`) dengan prosedur normalisasi ulang (`rebalancePositions`) saat presisi desimal menyempit di bawah `0.0001`.

### **5.2.3 Domain Kolaborasi & Detail Kartu**

* **5.2.3.1 Component `CardDetailService` (`api/card_details.php`):** Menangani pembaruan deskripsi Markdown, pemilihan sampul kartu (*Card Cover*), penyematan anggota dan label warna, pembuatan multi-checklist beserta konversi item checklist menjadi kartu baru di List yang sama, pengaturan *Start Date* dan *Due Date*, pengisian *Custom Fields*, pengaktifan status *Watch*, serta pencatatan komentar dan log aktivitas otomatis.
* **5.2.3.2 Component `SafeFileUploadService` (`api/attachments.php`):** Memvalidasi ukuran berkas (`<= 10 MB`), memeriksa MIME asli menggunakan `finfo_file()`, memblokir ekstensi berbahaya, menyimpan berkas dengan nama UUID acak ke `uploads/cards/{board_id}/`, serta mengelola lampiran tautan URL.

### **5.2.4 Domain Otomasi, Pencarian & Notifikasi**

* **5.2.4.1 Component `AutomationRuleEngine` (`api/automation.php`):** Mengevaluasi daftar aturan aktif (`teknoplan_automation_rules`) setiap kali terjadi pemicu `card_moved_to_list`, `card_created`, atau `checklist_completed`, lalu mengeksekusi aksi terkait di dalam transaksi database yang sama dan mencatat log sistem.
* **5.2.4.2 Component `SearchAndNotificationEngine` (`api/search_notif.php`):** Menjalankan kueri pencarian lintas seluruh papan yang boleh diakses pengguna serta mengelola pembacaan dan penandaan status baca notifikasi pada ikon lonceng navbar.

### **5.2.5 Domain Antarmuka Pengguna & Multi-View (`assets/js/`)**

* **5.2.5.1 Component `AppStoreAndShortcuts` (`assets/js/app.js`):** Mengelola state JSON papan di memori klien, pembungkus `fetch()` dengan injeksi otomatis `X-CSRF-Token`, sinkronisasi tema `teknoplan-theme` antar-tab `localStorage`, dan pengikatan pintasan keyboard (`N`, `F`, `Q`, `L`, `M`, `D`, `Space`, `Esc`, `/`).
* **5.2.5.2 Component `PointerDragDropEngine` (`assets/js/drag-drop.js`):** Mengimplementasikan interaksi seret-dan-lepas (*drag-and-drop*) berbasis Pointer Events yang mulus pada mouse desktop maupun layar sentuh seluler (`360x800`), dilengkapi *Optimistic UI* dan *rollback* otomatis bila permintaan API gagal.
* **5.2.5.3 Component `CardModalController` (`assets/js/card-modal.js`):** Mengendalikan dialog modal detail kartu dua kolom, pratinjau Markdown, interaksi centang item checklist real-time, pratinjau gambar lampiran, dan pengiriman komentar `@mention`.
* **5.2.5.4 Component `MultiViewAndFilterRenderer` (`assets/js/board-views.js`):** Merender papan aktif menjadi **Table View** terurut, **Calendar View** bulanan interaktif, dan **Dashboard View** (diagram batang & donat SVG murni tanpa pustaka chart eksternal), serta menjalankan penyaringan kartu instan berdasarkan kata kunci, anggota, label, dan status tenggat waktu.

# **Section 6 - Data Design**

## **6.1 Persistent/Static Data**

* **Dataset Relasional Shared DB (`teknoplan_*`):** Berpusat pada `teknoplan_users` dan `teknoplan_workspaces` yang berelasi 1-ke-banyak terhadap `teknoplan_boards`, `teknoplan_lists`, dan `teknoplan_cards`. Tabel `teknoplan_cards` berelasi 1-ke-banyak terhadap `teknoplan_checklists`, `teknoplan_attachments`, dan `teknoplan_comments_activities`, serta berelasi banyak-ke-banyak terhadap `teknoplan_users` (anggota & watchers), `teknoplan_board_labels`, dan `teknoplan_custom_fields`.
* **Static Configuration Data:** Konstanta 8 palet warna label standar `Design.md`, struktur 4 templat papan bawaan (*Manajemen Proyek Perangkat Lunak, Sprint Agile, Kalender Konten, Tugas Pribadi*), daftar putih tipe MIME unggahan yang diizinkan, serta peta pintasan keyboard.
* **Persisted Local File Data:** Berkas fisik lampiran kartu pada `htdocs/plan/uploads/cards/{board_id}/` dan foto avatar pengguna pada `htdocs/plan/uploads/avatars/`.

## **6.2 Transient/Dynamic Data**

* **State Memori Board di Klien (`window.TeknoplanState`):** Salinan objek JSON lengkap papan yang sedang dibuka di memori peramban untuk melayani penyaringan instan, pergantian *Multi-View*, dan pembaruan *Optimistic UI* tanpa permintaan jaringan berulang.
* **Sesi Server PHP (`$_SESSION`):** Menyimpan `user_id`, `username`, `full_name`, `avatar_url`, `csrf_token`, dan cap waktu aktivitas sesi.
* **Preferensi Lokal Peramban (`localStorage`):** Menyimpan `teknoplan-theme` (`light` / `dark`), status lipat sidebar Workspace, dan mode aksesibilitas pola label (*colorblind pattern*).

## **6.3 External Interface Data**

* **Masukan:** Permintaan HTTP `GET`/`POST` dari peramban pengguna berupa payload JSON (`application/json`) untuk mutasi papan/kartu dan `multipart/form-data` untuk unggahan berkas lampiran/avatar.
* **Keluaran:** Dokumen HTML kerangka halaman (`views/*.php`), respons JSON seragam (`{ "ok": true|false, "data": ..., "error": "..." }`), serta penyajian berkas lampiran untuk diunduh/ditampilkan.

## **6.4 Transformation of Data**

1. **Agregasi Pemuatan Board (`get_full`):** Baris relasional `teknoplan_lists`, `teknoplan_cards`, `teknoplan_card_labels`, `teknoplan_card_members`, agregasi jumlah item checklist selesai/total, jumlah lampiran, dan jumlah komentar -> digabungkan oleh `BoardAggregationService` menjadi pohon JSON terindeks berdasarkan `list_id` dan `card_id` -> dirender di klien menjadi kartu Kanban, baris Tabel, sel Kalender, atau grafik Dashboard SVG.
2. **Kalkulasi Posisi Drag-and-Drop (`Fractional Indexing`):**
   * Saat kartu disisipkan di paling atas List: `new_pos = first_card_pos / 2.0` (atau `1000.0` jika List kosong).
   * Saat kartu disisipkan di paling bawah List: `new_pos = last_card_pos + 1000.0`.
   * Saat kartu disisipkan di antara dua kartu (`prev_pos` dan `next_pos`): `new_pos = (prev_pos + next_pos) / 2.0`.
   * Jika `abs(next_pos - prev_pos) < 0.0001`: sistem menjalankan normalisasi ulang `1000.0, 2000.0, 3000.0, ...` untuk seluruh kartu di List tersebut.
3. **Evaluasi Status Warna Tenggat Waktu (`Due Date`):**
   * Jika `is_completed === true` -> Status **`completed`** (Lencana Hijau).
   * Jika `due_date < NOW()` -> Status **`overdue`** (Lencana Merah `#d9141d`).
   * Jika `due_date <= NOW() + 24 jam` -> Status **`due_soon`** (Lencana Kuning `#e6a817`).
   * Selain itu -> Status **`upcoming`** (Lencana Netral sekunder).

# **Section 7 - User Interface Design**

## **7.1 User Interface Design Overview**

Antarmuka TEKNOPLAN mematuhi penuh panduan visual pada `Design.md` agar menyatu harmonis dengan ekosistem portal **Teknotama** (`teknotama.com/games`):

* **Palet Warna Terang & Gelap:**
  * **Mode Terang (Default):** Latar halaman `#e9e4e5`, kartu tugas & modal `#fffafa`, kolom List & sidebar `#e3d3d6`, garis tepi `#b6a8aa`, teks utama `#161616`, teks sekunder `#68595c`, dan aksen utama Rose `#ce7c8a`.
  * **Mode Gelap:** Latar halaman `#17181c`, kartu tugas & modal `#202127`, kolom List & sidebar `#292a31`, garis tepi `#393b43`, teks utama `#f3f4f6`, teks sekunder `#a4a6ae`, dan aksen utama Rose muda `#e09aa6`.
* **Tipografi & Kebijakan Tanpa Emoji:** Judul halaman dan papan memakai `Bahnschrift / 'Arial Narrow'`, deskripsi kartu memakai `Georgia`, dan kode ID kartu, rasio progres checklist, serta pintasan keyboard memakai font `monospace` dengan `tabular-nums`. Seluruh ikon antarmuka wajib memakai vektor SVG inline tanpa satu pun karakter emoji.
* **Responsivitas & Pintasan Keyboard:** Pada desktop (`1920x1080`), kanvas Kanban bergulir horizontal dengan kolom List tetap selebar `272px`; pada perangkat seluler (`360x800`), kolom List menyesuaikan lebar layar dengan *scroll snap* halus dan tombol menu pindah kartu cepat. Pintasan keyboard aktif pada papan meliputi `N` (kartu baru), `F` (filter), `Q` (kartu saya), `L` (label), `M` (anggota), `D` (tanggal), `Space` (tugaskan diri sendiri), `/` (pencarian global), dan `Esc` (tutup modal/drawer).

## **7.2 User Interface Navigation Flow**

* **Alur Autentikasi & Workspace:** `/login` (atau `/register`) -> `/dashboard` (Beranda Workspace: *Starred Boards*, *Recent Boards*, daftar Workspace, Galeri Template) -> `[Cabang 1: Klik Board -> /board/{slug}]` | `[Cabang 2: Klik Buat Board / Pilih Template -> Modal Buat Board -> /board/{slug}]` | `[Cabang 3: Kelola Anggota Workspace]` | `[Cabang 4: /profile (Pengaturan Akun & Ubah Kata Sandi)]`.
* **Alur Kerja di Halaman Board (`/board/{slug}`):** Kanvas Kanban (`Board View`) -> `[Cabang 1: Klik Kartu -> Card Detail Modal 2 Kolom (Deskripsi, Anggota, Label, Checklist, Dates, Upload, Custom Fields, Komentar)]` | `[Cabang 2: View Switcher -> Table View / Calendar View / Dashboard View]` | `[Cabang 3: Filter Bar (F) / Pencarian Global (/)]` | `[Cabang 4: Menu Drawer Kanan -> Ganti Latar Belakang, Kelola Label, Custom Fields, Automation Rules, Arsip Kartu/List]`.

## **7.3 Use Cases / User Function Description**

| Kode UC | Nama Fungsi | Aktor | Kondisi Awal | Alur Interaksi Utama | Kondisi Akhir & Penanganan Error |
| :---- | :---- | :---- | :---- | :---- | :---- |
| UC-01 | Registrasi, Login & Pengaturan Profil | Pengguna | Belum memiliki sesi aktif; berada di `/login` atau `/register`. | 1. Pengguna mengisi username, email, dan kata sandi (minimal 8 karakter). 2. Sistem memvalidasi keunikan akun dan membuat Workspace pribadi awal. 3. Pengguna dapat memperbarui nama, avatar, atau kata sandi di `/profile`. | Sesi login terenkripsi aktif dan pengguna diarahkan ke `/dashboard`; jika kredensial tidak cocok, pesan kesalahan ramah tampil tanpa membocorkan detail akun. |
| UC-02 | Kelola Workspace & Buat Board | Admin / Member | Pengguna sudah masuk di `/dashboard`. | 1. Pengguna membuat Workspace baru atau mengundang anggota lewat username/email. 2. Pengguna klik "Buat Board", mengisi judul, latar belakang, visibilitas, atau memilih templat. | Workspace dan Board tersimpan di tabel `teknoplan_*`; pembuat otomatis berstatus Admin Board dan diarahkan ke `/board/{slug}`. |
| UC-03 | Atur Peran Anggota & Favorit Board | Admin Board | Berada pada halaman `/board/{slug}`. | 1. Admin membuka modal "Bagikan", menambahkan anggota, dan mengatur perannya (`Admin`, `Member`, `Observer`). 2. Pengguna mengklik ikon bintang pada header papan untuk menandai favorit. | Hak akses langsung berlaku di sisi server; anggota `Observer` hanya melihat tampilan baca tanpa tombol ubah/geser. |
| UC-04 | Kelola Kolom List & Drag-and-Drop Card | Admin / Member | Berada pada tampilan `Board View`. | 1. Pengguna menambah List baru atau membuat Card pada List tertentu. 2. Pengguna menyeret Card ke urutan atau List lain (atau menggeser urutan List). | Posisi desimal baru dihitung dan disimpan ke database; log aktivitas tercatat otomatis. Jika gagal koneksi VPS, kartu kembali ke posisi semula (*rollback*). |
| UC-05 | Edit Detail Kartu, Checklist & Dates | Admin / Member | Modal Detail Kartu terbuka. | 1. Pengguna menulis deskripsi, memilih sampul kartu, menyematkan anggota & label warna, menambah multi-checklist, serta mengatur *Start/Due Date*. | Bilah progres checklist dan lencana status warna tenggat waktu langsung terbarui pada tampilan depan kartu di papan. |
| UC-06 | Unggah Lampiran & Komentar `@Mention` | Admin / Member | Modal Detail Kartu terbuka. | 1. Pengguna mengunggah berkas (`<= 10 MB`) atau menempelkan tautan URL, mengisi *Custom Fields*, dan mengirim komentar dengan `@username`. | Berkas tersimpan aman di `uploads/cards/{board_id}/` setelah lolos cek MIME; pengguna yang disebut menerima notifikasi di ikon lonceng navbar. |
| UC-07 | Beralih ke Table, Calendar & Dashboard View | Semua Peran | Berada di `/board/{slug}`. | 1. Pengguna memilih mode tampilan pada *View Switcher* di header Board (*Board, Table, Calendar, Dashboard*). | Antarmuka langsung merender ulang state papan menjadi tabel terurut, kalender tenggat waktu, atau grafik SVG tanpa memuat ulang halaman. |
| UC-08 | Filter Kartu & Pencarian Global | Semua Peran | Berada di `/board/{slug}` atau `/dashboard`. | 1. Pengguna menekan `F` untuk menyaring kartu berdasarkan kata kunci, label, anggota, atau status tenggat, atau menekan `/` untuk pencarian global lintas papan. | Hanya kartu yang memenuhi kriteria filter yang ditampilkan; klik "Reset Filter" mengembalikan seluruh kartu secara instan. |
| UC-09 | Konfigurasi Aturan Otomasi (Rule Engine) | Admin Board | Membuka menu Otomasi di `/board/{slug}`. | 1. Admin memilih pemicu (misal: *Kartu dipindah ke List "Done"*) dan aksi otomatis (misal: *Tandai Due Date Selesai*). 2. Admin menyimpan dan mengaktifkan aturan. | Setiap kali kartu dipindahkan ke List "Done", sistem otomatis mengeksekusi aksi terkait dan mencatatnya pada log aktivitas kartu. |
| UC-10 | Kelola Arsip & Pulihkan Item | Admin / Member | Berada di `/board/{slug}`. | 1. Pengguna mengarsipkan kartu atau kolom List yang sudah tidak aktif. 2. Pengguna membuka panel Arsip di menu drawer kanan dan menekan "Pulihkan". | Item terarsip tersembunyi dari kanvas utama tanpa kehilangan data lampiran/komentar dan dapat dikembalikan ke papan kapan saja. |

# **Section 8 - Other Interfaces**

## **8.1 Internal PHP JSON REST API (`api/*.php`)**

Seluruh komunikasi asinkron antara peramban dan backend PHP menggunakan format JSON terstandar (`Content-Type: application/json`) dengan struktur respons seragam `{ "ok": true|false, "data": ..., "error": "..." }`:

| Endpoint & Action | Method | Payload / Parameter Utama | Peran Minimum | Deskripsi Fungsi |
| :---- | :---- | :---- | :---- | :---- |
| `api/auth.php?action=register` | `POST` | `username`, `email`, `full_name`, `password` | Publik (Guest) | Mendaftarkan akun baru, membuat Workspace default, dan memulai sesi login |
| `api/auth.php?action=login` | `POST` | `identity` (email/username), `password` | Publik (Guest) | Memverifikasi kredensial, meregenerasi session ID, dan menerbitkan CSRF token |
| `api/auth.php?action=update_profile` | `POST` | `full_name`, `current_password`, `new_password` | Authenticated | Memperbarui profil dan kata sandi pengguna aktif |
| `api/workspaces.php?action=create` | `POST` | `name`, `description` | Authenticated | Membuat Workspace baru dan menetapkan pembuat sebagai `admin` |
| `api/workspaces.php?action=invite_member` | `POST` | `workspace_id`, `identity`, `role` | Workspace Admin | Mengundang pengguna terdaftar ke Workspace |
| `api/boards.php?action=get_full` | `GET` | `slug` atau `id` | Board Observer+ | Mengambil seluruh struktur List, Card, Label, Anggota, Checklist, dan Custom Fields |
| `api/boards.php?action=create` | `POST` | `workspace_id`, `title`, `visibility`, `bg_type`, `bg_value`, `template_id` | Workspace Member+ | Membuat Board baru (kosong atau menyalin dari Board Template) |
| `api/boards.php?action=manage_member` | `POST` | `board_id`, `user_id`, `role` (`admin`/`member`/`observer`/`remove`) | Board Admin | Mengundang, mengubah peran, atau mengeluarkan anggota Board |
| `api/lists.php?action=create` / `move` | `POST` | `board_id`, `title` / `list_id`, `new_position` | Board Member+ | Membuat kolom List baru atau memperbarui posisi horizontal List |
| `api/cards.php?action=create` / `move` | `POST` | `board_id`, `list_id`, `title` / `card_id`, `target_list_id`, `new_position` | Board Member+ | Membuat kartu baru atau memindahkan posisi kartu (*drag-and-drop*) + pemicu otomasi |
| `api/card_details.php?action=toggle_check_item` | `POST` | `item_id`, `is_checked` | Board Member+ | Mencentang/membatalkan item checklist dan mengevaluasi aturan selesai |
| `api/card_details.php?action=add_comment` | `POST` | `card_id`, `content` | Board Observer+ | Menambahkan komentar diskusi pada kartu dan mengirim notifikasi `@mention` |
| `api/attachments.php?action=upload_file` | `POST` | `Multipart`: `card_id`, `file` (maks 10 MB) | Board Member+ | Memvalidasi MIME berkas, menyimpan ke `uploads/cards/`, dan mencatat lampiran |
| `api/automation.php?action=save_rule` | `POST` | `board_id`, `name`, `trigger_type`, `trigger_config`, `action_type`, `action_config` | Board Admin | Menyimpan atau memperbarui aturan otomatisasi papan (`Trigger -> Action`) |
| `api/search_notif.php?action=global_search` | `GET` | `q` (kata kunci minimal 2 karakter) | Authenticated | Mencari kartu dan papan lintas seluruh Workspace yang dapat diakses pengguna |

## **8.2 Autentikasi Session PHP, CSRF Protection & Matriks RBAC**

* **Pengamanan Sesi & CSRF:** PHP dikonfigurasi dengan `session.use_strict_mode = 1`, `cookie_httponly = 1`, `cookie_samesite = 'Lax'`, dan `Secure` aktif otomatis saat diakses lewat HTTPS. Setiap sesi menghasilkan `$_SESSION['csrf_token']` 32-byte acak (`random_bytes(32)`) yang wajib dikirimkan oleh klien melalui header HTTP `X-CSRF-Token` pada setiap permintaan mutasi (`POST/PUT/PATCH/DELETE`).
* **Matriks Hak Akses Peran (RBAC):**

| Tindakan / Fitur | Board Admin | Board Member | Board Observer | Pengunjung Non-Login |
| :---- | :---: | :---: | :---: | :---: |
| Melihat Board Visibilitas `public` (Mode Baca) | Ya | Ya | Ya | Ya (Hanya Baca) |
| Melihat Board Visibilitas `private` / `workspace` | Ya | Ya | Ya | Ditolak (Redirect Login) |
| Mengirim Komentar Diskusi pada Kartu | Ya | Ya | Ya | Ditolak |
| Membuat, Mengedit, Menggeser (`Drag-and-Drop`) Card & List | Ya | Ya | Ditolak | Ditolak |
| Mengelola Checklist, Label Kartu, Tanggal, & Unggah Lampiran | Ya | Ya | Ditolak | Ditolak |
| Mengundang Anggota Board, Ubah Peran, & Ubah Visibilitas | Ya | Ditolak | Ditolak | Ditolak |
| Mengelola Custom Fields, Automation Rules, & Tutup Board | Ya | Ditolak | Ditolak | Ditolak |

## **8.3 Koneksi Shared Database (`games`) & Keamanan Penyimpanan File VPS**

* **Lapisan Koneksi Database (`config/database.php`):** Membaca konfigurasi dari `config/env.php` yang menunjuk ke basis data yang sama dengan portal **Teknogames** (`games`). Mendukung driver `PDO pgsql` (koneksi langsung PostgreSQL Supabase), antarmuka HTTP PostgREST Supabase (menggunakan ekstensi `cURL` bawaan PHP bila port PostgreSQL dibatasi firewall VPS), maupun fallback `PDO mysql`. Seluruh kueri wajib menggunakan parameter terikat (*Prepared Statements*).
* **Isolasi & Keamanan Folder `htdocs/plan/`:**
  * Berkas `.htaccess` di root `htdocs/plan/` memblokir akses HTTP langsung ke direktori `config/`, `sql/`, serta file dokumentasi internal (`.md`), dan mengarahkan seluruh rute bersih ke `index.php`.
  * Berkas `.htaccess` di `htdocs/plan/uploads/` menonaktifkan eksekusi mesin skrip server (`php_flag engine off`) sehingga berkas unggahan pengguna tidak pernah dapat dieksekusi sebagai kode PHP.

# **Section 9 - Extra Design Features / Outstanding Issues**

## **9.1 Extra Design Features**

* **Fractional Indexing dengan Auto-Rebalance:** Menjaga operasi *drag-and-drop* tetap konstan (`O(1)` update 1 baris database per perpindahan) sekaligus mencegah kehabisan presisi *floating-point* melalui normalisasi ulang otomatis saat jarak posisi `< 0.0001`.
* **Optimistic UI dengan Error Rollback:** Memberikan respons pergerakan kartu dan pencentangan checklist seketika (`< 50 ms`) di peramban sebelum respons PHP selesai, serta otomatis mengembalikan tampilan semula apabila terjadi gangguan koneksi server VPS.
* **Asset Cache-Busting Terpusat:** Memudahkan pembaruan berkas CSS/JS melalui FileZilla ke `htdocs` dengan menyematkan parameter versi otomatis (`?v=<?= APP_VERSION ?>`) dari `config/env.php`.

## **9.2 Out-of-Scope (Versi 1.0)**

1. Aplikasi mobile native terpisah untuk platform Android maupun iOS (perangkat seluler mengakses antarmuka web responsif).
2. Proses kompilasi frontend berbasis Node.js, Webpack, Vite, atau Next.js.
3. Integrasi OAuth dan konektor pihak ketiga eksternal (Slack, Jira, GitHub, Google Drive).
4. Fitur panggilan video atau audio bawaan di dalam papan proyek.

## **9.3 Outstanding Issues (Hal yang Perlu Dikonfirmasi Sebelum Implementasi Kode)**

| No | Poin yang Perlu Dikonfirmasi | Dampak pada Implementasi | Rencana Tindak Lanjut |
| :---- | :---- | :---- | :---- |
| 1 | Jalur koneksi dari server PHP VPS ke basis data `games` (apakah VPS mengakses **Supabase PostgreSQL** milik `games` via `PDO pgsql` / REST API, atau menggunakan **MySQL/MariaDB** lokal di VPS) | Menentukan driver default pada `config/database.php` dan dialek SQL awal yang dieksekusi. | Sediakan skrip `sql/teknoplan_schema.sql` kompatibel PostgreSQL (Supabase) sebagai standar utama ekosistem `games`, beserta opsi adapter `PDO mysql` di `config/database.php`. |
| 2 | Nama sub-direktori final di dalam `htdocs` VPS (apakah `teknotama.com/plan` atau `teknotama.com/teknoplan`) | Menentukan nilai `RewriteBase` pada `.htaccess` dan konstanta `APP_BASE_PATH` di `config/env.php`. | Gunakan konstanta terpusat `APP_BASE_PATH` di `config/env.php` sehingga cukup diubah di satu baris saat unggah via FileZilla. |

# **Section 10 - References**

1. User Requirements Specification (URS) TEKNOPLAN v1.0, 14 Desember 2026.
2. Software Requirements Specification (SRS) TEKNOPLAN v1.0, 14 Desember 2026.
3. Product Specification (`spec.md`) & Technical Plan (`plan.md`) TEKNOPLAN v1.0, 14 Desember 2026.
4. Panduan Desain Teknoplan (`Design.md`) — Acuan Identitas Visual Ekosistem Teknotama.
5. IEEE Std 1016-2009, IEEE Standard for Information Technology—Systems Design—Software Design Descriptions.
6. IEEE Std 830-1998, IEEE Recommended Practice for Software Requirements Specifications.
7. Dokumentasi Resmi PHP 8.1+ (PDO, Session Security, Fileinfo), Apache HTTP Server (`mod_rewrite` & `.htaccess`), dan PostgreSQL / Supabase.

# **Section 11 - Glossary**

| Istilah / Singkatan | Definisi |
| :---- | :---- |
| SDD | Software Design Document — Dokumen cetak biru arsitektur, struktur 19 tabel data, domain, antarmuka API, dan keamanan perangkat lunak. |
| SRS | Software Requirements Specification — Dokumen spesifikasi teknis kebutuhan fungsional dan non-fungsional perangkat lunak. |
| URS | User Requirements Specification — Dokumen spesifikasi kebutuhan dari sudut pandang pengguna akhir. |
| Spec-Driven Development | Metodologi pengembangan perangkat lunak berbasis 7 tahapan terstruktur (`constitution -> specify -> clarify -> plan -> tasks -> analyze -> implement`). |
| htdocs | Direktori root publik pada server web Apache di VPS tempat berkas PHP diunggah langsung menggunakan FileZilla. |
| Fractional Indexing | Teknik penomoran urutan berbasis bilangan pecahan/desimal (`1000.0`, `1500.0`, `2000.0`) untuk meminimalkan pembaruan baris database saat *drag-and-drop*. |
| RBAC | Role-Based Access Control — Pembatasan hak akses fitur berdasarkan peran pengguna (`admin`, `member`, `observer`). |
| Optimistic UI | Pola antarmuka yang langsung memperbarui tampilan layar saat pengguna berinteraksi sebelum konfirmasi server selesai diterima. |
| Zero-Emoji Policy | Standar desain Teknotama yang melarang karakter emoji pada antarmuka web maupun laporan dan mewajibkan penggunaan ikon vektor SVG. |