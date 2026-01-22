<?php
/**
 * Import Sekolah Johor dari CSV
 * Jalankan sekali sahaja untuk import data
 *
 * Usage: php import_sekolah.php
 * Atau akses melalui browser: http://localhost/pgb-berkarya/database/import_sekolah.php
 */

// Set execution time limit
set_time_limit(300);

// Database configuration
$dbConfig = [
    'host'     => 'localhost',
    'dbname'   => 'pgb_berkarya',
    'username' => 'root',
    'password' => '',
    'charset'  => 'utf8mb4',
];

// CSV file path
$csvFile = __DIR__ . '/../SenaraiSekolahWeb_Disember2025 - SenaraiSekolahWeb.csv';

// Default password (hashed)
$defaultPassword = password_hash('123456', PASSWORD_DEFAULT);

echo "<pre>\n";
echo "==============================================\n";
echo "Import Data Sekolah Johor ke Database\n";
echo "==============================================\n\n";

try {
    // Connect to database
    $dsn = "mysql:host={$dbConfig['host']};dbname={$dbConfig['dbname']};charset={$dbConfig['charset']}";
    $pdo = new PDO($dsn, $dbConfig['username'], $dbConfig['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    echo "[OK] Sambungan database berjaya\n";

    // Check if CSV exists
    if (!file_exists($csvFile)) {
        throw new Exception("Fail CSV tidak dijumpai: $csvFile");
    }
    echo "[OK] Fail CSV dijumpai\n\n";

    // Open CSV file
    $handle = fopen($csvFile, 'r');
    if ($handle === false) {
        throw new Exception("Gagal membuka fail CSV");
    }

    // Read header row
    $header = fgetcsv($handle);
    echo "Header CSV: " . implode(', ', array_slice($header, 0, 8)) . "...\n\n";

    // Prepare statements
    $stmtSekolah = $pdo->prepare("
        INSERT INTO sekolah (kod_sekolah, nama_sekolah, negeri, ppd, parlimen, dun, peringkat, jenis, alamat, poskod, bandar, telefon, fax, email, lokasi, gred)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            nama_sekolah = VALUES(nama_sekolah),
            ppd = VALUES(ppd),
            parlimen = VALUES(parlimen),
            dun = VALUES(dun),
            alamat = VALUES(alamat),
            telefon = VALUES(telefon),
            email = VALUES(email)
    ");

    $stmtUser = $pdo->prepare("
        INSERT INTO users (kod_sekolah, password, nama, email, telefon, level, status)
        VALUES (?, ?, ?, ?, ?, 10, 1)
        ON DUPLICATE KEY UPDATE
            nama = VALUES(nama),
            email = VALUES(email),
            telefon = VALUES(telefon)
    ");

    // Process CSV rows
    $countSekolah = 0;
    $countUser = 0;
    $countSkipped = 0;

    $pdo->beginTransaction();

    while (($row = fgetcsv($handle)) !== false) {
        // Skip non-Johor rows
        if (!isset($row[0]) || strtoupper(trim($row[0])) !== 'JOHOR') {
            $countSkipped++;
            continue;
        }

        // Extract data (based on CSV column order)
        // NEGERI,PPD,PARLIMEN,DUN,PERINGKAT,JENIS/LABEL,KODSEKOLAH,NAMASEKOLAH,ALAMATSURAT,POSKODSURAT,BANDARSURAT,NOTELEFON,NOFAX,EMAIL,LOKASI,GRED
        $negeri     = trim($row[0] ?? '');
        $ppd        = trim($row[1] ?? '');
        $parlimen   = trim($row[2] ?? '');
        $dun        = trim($row[3] ?? '');
        $peringkat  = trim($row[4] ?? '');
        $jenis      = trim($row[5] ?? '');
        $kodSekolah = trim($row[6] ?? '');
        $namaSekolah = trim($row[7] ?? '');
        $alamat     = trim($row[8] ?? '');
        $poskod     = trim($row[9] ?? '');
        $bandar     = trim($row[10] ?? '');
        $telefon    = trim($row[11] ?? '');
        $fax        = trim($row[12] ?? '');
        $email      = trim($row[13] ?? '');
        $lokasi     = trim($row[14] ?? '');
        $gred       = trim($row[15] ?? '');

        // Skip if no kod sekolah
        if (empty($kodSekolah)) {
            continue;
        }

        // Clean phone number
        $telefon = preg_replace('/[^0-9]/', '', $telefon);
        if (strlen($telefon) > 5) {
            $telefon = '0' . ltrim($telefon, '0');
        } else {
            $telefon = '';
        }

        // Insert sekolah
        $stmtSekolah->execute([
            $kodSekolah,
            $namaSekolah,
            $negeri,
            $ppd,
            $parlimen,
            $dun,
            $peringkat,
            $jenis,
            $alamat,
            $poskod,
            $bandar,
            $telefon ?: null,
            $fax !== 'TIADA' ? $fax : null,
            $email ?: null,
            $lokasi,
            $gred
        ]);
        $countSekolah++;

        // Insert user for sekolah
        $stmtUser->execute([
            $kodSekolah,
            $defaultPassword,
            $namaSekolah,
            $email ?: null,
            $telefon ?: null
        ]);
        $countUser++;

        // Progress indicator
        if ($countSekolah % 100 === 0) {
            echo "Diproses: $countSekolah sekolah...\n";
        }
    }

    $pdo->commit();
    fclose($handle);

    echo "\n==============================================\n";
    echo "IMPORT SELESAI!\n";
    echo "==============================================\n";
    echo "Sekolah diimport/dikemaskini: $countSekolah\n";
    echo "Akaun pengguna dicipta: $countUser\n";
    echo "Baris dilangkau (bukan Johor): $countSkipped\n";
    echo "\n";
    echo "Login menggunakan:\n";
    echo "- Username: Kod Sekolah (contoh: JBA0001)\n";
    echo "- Password: 123456\n";
    echo "==============================================\n";

} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo "[ERROR] Database: " . $e->getMessage() . "\n";
} catch (Exception $e) {
    echo "[ERROR] " . $e->getMessage() . "\n";
}

echo "</pre>\n";
