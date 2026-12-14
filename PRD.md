# PRODUCT REQUIREMENTS DOCUMENT (PRD)

**Nama Produk:** TEKNOPLAN
**Versi:** 1.0
**Status:** Draft Final (Product Scope — What & Why)
**Target Pengguna:** Multi-User (Individu, Tim Proyek, & Divisi Internal Teknotama)

---

## 1. Latar Belakang & Masalah (Why)

### 1.1 Masalah yang Ingin Diselesaikan

Tim proyek dan kreator yang membutuhkan alat manajemen tugas visual bergaya papan Kanban menghadapi tiga kendala utama pada layanan komersial seperti Trello versi gratis maupun pengembangan portal dengan *framework* berat:

1. **Fitur Produktivitas Penting Terkunci di Paket Berbayar:** Tampilan di luar papan Kanban (seperti *Table View*, *Calendar View*, dan *Dashboard* progres tim), kolom kustom (*Custom Fields*), jumlah papan tak terbatas dalam satu ruang kerja, serta aturan otomatisasi alur kerja sederhana (*Rule Automation*) memerlukan biaya langganan per anggota tim setiap bulan.
2. **Keterpisahan Data dari Ekosistem Teknotama:** Alur kerja proyek, berkas lampiran internal, dan histori aktivitas tim tersebar di platform luar alih-alih berada di dalam satu ekosistem domain dan basis data yang sama dengan layanan **Teknotama** (`teknotama.com`).
3. **Hambatan Teknis Pemeliharaan & Deployment VPS:** Pengelolaan proyek menggunakan *framework* frontend yang memerlukan proses kompilasi (`build`) memperlambat pembaruan cepat pada infrastruktur VPS berbasis direktori `htdocs` yang dikelola melalui FileZilla.

### 1.2 Visi & Tujuan Produk (Product Goals)

Membangun **TEKNOPLAN**, platform manajemen proyek visual bergaya papan Kanban yang menyatukan seluruh kelengkapan fitur inti maupun lanjutan ala Trello di dalam ekosistem **Teknotama**, ringan dijalankan langsung di server VPS tanpa proses *build*, dan mendukung kolaborasi tim berbasis akun terdaftar.

**Tujuan Utama v1.0:**

- **Paritas Pengalaman Kanban Lengkap:** Menyediakan hirarki *Workspace -> Board -> List -> Card* dengan perpindahan *drag-and-drop* yang mulus, modal detail kartu kaya fitur, serta tampilan *Board, Table, Calendar,* dan *Dashboard* tanpa batasan paywall.
- **Kolaborasi Tim Terkendali:** Mendukung kerja sama banyak pengguna melalui sistem autentikasi akun (*Login*), pembagian peran (*Admin, Member, Observer*), penugasan kartu, komentar `@mention`, dan notifikasi real-time dalam aplikasi.
- **Kemandirian Infrastruktur & Kemudahan Pemeliharaan:** Berjalan mulus di folder `htdocs` VPS dengan unggah langsung via FileZilla, menyatu dengan basis data ekosistem `games`, serta konsisten dengan standar estetika Mode Terang dan Mode Gelap **Teknotama**.

---

## 2. Profil Pengguna (Target Persona)

- **Persona 1 — Pengelola Proyek / Team Lead (Workspace & Board Admin):**
  - **Kebiasaan:** Merancang alur kerja proyek dari awal, membagi tugas ke anggota tim, menetapkan tenggat waktu dan prioritas, serta memantau hambatan (*bottleneck*) melalui tampilan Kalender dan Dashboard.
  - **Motivasi Utama:** Membutuhkan kontrol penuh atas struktur papan, kolom kustom, templat proyek berulang, dan otomatisasi status tugas dalam satu tempat.
- **Persona 2 — Anggota Tim / Kontributor (Board Member):**
  - **Kebiasaan:** Membuka papan proyek setiap hari untuk melihat tugas yang ditugaskan kepadanya, memecah pekerjaan ke dalam *checklist*, melampirkan hasil kerja, berdiskusi lewat komentar, dan menggeser kartu ke kolom *Done*.
  - **Motivasi Utama:** Menginginkan antarmuka yang cepat, responsif di laptop maupun ponsel, dan mendukung pintasan keyboard tanpa menunggu halaman dimuat ulang.
- **Persona 3 — Pemangku Kepentingan / Klien (Observer):**
  - **Kebiasaan:** Memantau perkembangan proyek secara berkala dan memberikan catatan umpan balik pada kartu tertentu.
  - **Motivasi Utama:** Ingin melihat ringkasan progres proyek secara transparan tanpa risiko tidak sengaja menggeser atau menghapus kartu tim.

---

## 3. Ruang Lingkup Fitur & User Stories (What)

### 3.1 Autentikasi Akun & Manajemen Workspace

- **US-01 (Registrasi & Login Akun):** Sebagai pengguna, saya ingin mendaftar dan masuk ke akun Teknoplan saya menggunakan email/username dan kata sandi agar seluruh ruang kerja dan papan proyek saya tersimpan aman dan terhubung dengan identitas saya.
- **US-02 (Pengelolaan Workspace & Anggota):** Sebagai pengelola tim, saya ingin membuat Workspace untuk masing-masing divisi/proyek dan mengundang anggota tim ke dalamnya agar seluruh papan proyek terorganisasi rapi.

### 3.2 Pengelolaan Board & Tampilan Multi-View

- **US-03 (Pembuatan & Kustomisasi Board):** Sebagai pengguna, saya ingin membuat Board baru dengan pilihan latar belakang (warna, gradasi, atau gambar), mengatur visibilitas (*Private*, *Workspace*, *Public*), menandai papan favorit (*Starred*), serta mengarsipkan papan yang sudah selesai (*Close Board*).
- **US-04 (Kontrol Peran Anggota Board):** Sebagai Admin Board, saya ingin mengatur peran setiap anggota yang diundang (*Admin*, *Member*, atau *Observer*) sehingga hak edit papan tetap terkendali.
- **US-05 (Board Templates):** Sebagai pengguna, saya ingin memilih dari templat papan siap pakai (atau menyimpan papan saya sebagai templat) agar saya tidak perlu membuat ulang kolom dan daftar tugas standar dari nol setiap kali memulai proyek baru.
- **US-06 (Tampilan Board, Table, Calendar & Dashboard):** Sebagai pengguna, saya ingin beralih antara tampilan **Kanban Board**, **Tabel** terurut, **Kalender** tenggat waktu, dan **Dashboard** statistik kartu agar saya dapat mengevaluasi proyek dari berbagai sudut pandang.

### 3.3 Manajemen List & Kartu Kanban (Drag-and-Drop)

- **US-07 (Pengelolaan Kolom List):** Sebagai anggota tim, saya ingin menambah kolom status (*List*), mengubah judulnya langsung, menggeser urutan kolom, menyalin kolom, dan mengarsipkan kolom yang tidak lagi dipakai.
- **US-08 (Pembuatan & Drag-and-Drop Kartu):** Sebagai anggota tim, saya ingin membuat kartu tugas dengan cepat dan menggesernya antar-kolom maupun mengatur urutan prioritasnya melalui *drag-and-drop* (atau tombol pindah cepat di HP) dengan perubahan posisi yang langsung tersimpan.
- **US-09 (Card Templates, Salin, Pindah & Arsip Kartu):** Sebagai anggota tim, saya ingin menjadikan kartu tertentu sebagai templat tugas berulang, menyalin atau memindahkan kartu lintas papan, serta mengarsipkan atau memulihkan kartu.

### 3.4 Panel Detail Kartu & Kolaborasi Tim

- **US-10 (Deskripsi, Sampul & Custom Fields):** Sebagai anggota tim, saya ingin menulis rincian tugas berformat rapi pada deskripsi kartu, memasang warna atau gambar sampul kartu (*Card Cover*), dan mengisi kolom kustom (*Custom Fields*) seperti estimasi jam atau tingkat prioritas.
- **US-11 (Penugasan Anggota & Label Warna):** Sebagai anggota tim, saya ingin menugaskan satu atau lebih rekan tim ke sebuah kartu dan menyematkan label warna berketerangan teks agar tanggung jawab dan kategori tugas langsung terlihat dari depan papan.
- **US-012 (Multi-Checklist & Progres Otomatis):** Sebagai anggota tim, saya ingin menambahkan beberapa daftar periksa (*Checklist*) di dalam kartu, mencentang langkah yang selesai, melihat bilah persentase progres otomatis, dan mengubah item checklist menjadi kartu baru bila perlu.
- **US-013 (Tanggal Mulai & Tenggat Waktu / Due Date):** Sebagai anggota tim, saya ingin menetapkan tanggal mulai dan tenggat waktu beserta jam pada kartu serta menandainya selesai agar status keterlambatan (*Overdue*) atau mendekati batas waktu terlihat jelas dengan indikator warna.
- **US-014 (Lampiran Berkas & Tautan):** Sebagai anggota tim, saya ingin mengunggah dokumen atau gambar langsung ke kartu maupun melampirkan tautan URL referensi agar seluruh bahan kerja terkumpul di satu kartu.
- **US-015 (Komentar, `@Mention`, Watch & Riwayat Aktivitas):** Sebagai anggota tim, saya ingin berdiskusi di kolom komentar kartu, menyebut rekan tim dengan `@username`, mengikuti pembaruan kartu (*Watch*), dan melihat log otomatis riwayat perpindahan serta perubahan kartu.

### 3.5 Pencarian, Filter, Pintasan & Otomasi Aturan

- **US-16 (Filter Board, Pencarian Global & Pintasan Keyboard):** Sebagai pengguna, saya ingin menyaring kartu di papan berdasarkan kata kunci, anggota, label, atau tenggat waktu, mencari kartu lintas semua papan, serta memakai pintasan keyboard cepat (`N`, `F`, `L`, `M`, `D`, `Space`, `Esc`).
- **US-17 (Otomasi Aturan Sederhana & Notifikasi):** Sebagai Admin Board, saya ingin membuat aturan otomatisasi sederhana (misalnya otomatis menandai tenggat waktu selesai saat kartu dipindahkan ke kolom *Done*) dan menerima notifikasi dalam aplikasi saat ada pembaruan pada kartu saya.

---

## 4. Kriteria Keberhasilan (Success Metrics)

| Aspek | Target Keberhasilan v1.0 |
| :---- | :---- |
| **Paritas Fitur Kanban** | 100% fitur inti Trello (Workspace, Board, List, Card Drag-and-Drop, Multi-Checklist, Labels, Due Dates, Attachments, Comments, Filter, Multi-View, dan Rule Automation) berfungsi penuh tanpa langganan berbayar. |
| **Kecepatan Interaksi** | Pemindahan kartu (*drag-and-drop*) dan pencentangan checklist memberikan umpan balik visual instan (< 200 ms) dan pemuatan papan penuh selesai dalam < 500 ms. |
| **Kesiapan Deployment VPS** | 100% berkas aplikasi dapat diunggah langsung via FileZilla ke `htdocs` VPS tanpa memerlukan proses *build* Node.js/Next.js serta beroperasi mulus bersama database Teknogames. |
| **Konsistensi Visual & Responsivitas** | 0 pergeseran tata letak horizontal pada layar seluler (`360x800`) maupun desktop (`1920x1080`), mendukung penuh Mode Terang & Mode Gelap (`Design.md`), serta 0 karakter emoji. |

---

## 5. Batasan Ruang Lingkup (Non-Goals / Out-of-Scope v1.0)

Untuk menjaga aplikasi tetap ringan, cepat disebarkan di server VPS, dan mudah dipelihara, fitur berikut **tidak termasuk** dalam versi 1.0:

- Aplikasi mobile native terpisah untuk Android maupun iOS (pengguna seluler mengakses melalui web responsif).
- Proses kompilasi frontend berbasis Node.js, Webpack, atau Next.js.
- Integrasi OAuth dan *Power-Ups* pihak ketiga eksternal (Slack, Jira, Google Drive, GitHub).
- Fitur konferensi video/audio bawaan di dalam papan proyek.