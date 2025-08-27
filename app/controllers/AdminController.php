<?php
class AdminController {
    private $conn;

    public function __construct($mysqli) {
        $this->conn = $mysqli;
    }

// LOGIN ADMIN CONTROLLER (login_admin.php)
public function login() {
    $error = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';

        $stmt = $this->conn->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows > 0) {
            $admin = $result->fetch_assoc();
            if (password_verify($password, $admin['password'])) {
                $_SESSION['username'] = $admin['username'];
                $_SESSION['role'] = 'admin';
                header("Location: index.php?page=admin_dashboard");
                exit;
            }
        }

        $error = "Username atau password salah.";
    }

    include 'views/login_admin.php';
}

    // EDIT PROFIL
    public function editProfilAdmin()
{
    AuthMiddleware::requireRole('admin');

    $id = $_POST['user_id'] ?? null;
    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    echo "Masuk ke method editProfilAdmin()!";
    var_dump($_POST);
    var_dump($_FILES);
    exit;

    if (empty($nama) || empty($username) || empty($email)) {
        header("Location: index.php?page=edit_profil_admin&error=kosong");
        exit;
    }

    // Cek duplikasi username/email
    $query = "SELECT user_id FROM users WHERE (username = ? OR email = ?) AND user_id != ?";
    $stmt = $this->conn->prepare($query);
    $stmt->bind_param("ssi", $username, $email, $id);
    $stmt->execute();
    $cekDuplikat = $stmt->get_result();

    if ($cekDuplikat->num_rows > 0) {
        header("Location: index.php?page=edit_profil_admin&error=duplikat");
        exit;
    }

    // Cek password
    $hash = null;
    if (!empty($password)) {
        if ($password !== $confirmPassword) {
            header("Location: index.php?page=edit_profil_admin&error=password_tidak_sesuai");
            exit;
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
    }

    // ======== Upload Logo ============
    $logoFile = $_FILES['logo'] ?? null;
    $logoPath = null;

    // Ambil logo lama dari database
    $stmt = $this->conn->prepare("SELECT logo_path FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $oldData = $stmt->get_result()->fetch_assoc();
    $oldLogo = $oldData['logo_path'] ?? null;

    if ($logoFile && $logoFile['error'] === UPLOAD_ERR_OK) {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        if (!in_array($logoFile['type'], $allowedTypes)) {
            header("Location: index.php?page=edit_profil_admin&error=logo_format");
            exit;
        }

        $uploadDir = __DIR__ . '/../public/img/logo/';
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $ext = pathinfo($logoFile['name'], PATHINFO_EXTENSION);
        $newFileName = 'logo_' . time() . '_' . rand(100, 999) . '.' . $ext;
        $destination = $uploadDir . $newFileName;

        if (move_uploaded_file($logoFile['tmp_name'], $destination)) {
            $logoPath = $newFileName;

            // Hapus logo lama (jika bukan default)
            if ($oldLogo && file_exists($uploadDir . $oldLogo) && $oldLogo !== 'default.png') {
                unlink($uploadDir . $oldLogo);
            }
        }
    }

    // ========== Update ke Database ==========
    if ($hash && $logoPath) {
        $stmt = $this->conn->prepare("UPDATE users SET nama = ?, username = ?, email = ?, password = ?, logo_path = ? WHERE user_id = ?");
        $stmt->bind_param("sssssi", $nama, $username, $email, $hash, $logoPath, $id);
    } elseif ($hash) {
        $stmt = $this->conn->prepare("UPDATE users SET nama = ?, username = ?, email = ?, password = ? WHERE user_id = ?");
        $stmt->bind_param("ssssi", $nama, $username, $email, $hash, $id);
    } elseif ($logoPath) {
        $stmt = $this->conn->prepare("UPDATE users SET nama = ?, username = ?, email = ?, logo_path = ? WHERE user_id = ?");
        $stmt->bind_param("ssssi", $nama, $username, $email, $logoPath, $id);
    } else {
        $stmt = $this->conn->prepare("UPDATE users SET nama = ?, username = ?, email = ? WHERE user_id = ?");
        $stmt->bind_param("sssi", $nama, $username, $email, $id);
    }

    if ($stmt->execute()) {
        header("Location: index.php?page=edit_profil_admin&success=berhasil");
    } else {
        header("Location: index.php?page=edit_profil_admin&error=gagal_update");
    }
    exit;
}

public function simpanLogo()
{
    AuthMiddleware::requireRole('admin');

    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../public/img/logo/';
        $uploadPath = $uploadDir . 'logo_sekolah.png';

        // Hapus file lama jika ada
        if (file_exists($uploadPath)) {
            unlink($uploadPath);
        }

        // Pastikan folder ada
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        // Simpan file baru
        move_uploaded_file($_FILES['logo']['tmp_name'], $uploadPath);

        header("Location: index.php?page=edit_profil_admin&success=logo_diupdate");
        exit;
    }

    header("Location: index.php?page=edit_profil_admin&error=logo_gagal");
    exit;
}


// HAPUS GURU CONTROLLER
   public function hapusGuru(){
    AuthMiddleware::requireRole('admin');  // pastikan hanya admin yg bisa hapus

    $id = $_GET['id'] ?? null;

    if ($id) {
        // Pakai koneksi dari property class, bukan buat baru
        $stmt = $this->conn->prepare("SELECT user_id FROM data_guru WHERE data_guru_id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();

        if ($result) {
            $user_id = $result['user_id'];

            // Hapus dari data_guru
            $stmt1 = $this->conn->prepare("DELETE FROM data_guru WHERE data_guru_id = ?");
            $stmt1->bind_param("i", $id);
            $stmt1->execute();

            // Hapus dari users
            $stmt2 = $this->conn->prepare("DELETE FROM users WHERE user_id = ?");
            $stmt2->bind_param("i", $user_id);
            $stmt2->execute();

            // Redirect ke halaman ruang guru dengan pesan sukses
            header("Location: index.php?page=ruang_guru&success=hapus");
            exit;
        }
    }

    // Jika id tidak valid atau proses gagal, redirect tetap ke ruang guru dengan error
    header("Location: index.php?page=ruang_guru&error=hapus_gagal");
    exit;
}

// RUANG UJIAN CONTROLLER
public function simpanRuangUjian($nama_kelas, $nama_mapel, $nama_kejuruan) {
    try {
        // Ambil atau simpan ID kelas
        $stmt1 = $this->conn->prepare("SELECT kelas_id FROM kelas WHERE nama_kelas = ?");
        $stmt1->bind_param("s", $nama_kelas);
        $stmt1->execute();
        $result1 = $stmt1->get_result();
        if ($row1 = $result1->fetch_assoc()) {
            $kelas_id = $row1['kelas_id'];
        } else {
            $stmtInsert1 = $this->conn->prepare("INSERT INTO kelas (nama_kelas) VALUES (?)");
            $stmtInsert1->bind_param("s", $nama_kelas);
            $stmtInsert1->execute();
            $kelas_id = $stmtInsert1->insert_id;
            $stmtInsert1->close();
        }
        $stmt1->close();

        // Ambil atau simpan ID mapel
        $stmt2 = $this->conn->prepare("SELECT mapel_id FROM mapel WHERE nama_mapel = ?");
        $stmt2->bind_param("s", $nama_mapel);
        $stmt2->execute();
        $result2 = $stmt2->get_result();
        if ($row2 = $result2->fetch_assoc()) {
            $mapel_id = $row2['mapel_id'];
        } else {
            $stmtInsert2 = $this->conn->prepare("INSERT INTO mapel (nama_mapel) VALUES (?)");
            $stmtInsert2->bind_param("s", $nama_mapel);
            $stmtInsert2->execute();
            $mapel_id = $stmtInsert2->insert_id;
            $stmtInsert2->close();
        }
        $stmt2->close();

        // Ambil atau simpan ID kejuruan
        $stmt3 = $this->conn->prepare("SELECT kejuruan_id FROM kejuruan WHERE nama_kejuruan = ?");
        $stmt3->bind_param("s", $nama_kejuruan);
        $stmt3->execute();
        $result3 = $stmt3->get_result();
        if ($row3 = $result3->fetch_assoc()) {
            $kejuruan_id = $row3['kejuruan_id'];
        } else {
            $stmtInsert3 = $this->conn->prepare("INSERT INTO kejuruan (nama_kejuruan) VALUES (?)");
            $stmtInsert3->bind_param("s", $nama_kejuruan);
            $stmtInsert3->execute();
            $kejuruan_id = $stmtInsert3->insert_id;
            $stmtInsert3->close();
        }
        $stmt3->close();

        // Cek apakah kombinasi sudah ada
        $checkStmt = $this->conn->prepare("SELECT ruang_ujian_id FROM ruang_ujian WHERE kelas_id = ? AND mapel_id = ? AND kejuruan_id = ?");
        $checkStmt->bind_param("iii", $kelas_id, $mapel_id, $kejuruan_id);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();

        if ($checkResult->num_rows === 0) {
            $insertStmt = $this->conn->prepare("INSERT INTO ruang_ujian (kelas_id, mapel_id, kejuruan_id) VALUES (?, ?, ?)");
            $insertStmt->bind_param("iii", $kelas_id, $mapel_id, $kejuruan_id);
            $insertStmt->execute();
            $insertStmt->close();
        }
        $checkStmt->close();

        return true;
    } catch (Exception $e) {
        error_log("Gagal menyimpan data ruang ujian: " . $e->getMessage());
        return false;
    }
}


public static function getAllSiswa() {
    require_once __DIR__ . '/../config/database.php';
    $db = getConnection();

    $query = "SELECT * FROM siswa";
    $result = $db->query($query);

    $data = [];
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    return $data;
}

public function getAllKejuruan() {
    require_once __DIR__ . '/../config/database.php';
    $db = getConnection();

    $query = "SELECT * FROM kejuruan";
    $result = $db->query($query);

    $data = [];
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    return $data;
}

// DAFTAR PESERTA CONTROLLER
public function daftarPeserta() {
    AuthMiddleware::requireRole('admin'); // Pastikan hanya admin yang bisa akses

    $siswaList = self::getAllSiswa(); // Ambil data siswa
    require_once __DIR__ . '/../views/admin/daftar_peserta.php';
 // Tampilkan view
}

public function toggleStatus() {
    $id = $_GET['id'] ?? null;

    if (!$id) {
        header("Location: index.php?page=daftar_peserta");
        exit;
    }

    $stmt = $this->conn->prepare("SELECT status_active FROM siswa WHERE siswa_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();

    if ($result) {
        $newStatus = $result['status_active'] === 'activated' ? 'deactivated' : 'activated';

        $update = $this->conn->prepare("UPDATE siswa SET status_active = ? WHERE siswa_id = ?");
        $update->bind_param("si", $newStatus, $id);
        $update->execute();
    }

    header("Location: index.php?page=daftar_peserta");
    exit;
}

// Untuk menampilkan kejuruan pada kolom keujuran yang ada di daftar_peserta.php
public function setKejuruanPeserta($siswa_id, $kejuruan_id) {
    require_once __DIR__ . '/../config/database.php';
    $db = getConnection();

    $stmt = $db->prepare("UPDATE siswa SET kejuruan_id = ? WHERE siswa_id = ?");
    $stmt->bind_param("ii", $kejuruan_id, $siswa_id);
    return $stmt->execute();
}


// ================== HAPUS ==================
public function hapusRuangUjian($id) {
    // Ambil relasi ID dari ruang_ujian
    $stmt = $this->conn->prepare("SELECT kelas_id, mapel_id, kejuruan_id FROM ruang_ujian WHERE ruang_ujian_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $data = $result->fetch_assoc();
    $stmt->close();

    if (!$data) {
        return false;
    }

    $kelas_id = $data['kelas_id'];
    $mapel_id = $data['mapel_id'];
    $kejuruan_id = $data['kejuruan_id'];

    // Hapus kejuruan
    $stmt = $this->conn->prepare("DELETE FROM kejuruan WHERE kejuruan_id = ?");
    $stmt->bind_param("i", $kejuruan_id);
    $stmt->execute();
    $stmt->close();

    // Hapus mapel
    $stmt = $this->conn->prepare("DELETE FROM mapel WHERE mapel_id = ?");
    $stmt->bind_param("i", $mapel_id);
    $stmt->execute();
    $stmt->close();

    // Hapus kelas
    $stmt = $this->conn->prepare("DELETE FROM kelas WHERE kelas_id = ?");
    $stmt->bind_param("i", $kelas_id);
    $stmt->execute();
    $stmt->close();

    // TERAKHIR: Hapus ruang ujian
    $stmt = $this->conn->prepare("DELETE FROM ruang_ujian WHERE ruang_ujian_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    return true;
}

// ================== RUANG KELAS ==================
    public function getRuangKelas() {
      $query = " SELECT 
              rk.ruang_kelas_id AS id_ruang_kelas,
              k.nama_kelas, 
              m.nama_mapel, 
              j.nama_kejuruan,
              rk.token
          FROM ruang_kelas rk
          JOIN ruang_ujian ru ON rk.ruang_ujian_id = ru.ruang_ujian_id
          JOIN kelas k ON ru.kelas_id = k.kelas_id
          JOIN mapel m ON ru.mapel_id = m.mapel_id
          JOIN kejuruan j ON ru.kejuruan_id = j.kejuruan_id
          ORDER BY rk.ruang_kelas_id DESC
      ";

      $result = $this->conn->query($query);
      $data = [];

      if ($result && $result->num_rows > 0) {
          while ($row = $result->fetch_assoc()) {
              $data[] = $row;
          }
      }

      return $data;
    }

    // ================== LIST RUANG KELAS ==================
    public function RuangKelas() {
        AuthMiddleware::requireRole('admin');

        $ruangKelas = $this->getRuangKelas();

        include_once __DIR__ . '/../views/admin/ruang_kelas_by_admin.php';
    }

    // ================== DATA MASTER ==================
    private function getAllKelas() {
        $result = $this->conn->query("SELECT * FROM kelas");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    private function getAllMapel() {
        $result = $this->conn->query("SELECT * FROM mapel");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // public function getAllKejuruan() {
    //     $result = $this->conn->query("SELECT * FROM kejuruan");
    //     return $result->fetch_all(MYSQLI_ASSOC);
    // }

    // ================== FORM INPUT ==================
    public function formInputRuangUjian() {
        AuthMiddleware::requireRole('admin');

        $message = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $kelas_id = $_POST['kelas_id'];
            $mapel_id = $_POST['mapel_id'];
            $kejuruan_id = $_POST['kejuruan_id'];

            $result = $this->simpanRuangKelas($kelas_id, $mapel_id, $kejuruan_id);
            $message = $result ? "✅ Data berhasil disimpan!" : "❌ Gagal menyimpan data.";
        }

        $kelas = $this->getAllKelas();
        $mapel = $this->getAllMapel();
        $kejuruan = $this->getAllKejuruan();

        require_once __DIR__ . '/../views/admin/input_ruang_ujian_by_admin.php';
    }

    // Simpan Data ke Tabel ruang_kelas Berdasarkan id ruang_ujian
    public function simpanRuangKelas() {
      AuthMiddleware::requireRole('admin');

      if ($_SERVER['REQUEST_METHOD'] === 'POST') {
          $kelas_id = intval($_POST['kelas_id'] ?? 0);
          $mapel_id = intval($_POST['mapel_id'] ?? 0);
          $kejuruan_id = intval($_POST['kejuruan_id'] ?? 0);
          $token = trim($_POST['token'] ?? '');

          if ($kelas_id && $mapel_id && $kejuruan_id && $token !== '') {
              // Cari ID ruang_ujian berdasarkan relasi
              $stmt = $this->conn->prepare("
                  SELECT ruang_ujian_id FROM ruang_ujian 
                  WHERE kelas_id = ? AND mapel_id = ? AND kejuruan_id = ?
                  LIMIT 1
              ");
              $stmt->bind_param("iii", $kelas_id, $mapel_id, $kejuruan_id);
              $stmt->execute();
              $result = $stmt->get_result();
              $ruang_ujian = $result->fetch_assoc();

              if ($ruang_ujian && isset($ruang_ujian['ruang_ujian_id'])) {
                  $id_ruang_ujian = intval($ruang_ujian['ruang_ujian_id']);

                  // Simpan token dan ID relasi ke tabel ruang_kelas
                  $stmt2 = $this->conn->prepare("
                      INSERT INTO ruang_kelas (ruang_ujian_id, token) VALUES (?, ?)
                  ");
                  $stmt2->bind_param("is", $id_ruang_ujian, $token);

                  if ($stmt2->execute()) {
                      header("Location: index.php?page=ruang_kelas_by_admin&success=1");
                      exit;
                  }
              }
          }
      }

      header("Location: index.php?page=input_ruang_ujian_by_admin&error=1");
      exit;
  }

  // ================== AMBIL DATA SOAL BERDASARKAN TOKEN ==================
    public function getSoalByToken($token) {
        AuthMiddleware::requireRole('admin');

        $stmt = $this->conn->prepare(" SELECT s.*, m.nama_mapel, k.nama_kelas, j.nama_kejuruan FROM soal s
            JOIN ruang_kelas rk ON s.ruang_kelas_id = rk.ruang_kelas_id
            JOIN ruang_ujian ru ON rk.ruang_ujian_id = ru.ruang_ujian_id
            JOIN mapel m ON ru.mapel_id = m.mapel_id
            JOIN kelas k ON ru.kelas_id = k.kelas_id
            JOIN kejuruan j ON ru.kejuruan_id = j.kejuruan_id
            WHERE rk.token = ?
            ORDER BY s.soal_id ASC
        ");
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $result = $stmt->get_result();
        $soal = [];

        while ($row = $result->fetch_assoc()) {
            $soal[] = $row;
        }

        return $soal;
    }

    // ================== VIEW LIST SOAL BERDASARKAN TOKEN ==================
    public function viewSoalByToken() {
        AuthMiddleware::requireRole('admin');

        $token = $_GET['token'] ?? '';

        if (!$token) {
            header("Location: index.php?page=ruang_kelas_by_admin&status=token_kosong");
            exit;
        }

        $daftarSoal = $this->getSoalByToken($token);

        require_once __DIR__ . '/../views/admin/list_soal_by_admin.php';
    }

    // ================== MENJAGA NO URUT SETELAH HAPUS SOAL ==================
    private function reorderNoUrut($id_ruang_kelas) {
        $query = "SELECT soal_id FROM soal WHERE ruang_kelas_id = ? ORDER BY no_urut ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $id_ruang_kelas);
        $stmt->execute();
        $result = $stmt->get_result();

        $urut = 1;
        while ($row = $result->fetch_assoc()) {
            $update = $this->conn->prepare("UPDATE soal SET no_urut = ? WHERE soal_id = ?");
            $update->bind_param("ii", $urut, $row['soal_id']);
            $update->execute();
            $update->close();
            $urut++;
        }
        $stmt->close();
    }

    // ================== TAMPIL FORM TAMBAH SOAL ==================
    public function formTambahSoal() {
        AuthMiddleware::requireRole('admin');

        // Ambil semua ruang_kelas (token) untuk dropdown
        $query = "SELECT rk.ruang_kelas_id, rk.token, m.nama_mapel, k.nama_kelas, j.nama_kejuruan
                FROM ruang_kelas rk
                JOIN ruang_ujian ru ON rk.ruang_ujian_id = ru.ruang_ujian_id
                JOIN mapel m ON ru.mapel_id = m.mapel_id
                JOIN kelas k ON ru.kelas_id = k.kelas_id
                JOIN kejuruan j ON ru.kejuruan_id = j.kejuruan_id
                ORDER BY rk.ruang_kelas_id DESC";

        $result = $this->conn->query($query);
        $dataToken = [];

        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $dataToken[] = $row;
            }
        }

        require_once __DIR__ . '/../views/admin/input_soal_by_admin.php';
    }

    // ================== SIMPAN SOAL ==================
    public function simpanSoal() {
      AuthMiddleware::requireRole('admin');

      if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
          header("Location: index.php?page=tambah_soal_by_admin&status=gagal");
          exit;
      }

      $token = $_POST['token'] ?? null;
      if (!$token) {
          die("Token tidak dikirim.");
      }

      // Ambil data ruang_kelas dan ruang_ujian berdasarkan token
      $query = "SELECT rk.ruang_kelas_id AS id_ruang_kelas, ru.mapel_id, ru.kelas_id, ru.kejuruan_id
                FROM ruang_kelas rk
                JOIN ruang_ujian ru ON rk.ruang_ujian_id = ru.ruang_ujian_id
                WHERE rk.token = ?";
      $stmt = $this->conn->prepare($query);
      $stmt->bind_param("s", $token);
      $stmt->execute();
      $stmt->bind_result($id_ruang_kelas, $id_mapel, $id_kelas, $id_kejuruan);
      if (!$stmt->fetch()) {
          $stmt->close();
          die("Token tidak valid.");
      }
      $stmt->close();

      // Ambil data dari form
      $tipe_soal     = $_POST['tipe_soal'] ?? 'PG';
      $soal          = trim($_POST['soal'] ?? '');
      $opsi          = $_POST['opsi'] ?? [];
      $jawaban_benar = is_array($_POST['jawaban_benar']) ? implode(',', $_POST['jawaban_benar']) : ($_POST['jawaban_benar'] ?? '');
      $jawaban_essay = $_POST['jawaban_essay'] ?? null;
      $skor          = intval($_POST['skor'] ?? 1);
      $status        = $_POST['status'] ?? 'Aktif';

      // Hitung no_urut untuk soal baru
      $stmt = $this->conn->prepare("SELECT COUNT(*) FROM soal WHERE ruang_kelas_id = ?");
      $stmt->bind_param("i", $id_ruang_kelas);
      $stmt->execute();
      $stmt->bind_result($jumlah_soal);
      $stmt->fetch();
      $stmt->close();
      $no_urut = $jumlah_soal + 1;

      // Cek duplikat
      $stmt = $this->conn->prepare("SELECT soal_id FROM soal WHERE soal = ? AND ruang_kelas_id = ?");
      $stmt->bind_param("si", $soal, $id_ruang_kelas);
      $stmt->execute();
      $stmt->store_result();
      if ($stmt->num_rows > 0) {
          $stmt->close();
          header("Location: index.php?page=tambah_soal_by_admin&status=duplikat");
          exit;
      }
      $stmt->close();

      // Upload gambar soal
      $gambar_soal = null;
      if (!empty($_FILES['gambar_soal']['name'])) {
          $gambar_name = time() . '_' . basename($_FILES['gambar_soal']['name']);
          $gambar_path = __DIR__ . '/../../../public/uploads/soal/';
          if (!is_dir($gambar_path)) mkdir($gambar_path, 0775, true);
          move_uploaded_file($_FILES['gambar_soal']['tmp_name'], $gambar_path . $gambar_name);
          $gambar_soal = $gambar_name;
      }

      // Upload lampiran fungsi
      function uploadLampiran($fieldName, $folder) {
          if (!empty($_FILES[$fieldName]['name'])) {
              $filename = time() . '_' . basename($_FILES[$fieldName]['name']);
              $dir = __DIR__ . "/../../../public/uploads/$folder/";
              if (!is_dir($dir)) mkdir($dir, 0775, true);
              move_uploaded_file($_FILES[$fieldName]['tmp_name'], $dir . $filename);
              return $filename;
          }
          return null;
      }

      // Ambil maksimal 5 opsi pertama (PG A-E)
      $opsi_a = $opsi[0] ?? null;
      $opsi_b = $opsi[1] ?? null;
      $opsi_c = $opsi[2] ?? null;
      $opsi_d = $opsi[3] ?? null;
      $opsi_e = $opsi[4] ?? null;

      // Upload lampiran opsi dinamis berdasarkan indeks
      $lampiran_opsi_a = uploadLampiran('lampiran_opsi_0', 'opsi');
      $lampiran_opsi_b = uploadLampiran('lampiran_opsi_1', 'opsi');
      $lampiran_opsi_c = uploadLampiran('lampiran_opsi_2', 'opsi');
      $lampiran_opsi_d = uploadLampiran('lampiran_opsi_3', 'opsi');
      $lampiran_opsi_e = uploadLampiran('lampiran_opsi_4', 'opsi');

      // Link dinamis dari form
      $link_opsi_a = $_POST['link_opsi_0'] ?? null;
      $link_opsi_b = $_POST['link_opsi_1'] ?? null;
      $link_opsi_c = $_POST['link_opsi_2'] ?? null;
      $link_opsi_d = $_POST['link_opsi_3'] ?? null;
      $link_opsi_e = $_POST['link_opsi_4'] ?? null;

      // Upload lampiran soal (file tambahan)
      $lampiran_soal = uploadLampiran('lampiran_soal', 'soal');

      // Simpan ke DB
      $query = "INSERT INTO soal (
          mapel_id, kelas_id, kejuruan_id, ruang_kelas_id,
          tipe_soal, soal, opsi_a, opsi_b, opsi_c, opsi_d, opsi_e,
          jawaban_benar, jawaban_essay,
          lampiran_soal, lampiran_opsi_a, lampiran_opsi_b, lampiran_opsi_c, lampiran_opsi_d, lampiran_opsi_e,
          link_opsi_a, link_opsi_b, link_opsi_c, link_opsi_d, link_opsi_e,
          skor, status, no_urut, gambar_soal
      ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

      $stmt = $this->conn->prepare($query);
      if (!$stmt) {
          die("Gagal prepare: " . $this->conn->error);
      }

      $stmt->bind_param(
          "iiiisssssssssssssssssssssiss",
          $id_mapel, $id_kelas, $id_kejuruan, $id_ruang_kelas,
          $tipe_soal, $soal, $opsi_a, $opsi_b, $opsi_c, $opsi_d, $opsi_e,
          $jawaban_benar, $jawaban_essay,
          $lampiran_soal, $lampiran_opsi_a, $lampiran_opsi_b, $lampiran_opsi_c, $lampiran_opsi_d, $lampiran_opsi_e,
          $link_opsi_a, $link_opsi_b, $link_opsi_c, $link_opsi_d, $link_opsi_e,
          $skor, $status, $no_urut, $gambar_soal
      );

      if (!$stmt->execute()) {
          die("Gagal simpan soal: " . $stmt->error);
      }
      $stmt->close();

      // Reorder ulang nomor urut
      $this->reorderNoUrut($id_ruang_kelas);

      header("Location: index.php?page=view_soal_by_token_from_admin&token=$token&status=berhasil");
      exit;
    }

    public function uploadSoal()
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file_soal'])) {
        $file = $_FILES['file_soal'];
        $token = $_POST['token'] ?? $_GET['token'] ?? null;

        if (!$token) {
            echo "<script>alert('Token tidak ditemukan!'); window.history.back();</script>";
            exit;
        }

        if ($file['error'] === 0 && pathinfo($file['name'], PATHINFO_EXTENSION) === 'xlsx') {
            require_once dirname(__DIR__, 2) . '/vendor/autoload.php'; // PHPSpreadsheet

            // Ambil data ruang dari token
            $query = "SELECT rk.ruang_kelas_id AS id_ruang_kelas, ru.mapel_id, ru.kelas_id, ru.kejuruan_id
                      FROM ruang_kelas rk
                      JOIN ruang_ujian ru ON rk.ruang_ujian_id = ru.ruang_ujian_id
                      WHERE rk.token = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("s", $token);
            $stmt->execute();
            $stmt->bind_result($id_ruang_kelas, $id_mapel, $id_kelas, $id_kejuruan);
            if (!$stmt->fetch()) {
                echo "<script>alert('Token tidak valid!');window.history.back();</script>";
                return;
            }
            $stmt->close();

            // Baca Excel
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file['tmp_name']);
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray();

            foreach ($rows as $index => $row) {
                if ($index === 0) continue; // Skip header

                // Format: soal, tipe_soal, jenis_lampiran, a, b, c, d, e, jawaban_benar, skor
                list($soal, $tipe_soal, $lampiran_soal, $a, $b, $c, $d, $e, $jawaban_benar, $skor) = $row;

                // Hitung no_urut
                $stmt = $this->conn->prepare("SELECT COUNT(*) FROM soal WHERE ruang_kelas_id = ?");
                $stmt->bind_param("i", $id_ruang_kelas);
                $stmt->execute();
                $stmt->bind_result($jumlah_soal);
                $stmt->fetch();
                $stmt->close();
                $no_urut = $jumlah_soal + 1;

                $status = 'aktif'; // Default aktif

                // Insert soal
                $stmt = $this->conn->prepare("INSERT INTO soal (
                    mapel_id, kelas_id, kejuruan_id, ruang_kelas_id,
                    tipe_soal, soal, lampiran_soal, opsi_a, opsi_b, opsi_c, opsi_d, opsi_e,
                    jawaban_benar, skor, status, no_urut
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

                $stmt->bind_param(
                    "iiiisssssssssisi",
                    $id_mapel, $id_kelas, $id_kejuruan, $id_ruang_kelas,
                    $tipe_soal, $soal, $lampiran_soal, $a, $b, $c, $d, $e,
                    $jawaban_benar, $skor, $status, $no_urut
                );

                $stmt->execute();
                $stmt->close();
            }

            echo "<script>alert('Soal berhasil diunggah!');window.location.href='index.php?page=view_soal_by_token_from_admin&token=$token';</script>";
        } else {
            echo "<script>alert('Upload gagal. Pastikan file berekstensi .xlsx');window.history.back();</script>";
        }
    }
}

    // ================== UPDATE OPSI JAWABAN ==================
    public function updateJawaban()
    {
    AuthMiddleware::requireRole('admin');

    header('Content-Type: application/json');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
        exit;
    }

    // Ambil dan sanitasi input
    $id_soal  = intval($_POST['id_soal'] ?? 0);
    $opsi_a   = trim($_POST['opsi_a'] ?? '');
    $opsi_b   = trim($_POST['opsi_b'] ?? '');
    $opsi_c   = trim($_POST['opsi_c'] ?? '');
    $opsi_d   = trim($_POST['opsi_d'] ?? '');
    $opsi_e   = trim($_POST['opsi_e'] ?? '');
    $jawaban  = strtoupper(trim($_POST['jawaban'] ?? ''));

    $opsi_valid = ['A', 'B', 'C', 'D', 'E'];

    // Validasi data
    if ($id_soal <= 0 || !in_array($jawaban, $opsi_valid)) {
        echo json_encode(['status' => 'error', 'message' => 'Data tidak valid']);
        exit;
    }

    // Update ke database
    $stmt = $this->conn->prepare("
        UPDATE soal 
        SET opsi_a = ?, opsi_b = ?, opsi_c = ?, opsi_d = ?, opsi_e = ?, jawaban_benar = ?
        WHERE soal_id = ?
    ");

    if (!$stmt) {
        echo json_encode(['status' => 'error', 'message' => 'Prepare failed: ' . $this->conn->error]);
        exit;
    }

    $stmt->bind_param("ssssssi", $opsi_a, $opsi_b, $opsi_c, $opsi_d, $opsi_e, $jawaban, $id_soal);

    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Jawaban berhasil diperbarui']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Gagal memperbarui database']);
    }

    $stmt->close();
    exit;
}

// ================== HAPUS SOAL DENGAN AJAX ==================
    public function hapusSoalAjax() {
        AuthMiddleware::requireRole('admin');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = intval($_POST['id'] ?? 0);

            if ($id > 0) {
                // Ambil id_ruang_kelas dari soal sebelum menghapus
                $query = "SELECT ruang_kelas_id FROM soal WHERE soal_id = ?";
                $stmt = $this->conn->prepare($query);
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $stmt->bind_result($id_ruang_kelas);
                $stmt->fetch();
                $stmt->close();

                if ($id_ruang_kelas) {
                    // Hapus soal
                    $stmt = $this->conn->prepare("DELETE FROM soal WHERE soal_id = ?");
                    $stmt->bind_param("i", $id);
                    $success = $stmt->execute();
                    $stmt->close();

                    // Reorder no_urut agar tetap rapi
                    if ($success) {
                        $this->reorderNoUrut($id_ruang_kelas);
                    }

                    echo json_encode([
                        'status' => $success ? 'success' : 'error',
                        'message' => $success ? 'Soal berhasil dihapus.' : 'Gagal menghapus soal.'
                    ]);
                    return;
                }
            }
        }

        echo json_encode(['status' => 'error', 'message' => 'ID tidak valid.']);
    }

    // ================== HAPUS RUANG KELAS ==================
    public function hapusRuangKelas() {
        AuthMiddleware::requireRole('admin');

        if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
            $id = intval($_GET['id']);

            if ($id > 0) {
                $stmt = $this->conn->prepare("DELETE FROM ruang_kelas WHERE ruang_kelas_id = ?");
                $stmt->bind_param("i", $id);

                if ($stmt->execute()) {
                    header("Location: index.php?page=ruang_kelas_by_admin&status=hapus_berhasil");
                    exit;
                } else {
                    header("Location: index.php?page=ruang_kelas_by_admin&status=hapus_gagal");
                    exit;
                }
            }
        }

        header("Location: index.php?page=ruang_kelas_by_admin&status=invalid");
        exit;
    }
}
