# Riwayat Pembaruan (Changelog) — Teknoplan

Format mengacu pada **Semantic Versioning (`MAJOR.MINOR.PATCH`)**.

---

## [1.0.0] - 2026-12-14
### Ditambahkan (Fullstack — Rilis Awal Penuh)
- **Fondasi & Keamanan VPS:** Struktur direktori `htdocs/plan/` siap unggah FileZilla tanpa build-step, `.htaccess` clean URL routing & proteksi folder `config/` + `sql/` + `.md`, `uploads/.htaccess` (`php_flag engine off`, `Options -Indexes`), session hardening, CSRF guard (`X-CSRF-Token`), dan RBAC (`admin`, `member`, `observer`).
- **Shared Database (`teknoplan_*`):** Skema DDL lengkap 19 tabel pada `sql/teknoplan_schema.sql` dan adapter `config/database.php` (mendukung `PDO pgsql` / Supabase PostgREST cURL, `PDO mysql`, serta auto-init `PDO sqlite` lokal) tanpa menyentuh tabel portal `games`.
- **Autentikasi & Multi-Workspace:** Registrasi (dengan Workspace pribadi otomatis), Login, Logout, Profil & unggah avatar (`<= 2 MB`), serta manajemen banyak Workspace dan undangan anggota (`api/auth.php`, `api/workspaces.php`).
- **Manajemen Board & Templat:** Beranda Workspace (`/dashboard`) dengan Starred, Recent, Closed Boards, 4 Board Templates bawaan, simpan sebagai templat, dan endpoint agregasi `api/boards.php?action=get_full` tanpa N+1 query.
- **Mesin Kanban & Drag-and-Drop:** CRUD List & Card dengan *Fractional Indexing* + auto-rebalance (`api/lists.php`, `api/cards.php`), Pointer Events drag-and-drop lintas List/Card dengan Optimistic UI & error rollback (`assets/js/drag-drop.js`), serta Card Templates.
- **Panel Detail Kartu 2 Kolom:** Deskripsi Markdown aman, Card Cover (warna/gambar, mode header/full), 8 Label Warna + mode pola ramah buta warna, Multi-Checklist + konversi item ke kartu, Start/Due Date dengan status warna otomatis, Lampiran file aman (`finfo_file` MIME validation, maks 10 MB) & URL (`api/attachments.php`), Custom Fields, komentar `@mention`, Watch, dan log aktivitas (`assets/js/card-modal.js`, `api/card_details.php`).
- **Multi-View, Filter, Pencarian, Pintasan & Otomasi:** Switcher instan Board/Table/Calendar/Dashboard SVG (`assets/js/board-views.js`), Filter Bar (`F`), Pencarian Global (`/`), pintasan keyboard (`N, Q, L, M, D, Space, Esc`), Automation Rule Engine (`api/automation.php`), dan In-App Notifications (`api/search_notif.php`).
- **Desain `Design.md`:** Tema Terang/Gelap tersinkronisasi (`localStorage: teknoplan-theme`), tipografi `Bahnschrift` / `Georgia` / `monospace`, responsif `360x800` – `1920x1080`, dan 100% Zero-Emoji Policy dengan ikon vektor SVG inline.
