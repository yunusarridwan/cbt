<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

class UserController {
    private $conn;

    public function __construct($mysqli) {
        $this->conn = $mysqli;
    }

    public function formToken()
{
    require_once __DIR__ . '/../views/user/token.php';
}

public function submitToken()
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $_SESSION['error'] = "Akses tidak sah.";
        header('Location: index.php?page=token');
        exit;
    }

    $token = $_POST['token'] ?? null;

    if (!$token) {
        $_SESSION['error'] = "Token harus diisi.";
        header('Location: index.php?page=token');
        exit;
    }

    $_SESSION['token'] = $token;

    $user_id = $_SESSION['user_id'] ?? null;
    if (!$user_id) {
        $_SESSION['error'] = "Anda belum login.";
        header('Location: index.php?page=login');
        exit;
    }

    // Cek token ruang
    $stmt = $this->conn->prepare("SELECT ruang_kelas_id FROM ruang_kelas WHERE token = ?");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    $ruang = $result->fetch_assoc();

    if (!$ruang) {
        $_SESSION['error'] = "Token tidak valid.";
        header('Location: index.php?page=token');
        exit;
    }

    $id_ruang_kelas = $ruang['ruang_kelas_id'];

    // Cek riwayat: apakah user sudah mengerjakan di ruang ini
    $cek = $this->conn->prepare("SELECT riwayat_ujian_id, status FROM riwayat_ujian WHERE user_id = ? AND ruang_kelas_id = ?");
    $cek->bind_param("ii", $user_id, $id_ruang_kelas);
    $cek->execute();
    $res = $cek->get_result();

    if ($res->num_rows > 0) {
        $riwayat = $res->fetch_assoc();
        if ($riwayat['status'] === 'selesai') {
            $_SESSION['error'] = "Anda sudah menyelesaikan ujian dengan token ini.";
            header("Location: index.php?page=token");
            exit;
        }

        // Jika status 'belum', lanjut ke kerjakan
        $_SESSION['id_ruang_kelas'] = $id_ruang_kelas;

        // Ambil soal pertama
        $stmt = $this->conn->prepare("SELECT soal_id FROM soal WHERE ruang_kelas_id = ? ORDER BY no_urut ASC LIMIT 1");
        $stmt->bind_param("i", $id_ruang_kelas);
        $stmt->execute();
        $result = $stmt->get_result();
        $soal_pertama = $result->fetch_assoc();

        if (!$soal_pertama) {
            $_SESSION['error'] = "Belum ada soal pada ruang ini.";
            header("Location: index.php?page=token");
            exit;
        }

        $soal_id = $soal_pertama['soal_id'];
        header("Location: index.php?page=kerjakan&id_ruang_kelas=$id_ruang_kelas&soal_id=$soal_id");
        exit;
    }

    // Simpan riwayat awal jika belum pernah mengerjakan
    $stmt = $this->conn->prepare("INSERT INTO riwayat_ujian (user_id, ruang_kelas_id, waktu_mulai, status, jawaban_siswa) VALUES (?, ?, NOW(), 'belum', '{}')");
    $stmt->bind_param("ii", $user_id, $id_ruang_kelas);
    $stmt->execute();

    $_SESSION['id_ruang_kelas'] = $id_ruang_kelas;

    // Ambil soal pertama
    $stmt = $this->conn->prepare("SELECT soal_id FROM soal WHERE ruang_kelas_id = ? ORDER BY no_urut ASC LIMIT 1");
    $stmt->bind_param("i", $id_ruang_kelas);
    $stmt->execute();
    $result = $stmt->get_result();
    $soal_pertama = $result->fetch_assoc();

    if (!$soal_pertama) {
        $_SESSION['error'] = "Belum ada soal pada ruang ini.";
        header("Location: index.php?page=token");
        exit;
    }

    $soal_id = $soal_pertama['id'];
    header("Location: index.php?page=kerjakan&id_ruang_kelas=$id_ruang_kelas&soal_id=$soal_id");
    exit;
}


   public function kerjakan($id_rk = null, $soal_id = null) {
    // Pastikan user sudah login
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['error'] = 'Akses tidak valid';
        header("Location: index.php?page=login");
        exit;
    }

    // Ambil id ruang kelas dari parameter fungsi atau session (fallback)
    $id_rk = $id_rk ?? ($_SESSION['id_ruang_kelas'] ?? null);
    $id_rk = intval($id_rk);

    if ($id_rk <= 0) {
        $_SESSION['error'] = 'ID ruang kelas tidak ditemukan atau tidak valid.';
        header("Location: index.php?page=kerjakan");
        exit;
    }

    // Simpan id ruang kelas di session supaya tetap tersedia di page berikutnya
    $_SESSION['id_ruang_kelas'] = $id_rk;

    // Ambil daftar soal berdasarkan id ruang kelas
    $stmt = $this->conn->prepare("SELECT * FROM soal WHERE ruang_kelas_id = ? ORDER BY no_urut ASC");
    $stmt->bind_param("i", $id_rk);
    $stmt->execute();
    $list_soal = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    if (!$list_soal || count($list_soal) === 0) {
        $_SESSION['error'] = "Tidak ada soal.";
        include __DIR__ . '/../views/user/kerjakan_soal.php';
        return;
    }

    // Tentukan soal yang akan dikerjakan
    $soal = null;
    if (!$soal_id) {
        // Ambil soal pertama jika tidak ada soal_id
        $soal = reset($list_soal);
    } else {
        // Cari soal sesuai soal_id, fallback ke soal pertama jika tidak ditemukan
        foreach ($list_soal as $s) {
            if ($s['soal_id'] == $soal_id) {
                $soal = $s;
                break;
            }
        }
        if (!$soal) {
            $_SESSION['error'] = "Soal tidak ditemukan atau tidak sesuai.";
            $soal = reset($list_soal);
        }
    }

    // Ambil jawaban sebelumnya dari riwayat ujian, jika ada
    $stmt = $this->conn->prepare("SELECT jawaban_siswa, riwayat_ujian_id FROM riwayat_ujian WHERE user_id = ? AND ruang_kelas_id = ?");
    $stmt->bind_param("ii", $_SESSION['user_id'], $id_rk);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();

    $jawaban_siswa = [];
    $id_riwayat = null;

    if ($result) {
        $jawaban_siswa = json_decode($result['jawaban_siswa'] ?? '{}', true) ?? [];
        $id_riwayat = $result['riwayat_ujian_id'];
    }

    $jawaban_terisi = $jawaban_siswa[$soal['soal_id']] ?? '';

    // Tampilkan halaman pengerjaan soal
    include __DIR__ . '/../views/user/kerjakan_soal.php';
}

public function submitJawaban() {
    if (!isset($_SESSION['user_id'], $_SESSION['id_ruang_kelas'], $_POST['id_ruang_kelas'], $_POST['soal_id'])) {
        $_SESSION['error'] = 'Sesi ujian tidak valid atau telah kadaluarsa.';
        header("Location: index.php?page=kerjakan");
        exit;
    }

    $user_id = $_SESSION['user_id'];
    $id_rk   = $_POST['id_ruang_kelas'];
    $soal_id = $_POST['soal_id'];
    $jawaban = $_POST['jawaban'] ?? '';
    $nav     = $_POST['navigasi'] ?? '';

    // Cek status ujian
    $stmt = $this->conn->prepare("SELECT status, jawaban_siswa FROM riwayat_ujian WHERE user_id = ? AND ruang_kelas_id = ?");
    $stmt->bind_param("ii", $user_id, $id_rk);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if ($row && $row['status'] === 'selesai') {
        die("Anda sudah menyelesaikan ujian ini.");
    }

    $jawaban_array = [];
    if ($row && !empty($row['jawaban_siswa'])) {
        $jawaban_array = json_decode($row['jawaban_siswa'], true) ?? [];
    }
    $jawaban_array[$soal_id] = $jawaban;
    $jawaban_json = json_encode($jawaban_array);

    $this->conn->begin_transaction();
    try {
        if (!$row) {
            $insert = $this->conn->prepare("INSERT INTO riwayat_ujian (user_id, ruang_kelas_id, jawaban_siswa, waktu_mulai) VALUES (?, ?, ?, NOW())");
            $insert->bind_param("iis", $user_id, $id_rk, $jawaban_json);
            $insert->execute();
        } else {
            $update = $this->conn->prepare("UPDATE riwayat_ujian SET jawaban_siswa = ? WHERE user_id = ? AND ruang_kelas_id = ?");
            $update->bind_param("sii", $jawaban_json, $user_id, $id_rk);
            $update->execute();
        }
        $this->conn->commit();
    } catch (Exception $e) {
        $this->conn->rollback();
        die("Gagal menyimpan jawaban: " . $e->getMessage());
    }

        if ($nav === "selesai") {
        // Update waktu_selesai dan status
        $update = $this->conn->prepare("UPDATE riwayat_ujian SET jawaban_siswa = ?, waktu_selesai = NOW(), status = 'selesai' WHERE user_id = ? AND ruang_kelas_id = ?");
        $update->bind_param("sii", $jawaban_json, $user_id, $id_rk);
        $update->execute();

        header("Location: index.php?page=selesai&id_ruang_kelas=$id_rk&uid=$user_id");
        exit;
    }

    $stmt = $this->conn->prepare("SELECT id, no_urut FROM soal WHERE ruang_kelas_id=? ORDER BY no_urut ASC");
    $stmt->bind_param("i", $id_rk);
    $stmt->execute();
    $list = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    foreach ($list as $k => $s) {
        if ($s['id'] == $soal_id) {
            if ($nav === "selanjutnya" && isset($list[$k + 1])) {
                $next = $list[$k + 1]['id'];
                header("Location: index.php?page=kerjakan&id_ruang_kelas=$id_rk&soal_id=$next");
                exit;
            } elseif ($nav === "kembali" && isset($list[$k - 1])) {
                $prev = $list[$k - 1]['id'];
                header("Location: index.php?page=kerjakan&id_ruang_kelas=$id_rk&soal_id=$prev");
                exit;
            } else {
                header("Location: index.php?page=kerjakan&id_ruang_kelas=$id_rk");
                exit;
            }
        }
    }

    header("Location: index.php?page=kerjakan&id_ruang_kelas=$id_rk");
    exit;
}

public function selesaiUjianPage($user_id = null, $id_rk = null) {
    $id_rk = $_GET['id_ruang_kelas'] ?? null;
    $user_id = $_SESSION['user_id'] ?? ($_GET['uid'] ?? null);

    if (!$id_rk || !$user_id) {
        echo "ID ruang kelas atau user tidak ditemukan.";
        return;
    }

    // Ambil data riwayat ujian (id + nilai)
    $stmt = $this->conn->prepare("SELECT id, nilai FROM riwayat_ujian WHERE user_id = ? AND ruang_kelas_id = ?");
    if (!$stmt) {
        echo "Prepare gagal: " . $this->conn->error;
        return;
    }

    $stmt->bind_param("ii", $user_id, $id_rk);
    $stmt->execute();
    $result = $stmt->get_result();
    if (!$result || $result->num_rows === 0) {
        echo "Data riwayat ujian tidak ditemukan.";
        return;
    }

    $data = $result->fetch_assoc();
    $idRiwayat = $data['id'];
    $score = $data['nilai'];

    // Jika nilai belum dihitung, hitung sekarang
    if (is_null($score) || $score == 0) {
        $score = $this->hitungNilai($idRiwayat, $id_rk);
    }

    // Tampilkan view
    $view = __DIR__ . '/../views/user/selesai_ujian.php';
    if (!file_exists($view)) {
        echo "View selesai_ujian.php tidak ditemukan.";
        return;
    }

    include $view;
}


    private function hitungNilai($idRiwayatUjian, $idRuangKelas) {
    // Ambil data jawaban siswa
    $query = $this->conn->prepare("SELECT jawaban_siswa FROM riwayat_ujian WHERE id = ?");
    $query->bind_param("i", $idRiwayatUjian);
    $query->execute();
    $result = $query->get_result()->fetch_assoc();
    $query->close();

    $jawabanSiswaJson = $result['jawaban_siswa'] ?? '{}';
    $jawabanSiswa = json_decode($jawabanSiswaJson, true) ?? [];

    $totalNilai = 0;

    foreach ($jawabanSiswa as $idSoal => $jawabanUser) {
        $querySoal = $this->conn->prepare("SELECT jawaban_benar, skor FROM soal WHERE soal_id = ? AND ruang_kelas_id = ?");
        $querySoal->bind_param("ii", $idSoal, $idRuangKelas);
        $querySoal->execute();
        $dataSoal = $querySoal->get_result()->fetch_assoc();
        $querySoal->close();

        if ($dataSoal) {
            $jawabanBenar = strtoupper(trim($dataSoal['jawaban_benar'] ?? ''));
            $jawabanUserNorm = strtoupper(trim($jawabanUser ?? ''));
            if ($jawabanUserNorm === $jawabanBenar) {
                $totalNilai += (float)$dataSoal['skor'];
            }
        }
    }
    $stmt = $this->conn->prepare("UPDATE riwayat_ujian SET nilai = ? WHERE id = ?");
    $stmt->bind_param("di", $totalNilai, $idRiwayatUjian);
    $stmt->execute();
    $stmt->close();

    return $totalNilai;
}

}

function redirect($page) {
    header("Location: index.php?page=$page");
    exit;
}

