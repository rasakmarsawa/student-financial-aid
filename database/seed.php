<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

function seedDatabase(PDO $pdo): void
{
    $pdo->exec('DELETE FROM users');
    $pdo->exec('DELETE FROM applications');

    $adminHash = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('INSERT INTO users (username, password_hash, full_name) VALUES (?, ?, ?)');
    $stmt->execute(['admin', $adminHash, 'School Administrator']);

    $sampleSktmPath = 'sample_sktm.pdf';

    $firstNames = [
        'Ahmad', 'Budi', 'Citra', 'Dewi', 'Eko', 'Farah', 'Guntur', 'Hani',
        'Indra', 'Joko', 'Kirana', 'Lestari', 'Muhammad', 'Nina', 'Oki', 'Putri',
        'Qori', 'Rina', 'Siti', 'Tono', 'Umar', 'Vina', 'Wawan', 'Xena', 'Yani', 'Zaki'
    ];

    $lastNames = [
        'Santoso', 'Wijaya', 'Hidayat', 'Pratama', 'Saputra', 'Kusuma', 'Permana',
        'Ramadhan', 'Setiawan', 'Wibowo', 'Yudha', 'Zulkifli', 'Anugerah', 'Bastian',
        'Cahya', 'Darmawan', 'Eka', 'Fauzi', 'Gunawan', 'Hasan', 'Irawan', 'Junaedi',
        'Kurniawan', 'Laksono', 'Mahendra', 'Nugroho', 'Prabowo', 'Rachman', 'Suryanto',
        'Teguh', 'Utomo', 'Vikram', 'Wahyudi', 'Yusuf', 'Zainal'
    ];

    $classes = [
        'X-A', 'X-B', 'X-C', 'X-D', 'X-E',
        'XI-IPA-1', 'XI-IPA-2', 'XI-IPS-1', 'XI-IPS-2',
        'XII-IPA-1', 'XII-IPA-2', 'XII-IPS-1', 'XII-IPS-2'
    ];

    $housingStatuses = ['KONTRAK', 'MILIK_SEDERHANA', 'MILIK_LAYAK'];

    require_once __DIR__ . '/../includes/functions.php';

    for ($i = 1; $i <= 100; $i++) {
        $firstName = $firstNames[array_rand($firstNames)];
        $lastName = $lastNames[array_rand($lastNames)];
        $fullName = $firstName . ' ' . $lastName;

        $nisn = str_pad((string)mt_rand(1000000000, 9999999999), 10, '0', STR_PAD_LEFT);
        $gradeClass = $classes[array_rand($classes)];
        $phoneNumber = '08' . str_pad((string)mt_rand(100000000, 999999999), 9, '0', STR_PAD_LEFT);

        $parentIncome = mt_rand(500000, 5000000);
        $dependentsCount = mt_rand(1, 6);
        $housingStatus = $housingStatuses[array_rand($housingStatuses)];
        $hasSktm = mt_rand(0, 1);

        $data = [
            'parent_income' => $parentIncome,
            'dependents_count' => $dependentsCount,
            'has_sktm' => $hasSktm,
            'housing_status' => $housingStatus,
            'sktm_file_path' => $hasSktm ? $sampleSktmPath : null
        ];

        $scoreResult = calculateEligibilityScore($data);

        $applicationCode = generateApplicationCode();
        $sktmFilePath = $hasSktm ? $sampleSktmPath : null;
        $supportingFilePath = mt_rand(0, 1) ? $sampleSktmPath : null;

        $stmt = $pdo->prepare(<<<SQL
INSERT INTO applications (
    application_code, nisn, full_name, grade_class, phone_number,
    parent_income, dependents_count, housing_status, has_sktm,
    sktm_file_path, supporting_file_path, total_score, system_recommendation
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
SQL
        );

        $stmt->execute([
            $applicationCode,
            $nisn,
            $fullName,
            $gradeClass,
            $phoneNumber,
            $parentIncome,
            $dependentsCount,
            $housingStatus,
            $hasSktm,
            $sktmFilePath,
            $supportingFilePath,
            $scoreResult['score'],
            $scoreResult['recommendation']
        ]);
    }

    echo "Database seeded successfully: 1 admin user + 100 student applications\n";
}

$pdo = getDatabase();
seedDatabase($pdo);