
<?php

session_start();

// Sambungan MySQL
$conn = new mysqli("localhost", "root", "", "kamsis_permohonan");

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// Pastikan data dihantar melalui POST
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: index.php");
    exit();
}

// Ambil maklumat borang
$nama = trim($_POST['nama'] ?? '');
$no_kp = trim($_POST['no_kp'] ?? '');
$no_pendaftaran = trim($_POST['no_pendaftaran'] ?? '');
$jantina = $_POST['jantina'] ?? '';
$program = trim($_POST['program'] ?? '');
$semester = (int)($_POST['semester'] ?? 0);
$telefon = trim($_POST['telefon'] ?? '');
$blok = $_POST['blok'] ?? '';
$sebab = trim($_POST['sebab'] ?? '');

// Semakan data
if (
    $nama == '' ||
    $no_kp == '' ||
    $no_pendaftaran == '' ||
    !in_array($jantina, ['Lelaki', 'Perempuan']) ||
    $program == '' ||
    $semester < 1 || $semester > 6 ||
    $telefon == '' ||
    !in_array($blok, ['A', 'B', 'C', 'D', 'E', 'F']) ||
    $sebab == ''
) {
    die("Sila lengkapkan semua maklumat dengan betul.
    <a href='index.php'>Kembali</a>");
}

// Jenis bilik
$jenis_bilik = "Belum Ditentukan";

// Kumpulkan semua data
$data = [
    'nama' => $nama,
    'no_kp' => $no_kp,
    'no_pendaftaran' => $no_pendaftaran,
    'jantina' => $jantina,
    'program' => $program,
    'semester' => $semester,
    'telefon' => $telefon,
    'blok' => $blok,
    'sebab' => $sebab
];


// ==================================
// 1. SESSION
// ==================================

$_SESSION['permohonan'] = $data;


// ==================================
// 2. COOKIES
// ==================================

// Cookies tamat selepas 30 hari

setcookie(
    "permohonan_cookie",
    json_encode($data),
    [
        'expires' => time() + (30 * 24 * 60 * 60),
        'path' => '/kamsis_permohonan/',
        'samesite' => 'Lax'
    ]
);


// ==================================
// 3. MYSQL
// ==================================

$sql = "INSERT INTO permohonan
(nama, no_kp, no_pendaftaran, jantina, program,
semester, telefon, blok, jenis_bilik, sebab)
VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = $conn->prepare($sql);

$stmt->bind_param(
    "sssssissss",
    $nama,
    $no_kp,
    $no_pendaftaran,
    $jantina,
    $program,
    $semester,
    $telefon,
    $blok,
    $jenis_bilik,
    $sebab
);


// Semak proses simpan
if ($stmt->execute()) {

    $_SESSION['mesej'] = "Permohonan berjaya dihantar!";

    header("Location: index.php?view=session");
    exit();

} else {

    echo "Ralat: " . $stmt->error;

}

$stmt->close();
$conn->close();

?>
