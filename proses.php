<?php
session_start();

// ====== TETAPAN DATABASE (UBAH IKUT XAMPP HANG) ======
$host     = "localhost";
$user     = "root";
$pass     = "";
$db       = "kamsis_permohonan";  // nama database
$jadual   = "permohonan";    // nama table
// =====================================================

mysqli_report(MYSQLI_REPORT_OFF);

/* =========================================================
   BAHAGIAN 1: PAPAR DATA (bila tekan Session / Cookies / MySQL)
   ========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'GET') {

    $jenis = $_GET['jenis'] ?? '';
    if (!in_array($jenis, ['session', 'cookies', 'mysql'])) {
        header("Location: index.php");
        exit;
    }

    $tajuk = [
        'session' => ['Session', 'Data hilang selepas tutup browser'],
        'cookies' => ['Cookies', 'Data hilang selepas tamat tempoh'],
        'mysql'   => ['MySQL',   'Data kekal'],
    ];

    function pautan($j, $aktif, $nama)
    {
        $kelas = ($j === $aktif) ? 'fw-bold text-dark' : 'text-decoration-none';
        return '<a href="proses.php?jenis=' . $j . '" class="' . $kelas . '">' . $nama . '</a>';
    }

    function jadualRekod($rekod)
    {
        $html = '<table class="table table-bordered table-striped">';
        foreach ($rekod as $k => $v) {
            if ($k === '_tamat') continue;
            $html .= '<tr><th style="width:30%">' . htmlspecialchars(ucwords(str_replace('_', ' ', $k)))
                  . '</th><td>' . nl2br(htmlspecialchars($v)) . '</td></tr>';
        }
        return $html . '</table>';
    }
    ?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $tajuk[$jenis][0] ?> - Kamsis</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4" style="max-width:1000px">

    <div class="d-flex justify-content-between mb-2">
        <a href="index.php" class="text-decoration-none">&laquo; Kembali ke Borang</a>
        <div>
            [ <?= pautan('session', $jenis, 'Session') ?> ]
            [ <?= pautan('cookies', $jenis, 'Cookies') ?> ]
            [ <?= pautan('mysql', $jenis, 'MySQL') ?> ]
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body p-4">
            <h3 class="text-center mb-1"><?= $tajuk[$jenis][0] ?></h3>
            <p class="text-center text-muted mb-4"><strong><?= $tajuk[$jenis][0] ?>:</strong> <?= $tajuk[$jenis][1] ?></p>

            <?php if ($jenis === 'session'): ?>

                <?php if (!empty($_SESSION['data_terakhir'])): ?>
                    <?= jadualRekod($_SESSION['data_terakhir']) ?>
                <?php else: ?>
                    <div class="alert alert-warning">Tiada data dalam session. Sila hantar borang dulu.</div>
                <?php endif; ?>

            <?php elseif ($jenis === 'cookies'): ?>

                <?php
                $c = isset($_COOKIE['data_pemohon']) ? json_decode($_COOKIE['data_pemohon'], true) : null;
                if ($c): ?>
                    <?= jadualRekod($c) ?>
                    <p class="text-danger small">Cookie ini tamat pada: <?= htmlspecialchars($c['_tamat'] ?? '-') ?></p>
                <?php else: ?>
                    <div class="alert alert-warning">Tiada data cookie (belum hantar borang atau cookie dah tamat tempoh).</div>
                <?php endif; ?>

            <?php else: ?>

                <?php
                $conn = new mysqli($host, $user, $pass, $db);
                if ($conn->connect_error) {
                    echo '<div class="alert alert-danger">Sambungan database gagal: ' . htmlspecialchars($conn->connect_error) . '</div>';
                } else {
                    $conn->set_charset("utf8mb4");
                    $hasil = $conn->query("SELECT * FROM `$jadual`");
                    if (!$hasil) {
                        echo '<div class="alert alert-danger">Ralat SQL: ' . htmlspecialchars($conn->error) . '</div>';
                    } elseif ($hasil->num_rows === 0) {
                        echo '<div class="alert alert-warning">Belum ada data dalam table.</div>';
                    } else {
                        echo '<div class="table-responsive"><table class="table table-bordered table-striped table-sm">';
                        $header = false;
                        $no = 1;
                        while ($baris = $hasil->fetch_assoc()) {
                            if (!$header) {
                                echo '<thead class="table-dark"><tr><th>#</th>';
                                foreach (array_keys($baris) as $k) {
                                    echo '<th>' . htmlspecialchars($k) . '</th>';
                                }
                                echo '<th>Tindakan</th></tr></thead><tbody>';
                                $header = true;
                            }
                            echo '<tr><td>' . $no++ . '</td>';
                            foreach ($baris as $v) {
                                echo '<td>' . htmlspecialchars((string)$v) . '</td>';
                            }
                            echo '<td><a class="btn btn-sm btn-warning" href="index.php?edit=' . (int)$baris['id'] . '">Edit</a></td>';
                            echo '</tr>';
                        }
                        echo '</tbody></table></div>';
                    }
                    $conn->close();
                }
                ?>

            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
    <?php
    exit;
}

/* =========================================================
   BAHAGIAN 2: PROSES BORANG (bila tekan Hantar Permohonan)
   ========================================================= */

// Kalau ada id => mod EDIT (UPDATE), kalau tiada => permohonan baru (INSERT)
$id = (int)($_POST['id'] ?? 0);

// Ambil data & buang ruang kosong
$medan = ['nama', 'no_kp', 'no_pendaftaran', 'jantina', 'program',
          'semester', 'telefon', 'blok', 'jenis_bilik', 'sebab'];
$data = [];
foreach ($medan as $m) {
    $data[$m] = trim($_POST[$m] ?? '');
}

// SEMAK: kalau kosong, letak mesej error merah
$errors = [];
foreach ($medan as $m) {
    if ($data[$m] === '') {
        $errors[$m] = "Sila isikan maklumat ini.";
    }
}
if (!isset($errors['telefon']) && !preg_match('/^[0-9\-\+ ]{9,15}$/', $data['telefon'])) {
    $errors['telefon'] = "No. telefon tidak sah.";
}

// Kalau ada error, balik ke borang (data lama disimpan dalam SESSION)
if (!empty($errors)) {
    $_SESSION['errors'] = $errors;
    $_SESSION['old']    = $data;
    header("Location: index.php" . ($id ? "?edit=$id" : ""));
    exit;
}

// SAMBUNG KE MYSQL
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Sambungan database gagal: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

$semester = (int)$data['semester'];

if ($id > 0) {
    // ===== EDIT: UPDATE rekod sedia ada =====
    $sql = "UPDATE `$jadual` SET nama=?, no_kp=?, no_pendaftaran=?, jantina=?, program=?,
            semester=?, telefon=?, blok=?, jenis_bilik=?, sebab=? WHERE id=?";
    $stmt = $conn->prepare($sql);
    if (!$stmt) { die("Ralat SQL: " . htmlspecialchars($conn->error)); }
    $stmt->bind_param(
        "sssssissssi",
        $data['nama'], $data['no_kp'], $data['no_pendaftaran'], $data['jantina'],
        $data['program'], $semester, $data['telefon'], $data['blok'],
        $data['jenis_bilik'], $data['sebab'], $id
    );
    $mesejBerjaya = "Maklumat berjaya dikemaskini, " . $data['nama'] . ".";
} else {
    // ===== BARU: INSERT =====
    $sql = "INSERT INTO `$jadual`
            (nama, no_kp, no_pendaftaran, jantina, program, semester, telefon, blok, jenis_bilik, sebab)
            VALUES (?,?,?,?,?,?,?,?,?,?)";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        $msg  = "Ralat SQL: " . htmlspecialchars($conn->error) . "<br><br>";
        $msg .= "Database digunakan: <b>" . htmlspecialchars($db) . "</b><br>";
        $msg .= "Table digunakan: <b>" . htmlspecialchars($jadual) . "</b><br>";
        $cols = $conn->query("SHOW COLUMNS FROM `$jadual`");
        if ($cols) {
            $senarai = [];
            while ($c = $cols->fetch_assoc()) { $senarai[] = $c['Field']; }
            $msg .= "Column yang wujud dalam table: <b>" . htmlspecialchars(implode(", ", $senarai)) . "</b>";
        } else {
            $msg .= "Table ini tidak wujud dalam database tu.";
        }
        die($msg);
    }
    $stmt->bind_param(
        "sssssissss",
        $data['nama'], $data['no_kp'], $data['no_pendaftaran'], $data['jantina'],
        $data['program'], $semester, $data['telefon'], $data['blok'],
        $data['jenis_bilik'], $data['sebab']
    );
    $mesejBerjaya = "Permohonan berjaya dihantar. Terima kasih, " . $data['nama'] . "!";
}

if ($stmt->execute()) {
    $idRekod = ($id > 0) ? $id : $conn->insert_id;

    // COOKIES: simpan data selama 1 jam (data hilang selepas tamat tempoh)
    $tamat = time() + 3600;
    setcookie("nama_pemohon", $data['nama'], $tamat, "/");
    $untukCookie = array_map(fn($x) => mb_substr($x, 0, 100), $data);
    $untukCookie['_tamat'] = date('d/m/Y h:i:s A', $tamat);
    setcookie("data_pemohon", json_encode($untukCookie), $tamat, "/");

    // SESSION: simpan data & id rekod (hilang selepas tutup browser)
    $_SESSION['data_terakhir'] = $data;
    $_SESSION['id_terakhir']   = $idRekod;
    $_SESSION['berjaya']       = $mesejBerjaya;
} else {
    $_SESSION['errors'] = ['nama' => "Gagal simpan: " . $stmt->error];
    $_SESSION['old']    = $data;
    header("Location: index.php" . ($id ? "?edit=$id" : ""));
    $stmt->close();
    $conn->close();
    exit;
}

$stmt->close();
$conn->close();
header("Location: index.php");
exit;