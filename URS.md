# **USER REQUIREMENTS SPECIFICATION (URS)**

TEKNOPLAN — Aplikasi Manajemen Proyek & Kolaborasi Kanban Mandiri

| Atribut | Keterangan |
| :---- | :---- |
| Nama Aplikasi | TEKNOPLAN — Aplikasi Manajemen Proyek & Kolaborasi Kanban Mandiri |
| Kode Singkat Proyek | TEKNOPLAN |
| Penyusun | Tim Pengembangan Teknotama |
| Tujuan Pengembangan | Spec-Driven Development (Panduan Implementasi PHP Modular di VPS) |
| Pengguna Utama | Multi-User (Individu, Tim Proyek, & Anggota Workspace dengan Autentikasi Akun) |
| Tanggal Dokumen | 14 Desember 2026 |
| Status Dokumen | Draft v1.0 (Acuan Resmi Penyusunan SRS, SDD, PRD, & DESIGN) |

# **1. Pendahuluan & Profil Pengguna (Multi-User)**

Dokumen User Requirements Specification (URS) ini mendefinisikan kebutuhan operasional dan pengalaman pengguna akhir terhadap aplikasi manajemen proyek dan kolaborasi visual berbasis papan Kanban (**TEKNOPLAN**). Seluruh butir kebutuhan pada dokumen ini disusun sebagai acuan resmi untuk tahap perancangan perangkat lunak (`SRS`, `SDD`, `PRD`, dan `Design.md`) serta implementasi aplikasi berbasis PHP pada server VPS (`htdocs`) yang terintegrasi dengan basis data ekosistem Teknogames.

| Atribut | Rincian |
| :---- | :---- |
| Kode Aktor | 01 (Workspace Admin / Pemilik Board), 02 (Board Member / Kolaborator), 03 (Observer / Viewer) |
| Peran | Pengelola Proyek, Anggota Tim Lintas Divisi, dan Pemantau Progres Kerja |
| Fokus Operasional | Mengorganisasi tugas, alur kerja (*workflow*), tenggat waktu, lampiran berkas, dan kolaborasi tim secara real-time melalui papan Kanban dan tampilan multi-view |
| Model Operasional | Akses berbasis akun terdaftar (*Login*), pengelolaan multi-workspace dan multi-board dengan kendali hak akses per peran, serta penyebaran langsung di server VPS tanpa proses kompilasi rumit |
| Tanggal Dokumen | 14 Desember 2026 |

# **2. Analisis Masalah & Proses Bisnis (As-Is vs To-Be)**

## **2.1 Kondisi Saat Ini (As-Is) & Kendala Operasional**

Saat ini, pengelolaan tugas tim dan proyek internal menggunakan layanan manajemen proyek komersial pihak ketiga (seperti Trello versi gratis) maupun pencatatan manual memiliki beberapa keterbatasan operasional:

* **Batasan Fitur Kolaborasi & Tampilan Lanjutan pada Paket Gratis:** Tampilan alternatif di luar papan Kanban (seperti *Table View*, *Calendar View*, dan *Dashboard* ringkasan beban kerja), kolom kustom (*Custom Fields*), pembatasan kuota board per workspace, serta otomatisasi aturan kerja (*Rule Automation*) dibatasi pada paket berbayar per pengguna per bulan.
* **Keterpisahan Ekosistem & Kepemilikan Data:** Data proyek, lampiran berkas internal, dan riwayat aktivitas tim tersimpan di server luar tanpa integrasi langsung dengan ekosistem domain dan basis data **Teknotama** yang sudah berjalan.
* **Kompleksitas Penyebaran (Deployment) di VPS:** Penggunaan *framework* frontend modern berbasis *build step* memperlambat siklus pembaruan file langsung ke direktori `htdocs` server VPS melalui FileZilla.

## **2.2 Proses Usulan (To-Be — Aplikasi Web Mandiri TEKNOPLAN)**

Membangun aplikasi manajemen proyek mandiri (**TEKNOPLAN**) berbasis **PHP** dan **Vanilla JavaScript** yang di-deploy langsung di direktori `htdocs` server VPS serta berbagi basis data dengan portal **Teknogames** agar pengguna dapat:

* Mengakses ruang kerja pribadi dan tim melalui sistem autentikasi akun (*Register* dan *Login*) dengan pemisahan hak akses (*Admin*, *Member*, dan *Observer*).
* Mengelola proyek menggunakan hierarki penuh ala Trello (**Workspace -> Board -> List -> Card**) dengan interaksi *drag-and-drop* yang responsif di desktop maupun ponsel.
* Membuka seluruh kapabilitas manajemen tugas tanpa batasan langganan: multi-checklist dengan progres otomatis, label warna, penetapan anggota, tanggal mulai & tenggat waktu, lampiran berkas/tautan, sampul kartu, kolom kustom (*Custom Fields*), komentar tim, dan riwayat audit aktivitas.
* Beralih antar-tampilan kerja (**Board View**, **Table View**, **Calendar View**, dan **Dashboard Analytics**), menggunakan templat papan/kartu, serta mengatur otomatisasi aturan sederhana (*Trigger -> Action*).

# **3. Metode Pengumpulan Kebutuhan & Matriks Kode Referensi**

Penyusunan kebutuhan dilakukan melalui analisis paritas fitur aplikasi papan Kanban standar industri (OBS) dan penetapan kendala infrastruktur VPS yang ada (DOK) guna menjamin keterlacakan (*traceability*) ke tahap SRS dan SDD:

| Kode Referensi | Jenis & Sumber Data | Ringkasan Temuan / Kebutuhan Utama |
| :---- | :---- | :---- |
| OBS.01-001 | Analisis Paritas Fitur Trello (Inti) | Pengguna membutuhkan struktur hierarki Workspace, Board, List, dan Card yang dapat digeser secara *drag-and-drop*, dilengkapi detail kartu (deskripsi, anggota, label, checklist, tanggal, lampiran, sampul, dan komentar). |
| OBS.01-002 | Analisis Paritas Fitur Trello (Lanjutan) | Pengguna membutuhkan tampilan multi-view (Tabel, Kalender, Dashboard), pencarian & filter cepat, pintasan keyboard, templat board/kartu, kolom kustom, serta aturan otomatisasi alur kerja sederhana. |
| OBS.01-003 | Analisis Kolaborasi & Hak Akses | Sistem wajib mewajibkan autentikasi akun (*Login*) dan mendukung kolaborasi tim dalam satu Workspace atau Board dengan pembedaan hak akses Admin, Member, dan Observer serta notifikasi aktivitas. |
| DOK.01-001 | Keputusan Infrastruktur & Deployment | Aplikasi wajib dibangun menggunakan PHP dan aset web standar tanpa proses kompilasi (*build step*) agar dapat langsung diunggah via FileZilla ke folder `htdocs` VPS, serta menyatu dengan basis data yang digunakan portal `games`. |
| DOK.01-002 | Keputusan Standar Visual & UX | Antarmuka wajib mengikuti palet warna terang/gelap, tipografi, dan kebijakan tanpa emoji (100% ikon SVG) sesuai standar ekosistem Teknotama (`Design.md`). |

# **4. Spesifikasi Kebutuhan Pengguna (User Requirements Specification - URS)**

## **4.1 Konvensi Penamaan Kode Kebutuhan**

Setiap butir kebutuhan menggunakan format `UR.TEKNOPLAN.01-XXX` untuk kebutuhan fungsional dan `NFR.TEKNOPLAN.01-XXX` untuk kebutuhan non-fungsional, ditulis dari sudut pandang kebutuhan pengguna akhir.

## **4.2 Tabel Kebutuhan Fungsional (User Requirements)**

| Kode | Kebutuhan | Referensi |
| :---- | :---- | :---- |
| UR.TEKNOPLAN.01-001 | Pengguna dapat mendaftarkan akun baru, masuk (*Login*) menggunakan email/username dan kata sandi, mengelola profil (nama tampilan, avatar, dan ubah kata sandi), serta keluar (*Logout*) dari sesi aktif. | OBS.01-003 |
| UR.TEKNOPLAN.01-002 | Pengguna dapat membuat, mengubah pengaturan, dan mengelola beberapa Workspace (Ruang Kerja) serta mengundang pengguna lain ke dalam Workspace dengan peran Admin atau Member. | OBS.01-001, OBS.01-003 |
| UR.TEKNOPLAN.01-003 | Pengguna dapat membuat Board (Papan Proyek) baru di dalam Workspace dengan pilihan latar belakang (warna solid, gradasi, atau gambar), pengaturan visibilitas (*Private*, *Workspace*, *Public Read-Only*), menandai board sebagai Favorit (*Starred*), serta menutup (*Close*) atau membuka kembali board arsip. | OBS.01-001, OBS.01-003 |
| UR.TEKNOPLAN.01-004 | Pengguna dapat mengundang anggota spesifik ke dalam suatu Board dengan peran Admin, Member, atau Observer (hanya baca & komentar) serta mengatur hak izin pembuatan list/kartu. | OBS.01-003 |
| UR.TEKNOPLAN.01-005 | Pengguna dapat menambah, mengubah judul secara langsung (*inline edit*), menyalin (*Copy*), mengurutkan isi kartu, mengarsipkan, serta menggeser urutan kolom **List** secara horizontal pada suatu Board. | OBS.01-001 |
| UR.TEKNOPLAN.01-006 | Pengguna dapat membuat **Card** (Kartu Tugas) pada List mana pun, memindahkannya antar-List maupun mengubah urutan vertikalnya melalui *drag-and-drop* (atau tombol pindah cepat di perangkat seluler), serta menyalin, memindahkan lintas board, atau mengarsipkan kartu. | OBS.01-001 |
| UR.TEKNOPLAN.01-007 | Pengguna dapat membuka panel detail kartu untuk menulis deskripsi terformat (Markdown/rich-text), menetapkan satu atau lebih anggota penanggung jawab (*Members*), serta memasang sampul warna atau gambar (*Card Cover*) pada kartu. | OBS.01-001 |
| UR.TEKNOPLAN.01-008 | Pengguna dapat membuat dan menyematkan label warna berketerangan teks (*Labels*) pada kartu serta mengaktifkan mode pola visual ramah buta warna. | OBS.01-001 |
| UR.TEKNOPLAN.01-009 | Pengguna dapat menambahkan satu atau lebih daftar periksa (**Checklist**) di dalam sebuah kartu, menambah/mencentang/mengubah urutan item tugas, memantau bilah persentase progres otomatis, serta mengonversi item checklist menjadi kartu mandiri. | OBS.01-001 |
| UR.TEKNOPLAN.01-010 | Pengguna dapat mengatur tanggal mulai (*Start Date*) dan tenggat waktu (**Due Date** beserta jam) pada kartu, menandainya sebagai selesai, serta melihat indikator warna status otomatis (Mendatang, Segera Jatuh Tempo, Terlambat, Selesai). | OBS.01-001 |
| UR.TEKNOPLAN.01-011 | Pengguna dapat melampirkan berkas dokumen/gambar dari perangkat maupun tautan URL eksternal (**Attachments**) pada kartu serta menjadikan gambar lampiran sebagai sampul kartu. | OBS.01-001 |
| UR.TEKNOPLAN.01-012 | Pengguna dapat menulis komentar diskusi (dengan dukungan penyebutan `@username`) dan memantau riwayat kronologis seluruh perubahan aktivitas pada kartu maupun board. | OBS.01-001, OBS.01-003 |
| UR.TEKNOPLAN.01-013 | Pengguna dapat menyaring kartu pada suatu Board secara instan berdasarkan kata kunci, anggota, label warna, dan status tenggat waktu, serta melakukan pencarian global lintas seluruh Workspace. | OBS.01-002 |
| UR.TEKNOPLAN.01-014 | Pengguna dapat beralih tampilan Board antara **Board View** (Kanban), **Table View** (daftar tabel terurut), **Calendar View** (kalender bulanan berdasarkan tenggat waktu), dan **Dashboard View** (grafik ringkasan distribusi kartu). | OBS.01-002 |
| UR.TEKNOPLAN.01-015 | Pengguna dapat menggunakan **Board Templates** dan **Card Templates** siap pakai untuk mempercepat pembuatan proyek berulang serta menambahkan **Custom Fields** (Teks, Angka, Dropdown, Tanggal, Checkbox) pada kartu. | OBS.01-002 |
| UR.TEKNOPLAN.01-016 | Pengguna dapat mengatur aturan otomatisasi sederhana berbasis pemicu dan aksi (*Trigger -> Action*, misalnya otomatis menandai selesai saat kartu digeser ke kolom *Done*) serta menerima notifikasi dalam aplikasi (*In-App Notifications*) atas pembaruan kartu yang diikuti (*Watched*). | OBS.01-002, OBS.01-003 |

## **4.3 Tabel Kebutuhan Non-Fungsional (NFR)**

| Kode | Kebutuhan | Referensi |
| :---- | :---- | :---- |
| NFR.TEKNOPLAN.01-001 | Aplikasi dapat dijalankan langsung di lingkungan server web PHP (`htdocs` pada VPS) setelah diunggah melalui FileZilla tanpa memerlukan proses kompilasi atau *build* Node.js/Next.js di server maupun komputer lokal. | DOK.01-001 |
| NFR.TEKNOPLAN.01-002 | Penyimpanan data Teknoplan dapat berbagi instans basis data yang sama dengan portal Teknogames (`games`) tanpa menimbulkan bentrokan nama tabel maupun gangguan kinerja pada aplikasi game. | DOK.01-001 |
| NFR.TEKNOPLAN.01-003 | Pengguna dapat mengoperasikan seluruh fitur papan Kanban, drag-and-drop kartu, modal detail kartu, dan tampilan multi-view secara responsif baik pada layar ponsel (`360x800`) maupun desktop (`1920x1080`) dengan dukungan Mode Terang dan Mode Gelap. | DOK.01-002 |
| NFR.TEKNOPLAN.01-004 | Seluruh data proyek privat terlindungi oleh autentikasi sesi terenkripsi dan validasi hak akses peran di sisi server sehingga pengguna yang tidak diundang tidak dapat membaca atau memodifikasi board privat. | OBS.01-003 |
| NFR.TEKNOPLAN.01-005 | Interaksi pemindahan kartu (*drag-and-drop*), pencentangan checklist, dan penyaringan kartu memberikan umpan balik visual instan (< 200 ms) di antarmuka pengguna dengan sinkronisasi latar belakang yang andal. | OBS.01-001, OBS.01-002 |
| NFR.TEKNOPLAN.01-006 | Seluruh elemen visual antarmuka menggunakan ikon vektor SVG bersih tanpa karakter emoji dan mendukung pintasan keyboard standar produktivitas. | DOK.01-002 |

# **5. Batasan Tegas Ruang Lingkup (Out-of-Scope Versi 1.0)**

Untuk menjaga fokus pengembangan versi pertama (v1.0) agar ringan, cepat di-deploy di VPS, dan mudah dipelihara, hal-hal berikut secara tegas berada di luar lingkup v1.0:

* **Aplikasi Mobile Native (Android/iOS):** Akses melalui perangkat seluler dilayani sepenuhnya melalui antarmuka web responsif (*mobile web*).
* **Kompilasi Frontend Berbasis Node.js / Bundler:** Tidak menggunakan Next.js, React build pipeline, Webpack, maupun Vite; seluruh skrip sisi klien ditulis menggunakan JavaScript modular standar yang langsung dieksekusi oleh peramban.
* **Integrasi OAuth & Power-Ups Pihak Ketiga Eksternal:** Tidak mencakup konektor langsung ke Slack, Jira, Google Drive picker, atau GitHub webhook pada v1.0.
* **Panggilan Video / Audio Bawaan:** Kolaborasi tim difokuskan pada komentar kartu, `@mention`, dan notifikasi dalam aplikasi.
* **Penyimpanan Lampiran di Object Storage Eksternal:** Pada v1.0, berkas lampiran kartu disimpan langsung di direktori terproteksi pada server VPS (`htdocs/plan/uploads/`).