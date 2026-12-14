# TECHNICAL IMPLEMENTATION PLAN (`plan.md`) — TEKNOPLAN

Dokumen ini merangkum arsitektur teknis, struktur berkas, desain skema basis data, dan kontrak API untuk implementasi **Teknoplan v1.0** berdasarkan `spec.md`, `SDD.md`, `Design.md`, dan `constitution.md`.

---

## 1. Struktur Direktori & Perutean (`htdocs/plan/`)

### 1.1 Tata Letak Berkas
- `.htaccess` — Clean URL routing (`/login`, `/register`, `/dashboard`, `/profile`, `/board/{slug}`) serta blokir akses HTTP ke `config/`, `sql/`, dan berkas `.md`.
- `index.php` — Front controller berbasis sesi PHP dan dispatcher rute halaman.
- `config/` — `env.php` (konfigurasi DB & base path), `database.php` (adapter PDO `pgsql`/`mysql`/`sqlite` & PostgREST cURL), `security.php` (session hardening, CSRF, RBAC, sanitasi, JSON helper).
- `sql/teknoplan_schema.sql` — Skema DDL 19 tabel `teknoplan_*` beserta indeks kinerja.
- `api/` — 9 endpoint JSON REST API modular:
  - `auth.php`, `workspaces.php`, `boards.php`, `lists.php`, `cards.php`, `card_details.php`, `attachments.php`, `automation.php`, `search_notif.php`.
- `views/` — `auth.php`, `dashboard.php`, `profile.php`, `board.php`, dan `partials/` (`header.php`, `navbar.php`, `svg_icons.php`, `footer.php`).
- `assets/css/teknoplan.css` — Token warna `Design.md` (Light/Dark), tipografi, layout Kanban, modal 2 kolom, Multi-View, dan responsivitas `360x800` – `1920x1080`.
- `assets/js/` — `app.js` (state store, CSRF fetch client, theme sync, shortcuts, global search, notif), `drag-drop.js` (Pointer Events drag-and-drop + Fractional Indexing + mobile move), `card-modal.js` (detail kartu 2 kolom, Markdown aman, cover, label, anggota, checklist, tanggal, lampiran, custom fields, komentar `@mention`), `board-views.js` (Table, Calendar, Dashboard SVG, Filter Bar).
- `uploads/` — `.htaccess` (`php_flag engine off`, `Options -Indexes`), `avatars/`, `cards/`.

### 1.2 Strategi Koneksi Shared Database
- Adapter `config/database.php` mendukung `DB_DRIVER`:
  1. `pgsql` (PostgreSQL / Supabase langsung via PDO, default untuk shared DB `games` di VPS).
  2. `mysql` (fallback MySQL/MariaDB via PDO).
  3. `sqlite` (mode lokal pengembangan/pengujian otomatis pada `storage` atau lokal apabila server PostgreSQL belum dikonfigurasi, otomatis menginisialisasi 19 tabel `teknoplan_*`).
- Seluruh sintaks SQL pada lapisan API ditulis portabel (kompatibel PostgreSQL, MySQL, dan SQLite) menggunakan parameter terikat (`?`).

---

## 2. Skema Basis Data (19 Tabel `teknoplan_*`)

1. `teknoplan_users` — akun pengguna (`id`, `username`, `email`, `password_hash`, `full_name`, `avatar_url`, `avatar_color`, `created_at`).
2. `teknoplan_workspaces` — ruang kerja (`id`, `owner_id`, `name`, `slug`, `description`, `created_at`).
3. `teknoplan_workspace_members` — keanggotaan ruang kerja (`workspace_id`, `user_id`, `role`, `joined_at`).
4. `teknoplan_boards` — papan proyek (`id`, `workspace_id`, `created_by`, `title`, `slug`, `description`, `visibility`, `bg_type`, `bg_value`, `is_template`, `is_closed`, `created_at`, `updated_at`).
5. `teknoplan_board_members` — anggota papan (`board_id`, `user_id`, `role`, `is_starred`, `last_viewed_at`).
6. `teknoplan_lists` — kolom Kanban (`id`, `board_id`, `title`, `position`, `is_archived`, `created_at`).
7. `teknoplan_cards` — kartu tugas (`id`, `board_id`, `list_id`, `created_by`, `title`, `description`, `position`, `cover_type`, `cover_value`, `cover_size`, `start_date`, `due_date`, `is_completed`, `is_template`, `is_archived`, `created_at`, `updated_at`).
8. `teknoplan_board_labels` — 8+ label warna per papan (`id`, `board_id`, `name`, `color_hex`, `pattern_type`).
9. `teknoplan_card_labels` — relasi kartu-label.
10. `teknoplan_card_members` — penugasan anggota kartu.
11. `teknoplan_card_watchers` — pengikut pembaruan kartu.
12. `teknoplan_checklists` — grup checklist per kartu.
13. `teknoplan_checklist_items` — item checklist beserta `due_date` dan `assigned_user_id`.
14. `teknoplan_attachments` — lampiran file lokal VPS dan URL.
15. `teknoplan_comments_activities` — komentar pengguna dan log aktivitas sistem.
16. `teknoplan_custom_fields` — definisi kolom kustom per papan.
17. `teknoplan_custom_field_values` — nilai kolom kustom per kartu.
18. `teknoplan_automation_rules` — aturan otomatisasi `Trigger -> Action`.
19. `teknoplan_notifications` — notifikasi in-app (`mention`, `assigned`, `due_soon`, `card_moved`, `invited`).

---

## 3. Algoritma & Kontrak Inti

### 3.1 Fractional Indexing & Auto-Rebalance
- Nilai posisi awal bertambah `1000.0` (`1000.0`, `2000.0`, `3000.0`).
- Sisip di antara `prev` dan `next`: `new_pos = (prev + next) / 2.0`.
- Sisip di atas: `first / 2.0` (atau `1000.0` jika kosong); sisip di bawah: `last + 1000.0`.
- Jika `abs(next - prev) < 0.0001` atau `new_pos < 0.0001`, server menjalankan `rebalanceListPositions` / `rebalanceCardPositions` dengan kelipatan `1000.0` dalam satu transaksi.

### 3.2 Automation Rule Engine
- Dievaluasi secara sinkron pada akhir mutasi terkait (`card_moved_to_list`, `card_created`, `checklist_completed`).
- Mendukung aksi: `mark_due_complete`, `add_label`, `assign_member`, dan `move_to_list` (dengan penjagaan anti-rekursi).

### 3.3 Kontrak Respons API
- Format seragam: `{"ok": true, "data": ...}` atau `{"ok": false, "error": "..."}`.
- Kode status HTTP tepat: `200` OK, `201` Created, `400` Bad Request, `401` Unauthorized, `403` Forbidden (RBAC/CSRF), `404` Not Found, `409` Conflict, `422` Unprocessable Entity.
