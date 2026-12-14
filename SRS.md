# **SOFTWARE REQUIREMENTS SPECIFICATION (SRS)**

TEKNOPLAN — Aplikasi Manajemen Proyek & Kolaborasi Kanban Mandiri

| Atribut | Keterangan |
| :---- | :---- |
| Nama Perangkat Lunak | TEKNOPLAN — Aplikasi Manajemen Proyek & Kolaborasi Kanban Mandiri |
| Versi Dokumen | 1.0 (Acuan Spec-Driven Development untuk Implementasi PHP Modular) |
| Tanggal | 14 Desember 2026 |
| Penyusun | Tim Pengembangan Teknotama |
| Pengguna Utama | Multi-User (Workspace Admin, Board Member, dan Observer) |
| Dokumen Acuan | User Requirements Specification (URS) TEKNOPLAN v1.0 & `Design.md` |

# **Daftar Isi**

* 1.0 Introduction (1.1 Purpose, 1.2 Scope of Product, 1.3 Definitions, Acronyms, and Abbreviations, 1.4 References, 1.5 Overview)
* 2.0 General Description (2.1 Product Perspective, 2.2 Product Functions, 2.3 User Characteristics, 2.4 General Constraints, 2.5 Assumptions and Dependencies)
* 3.0 Specific Requirements (3.1 Functional Requirements, 3.2 Performance Requirements, 3.3 Design Constraints, 3.4 Security Requirements, 3.5 Reliability)

# **1.0 Introduction**

## **1.1 Purpose**

Dokumen Software Requirements Specification (SRS) ini mendefinisikan spesifikasi kebutuhan perangkat lunak secara rinci—baik fungsional maupun non-fungsional—untuk sistem **TEKNOPLAN**. Dokumen ini menjadi acuan teknis resmi bagi pengembang dan agen AI dalam membangun aplikasi web manajemen proyek berbasis **PHP** dan **Vanilla JavaScript** yang di-deploy langsung ke folder `htdocs` pada server VPS serta terhubung ke basis data bersama ekosistem Teknogames.

## **1.2 Scope of Product**

TEKNOPLAN adalah aplikasi web manajemen proyek bergaya papan Kanban (paritas fitur Trello) yang berjalan mandiri tanpa proses kompilasi *build* frontend. Kapabilitas utamanya meliputi:

* Sistem autentikasi pengguna penuh (*Register, Login, Logout*, manajemen sesi PHP aman, dan profil pengguna).
* Pengelolaan multi-workspace dan multi-board lengkap dengan kontrol hak akses berbasis peran (*Admin, Member, Observer*), pengaturan visibilitas board, fitur favorit (*Starred*), serta arsip board/list/kartu.
* Papan Kanban interaktif dengan pengurutan *drag-and-drop* berbasis *Fractional Indexing* (LexoRank/Float) untuk List dan Card, lengkap dengan panel detail kartu (deskripsi Markdown, anggota, label warna, multi-checklist dengan bilah progres, tanggal mulai & tenggat waktu, lampiran berkas/tautan, sampul kartu, *Custom Fields*, dan komentar/log aktivitas).
* Tampilan alternatif (**Table View**, **Calendar View**, dan **Dashboard Analytics**), templat board/kartu, pencarian global & filter instan, pintasan keyboard, notifikasi dalam aplikasi, serta otomatisasi aturan sederhana (*Trigger -> Action*).

## **1.3 Definitions, Acronyms, and Abbreviations**

| Istilah / Singkatan | Definisi |
| :---- | :---- |
| SRS | Software Requirements Specification — Dokumen spesifikasi kebutuhan teknis perangkat lunak. |
| URS | User Requirements Specification — Dokumen spesifikasi kebutuhan pengguna akhir. |
| VPS / htdocs | Virtual Private Server dengan direktori root publik server web Apache (`htdocs`) tempat file PHP diunggah langsung via FileZilla. |
| Fractional Indexing | Metode penomoran posisi urutan item menggunakan bilangan desimal/pecahan (`DOUBLE PRECISION`, misal `1000.0`, `2000.0`, tengahnya `1500.0`) agar perpindahan posisi saat *drag-and-drop* hanya memperbarui 1 baris data. |
| RBAC | Role-Based Access Control — Pengendalian hak akses pengguna berdasarkan peran (`admin`, `member`, `observer`). |
| CSRF | Cross-Site Request Forgery — Serangan pemalsuan permintaan lintas situs yang dicegah menggunakan token acak per sesi pada setiap mutasi API. |
| Shared DB | Penggunaan satu instans basis data yang sama dengan portal `games` (Supabase PostgreSQL / PDO) dengan isolasi nama tabel menggunakan prefix `teknoplan_*`. |

## **1.4 References**

1. IEEE Std 830-1998, IEEE Recommended Practice for Software Requirements Specifications.
2. User Requirements Specification (URS) TEKNOPLAN v1.0 (14 Desember 2026).
3. Panduan Desain Teknoplan (`Design.md`) — Standar Tema Terang/Gelap, Tipografi, dan Zero-Emoji Policy.
4. Dokumentasi Resmi PHP 8.1+ (PDO, Sessions, File Upload Security), Apache `.htaccess` URL Rewriting, dan PostgreSQL / Supabase REST API.

## **1.5 Overview**

Dokumen ini terbagi dalam tiga bab utama: Bab 1.0 (*Introduction*) menjelaskan tujuan, ruang lingkup, dan istilah teknis; Bab 2.0 (*General Description*) memaparkan perspektif arsitektur PHP tanpa *build step*, fungsi produk, karakteristik pengguna multi-peran, dan batasan server VPS; Bab 3.0 (*Specific Requirements*) merinci spesifikasi `SRS-001` hingga `SRS-050` yang terpetakan ke URS.

# **2.0 General Description**

## **2.1 Product Perspective**

TEKNOPLAN dirancang sebagai aplikasi web modular berbasis PHP yang dapat langsung dieksekusi oleh server web Apache/Nginx pada VPS tanpa ketergantungan pada Node.js atau proses kompilasi aset:

* **Lapisan Presentasi (Frontend Vanilla JS + CSS Custom Properties):** Menggunakan HTML5 semantik, CSS dengan variabel tema terang/gelap (`Design.md`), ikon SVG inline, serta modul JavaScript ES6+ murni (`assets/js/`) untuk interaksi *drag-and-drop*, modal detail kartu, penyaringan instan, dan render multi-view.
* **Lapisan Aplikasi & API (Backend PHP 8.1+):** Terdiri atas perutean halaman bersih (`index.php` + `.htaccess`), pengelolaan sesi autentikasi (`$_SESSION`), validasi RBAC/CSRF, penanganan unggahan berkas lokal (`uploads/`), serta titik akhir JSON REST API (`api/*.php`) untuk pembaruan papan tanpa muat ulang halaman (*AJAX / Fetch API*).
* **Lapisan Basis Data (Shared Database dengan `games`):** Terhubung ke basis data yang sama dengan portal Teknogames (instans Supabase PostgreSQL melalui adapter database terpusat `config/database.php` dengan dukungan PDO `pgsql`/REST maupun fallback PDO `mysql`), di mana seluruh tabel Teknoplan diberi awalan `teknoplan_*` agar terisolasi sepenuhnya dari tabel game.

## **2.2 Product Functions**

1. Autentikasi Akun Pengguna, Manajemen Profil, & Pengendalian Sesi Aman.
2. Manajemen Multi-Workspace, Multi-Board, Undangan Anggota, & Kontrol Hak Akses (RBAC).
3. Papan Kanban Interaktif (*Drag-and-Drop* List & Card, *Fractional Indexing*, Arsip, & Templat).
4. Panel Detail Kartu Lengkap (Deskripsi Markdown, Anggota, Label Warna, Multi-Checklist, Start/Due Date, Lampiran, Sampul Kartu, Custom Fields, Komentar, & Log Aktivitas).
5. Tampilan Multi-View (Board, Table, Calendar, Dashboard), Pencarian Global, Filter Cepat, Pintasan Keyboard, Notifikasi, & Otomasi Aturan (*Rule Engine*).

## **2.3 User Characteristics**

| Tipe Pengguna | Karakteristik | Tingkat Keahlian Teknis | Pengaruh terhadap Desain Sistem |
| :---- | :---- | :---- | :---- |
| Workspace / Board Admin | Membuat ruang kerja dan papan proyek, mengatur visibilitas, mengundang anggota, mengelola label/custom fields/otomasi. | Menengah | Membutuhkan kontrol konfigurasi board yang lengkap dalam menu drawer kanan dan manajemen anggota yang jelas. |
| Board Member (Kolaborator) | Membuat dan menggeser kartu tugas, mengisi checklist, mengunggah lampiran, memperbarui tenggat waktu, dan berdiskusi di komentar. | Pemula hingga Menengah | Membutuhkan antarmuka *drag-and-drop* intuitif, pintasan keyboard cepat, dan umpan balik penyimpanan instan tanpa reload halaman. |
| Observer (Viewer) | Pemangku kepentingan atau klien yang memantau progres proyek dan memberi masukan komentar tanpa mengubah struktur papan. | Pemula | Seluruh kontrol mutasi (geser kartu, hapus list, ubah pengaturan) otomatis disembunyikan/dikunci di UI dan ditolak oleh API. |

## **2.4 General Constraints**

1. **Zero Build-Step Deployment:** Dilarang menggunakan pustaka atau *framework* yang mewajibkan proses `npm run build` sebelum unggah via FileZilla ke `htdocs`. Seluruh berkas `.php`, `.css`, dan `.js` harus langsung siap jalan saat disalin ke VPS.
2. **Isolasi Basis Data Bersama (`games`):** Seluruh tabel database wajib menggunakan prefix `teknoplan_*` dan skrip migrasi SQL tidak boleh mengubah, menghapus, atau mengunci tabel milik portal Teknogames (`cms_settings`, `werewolf_rooms`, `undercover_rooms`, `chess_rooms`, dll.).
3. **Standar Visual (`Design.md`) & Zero-Emoji:** Wajib menerapkan palet warna terang (`#e9e4e5` / `#fffafa` / `#e3d3d6` / `#ce7c8a`) dan gelap (`#17181c` / `#202127` / `#292a31` / `#e09aa6`), key tema `teknoplan-theme`, serta 100% ikon vektor SVG tanpa karakter emoji.
4. **Kompatibilitas Lingkungan Server:** Berjalan optimal pada PHP 8.1+ dengan ekstensi standar (`pdo`, `pdo_pgsql` / `curl`, `json`, `mbstring`, `fileinfo`) dan Apache `mod_rewrite`.

## **2.5 Assumptions and Dependencies**

1. Server VPS memiliki direktori `htdocs` dengan izin tulis (*write permission*) pada sub-folder `plan/uploads/` untuk menyimpan file lampiran kartu dan avatar pengguna.
2. Kredensial koneksi basis data yang sama dengan proyek `games` tersedia dan disimpan di berkas konfigurasi sensitif `config/env.php` yang diproteksi oleh `.htaccess` agar tidak dapat diakses publik melalui HTTP.
3. Peramban klien mendukung standar ES6+, Fetch API, Pointer Events / HTML5 Drag-and-Drop API, dan `localStorage`.

# **3.0 Specific Requirements**

## **3.1 Functional Requirements**

### **3.1.1 Autentikasi, Manajemen Pengguna & Workspace**

* **SRS-001 (UR-001):** Sistem harus menyediakan halaman registrasi (`/register`) dan masuk (`/login`) dengan validasi email unik, username unik, serta panjang kata sandi minimal 8 karakter.
* **SRS-002 (UR-001):** Sistem harus menyediakan halaman pengaturan profil (`/profile`) agar pengguna dapat memperbarui nama lengkap, avatar (unggah gambar `.jpg/.png/.webp` atau avatar inisial otomatis), serta mengganti kata sandi dengan verifikasi kata sandi lama.
* **SRS-003 (UR-002):** Sistem harus memungkinkan pengguna membuat satu atau lebih **Workspace** (nama, slug unik, deskripsi) dan otomatis menetapkan pembuatnya sebagai `admin` Workspace.
* **SRS-004 (UR-002):** Admin Workspace harus dapat mengundang pengguna terdaftar ke dalam Workspace menggunakan email atau username, mengubah peran anggota (`admin` / `member`), dan mengeluarkan anggota dari Workspace.

### **3.1.2 Pengelolaan Board, Hak Akses & Multi-View**

* **SRS-005 (UR-003):** Pengguna harus dapat membuat **Board** baru di dalam Workspace dengan judul, deskripsi opsional, pilihan latar belakang (warna solid, gradasi tema Teknoplan, atau gambar `.webp`), dan tingkat visibilitas (`private`, `workspace`, `public`).
* **SRS-006 (UR-003):** Sistem harus menyediakan fitur **Starred Boards** (menandai/melepas bintang favorit per pengguna), pencatatan riwayat **Recent Boards**, serta mekanisme **Close Board** (arsip board) yang dapat dibuka kembali (*Reopen*) atau dihapus permanen oleh Admin Board.
* **SRS-007 (UR-004):** Admin Board harus dapat menambahkan anggota langsung ke Board dengan peran `admin`, `member`, atau `observer`, di mana pengguna berstatus `observer` hanya dapat melihat isi board dan mengirim komentar tanpa hak memindahkan atau mengubah kartu/list.
* **SRS-008 (UR-014):** Halaman Board harus menyediakan pengalih tampilan (*View Switcher*) tanpa pindah halaman untuk 4 mode tampilan:
  1. **Board View:** Kolom List horizontal dengan kartu vertikal.
  2. **Table View:** Daftar seluruh kartu aktif dalam format tabel dengan pengurutan kolom (Judul, List, Label, Anggota, Tenggat Waktu).
  3. **Calendar View:** Grid kalender bulanan/mingguan yang memetakan kartu berdasarkan `due_date`, memungkinkan pengguna mengklik tanggal untuk menambah kartu baru pada tanggal tersebut.
  4. **Dashboard View:** Ringkasan metrik visual (jumlah kartu per List, distribusi kartu per Label, beban kartu per Anggota, dan jumlah kartu *Overdue* vs *Completed*) menggunakan SVG chart ringan tanpa library eksternal berat.
* **SRS-009 (UR-015):** Sistem harus menyediakan galeri **Board Templates** bawaan (minimal 4 templat: *Manajemen Proyek Perangkat Lunak, Sprint Agile, Kalender Konten, Tugas Pribadi*) dan kemampuan menyimpan board milik pengguna sebagai templat baru (*Create Board from Template* menyalin seluruh struktur List, Label, Checklist, dan Card Template).

### **3.1.3 Operasi List, Card & Drag-and-Drop**

* **SRS-010 (UR-005):** Pengguna (`admin`/`member`) harus dapat menambah **List** baru pada Board, mengubah judul List secara *inline* saat diklik, menyalin List beserta seluruh kartunya (*Copy List*), mengurutkan kartu di dalam List (berdasarkan *Due Date*, *Tanggal Dibuat*, atau *Abjad*), memindahkan seluruh kartu ke List lain, dan mengarsipkan List.
* **SRS-011 (UR-005, UR-006):** Sistem harus mendukung pengurutan ulang posisi **List** secara horizontal dan pemindahan **Card** baik di dalam List yang sama maupun lintas List menggunakan interaksi *drag-and-drop* (mouse dan sentuhan) yang menghitung nilai posisi desimal tengah (*Fractional Indexing*: `(prevPos + nextPos) / 2`) serta menyediakan menu dropdown *"Pindahkan"* sebagai alternatif non-drag.
* **SRS-012 (UR-006):** Pengguna harus dapat membuat kartu baru secara cepat dari tombol `+ Tambah kartu` di bagian bawah atau atas List, menyalin kartu (*Copy Card* dengan opsi memilih komponen yang disalin seperti checklist/label/lampiran), memindahkan kartu ke Board lain, mengarsipkan kartu (*Archive*), dan memulihkannya (*Send to Board*).
* **SRS-013 (UR-015):** Pengguna harus dapat menandai sebuah kartu sebagai **Card Template** (`is_template = true`) sehingga muncul tombol *"Buat kartu dari templat"* di dalam List untuk menggandakan struktur deskripsi, label, dan checklist templat tersebut dalam satu klik.

### **3.1.4 Panel Detail Kartu, Kolaborasi, Pencarian & Otomasi**

* **SRS-014 (UR-007):** Mengklik kartu harus membuka panel modal detail kartu yang memuat judul (*inline-editable*), informasi lokasi List, tombol *Watch* (ikuti notifikasi kartu), dan editor deskripsi dengan dukungan pemformatan dasar (paragraf, daftar poin/angka, teks tebal/miring, tautan URL aman, dan blok kode).
* **SRS-015 (UR-007):** Pengguna harus dapat menetapkan satu atau beberapa anggota Board ke dalam kartu (*Card Members*) serta memilih **Card Cover** (warna solid atau gambar lampiran dengan mode tampilan *header* atas atau *full card*).
* **SRS-016 (UR-008):** Pengguna harus dapat mengelola daftar **Board Labels** (mengubah nama teks pada setiap warna label serta menambah label warna baru) dan memasang beberapa label sekaligus pada sebuah kartu.
* **SRS-017 (UR-009):** Pengguna harus dapat menambahkan satu atau lebih **Checklist** berjudul khusus di dalam kartu, menambah item checklist, menandai item selesai/belum selesai, menggeser urutan item, menghapus item, mengonversi item menjadi kartu baru di List yang sama, serta melihat bilah progres persentase otomatis pada modal maupun lencana kartu depan.
* **SRS-018 (UR-010):** Pengguna harus dapat mengatur **Start Date** dan **Due Date** (tanggal & pukul) pada kartu serta mencentang status selesai (`is_completed`), dengan perhitungan status warna otomatis di UI: Hijau (`Selesai`), Kuning (`Jatuh tempo dalam <= 24 jam`), Merah (`Terlambat / Overdue`), dan Netral (`> 24 jam`).
* **SRS-019 (UR-011):** Pengguna harus dapat mengunggah berkas lampiran dari komputer (`JPG, PNG, WEBP, PDF, DOCX, XLSX, TXT, ZIP` dengan batas ukuran maksimal 10 MB per berkas) ke folder `uploads/cards/{board_id}/` maupun menambahkan lampiran tautan URL eksternal, disertai pratinjau gambar dan tombol unduh/hapus.
* **SRS-020 (UR-015):** Admin Board harus dapat mendefinisikan **Custom Fields** pada level Board (tipe: `text`, `number`, `date`, `checkbox`, `dropdown`) dan mengisi nilainya di dalam modal detail setiap kartu.
* **SRS-021 (UR-012):** Pengguna harus dapat menulis komentar pada kartu (mendukung penyebutan `@username` untuk memicu notifikasi) dan melihat kronologi aktivitas otomatis sistem (pembuatan kartu, perpindahan antar-List, perubahan tenggat waktu, penyelesaian checklist, dan penambahan lampiran).
* **SRS-022 (UR-013):** Sistem harus menyediakan bilah **Filter Board** (`F`) untuk menyaring kartu secara real-time berdasarkan kata kunci judul/deskripsi, anggota tertugas (termasuk filter *"Tanpa Anggota"* dan *"Kartu Saya"*), label warna, serta status tenggat waktu, ditambah **Pencarian Global** (`/`) lintas seluruh Board yang dapat diakses pengguna.
* **SRS-023 (UR-016):** Admin Board harus dapat membuat aturan otomatisasi sederhana (**Automation Rules**) berpola `Trigger -> Action` (contoh: *Ketika kartu dipindahkan ke List X -> Tandai Due Date Selesai / Tambah Label Y / Tetapkan Anggota Z*) yang dieksekusi otomatis oleh backend PHP saat event terkait terjadi.
* **SRS-024 (UR-016):** Sistem harus mencatat dan menampilkan **In-App Notifications** (pada ikon lonceng navbar) setiap kali pengguna diundang ke Workspace/Board, ditugaskan ke kartu, disebut dengan `@username`, atau terjadi perubahan pada kartu yang sedang di-*Watch*.

## **3.2 Performance Requirements**

* **SRS-025 (NFR-005):** Operasi *drag-and-drop* kartu dan pencentangan item checklist wajib menerapkan **Optimistic UI Update** di JavaScript (< 50 ms respon antarmuka) sebelum respons API PHP selesai, dan otomatis mengembalikan posisi semula (*rollback*) beserta pesan notifikasi jika server mengembalikan error.
* **SRS-026 (NFR-005):** Pemindahan posisi kartu menggunakan *Fractional Indexing* hanya boleh melakukan kueri `UPDATE` pada 1 baris kartu yang dipindahkan (dan menjalankan normalisasi ulang urutan `1000, 2000, 3000...` secara otomatis hanya apabila selisih desimal antar-kartu `< 0.0001`).
* **SRS-027 (NFR-002):** Pemuatan lengkap data satu Board (hingga 20 List dan 500 Card beserta label, anggota, dan ringkasan checklist) melalui endpoint `api/board_data.php` harus selesai dalam waktu kurang dari `500 ms` menggunakan kueri terindeks tanpa masalah *N+1 query*.

## **3.3 Design Constraints**

* **SRS-028 (NFR-001):** Seluruh kode sumber aplikasi wajib tersusun rapi dalam struktur folder PHP standar di dalam `htdocs/plan/` tanpa menggunakan Node.js, npm, Composer build pipeline wajib, maupun bundel eksternal yang memerlukan kompilasi.
* **SRS-029 (NFR-003, NFR-006):** Antarmuka pengguna wajib mematuhi `Design.md`—menerapkan token warna Mode Terang (`#e9e4e5`, `#fffafa`, `#e3d3d6`, `#ce7c8a`) dan Mode Gelap (`#17181c`, `#202127`, `#292a31`, `#e09aa6`), sinkronisasi `localStorage` key `teknoplan-theme`, angka `tabular-nums`, responsif pada viewport `360x800` dan `1920x1080`, serta **0 karakter emoji** (100% ikon SVG).
* **SRS-030 (NFR-006):** Aplikasi wajib mendukung pintasan keyboard standar pada halaman Board (`N` tambah kartu, `F` buka/tutup filter, `Q` filter kartu saya, `L` kelola label kartu saat hover, `M` kelola anggota kartu saat hover, `D` atur tenggat waktu saat hover, `Space` tugaskan diri sendiri saat hover, dan `Esc` tutup modal/drawer).

## **3.4 Security Requirements**

* **SRS-031 (NFR-004):** Kata sandi pengguna wajib di-hash di sisi server menggunakan `password_hash($password, PASSWORD_DEFAULT)` (Bcrypt/Argon2id) dan diverifikasi dengan `password_verify()`.
* **SRS-032 (NFR-004):** Sesi login PHP wajib dikonfigurasi dengan parameter aman (`session.use_strict_mode = 1`, cookie `HttpOnly`, `SameSite=Lax`, dan `Secure` saat HTTPS aktif) serta memanggil `session_regenerate_id(true)` setiap kali pengguna berhasil login.
* **SRS-033 (NFR-004):** Seluruh permintaan mutasi (`POST`, `PUT`, `PATCH`, `DELETE`) ke endpoint `api/*.php` wajib menyertakan dan memvalidasi **CSRF Token** unik yang terikat pada sesi pengguna.
* **SRS-034 (NFR-004):** Seluruh kueri basis data wajib menggunakan **Prepared Statements** (parameterized query) untuk mencegah *SQL Injection*, dan seluruh keluaran teks pengguna pada HTML wajib disanitasi dengan `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` untuk mencegah *Stored XSS*.
* **SRS-035 (NFR-004):** Setiap endpoint API wajib memverifikasi keanggotaan dan peran RBAC pengguna (`admin`, `member`, `observer`) terhadap `workspace_id` atau `board_id` target sebelum mengeksekusi pembacaan atau perubahan data (mencegah celah IDOR).
* **SRS-036 (NFR-004):** Modul unggah lampiran wajib memvalidasi tipe MIME asli berkas menggunakan `finfo_file()`, memblokir ekstensi skrip eksekusi (`.php`, `.phtml`, `.exe`, `.sh`, `.html`, `.svg` mentah), mengganti nama file tersimpan menjadi UUID acak, serta memasang `.htaccess` di folder `uploads/` yang menonaktifkan eksekusi mesin PHP (`php_flag engine off`).

## **3.5 Reliability**

* **SRS-037 (NFR-001, NFR-002):** Seluruh aset CSS dan JavaScript lokal wajib dimuat dengan parameter *cache-buster* versi aplikasi (misalnya `?v=1.0.0`) agar pembaruan berkas melalui FileZilla ke `htdocs` langsung aktif di peramban pengguna tanpa terhambat cache lama.
* **SRS-038 (NFR-005):** Penghapusan List dan Card secara default menggunakan mekanisme **Soft-Delete / Archive** (`is_archived = true`) sehingga pengguna dapat memulihkan kartu atau kolom yang tidak sengaja terhapus sebelum dihapus permanen.