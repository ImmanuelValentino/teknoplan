# IMPLEMENTATION TASKS (`tasks.md`) — TEKNOPLAN

Daftar tugas atomik berurutan yang mengacu pada `spec.md` dan `plan.md`. Tandai `[x]` setelah tiap tugas selesai diverifikasi.

---

## Fase 1: Fondasi Infrastruktur, Shared Database & Keamanan
- [x] **T-01 — Setup Struktur Direktori & `.htaccess`:** Buat seluruh struktur folder `htdocs/plan/` (`config/`, `sql/`, `api/`, `views/`, `assets/`, `uploads/`), atur clean URL routing di `.htaccess`, proteksi akses langsung ke `config/` dan `sql/`, serta pasangkan `uploads/.htaccess` (`php_flag engine off`). *(Ref: `plan.md` Sec 1.3 & 4)*
- [x] **T-02 — Skema SQL Shared Database (`sql/teknoplan_schema.sql`):** Tulis skrip DDL lengkap untuk 19 tabel ber-prefix `teknoplan_*` beserta indeks kinerja (`board_id`, `list_id`, `position`, `due_date`) tanpa menyentuh tabel `games`. *(Ref: `plan.md` Sec 2)*
- [x] **T-03 — Abstraksi Koneksi DB & Security Middleware:** Implementasikan `config/env.php`, `config/database.php` (konektor database bersama `games`), dan `config/security.php` (Session hardening, CSRF token generator/validator, helper RBAC `admin`/`member`/`observer`, dan sanitasi output). *(Ref: `constitution.md` Sec 1-2)*

## Fase 2: Autentikasi Pengguna, Profil & Manajemen Workspace
- [x] **T-04 — API & UI Autentikasi (`/login` & `/register`):** Buat `api/auth.php` (`register`, `login`, `logout`) dan halaman `views/auth.php` bergaya `Design.md` (Light/Dark toggle, validasi error ramah, 0 emoji). *(Ref: `spec.md` US-01)*
- [x] **T-05 — Pengaturan Profil & Avatar (`/profile`):** Tambahkan fitur ubah nama lengkap, unggah foto avatar aman (`uploads/avatars/`), dan ganti kata sandi di `api/auth.php` serta tampilan profil. *(Ref: `spec.md` US-01)*
- [x] **T-06 — Manajemen Workspace & Anggota (`api/workspaces.php`):** Buat endpoint pembuatan Workspace otomatis saat registrasi pertama, pembuatan Workspace tambahan, serta undang/ubah peran/hapus anggota Workspace. *(Ref: `spec.md` US-02)*

## Fase 3: Dashboard Beranda, Board Management & Templates
- [x] **T-07 — Beranda Workspace (`/dashboard`):** Bangun `views/dashboard.php` yang menampilkan sidebar daftar Workspace, papan **Starred**, papan **Recent**, dan grid daftar Board per Workspace beserta modal **Buat Board**. *(Ref: `spec.md` US-02, US-03)*
- [x] **T-08 — API Board, Starred, Members & Templates (`api/boards.php`):** Implementasikan endpoint `get_full` (tanpa N+1 query), pembuatan Board dengan latar belakang warna/gradasi/gambar, galeri 4 **Board Templates** bawaan, simpan sebagai templat, toggle *Starred*, manajemen anggota Board (`admin`/`member`/`observer`), dan *Close/Reopen Board*. *(Ref: `spec.md` US-03, US-04, US-05)*

## Fase 4: Mesin Papan Kanban, List & Drag-and-Drop
- [x] **T-09 — API List & Card dengan Fractional Indexing (`api/lists.php`, `api/cards.php`):** Implementasikan CRUD List, inline rename, copy/sort/archive List, CRUD Card, perpindahan posisi desimal (`(prev + next) / 2`) dengan auto-rebalance, copy/move lintas board, archive/restore, dan **Card Templates**. *(Ref: `spec.md` US-06, US-07, US-08; `plan.md` Sec 3.1)*
- [x] **T-10 — Kanvas Kanban & Pointer Drag-and-Drop (`assets/js/drag-drop.js`):** Bangun tampilan kolom horizontal dan kartu vertikal pada `views/board.php` + `assets/css/teknoplan.css` (`Design.md`), lengkapi *drag-and-drop* lintas List/Card dengan *Optimistic UI* serta menu pindah cepat ramah layar sentuh (`360x800`). *(Ref: `spec.md` US-06, US-07)*

## Fase 5: Panel Detail Kartu & Fitur Kolaborasi
- [x] **T-11 — Modal Detail Kartu Inti (`assets/js/card-modal.js`):** Bangun dialog modal dua kolom untuk mengedit judul inline, deskripsi terformat Markdown aman, pemilihan **Card Cover** (warna/gambar, mode header/full), dan tombol **Watch**. *(Ref: `spec.md` US-09, US-14)*
- [x] **T-12 — Anggota Kartu, Label Warna & Tanggal (`api/card_details.php`):** Implementasikan penugasan multi-anggota pada kartu, manajemen 8 label warna + mode pola ramah buta warna, serta pengaturan *Start Date* dan *Due Date* dengan kalkulasi lencana status warna otomatis. *(Ref: `spec.md` US-10, US-12)*
- [x] **T-13 — Multi-Checklist & Konversi ke Kartu:** Implementasikan pembuatan beberapa Checklist per kartu, centang/ubah/urutkan item, bilah progres persentase real-time, dan konversi item checklist menjadi kartu mandiri. *(Ref: `spec.md` US-11)*
- [x] **T-14 — Unggah Lampiran Berkas & Tautan (`api/attachments.php`):** Bangun fitur unggah file aman (`JPG/PNG/WEBP/PDF/DOCX/XLSX/TXT/ZIP` maks 10 MB ke `uploads/cards/`) dan lampiran URL dengan pratinjau gambar. *(Ref: `spec.md` US-13)*
- [x] **T-15 — Custom Fields, Komentar `@Mention` & Log Aktivitas:** Implementasikan definisi & pengisian *Custom Fields* per Board, komentar kartu dengan deteksi `@username`, dan pencatatan riwayat aktivitas otomatis. *(Ref: `spec.md` US-09, US-14)*

## Fase 6: Multi-View, Filter, Pencarian, Pintasan & Otomasi
- [x] **T-16 — Tampilan Table, Calendar & Dashboard (`assets/js/board-views.js`):** Implementasikan *View Switcher* tanpa reload untuk **Table View** (tabel terurut), **Calendar View** (kalender bulanan berdasarkan tenggat waktu), dan **Dashboard View** (grafik distribusi SVG ringan). *(Ref: `spec.md` US-15)*
- [x] **T-17 — Filter Board, Pencarian Global & Pintasan Keyboard:** Implementasikan bilah filter real-time pada papan (`F`), pencarian global lintas papan (`/`), dan pintasan keyboard (`N`, `Q`, `L`, `M`, `D`, `Space`, `Esc`). *(Ref: `spec.md` US-16)*
- [x] **T-18 — Automation Rule Engine & Notifikasi In-App (`api/automation.php`, `api/search_notif.php`):** Implementasikan pembuat aturan otomatisasi `Trigger -> Action` dan panel lonceng notifikasi dalam aplikasi untuk *Watchers*, penugasan, dan `@mention`. *(Ref: `spec.md` US-17)*

## Fase 7: Audit Kualitas & Penyelesaian
- [x] **T-19 — Self-Audit End-to-End & Dokumentasi:** Uji seluruh alur pengguna (Register, Login, Multi-user RBAC, Drag-and-Drop, Upload, Multi-View, Mobile `360x800` & Desktop `1920x1080`, Light/Dark mode, 0 console error, 0 emoji), lalu perbarui `UPDATE.md` dan `laporan.md`. *(Ref: `AGENTS.md` Sec 2-5)*
