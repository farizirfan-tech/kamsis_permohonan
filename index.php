<?php
session_start();

// SESSION: ambil error, data lama & mesej berjaya (hilang selepas tutup browser)
$errors  = $_SESSION['errors'] ?? [];
$old     = $_SESSION['old'] ?? [];
$berjaya = $_SESSION['berjaya'] ?? '';
unset($_SESSION['errors'], $_SESSION['old'], $_SESSION['berjaya']);

// ====== TETAPAN DATABASE (SAMA MACAM proses.php) ======
$host   = "localhost";
$user   = "root";
$pass   = "";
$db     = "kamsis_permohonan";
$jadual = "permohonan";
// ======================================================

// MOD EDIT: kalau ada ?edit=ID, ambil data lama dari MySQL
$editId     = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$idTerakhir = (int)($_SESSION['id_terakhir'] ?? 0);
$tidakJumpa = false;
if ($editId > 0 && empty($old)) {
    mysqli_report(MYSQLI_REPORT_OFF);
    $conn = new mysqli($host, $user, $pass, $db);
    $row = null;
    if (!$conn->connect_error) {
        $stmt = $conn->prepare("SELECT nama, no_kp, no_pendaftaran, jantina, program, semester, telefon, blok, jenis_bilik, sebab
                                FROM `$jadual` WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param("i", $editId);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
        }
        $conn->close();
    }
    if ($row) {
        foreach ($row as $k => $val) { $old[$k] = (string)$val; }
    } else {
        $editId = 0;
        $tidakJumpa = true;
    }
}

// COOKIES: ingat nama pemohon terakhir (hilang selepas tamat tempoh)
if (!$editId && !isset($old['nama']) && !empty($_COOKIE['nama_pemohon'])) {
    $old['nama'] = $_COOKIE['nama_pemohon'];
}

function v($k)
{
    global $old;
    return htmlspecialchars($old[$k] ?? '');
}
function err($k)
{
    global $errors;
    return isset($errors[$k])
        ? '<div class="text-danger small mt-1">' . htmlspecialchars($errors[$k]) . '</div>'
        : '';
}
function sel($k, $val)
{
    global $old;
    return (($old[$k] ?? '') === $val) ? 'selected' : '';
}
function chk($k, $val)
{
    global $old;
    return (($old[$k] ?? '') === $val) ? 'checked' : '';
}
function bintang()
{
    return '<span class="text-danger">*</span>';
}
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Borang Permohonan Kamsis</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4" style="max-width:800px">

    <div class="text-end mb-2">
        [ <a href="proses.php?jenis=session" class="text-decoration-none">Session</a> ]
        [ <a href="proses.php?jenis=cookies" class="text-decoration-none">Cookies</a> ]
        [ <a href="proses.php?jenis=mysql" class="text-decoration-none">MySQL</a> ]
    </div>

    <div class="card shadow-sm">
        <div class="card-body p-4">
            <h3 class="text-center mb-4"><?= $editId ? 'Edit Permohonan' : 'Borang Permohonan' ?></h3>

            <?php if ($tidakJumpa): ?>
                <div class="alert alert-warning">Rekod yang hendak diedit tidak dijumpai.</div>
            <?php endif; ?>

            <?php if ($berjaya): ?>
                <div class="alert alert-success">
                    <?= htmlspecialchars($berjaya) ?>
                    <?php if ($idTerakhir): ?>
                        <br>Salah isi maklumat? <a href="index.php?edit=<?= $idTerakhir ?>">Edit di sini</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger py-2">Sila lengkapkan semua maklumat bertanda *.</div>
            <?php endif; ?>

            <form action="proses.php" method="post" novalidate>
                <?php if ($editId): ?>
                    <input type="hidden" name="id" value="<?= $editId ?>">
                <?php endif; ?>

                <div class="mb-3">
                    <label class="form-label">Nama Penuh <?= bintang() ?></label>
                    <input type="text" name="nama" class="form-control" value="<?= v('nama') ?>">
                    <?= err('nama') ?>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">No. Kad Pengenalan <?= bintang() ?></label>
                        <input type="text" name="no_kp" class="form-control" placeholder="cth: 010203-02-1234" value="<?= v('no_kp') ?>">
                        <?= err('no_kp') ?>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">No. Pendaftaran <?= bintang() ?></label>
                        <input type="text" name="no_pendaftaran" class="form-control" value="<?= v('no_pendaftaran') ?>">
                        <?= err('no_pendaftaran') ?>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label d-block">Jantina <?= bintang() ?></label>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="jantina" id="lelaki" value="Lelaki" <?= chk('jantina', 'Lelaki') ?>>
                        <label class="form-check-label" for="lelaki">Lelaki</label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="jantina" id="perempuan" value="Perempuan" <?= chk('jantina', 'Perempuan') ?>>
                        <label class="form-check-label" for="perempuan">Perempuan</label>
                    </div>
                    <?= err('jantina') ?>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Program <?= bintang() ?></label>
                        <input type="text" name="program" class="form-control" value="<?= v('program') ?>">
                        <?= err('program') ?>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Semester <?= bintang() ?></label>
                        <select name="semester" class="form-select">
                            <option value="">-- Pilih --</option>
                            <?php for ($i = 1; $i <= 8; $i++): ?>
                                <option value="<?= $i ?>" <?= sel('semester', (string)$i) ?>>Semester <?= $i ?></option>
                            <?php endfor; ?>
                        </select>
                        <?= err('semester') ?>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">No. Telefon <?= bintang() ?></label>
                    <input type="text" name="telefon" class="form-control" value="<?= v('telefon') ?>">
                    <?= err('telefon') ?>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Blok Kamsis <?= bintang() ?></label>
                        <select name="blok" class="form-select">
                            <option value="">-- Pilih --</option>
                            <?php foreach (['Blok A', 'Blok B', 'Blok C', 'Blok D'] as $b): ?>
                                <option value="<?= $b ?>" <?= sel('blok', $b) ?>><?= $b ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= err('blok') ?>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Jenis Bilik <?= bintang() ?></label>
                        <select name="jenis_bilik" class="form-select">
                            <option value="">-- Pilih --</option>
                            <?php foreach (['Bilik Single', 'Bilik Double', 'Bilik Triple'] as $j): ?>
                                <option value="<?= $j ?>" <?= sel('jenis_bilik', $j) ?>><?= $j ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= err('jenis_bilik') ?>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Sebab Memohon <?= bintang() ?></label>
                    <textarea name="sebab" rows="3" class="form-control"><?= v('sebab') ?></textarea>
                    <?= err('sebab') ?>
                </div>

                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary">
                        <?= $editId ? 'Kemaskini Permohonan' : 'Hantar Permohonan' ?>
                    </button>
                    <?php if ($editId): ?>
                        <a href="proses.php?jenis=mysql" class="btn btn-outline-secondary">Batal</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
</div>
</body>
</html>