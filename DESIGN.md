# Panduan Desain Teknoplan

Dokumen ini menetapkan standar tampilan, tema, tipografi, dan pola interaksi antarmuka untuk aplikasi manajemen proyek **Teknoplan** (`teknotama.com/plan`) agar selaras dengan identitas visual ekosistem **Teknotama** (`teknotama.com/games`).

## Identitas Visual dan Tema

| Elemen | Mode Terang | Mode Gelap |
| --- | --- | --- |
| Latar halaman | `#e9e4e5` | `#17181c` |
| Panel, kartu tugas, dan modal | `#fffafa` | `#202127` |
| Permukaan sekunder (kolom List Kanban & sidebar) | `#e3d3d6` | `#292a31` |
| Garis tepi (border & divider) | `#b6a8aa` | `#393b43` |
| Teks utama | `#161616` | `#f3f4f6` |
| Teks sekunder & metadata kartu | `#68595c` | `#a4a6ae` |
| Aksen utama & tombol CTA primer | Rose `#ce7c8a` | Rose muda `#e09aa6` |
| Penekanan aksi kritis / tenggat terlewat | Merah `#d9141d` | Merah terang `#f25c66` |

- **Pengalih Tema & Tautan Ekosistem:** CTA tautan sponsor `teknotama.com/?ref=teknoplan` diberi penekanan warna rose. Tombol pengalih tema berbentuk bulat, hanya memakai ikon vektor SVG bulan/matahari (tanpa teks atau emoji), dan diletakkan di sebelah tautan sponsor pada navbar.
- **Penyimpanan Preferensi Tema:** Preferensi tema disimpan pada `localStorage` dengan key `teknoplan-theme` serta disinkronkan antar-tab peramban. Mode terang menjadi pilihan bawaan saat belum ada preferensi tersimpan.
- **Palet Label Kartu (Trello Labels):** Menyediakan 8 warna label standar dengan kontras teks teruji (Hijau `#2f9e66`, Kuning `#e6a817`, Oranye `#d96b27`, Merah `#d9141d`, Ungu `#7c5dfa`, Biru `#2b7de9`, Cyan `#179bb0`, dan Rose `#ce7c8a`), dilengkapi opsi pola tekstur (*colorblind-friendly mode*).
- **Tipografi:** Tumpukan font memakai `Bahnschrift` / `'Arial Narrow'` untuk judul halaman dan judul board, `Georgia` untuk teks deskripsi panjang dan catatan, serta font `monospace` untuk label navigasi, kode ID kartu (`#TP-104`), penghitung checklist, dan pintasan keyboard.
- **Kebijakan Tanpa Emoji (Zero-Emoji Policy):** Seluruh elemen antarmuka (ikon menu, status tenggat waktu, lencana lampiran, reaksi aktivitas, dan notifikasi) wajib menggunakan ikon vektor SVG inline (Lucide Icons), tanpa karakter emoji.

## Susunan Halaman & Antarmuka Utama

1. **Navbar Tetap (Top Bar — Tinggi 52px):** Logo Teknoplan, pemilih Workspace (*dropdown*), menu Board Terbaru & Favorit (*Starred*), tombol **Buat** (*Create Board*), kolom pencarian global (`/`), ikon notifikasi lonceng dengan lencana angka belum dibaca, tombol bulat pengalih tema, tautan sponsor `teknotama.com`, dan menu profil pengguna (Pengaturan Akun & Keluar).
2. **Halaman Autentikasi (`/login` & `/register`):** Kartu terpusat bergaya panel portal dengan formulir email/username dan kata sandi, validasi langsung, serta pengalih tema di sudut atas.
3. **Beranda Workspace (`/dashboard`):** Sidebar kiri berisi daftar Workspace dan navigasi (Boards, Templates, Anggota Workspace, Pengaturan); area utama menampilkan bagian **Board Berbintang (Starred)**, **Baru Dilihat**, dan daftar **Board per Workspace** dengan kartu pratinjau latar belakang.
4. **Header Board (`/board/[slug]`):** Judul board (*inline-editable*), tombol bintang favorit, pemilih visibilitas (*Private / Workspace / Public*), avatar anggota board + tombol **Bagikan / Undang**, pengalih tampilan (**Board, Tabel, Kalender, Dashboard**), tombol **Filter** (`F`), tombol **Otomasi**, dan menu drawer kanan (**Menu Board**: Latar Belakang, Label, Custom Fields, Arsip Kartu/List, Aktivitas Board).
5. **Kanvas Kanban (Board View):** Tata letak gulir horizontal (*horizontal scroll*) berisi kolom-kolom **List** bertumpuk vertikal yang memuat **Card** tugas, tombol `+ Tambah kartu` di bagian bawah setiap list, serta kolom `+ Tambah list lain` di sisi paling kanan.
6. **Panel Detail Kartu (Card Back Modal):** Dialog modal dua kolom (lebar maksimal `768px`) yang muncul saat kartu diklik: area kiri berisi sampul kartu, judul, lokasi list, lencana anggota/label/tenggat waktu, deskripsi Markdown, multi-checklist dengan bilah progres, lampiran file/tautan, serta riwayat komentar & aktivitas; area kanan berisi bilah tombol aksi (*Anggota, Label, Checklist, Tanggal, Lampiran, Sampul, Custom Fields, Pindahkan, Salin, Jadikan Template, Arsipkan*).

## Interaksi Kartu & Responsivitas

- **Kartu Tugas (Card Front):** Menampilkan sampul warna/gambar (jika diatur), pita label warna, judul kartu, serta baris lencana ringkas di bagian bawah (ikon mata *Watch*, lencana *Due Date* dengan kode warna status, ikon deskripsi, jumlah komentar, jumlah lampiran, rasio progres checklist `3/5`, dan avatar anggota di kanan bawah).
- **Drag-and-Drop Lintas Perangkat:** Mendukung seret-dan-lepas (*drag-and-drop*) kartu antar-list maupun pengurutan ulang list secara horizontal dengan efek bayangan *placeholder* miring ringan (`rotate(2deg)`), serta tombol pindah cepat pada menu aksi kartu untuk kenyamanan layar sentuh ponsel (`360x800`).
- **Aksesibilitas & Keyboard:** Seluruh kartu, kolom list, dan tombol dapat dijangkau melalui keyboard dengan indikator fokus jelas dan mendukung pintasan cepat (`N`, `F`, `L`, `M`, `D`, `Space`, `Esc`).

## Rute & Lingkungan Eksekusi

- **Bahasa Antarmuka Utama:** Bahasa Indonesia.
- **Jalur Aplikasi (Base Path):** Berjalan pada sub-direktori `/plan` di dalam root `htdocs` server VPS (misalnya `teknotama.com/plan`) menggunakan aturan `.htaccess` Apache untuk perutean bersih tanpa ekspos ekstensi `.php`.