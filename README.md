# Aplikasi CBT (Computer Based Test)

Aplikasi CBT berbasis PHP ini dirancang untuk memfasilitasi kegiatan ujian berbasis komputer, dilengkapi dengan fitur-fitur seperti upload soal, panel admin, dashboard guru, dashboard siswa, serta manajemen data sekolah dan pengguna.

# ⚙️ DevTools & Library Depedencies Version
- XAMPP version 3.3.0 (https://www.apachefriends.org/index.html)
- VSCode version 1.101.0 (code.visualstudio.com/download)
- Git for Gitbash version 2.49.0.windows.1 (git-scm.com/downloads)
- PHP version 8.2.12 (cli) (https://www.apachefriends.org/index.html)
- Composer version 2.8.9 (https://getcomposer.org/download/)
- PHP PDF (DomPDF) version 3.1.0 (composer require dompdf/dompdf)
- PHPExcel (PhpSpreadsheet) version 4.3.1 (composer require phpoffice/phpspreadsheet)
- google/apiclient 2.18.3
- google/apiclient-services 0.398.0
- google/auth 1.47.0

# ⚙️ Download dan Konfigurasi Google API :
- Buka gitbash di dalam folder proyek
- Jalankan perintah pada gitbash (composer require google/apiclient:^2.0)
- Download File credentials.json
- Buka: https://console.cloud.google.com/
- Buat Project → Aktifkan API yang dibutuhkan (misalnya Google Sheets API)
- Buat Credential:
- Pilih: OAuth Client ID atau Service Account
- Unduh file credentials.json
- Simpan file itu di folder project kamu.

## 📁 Struktur Folder

cbt/
│
├── app/
│   ├── controllers/
│   │    ├── AuthController.php
│   │    ├── AdminController.php
│   │    ├── GuruController.php
│   │    ├── UserController.php
│   │    └── DashboardController.php
│   │ 
│   ├── config/
│   │    └── config.php
│   │    └── database.php
│   │
│   ├── core/
│   │    └── App.php
│   │
│   ├── models/
│   │    └── AuthModel.php
│   │    └── DashboardModel.php
│   │ 
│   ├── middleware/
│   │    └── AuthMiddleware.php
│   │
│   └── views/
│        ├── auth/
│        │    ├── login_user.php  ===> Selesai
│        │    ├── admin_login.php  ===> Selesai
│        │    └── guru_login.php  ===> Selesai
│        ├── admin/
│        │    └── ruang_guru.php  ===> Selesai
│        │    └── hapus_guru.php  ===> Selesai
│        │    └── ruang_data.php
│        │    └── ruang_soal.php
│        │    └── ruang_ujian.php
│        │    └── ruang_informasi.php
│        │    └── upload_logo.php
│        ├── guru/
│        │    └── ruang_kelas.php
│        │    └── input_ruang_ujian.php
│        │    └── edit_ruang_ujian.php
│        │    └── hapus_ruang_ujian.php
│        │    └── proses_edit_token.php
│        │    └── list_soal.php
│        │    └── input_soal.php
│        │    └── nilai.php
│        ├── user/
│        │    └── mulai_ujian.php
│        │    └── form_token_ujian.php
│        └── dashboard/
│             ├── user_dashboard.php
│             ├── admin_dashboard.php
│             └── guru_dashboard.php
│    
│
├── public/
│   ├── assets/
│   │   ├── css/
│   │   │   └── style.css
│   │   └── js/
│   │       └── main.js
│   ├── src/
│   │   ├── img/
│   │   │   └── logo_sekolah/
│   └── index.php
│
├── .htaccess
│
└──  logout.php


### ⚙️ Fitur Utama

- **Login Sesi**: Menggunakan user id session untuk validasi pengguna.
- **Autentikasi Role**: Menggunakan user id dan role session untuk validasi pengguna.
- **Panel Admin**: 
- **Dashboard Guru**: 
- **Dashboard Siswa**: 
- **Manajemen Sekolah**: Menarik nama dan logo sekolah dari tabel `profil_sekolah`.
- **Manajemen User**: 
- **Manajemen Ujian**: 
- **Manajemen Soal**: 

#### 🧩 Database `name: universalDB, folder integrasi: app/config/database.php`

###### Jumlah Tabel (17) `users, siswa, profil_sekolah, soal, ruang_ujian, riwayat_ujian,dll`

```sql
CREATE TABLE profil (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  file_name VARCHAR(255),
  file_path VARCHAR(255)
);
Tabel profil_sekolah
sql
Copy
Edit
CREATE TABLE profil_sekolah (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama_sekolah VARCHAR(255) NOT NULL
);

🧪 Testing
Login terlebih dahulu

🛡️ Keamanan
Validasi session pengguna di semua endpoint sensitif

Validasi file upload (error check + path aman)

🚀 Deployment
Jalankan di server lokal menggunakan XAMPP versi 3.3.0

Letakkan folder di dalam htdocs/

Akses melalui: http://localhost/cbt/ Untuk mengakses view index (login user)

🧩 Alur Logika CRUD Ruang Ujian :

| Halaman / File          | Fungsi                                      |
| ----------------------- | ------------------------------------------- |
| `input_ruang_ujian.php` | Tambah ruang ujian baru                     |
| `list_ruang_ujian.php`  | Tampilkan list + tombol filter, edit, hapus |
| `edit_ruang_ujian.php`  | Form edit data berdasarkan ID ruang         |
| `hapus_ruang_ujian.php` | Menghapus data ruang berdasarkan ID         |


input_ruang_ujian.php
list_ruang_ujian.php
edit_ruang_ujian.php
hapus_ruang_ujian.php


RELASI DATABASE SISTEM TOKEN :

kelas      mapel      kejuruan
   \         |         /
    \        |        /
ruang_ujian (menyimpan token)
              |
            soal
              |
         pengerjaan
              |
           siswa


👨‍💻 Kontributor
Myself 😄
Open for collaboration!