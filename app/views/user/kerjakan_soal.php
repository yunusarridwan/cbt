<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kerjakan Soal</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container-fluid py-4">
    <?php if (!isset($soal)): ?>
        <div class="alert alert-warning text-center mt-5">
            <h5><i class="bi bi-exclamation-triangle"></i> Akses tidak sah</h5>
            <p>Silakan masukkan token terlebih dahulu untuk mulai mengerjakan soal.</p>
            <a href="index.php?page=submit_token" class="btn btn-primary mt-3">
                <i class="bi bi-arrow-left"></i> Kembali ke Halaman Token
            </a>
        </div>
    <?php else: ?>

    <div class="row">
        <!-- Sidebar Nomor Soal -->
        <div class="col-md-2 mb-3">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white text-center">
                    <i class="bi bi-list-ol"></i>
                </div>
                <div class="card-body text-center">
                    <div class="d-flex flex-wrap gap-2 justify-content-center">
                        <?php foreach ($list_soal as $s): ?>
                            <a href="index.php?page=kerjakan&id_ruang_kelas=<?= $id_rk ?>&soal_id=<?= $s['id'] ?>" target="_self"
                              class="btn btn-sm <?= ($s['id'] == $soal['id']) ? 'btn-primary' : 'btn-outline-secondary' ?>">
                                <?= $s['no_urut'] ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content Soal -->
        <div class="col-md-10">
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
            <?php endif; ?>
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
            <?php endif; ?>

            <div class="card shadow-sm">
                <div class="card-header bg-success text-white">
                    <i class="bi bi-pencil-square"></i> Soal Nomor <?= htmlspecialchars($soal['no_urut']) ?>
                </div>
                <div class="card-body">
                    <form method="post" action="index.php?page=submit_jawaban">
                        <input type="hidden" name="soal_id" value="<?= $soal['id'] ?>">
                        <input type="hidden" name="id_ruang_kelas" value="<?= $soal['id_ruang_kelas'] ?>">
                        <input type="hidden" name="no_urut" value="<?= $soal['no_urut'] ?>">

                        <p><strong><?= htmlspecialchars($soal['soal']) ?></strong></p>

                        <!-- Lampiran Soal -->
                        <?php if ($soal['lampiran_soal'] === 'Gambar' && !empty($soal['file_lampiran'])): ?>
                            <div class="mb-3">
                                <img src="uploads/<?= htmlspecialchars($soal['file_lampiran']) ?>" class="img-fluid rounded border">
                            </div>
                        <?php elseif ($soal['lampiran_soal'] === 'Video' && !empty($soal['file_lampiran'])):
                            $videoUrl = htmlspecialchars($soal['file_lampiran']);
                            if (preg_match('/youtu\.be\/([^\?&]+)/', $videoUrl, $matches)) {
                                $youtubeId = $matches[1];
                            } elseif (preg_match('/youtube\.com.*v=([^\?&]+)/', $videoUrl, $matches)) {
                                $youtubeId = $matches[1];
                            } else {
                                $youtubeId = null;
                            }
                            if ($youtubeId): ?>
                                <div class="mb-3">
                                    <div class="ratio ratio-16x9">
                                        <iframe src="https://www.youtube.com/embed/<?= $youtubeId ?>" frameborder="0" allowfullscreen></iframe>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="mb-3">
                                    <p><strong>Video Lampiran:</strong> <a href="<?= $videoUrl ?>" target="_blank" class="btn btn-sm btn-info">
                                        <i class="bi bi-play-circle"></i> Tonton Video</a></p>
                                </div>
                            <?php endif;
                        endif; ?>

                        <!-- Tipe Soal -->
                        <?php if ($soal['tipe_soal'] === 'PG'): ?>
                            <div class="form-check">
                                <?php foreach (['A', 'B', 'C', 'D', 'E'] as $opsi): ?>
                                    <?php if (!empty($soal['opsi_' . strtolower($opsi)])): ?>
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="radio" name="jawaban" id="opsi_<?= $opsi ?>" value="<?= $opsi ?>"
                                                <?= (isset($jawaban_siswa[$soal['id']]) && $jawaban_siswa[$soal['id']] == $opsi) ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="opsi_<?= $opsi ?>">
                                                <?= $opsi ?>. <?= htmlspecialchars($soal['opsi_' . strtolower($opsi)]) ?>
                                            </label>
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="mb-3">
                                <textarea name="jawaban" class="form-control" rows="4" required><?= htmlspecialchars($jawaban_siswa[$soal['id']] ?? '') ?></textarea>
                            </div>
                        <?php endif; ?>

                        <!-- Navigasi -->
                        <div class="d-flex justify-content-between mt-4">
                            <?php if ($soal['no_urut'] > 1): ?>
                                <button type="submit" name="navigasi" value="kembali" class="btn btn-secondary">
                                    <i class="bi bi-arrow-left"></i> Kembali
                                </button>
                            <?php else: ?>
                                <span></span>
                            <?php endif; ?>

                            <?php if ($soal['no_urut'] < count($list_soal)): ?>
                                <button type="submit" name="navigasi" value="selanjutnya" class="btn btn-primary">
                                    Lanjut <i class="bi bi-arrow-right"></i>
                                </button>
                            <?php else: ?>
                                <button type="submit" name="navigasi" value="selesai" class="btn btn-success">
                                    <i class="bi bi-check-circle"></i> Kirim Jawaban
                                </button>
                            <?php endif; ?>
                        </div>

                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
