# AGENT WORKFLOW & COMMIT POLICY — TEKNOPLAN

Setiap kali agent / asisten melakukan perubahan pada proyek **Teknoplan** (`htdocs/plan/`), **WAJIB mengikuti workflow berikut**:

## 1. Alur Kerja Spec-Driven Development (7 Tahap)
Untuk setiap fitur baru atau perubahan besar, jalankan tahapan berikut secara berurutan:
1. **Stage 1 — `constitution`:** Baca `constitution.md` dan `Design.md` sebelum menulis atau mengubah kode apa pun.
2. **Stage 2 — `specify`:** Tulis atau perbarui `spec.md` (atau `docs/specs/<fitur>/spec.md`) yang menjelaskan **Apa & Mengapa** dari sisi pengguna tanpa detail teknis kode/database.
3. **Stage 3 — `clarify` (Mandatory Stop & Ask Gate):** Audit `spec.md` untuk mencari celah atau bagian yang ambigu. Jika ada hal yang belum jelas, **WAJIB berhenti dan ajukan pertanyaan klarifikasi singkat** kepada user sebelum lanjut ke tahap `plan`.
4. **Stage 4 — `plan`:** Setelah spesifikasi jelas, susun arsitektur teknis, struktur file PHP/JS, skema database `teknoplan_*`, dan kontrak API di `plan.md`.
5. **Stage 5 — `tasks`:** Pecah `plan.md` menjadi langkah-langkah atomik dan berurutan di `tasks.md`.
6. **Stage 6 — `analyze` (Cross-Artifact Consistency Check):** Lakukan pengecekan silang antara `constitution.md`, `spec.md`, `plan.md`, dan `tasks.md` untuk memastikan tidak ada konflik aturan atau kebutuhan yang terlewat sebelum menulis kode.
7. **Stage 7 — `implement`:** Eksekusi kode sesuai urutan `tasks.md`, tandai progres `[x]`, lalu jalankan seluruh kewajiban penutup di bawah ini.

*(Pengecualian Ringan: Untuk perbaikan bug kecil <= 2 file yang tidak mengubah spesifikasi produk, agent boleh langsung ke tahap `analyze` -> `implement`, namun tetap wajib memperbarui `UPDATE.md`, `laporan.md`, dan verifikasi).*

## 2. Catat Perubahan di `UPDATE.md` (SemVer)
- Setiap pembaruan pada **Backend (PHP/SQL) maupun Frontend (JS/CSS/HTML)** wajib dicatat di `UPDATE.md` menggunakan standar Semantic Versioning (`MAJOR.MINOR.PATCH`).

## 3. Wajib Mencatat Laporan Detail di `laporan.md`
Setiap kali ada update atau perubahan (baik **Backend** maupun **Frontend**), tambahkan catatan baru di bagian **paling atas** file `laporan.md` dengan format wajib berikut:

```markdown
### [YYYY-MM-DD HH:MM] - [Backend / Frontend / Fullstack] - <Judul Perubahan Singkat>
- **Kondisi Sebelum:** <Penjelasan kondisi/kode/tampilan sebelum diubah>
- **Perubahan Sesudah:** <Penjelasan detail apa yang ditambahkan atau diubah>
- **Masalah yang Ditemukan:** <Bug, error, atau kendala yang muncul selama pengerjaan; tulis "Tidak ada" jika lancar>
- **Penyelesaian:** <Langkah atau solusi teknis yang diterapkan untuk mengatasi masalah tersebut>
- **File Terdampak:** `<daftar file yang diubah>`
```

## 4. Verifikasi Kode & Siap Deploy VPS (`htdocs`)
- Pastikan seluruh berkas PHP bebas syntax error (`php -l`), tidak ada *console error* di browser, responsif di layar seluler (`360x800`) dan desktop (`1920x1080`), serta langsung siap diunggah via FileZilla ke `htdocs` tanpa tahap *build* Node.js/Next.js.
- Jika repositori menggunakan Git, jalankan commit setelah dokumentasi diperbarui:
  ```bash
  git add .
  git commit -m "<tipe>: <deskripsi singkat perubahan>"
  ```

## 5. Kebijakan Tanpa Emoji & Komunikasi Singkat (Zero-Emoji Policy)
- **Website & UI:** DILARANG menggunakan emoji pada teks tampilan website, label kartu, tombol, notifikasi, maupun pesan error. Gunakan ikon vektor SVG (Lucide Icons) untuk seluruh kebutuhan visual.
- **Balasan Chat:** Gunakan bahasa Indonesia yang lugas, teknis, ringkas (maksimal 3-5 poin), dan tanpa emoji. Hindari basa-basi pembuka/penutup; langsung sampaikan ringkasan perubahan, file terdampak, dan status verifikasi.

## 6. Proteksi Konfigurasi & Database Bersama (`games`)
- DILARANG menghapus, memodifikasi struktur, atau mengunci tabel milik portal **Teknogames** (`games`) pada database bersama. Seluruh tabel Teknoplan wajib menggunakan awalan `teknoplan_*`.
- DILARANG mengekspos atau menimpa kredensial sensitif di `config/env.php` maupun aturan proteksi `.htaccess`.