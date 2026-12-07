
<?php
session_start();

$conn = new mysqli("localhost", "root", "", "kamsis_permohonan");

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$view = $_GET['view'] ?? 'form';

// Mesej berjaya selepas submit
$mesej = $_SESSION['mesej'] ?? '';
unset($_SESSION['mesej']);

// Data Session
$dataSession = $_SESSION['permohonan'] ?? null;

// Data Cookies
$dataCookies = [];

if (isset($_COOKIE['permohonan_cookie'])) {
    $dataCookies = json_decode($_COOKIE['permohonan_cookie'], true) ?? [];
}

// Data MySQL
$result = $conn->query(
    "SELECT * FROM permohonan ORDER BY id DESC"
);
?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Borang Permohonan Kamsis PTSS</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

</head>

<body class="bg-light">

<div class="container mt-4 mb-5">

    <!-- Navigation -->
    <div class="d-flex justify-content-end gap-3 mb-4">

        <a href="index.php?view=session"
           class="text-decoration-none fw-bold">
            [ Session ]
        </a>

        <a href="index.php?view=cookies"
           class="text-decoration-none fw-bold">
            [ Cookies ]
        </a>

        <a href="index.php?view=mysql"
           class="text-decoration-none fw-bold">
            [ MySQL ]
        </a>

    </div>

    <!-- Tajuk -->
    <div class="card shadow">

        <div class="card-header bg-primary text-white text-center p-4">

            <h2>BORANG PERMOHONAN KAMSIS PTSS</h2>

            <p class="mb-0">
                Sistem Pengurusan Permohonan Kamsis
            </p>

        </div>

        <div class="card-body p-4">

            <?php if ($mesej != '') { ?>

                <div class="alert alert-success">
                    <?= e($mesej) ?>
                </div>

            <?php } ?>

            <!-- BORANG PERMOHONAN -->
            <?php if ($view == 'form') { ?>

                <h5 class="mb-3">Maklumat Pemohon</h5>

                <p class="small text-muted">
                    <span class="text-danger">*</span> Wajib diisi.
                </p>

                <form action="proses.php" method="POST"
                      onsubmit="return validateForm()">

                    <div class="mb-3">
                        <label class="form-label fw-bold">
                            Nama Penuh <span class="text-danger">*</span>
                        </label>

                        <input type="text" name="nama" id="nama"
                               class="form-control"
                               placeholder="Masukkan nama penuh">

                        <div class="invalid-feedback" id="error_nama"></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">
                            No. Kad Pengenalan <span class="text-danger">*</span>
                        </label>

                        <input type="text" name="no_kp" id="no_kp"
                               class="form-control"
                               placeholder="Masukkan nombor IC">

                        <div class="invalid-feedback" id="error_no_kp"></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">
                            No. Pendaftaran <span class="text-danger">*</span>
                        </label>

                        <input type="text" name="no_pendaftaran"
                               id="no_pendaftaran" class="form-control"
                               placeholder="Masukkan nombor pendaftaran">

                        <div class="invalid-feedback"
                             id="error_no_pendaftaran"></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">
                            Jantina <span class="text-danger">*</span>
                        </label>

                        <select name="jantina" id="jantina"
                                class="form-select">

                            <option value="">-- Pilih Jantina --</option>
                            <option value="Lelaki">Lelaki</option>
                            <option value="Perempuan">Perempuan</option>

                        </select>

                        <div class="invalid-feedback" id="error_jantina"></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">
                            Program <span class="text-danger">*</span>
                        </label>

                        <input type="text" name="program" id="program"
                               class="form-control"
                               placeholder="Masukkan program pengajian">

                        <div class="invalid-feedback" id="error_program"></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">
                            Semester <span class="text-danger">*</span>
                        </label>

                        <select name="semester" id="semester"
                                class="form-select">

                            <option value="">-- Pilih Semester --</option>

                            <?php for ($i = 1; $i <= 6; $i++) { ?>
                                <option value="<?= $i ?>">
                                    Semester <?= $i ?>
                                </option>
                            <?php } ?>

                        </select>

                        <div class="invalid-feedback" id="error_semester"></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">
                            No. Telefon <span class="text-danger">*</span>
                        </label>

                        <input type="text" name="telefon" id="telefon"
                               class="form-control"
                               placeholder="Contoh: 0123456789">

                        <div class="invalid-feedback" id="error_telefon"></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">
                            Blok Kamsis <span class="text-danger">*</span>
                        </label>

                        <select name="blok" id="blok"
                                class="form-select">

                            <option value="">-- Pilih Blok --</option>
                            <option value="A">Blok A</option>
                            <option value="B">Blok B</option>
                            <option value="C">Blok C</option>
                            <option value="D">Blok D</option>
                            <option value="E">Blok E</option>
                            <option value="F">Blok F</option>

                        </select>

                        <div class="invalid-feedback" id="error_blok"></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">
                            Sebab Permohonan <span class="text-danger">*</span>
                        </label>

                        <textarea name="sebab" id="sebab"
                                  class="form-control" rows="4"
                                  placeholder="Nyatakan sebab permohonan"></textarea>

                        <div class="invalid-feedback" id="error_sebab"></div>
                    </div>

                    <div class="d-grid gap-2 mt-4">

                        <button type="submit" class="btn btn-primary btn-lg">
                            Hantar Permohonan
                        </button>

                        <button type="reset" class="btn btn-secondary">
                            Reset Borang
                        </button>

                    </div>

                </form>

            <?php } ?>


            <!-- PAPARAN SESSION -->
            <?php if ($view == 'session') { ?>

                <h4 class="text-primary mb-3">
                    Maklumat Session
                </h4>

                <?php if ($dataSession) { ?>

                    <div class="alert alert-info">
                        Data ini disimpan menggunakan PHP Session.
                    </div>

                    <table class="table table-bordered">

                        <?php foreach ($dataSession as $key => $value) { ?>

                            <tr>
                                <th><?= e(ucwords(str_replace('_', ' ', $key))) ?></th>
                                <td><?= e($value) ?></td>
                            </tr>

                        <?php } ?>

                    </table>

                <?php } else { ?>

                    <div class="alert alert-warning">
                        Tiada data Session. Sila hantar permohonan dahulu.
                    </div>

                <?php } ?>

                <a href="index.php" class="btn btn-primary">
                    Kembali ke Borang
                </a>

            <?php } ?>


            <!-- PAPARAN COOKIES -->
            <?php if ($view == 'cookies') { ?>

                <h4 class="text-success mb-3">
                    Maklumat Cookies
                </h4>

                <?php if ($dataCookies) { ?>

                    <div class="alert alert-success">
                        Data Cookies disimpan selama 30 hari.
                    </div>

                    <table class="table table-bordered">

                        <?php foreach ($dataCookies as $key => $value) { ?>

                            <tr>
                                <th><?= e(ucwords(str_replace('_', ' ', $key))) ?></th>
                                <td><?= e($value) ?></td>
                            </tr>

                        <?php } ?>

                    </table>

                <?php } else { ?>

                    <div class="alert alert-warning">
                        Tiada data Cookies. Sila hantar permohonan dahulu.
                    </div>

                <?php } ?>

                <a href="index.php" class="btn btn-primary">
                    Kembali ke Borang
                </a>

            <?php } ?>


            <!-- PAPARAN MYSQL -->
            <?php if ($view == 'mysql') { ?>

                <h4 class="text-primary mb-3">
                    Rekod Permohonan MySQL
                </h4>

                <div class="alert alert-info">
                    Semua rekod permohonan yang disimpan dalam database.
                </div>

                <div class="table-responsive">

                    <table class="table table-bordered table-striped">

                        <thead class="table-dark">

                            <tr>
                                <th>ID</th>
                                <th>Nama</th>
                                <th>No. KP</th>
                                <th>No. Pendaftaran</th>
                                <th>Jantina</th>
                                <th>Program</th>
                                <th>Semester</th>
                                <th>Telefon</th>
                                <th>Blok</th>
                                <th>Jenis Bilik</th>
                                <th>Sebab</th>
                                <th>Tarikh</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php if ($result && $result->num_rows > 0) { ?>

                                <?php while ($row = $result->fetch_assoc()) { ?>

                                    <tr>
                                        <td><?= e($row['id']) ?></td>
                                        <td><?= e($row['nama']) ?></td>
                                        <td><?= e($row['no_kp']) ?></td>
                                        <td><?= e($row['no_pendaftaran']) ?></td>
                                        <td><?= e($row['jantina']) ?></td>
                                        <td><?= e($row['program']) ?></td>
                                        <td><?= e($row['semester']) ?></td>
                                        <td><?= e($row['telefon']) ?></td>
                                        <td><?= e($row['blok']) ?></td>
                                        <td><?= e($row['jenis_bilik']) ?></td>
                                        <td><?= e($row['sebab']) ?></td>
                                        <td><?= e($row['tarikh_permohonan']) ?></td>
                                    </tr>

                                <?php } ?>

                            <?php } else { ?>

                                <tr>
                                    <td colspan="12" class="text-center">
                                        Tiada rekod permohonan.
                                    </td>
                                </tr>

                            <?php } ?>

                        </tbody>

                    </table>

                </div>

                <a href="index.php" class="btn btn-primary">
                    Kembali ke Borang
                </a>

            <?php } ?>

        </div>

        <div class="card-footer text-center text-muted">
            Sistem Permohonan Kamsis PTSS
        </div>

    </div>

</div>


<!-- JavaScript Validation -->
<script>

function validateForm() {

    let valid = true;

    let fields = [
        "nama",
        "no_kp",
        "no_pendaftaran",
        "jantina",
        "program",
        "semester",
        "telefon",
        "blok",
        "sebab"
    ];

    fields.forEach(function(field) {

        let input = document.getElementById(field);
        let error = document.getElementById("error_" + field);

        error.innerHTML = "";

        input.classList.remove("is-invalid");

        if (input.value.trim() === "") {

            input.classList.add("is-invalid");

            error.innerHTML = "Ruangan ini wajib diisi!";

            valid = false;
        }

    });

    return valid;
}

document.querySelectorAll('form').forEach(function(form) {

    form.addEventListener('reset', function() {

        setTimeout(function() {

            document.querySelectorAll('.is-invalid').forEach(function(input) {
                input.classList.remove('is-invalid');
            });

            document.querySelectorAll('.invalid-feedback').forEach(function(error) {
                error.innerHTML = "";
            });

        }, 0);

    });

});

</script>

</body>
</html>

<?php
$conn->close();
?>
p