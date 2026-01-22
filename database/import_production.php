<?php
/**
 * Import Sekolah Johor dari CSV - Production Version
 */
set_time_limit(300);

$dbConfig = [
    'host'     => 'localhost',
    'dbname'   => 'pgb_berkarya',
    'username' => 'root',
    'password' => 'XY:MwNPhiyk5',
    'charset'  => 'utf8mb4',
];

$csvFile = dirname(__DIR__) . '/SenaraiSekolahWeb_Disember2025 - SenaraiSekolahWeb.csv';
$defaultPassword = password_hash('123456', PASSWORD_DEFAULT);

echo "Import Data Sekolah Johor\n";

try {
    $dsn = "mysql:host={$dbConfig['host']};dbname={$dbConfig['dbname']};charset={$dbConfig['charset']}";
    $pdo = new PDO($dsn, $dbConfig['username'], $dbConfig['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    echo "[OK] Database connected\n";

    if (!file_exists($csvFile)) {
        throw new Exception("CSV tidak dijumpai: $csvFile");
    }
    echo "[OK] CSV found\n";

    $handle = fopen($csvFile, 'r');
    $header = fgetcsv($handle);

    $stmtSekolah = $pdo->prepare("
        INSERT INTO sekolah (kod_sekolah, nama_sekolah, negeri, ppd, parlimen, dun, peringkat, jenis, alamat, poskod, bandar, telefon, fax, email, lokasi, gred)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            nama_sekolah = VALUES(nama_sekolah),
            ppd = VALUES(ppd)
    ");

    $stmtUser = $pdo->prepare("
        INSERT INTO users (kod_sekolah, password, nama, email, telefon, level, status)
        VALUES (?, ?, ?, ?, ?, 10, 1)
        ON DUPLICATE KEY UPDATE nama = VALUES(nama)
    ");

    $countSekolah = 0;
    $pdo->beginTransaction();

    while (($row = fgetcsv($handle)) !== false) {
        if (!isset($row[0]) || strtoupper(trim($row[0])) !== 'JOHOR') continue;

        $kodSekolah = trim($row[6] ?? '');
        if (empty($kodSekolah)) continue;

        $namaSekolah = trim($row[7] ?? '');
        $email = trim($row[13] ?? '');

        $stmtSekolah->execute([
            $kodSekolah,
            $namaSekolah,
            trim($row[0]),
            trim($row[1]),
            trim($row[2]),
            trim($row[3]),
            trim($row[4]),
            trim($row[5]),
            trim($row[8]),
            trim($row[9]),
            trim($row[10]),
            trim($row[11]) ?: null,
            null,
            $email ?: null,
            trim($row[14]),
            trim($row[15])
        ]);

        $stmtUser->execute([
            $kodSekolah,
            $defaultPassword,
            $namaSekolah,
            $email ?: null,
            null
        ]);

        $countSekolah++;
        if ($countSekolah % 100 === 0) echo "Progress: $countSekolah\n";
    }

    $pdo->commit();
    fclose($handle);

    echo "\n=== SELESAI ===\n";
    echo "Sekolah diimport: $countSekolah\n";

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    echo "[ERROR] " . $e->getMessage() . "\n";
}
