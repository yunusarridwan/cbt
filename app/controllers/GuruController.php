<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

class GuruController
{
    private $conn;

    public function __construct()
    {
        $this->conn = getConnection();
    }

    public function showLoginForm()
    {
        require_once __DIR__ . '/../views/auth/login_guru.php';
    }

    // ================== LOGIN ==================
    public function login()
    {
        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';

            $stmt = $this->conn->prepare("SELECT * FROM guru WHERE username = ? LIMIT 1");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result && $result->num_rows > 0) {
                $guru = $result->fetch_assoc();
                if (password_verify($password, $guru['password'])) {
                    $_SESSION['username'] = $guru['username'];
                    $_SESSION['role'] = 'guru';
                    header("Location: index.php?page=guru_dashboard");
                    exit;
                }
            }

            $error = "Username atau password salah.";
        }

        require_once __DIR__ . '/../views/auth/login_guru.php';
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

    public function getAllKejuruan() {
        $result = $this->conn->query("SELECT * FROM kejuruan");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // ================== FORM INPUT ==================
    public function formInputRuangUjian() {
        AuthMiddleware::requireRole('guru');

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

        require_once __DIR__ . '/../views/guru/input_ruang_ujian.php';
    }


    // Simpan Data ke Tabel ruang_kelas Berdasarkan id ruang_ujian
    public function simpanRuangKelas() {
      AuthMiddleware::requireRole('guru');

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
                      header("Location: index.php?page=ruang_kelas&success=1");
                      exit;
                  }
              }
          }
      }

      header("Location: index.php?page=input_ruang_ujian&error=1");
      exit;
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
        AuthMiddleware::requireRole('guru');

        $ruangKelas = $this->getRuangKelas();

        include_once __DIR__ . '/../views/guru/ruang_kelas.php';
    }

    // ================== EDIT TOKEN ==================
    public function simpanEditToken() {
        require_once __DIR__ . '/../config/database.php';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = $_POST['id_ruang_kelas'];
            $token = $_POST['token'];

            $conn = getConnection(); // Ambil koneksi MySQLi

            $stmt = $conn->prepare("UPDATE ruang_kelas SET token = ? WHERE ruang_kelas_id = ?");
            $stmt->bind_param("si", $token, $id); // s = string, i = integer
            $stmt->execute();
            $stmt->close();
            $conn->close();

            header("Location: index.php?page=ruang_kelas&status=berhasil");
            exit;
        } else {
            header("Location: index.php?page=ruang_kelas");
            exit;
        }
    }

    // ================== HAPUS RUANG KELAS ==================
    public function hapusRuangKelas() {
        AuthMiddleware::requireRole('guru');

        if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
            $id = intval($_GET['id']);

            if ($id > 0) {
                $stmt = $this->conn->prepare("DELETE FROM ruang_kelas WHERE ruang_kelas_id = ?");
                $stmt->bind_param("i", $id);

                if ($stmt->execute()) {
                    header("Location: index.php?page=ruang_kelas&status=hapus_berhasil");
                    exit;
                } else {
                    header("Location: index.php?page=ruang_kelas&status=hapus_gagal");
                    exit;
                }
            }
        }

        header("Location: index.php?page=ruang_kelas&status=invalid");
        exit;
    }

    // ================== AMBIL DATA SOAL BERDASARKAN TOKEN ==================
    public function getSoalByToken($token) {
        AuthMiddleware::requireRole('guru');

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
        AuthMiddleware::requireRole('guru');

        $token = $_GET['token'] ?? '';

        if (!$token) {
            header("Location: index.php?page=ruang_kelas&status=token_kosong");
            exit;
        }

        $daftarSoal = $this->getSoalByToken($token);

        require_once __DIR__ . '/../views/guru/list_soal.php';
    }

    // ================== HAPUS SOAL DENGAN AJAX ==================
    public function hapusSoalAjax() {
        AuthMiddleware::requireRole('guru');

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
        AuthMiddleware::requireRole('guru');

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

        require_once __DIR__ . '/../views/guru/input_soal.php';
    }

    // ================== SIMPAN SOAL ==================
    public function simpanSoal() {
      AuthMiddleware::requireRole('guru');

      if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
          header("Location: index.php?page=tambah_soal&status=gagal");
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
          header("Location: index.php?page=tambah_soal&status=duplikat");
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

      header("Location: index.php?page=view_soal_by_token&token=$token&status=berhasil");
      exit;
    }

    // ================== FORM EDIT SOAL ==================
    public function formEditSoal($id) {
        AuthMiddleware::requireRole('guru');

        // Ambil data soal
        $stmt = $this->conn->prepare("SELECT * FROM soal WHERE soal_id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $soal = $result->fetch_assoc();
        $stmt->close();

        // Ambil opsi jika ada
        $opsi = [];
        if ($soal['tipe_soal'] === 'pilihan_ganda') {
            $q = $this->conn->prepare("SELECT * FROM opsi_soal WHERE soal_id = ?");
            $q->bind_param("i", $id);
            $q->execute();
            $res = $q->get_result();
            while ($row = $res->fetch_assoc()) {
                $opsi[] = $row;
            }
            $q->close();
        }

        require_once __DIR__ . '/../views/guru/edit_soal.php';
    }

// ================== UPDATE SOAL ==================
public function updateSoal() {
    AuthMiddleware::requireRole('guru');

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $id_soal      = intval($_POST['id']);
        $token        = $_POST['token'];
        $tipe_soal    = $_POST['tipe_soal'];
        $soal         = $_POST['soal'];
        $jawaban_pg   = $_POST['jawaban_benar'] ?? [];
        $opsi         = $_POST['opsi'] ?? [];
        $jawaban_essay = $_POST['jawaban_essay'] ?? null;
        $skor         = intval($_POST['skor'] ?? 1);
        $status       = $_POST['status'] ?? 'Aktif';
        $no_urut      = intval($_POST['no_urut'] ?? 0);

        // Upload gambar soal baru jika ada
        $gambar_soal = $_POST['gambar_lama'] ?? null;
        if (!empty($_FILES['gambar_soal']['name'])) {
            $gambar_tmp = $_FILES['gambar_soal']['tmp_name'];
            $gambar_name = time() . '_' . $_FILES['gambar_soal']['name'];
            move_uploaded_file($gambar_tmp, '../uploads/soal/' . $gambar_name);
            $gambar_soal = $gambar_name;
        }

        $stmt = $this->conn->prepare("UPDATE soal SET soal=?, tipe_soal=?, jawaban_essay=?, gambar=?, skor=?, status=?, no_urut=? WHERE soal_id=?");
        $stmt->bind_param("ssssssii", $soal, $tipe_soal, $jawaban_essay, $gambar_soal, $skor, $status, $no_urut, $id_soal);
        $stmt->execute();
        $stmt->close();

        // Hapus opsi lama jika PG
        if ($tipe_soal === 'pilihan_ganda') {
            $stmt = $this->conn->prepare("DELETE FROM opsi_soal WHERE soal_id = ?");
            $stmt->bind_param("i", $id_soal);
            $stmt->execute();
            $stmt->close();

            for ($i = 0; $i < count($opsi); $i++) {
                $teks_opsi = $opsi[$i];
                $kunci = $jawaban_pg[$i] === 'benar' ? 1 : 0;

                $gambar_opsi = null;
                if (!empty($_FILES['gambar_opsi']['name'][$i])) {
                    $opsi_tmp = $_FILES['gambar_opsi']['tmp_name'][$i];
                    $opsi_name = time() . '_' . $_FILES['gambar_opsi']['name'][$i];
                    move_uploaded_file($opsi_tmp, '../uploads/opsi/' . $opsi_name);
                    $gambar_opsi = $opsi_name;
                }

                $stmt = $this->conn->prepare("INSERT INTO opsi_soal (soal_id, teks_opsi, benar, gambar) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("isis", $id_soal, $teks_opsi, $kunci, $gambar_opsi);
                $stmt->execute();
                $stmt->close();
            }
        }

        header("Location: index.php?page=list_soal&token=$token&status=update_sukses");
        exit;
    } else {
        // Tangani jika akses bukan POST (misal GET langsung)
        $id_soal = $_GET['id'] ?? 0;
        header("Location: index.php?page=edit_soal&id=$id_soal&status=gagal");
        exit;
    }
}

    // ================== UPDATE OPSI JAWABAN ==================
    public function updateJawaban()
    {
    AuthMiddleware::requireRole('guru');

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

public function editSoal() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $db = $this->conn;

        $id         = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $soal       = trim($_POST['soal'] ?? '');
        $tipe       = trim($_POST['tipe_soal'] ?? '');
        $opsi_a     = $_POST['opsi_a'] ?? null;
        $opsi_b     = $_POST['opsi_b'] ?? null;
        $opsi_c     = $_POST['opsi_c'] ?? null;
        $opsi_d     = $_POST['opsi_d'] ?? null;
        $opsi_e     = $_POST['opsi_e'] ?? null;
        $jawaban    = $_POST['jawaban_benar'] ?? null;

        $allowedTypes = ['PG', 'Essay'];
        if (!$id || !$soal || !$tipe || !in_array($tipe, $allowedTypes)) {
            echo json_encode(['status' => 'error', 'message' => 'Data tidak lengkap atau tipe tidak valid.']);
            exit;
        }

        if ($tipe === 'PG') {
            if (!$opsi_a || !$opsi_b || !$opsi_c || !$opsi_d || !$opsi_e || !$jawaban) {
                echo json_encode(['status' => 'error', 'message' => 'Lengkapi semua opsi dan jawaban.']);
                exit;
            }

            $query = "UPDATE soal SET soal=?, tipe_soal=?, opsi_a=?, opsi_b=?, opsi_c=?, opsi_d=?, opsi_e=?, jawaban_benar=? WHERE soal_id=?";
            $stmt = $db->prepare($query);

            if (!$stmt) {
                echo json_encode(['status' => 'error', 'message' => 'Query gagal disiapkan: ' . $db->error]);
                exit;
            }

            $stmt->bind_param('ssssssssi', $soal, $tipe, $opsi_a, $opsi_b, $opsi_c, $opsi_d, $opsi_e, $jawaban, $id);
        } else {
            $query = "UPDATE soal SET soal=?, tipe_soal=? WHERE soal_id=?";
            $stmt = $db->prepare($query);

            if (!$stmt) {
                echo json_encode(['status' => 'error', 'message' => 'Query gagal disiapkan: ' . $db->error]);
                exit;
            }

            $stmt->bind_param('ssi', $soal, $tipe, $id);
        }

        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'Soal berhasil diperbarui.']);
        } else {
    echo json_encode([
        'status' => 'error',
        'message' => 'Gagal menyimpan perubahan.',
        'error' => $stmt->error
    ]);
}

        $stmt->close();
    }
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

            echo "<script>alert('Soal berhasil diunggah!');window.location.href='index.php?page=view_soal_by_token&token=$token';</script>";
        } else {
            echo "<script>alert('Upload gagal. Pastikan file berekstensi .xlsx');window.history.back();</script>";
        }
    }
}


}
