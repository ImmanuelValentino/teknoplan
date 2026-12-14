# PRODUCT SPECIFICATION (`spec.md`) — TEKNOPLAN

**Nama Produk:** TEKNOPLAN
**Versi:** 1.0
**Status:** Active Specification (What & Why)
**Target Pengguna:** Multi-User (Individu, Tim Proyek, & Divisi Internal Teknotama)

---

## 1. Latar Belakang & Tujuan Produk (Why)

### 1.1 Masalah yang Ingin Diselesaikan
1. **Fitur Produktivitas Penting Terkunci di Layanan Berbayar:** Pada layanan papan Kanban komersial seperti Trello versi gratis, tampilan alternatif (*Table*, *Calendar*, *Dashboard*), kolom kustom (*Custom Fields*), kuota papan tak terbatas per ruang kerja, dan aturan otomatisasi alur kerja dikunci di balik biaya langganan bulanan per pengguna.
2. **Keterpisahan Data dari Ekosistem Teknotama:** Data proyek, lampiran kerja, dan riwayat kolaborasi tim berada di platform luar alih-alih menyatu di dalam ekosistem domain **Teknotama** (`teknotama.com`).
3. **Kebutuhan Kemandirian & Kemudahan Pemeliharaan:** Tim membutuhkan aplikasi manajemen proyek mandiri yang ringan dijalankan di server sendiri tanpa ketergantungan pihak ketiga.

### 1.2 Visi Produk
Membangun **TEKNOPLAN**, aplikasi manajemen proyek dan kolaborasi visual bergaya papan Kanban dengan kelengkapan fitur setara Trello penuh—mendukung kerja sama tim berbasis akun terdaftar, papan Kanban interaktif, panel detail kartu komprehensif, tampilan multi-view, templat proyek, serta otomatisasi aturan sederhana.

---

## 2. Profil Pengguna (Target Persona)

- **Workspace & Board Admin:** Membuat ruang kerja dan papan proyek, mengatur visibilitas, mengundang anggota tim, mengatur peran akses, mengelola templat, kolom kustom, serta aturan otomatisasi.
- **Board Member (Kolaborator):** Membuat dan memindahkan kartu tugas antar-kolom status, memecah pekerjaan ke dalam checklist, melampirkan berkas, mengatur tenggat waktu, dan berdiskusi lewat komentar.
- **Observer (Pemantau / Klien):** Memantau perkembangan proyek secara langsung dan memberikan komentar umpan balik tanpa memiliki izin untuk mengubah, menggeser, atau menghapus kartu maupun struktur papan.

---

## 3. Kebutuhan Fungsional & User Stories (What)

### 3.1 Autentikasi Akun & Manajemen Workspace
- **US-01 (Registrasi, Login & Profil):** Pengguna dapat mendaftarkan akun baru, masuk (*Login*) menggunakan email atau username dan kata sandi, memperbarui nama tampilan, foto avatar, dan kata sandi, serta keluar (*Logout*) dari sesi aktif.
- **US-02 (Multi-Workspace & Anggota):** Pengguna dapat membuat satu atau lebih Workspace (Ruang Kerja), mengubah informasi Workspace, serta mengundang anggota tim terdaftar ke dalam Workspace dengan peran *Admin* atau *Member*.

### 3.2 Pengelolaan Board & Hak Akses
- **US-03 (Pembuatan & Kustomisasi Board):** Pengguna dapat membuat Board baru di dalam Workspace dengan judul, deskripsi, pilihan latar belakang (warna solid, gradasi, atau gambar), pengaturan visibilitas (*Private*, *Workspace*, *Public*), menandai papan favorit (*Starred*), memantau papan yang baru dilihat (*Recent*), serta menutup (*Close*) atau membuka kembali papan arsip.
- **US-04 (Kontrol Peran Anggota Board):** Admin Board dapat mengundang anggota ke dalam Board dan menetapkan perannya sebagai *Admin*, *Member*, atau *Observer*.
- **US-05 (Board Templates):** Pengguna dapat membuat papan baru dari galeri templat siap pakai (seperti *Manajemen Proyek, Sprint Agile, Kalender Konten, Tugas Pribadi*) maupun menyimpan papan miliknya sebagai templat baru.

### 3.3 Pengelolaan Kolom List & Kartu Kanban
- **US-06 (Manajemen Kolom List):** Anggota (*Admin/Member*) dapat menambah kolom status (*List*), mengubah judul kolom secara langsung (*inline edit*), menggeser urutan kolom secara horizontal, menyalin kolom beserta seluruh isinya, mengurutkan kartu di dalam kolom, memindahkan seluruh kartu ke kolom lain, serta mengarsipkan kolom.
- **US-07 (Pembuatan & Pemindahan Kartu):** Anggota dapat menambahkan kartu tugas pada kolom mana pun, menggeser kartu antar-kolom maupun mengubah urutan prioritasnya melalui *drag-and-drop* (atau menu pindah cepat di layar sentuh), menyalin kartu, memindahkan kartu lintas papan, serta mengarsipkan atau memulihkan kartu.
- **US-08 (Card Templates):** Anggota dapat menandai kartu tertentu sebagai templat tugas berulang sehingga kartu baru dengan struktur deskripsi, label, dan checklist yang sama dapat dibuat dalam satu klik.

### 3.4 Panel Detail Kartu & Kolaborasi Tim
- **US-09 (Deskripsi, Sampul & Custom Fields):** Saat mengklik kartu, terbuka panel detail yang memungkinkan anggota menulis deskripsi terformat rapi, memasang warna atau gambar sampul kartu (*Card Cover* mode pita atas atau penuh), serta mengisi kolom kustom (*Custom Fields* bertipe teks, angka, tanggal, centang, atau pilihan dropdown).
- **US-10 (Penugasan Anggota & Label Warna):** Anggota dapat menugaskan satu atau beberapa rekan tim ke sebuah kartu dan menyematkan label warna berketerangan teks (dilengkapi mode pola visual ramah buta warna).
- **US-11 (Multi-Checklist & Progres Otomatis):** Anggota dapat menambahkan satu atau lebih daftar periksa (*Checklist*) di dalam kartu, menambah/mencentang/mengubah urutan item tugas, memantau bilah persentase progres otomatis, serta mengubah item checklist menjadi kartu mandiri.
- **US-12 (Tanggal Mulai & Tenggat Waktu / Due Date):** Anggota dapat menetapkan tanggal mulai (*Start Date*) dan tenggat waktu (*Due Date* beserta jam) pada kartu, menandainya selesai, serta melihat indikator status warna otomatis (*Selesai*, *Segera Jatuh Tempo*, *Terlambat*, *Mendatang*).
- **US-13 (Lampiran Berkas & Tautan):** Anggota dapat mengunggah dokumen atau gambar dari perangkat maupun melampirkan tautan URL pada kartu, serta menjadikan gambar lampiran sebagai sampul kartu.
- **US-14 (Komentar, `@Mention`, Watch & Riwayat Aktivitas):** Anggota dapat menulis komentar diskusi, menyebut rekan tim dengan `@username`, mengikuti pembaruan kartu (*Watch*), dan meninjau log kronologis seluruh perubahan pada kartu maupun papan.

### 3.5 Multi-View, Pencarian, Pintasan & Otomasi
- **US-15 (Tampilan Board, Table, Calendar & Dashboard):** Pengguna dapat beralih tampilan satu papan antara **Board View** (Kanban), **Table View** (daftar tabel terurut), **Calendar View** (kalender bulanan tenggat waktu), dan **Dashboard View** (ringkasan grafik distribusi kartu per kolom, label, anggota, dan status tenggat).
- **US-16 (Filter Papan, Pencarian Global & Pintasan Keyboard):** Pengguna dapat menyaring kartu pada papan aktif berdasarkan kata kunci, anggota, label warna, atau tenggat waktu, melakukan pencarian global lintas seluruh papan yang dapat diakses, serta memakai pintasan keyboard cepat.
- **US-17 (Otomasi Aturan Sederhana & Notifikasi):** Admin Board dapat membuat aturan otomatisasi sederhana berpola pemicu dan aksi (*Trigger -> Action*, misalnya otomatis menandai tenggat waktu selesai saat kartu digeser ke kolom *Done*) dan pengguna menerima notifikasi dalam aplikasi (*In-App Notifications*) atas pembaruan kartu yang relevan.

---

## 4. Kriteria Keberhasilan (Acceptance Criteria)

1. Pengguna baru dapat mendaftar, masuk, membuat Workspace, dan membuat Board dalam waktu kurang dari 1 menit.
2. Pemindahan kartu antar-kolom dan pencentangan checklist terasa instan dan tersimpan permanen setelah halaman dimuat ulang.
3. Seluruh anggota tim dalam satu Board dapat berkolaborasi sesuai perannya (*Admin*, *Member*, *Observer*) tanpa kebocoran akses pada papan privat.
4. Antarmuka tampil bersih tanpa pergeseran horizontal tak terkendali pada ponsel (`360x800`) maupun desktop (`1920x1080`), mendukung Mode Terang & Gelap, dan bebas dari karakter emoji.

---

## 5. Batasan Ruang Lingkup (Out-of-Scope v1.0)

- Aplikasi mobile native terpisah untuk Android/iOS (pengguna seluler mengakses versi web responsif).
- Integrasi konektor pihak ketiga eksternal (Slack, Jira, GitHub, Google Drive).
- Fitur panggilan video atau suara bawaan di dalam papan.