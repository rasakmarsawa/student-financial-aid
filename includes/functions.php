<?php

declare(strict_types=1);

function e(string $string): string
{
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

function formatCurrency(int $amount): string
{
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

function generateApplicationCode(): string
{
    return 'AID-' . date('Y') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
}

function sanitizeInput(string $input): string
{
    return trim(htmlspecialchars($input, ENT_QUOTES, 'UTF-8'));
}

function validateNisn(string $nisn): bool
{
    return preg_match('/^[0-9]{10}$/', $nisn) === 1;
}

function validatePhone(string $phone): bool
{
    return preg_match('/^[0-9]{10,14}$/', $phone) === 1;
}

function validateIncome(int $income): bool
{
    return $income >= 0;
}

function validateDependents(int $dependents): bool
{
    return $dependents >= 1;
}

function validateHousingStatus(string $status): bool
{
    $allowed = ['KONTRAK', 'MILIK_SEDERHANA', 'MILIK_LAYAK'];
    return in_array($status, $allowed, true);
}

function validateGradeClass(string $class): bool
{
    $pattern = '/^(X|XI|XII)-(A|B|C|D|E|IPA|IPS|IPS-1|IPS-2|IPA-1|IPA-2)$/';
    return preg_match($pattern, $class) === 1;
}

function validateFileUpload(array $file, bool $required = false): array
{
    $errors = [];

    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        if ($required) {
            $errors[] = 'File is required';
        }
        return $errors;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'File upload error: ' . $file['error'];
        return $errors;
    }

    if ($file['size'] > 2 * 1024 * 1024) {
        $errors[] = 'File size must not exceed 2 MB';
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowedMimes = ['application/pdf', 'image/jpeg', 'image/png'];

    if (!in_array($mime, $allowedMimes, true)) {
        $errors[] = 'Only PDF, JPG, and PNG files are allowed';
    }

    return $errors;
}

function moveUploadedFile(array $file, string $prefix, string $nisn): string
{
    $uploadDir = __DIR__ . '/../uploads/documents/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = $prefix . '_' . $nisn . '_' . time() . '.' . $extension;
    $destination = $uploadDir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('Failed to move uploaded file');
    }

    return $filename;
}

function calculateEligibilityScore(array $data): array
{
    $breakdown = [];
    $totalScore = 0;

    $income = (int)($data['parent_income'] ?? 0);
    if ($income < 1500000) {
        $breakdown['income'] = ['label' => 'Monthly Parental Income (< Rp 1,500,000)', 'points' => 50];
        $totalScore += 50;
    } elseif ($income <= 3000000) {
        $breakdown['income'] = ['label' => 'Monthly Parental Income (Rp 1,500,000 - Rp 3,000,000)', 'points' => 30];
        $totalScore += 30;
    } else {
        $breakdown['income'] = ['label' => 'Monthly Parental Income (> Rp 3,000,000)', 'points' => 10];
        $totalScore += 10;
    }

    $dependents = (int)($data['dependents_count'] ?? 1);
    if ($dependents >= 4) {
        $breakdown['dependents'] = ['label' => 'Household Dependents (>= 4)', 'points' => 25];
        $totalScore += 25;
    } elseif ($dependents >= 2) {
        $breakdown['dependents'] = ['label' => 'Household Dependents (2 - 3)', 'points' => 15];
        $totalScore += 15;
    } else {
        $breakdown['dependents'] = ['label' => 'Household Dependents (1)', 'points' => 5];
        $totalScore += 5;
    }

    $hasSktm = (int)($data['has_sktm'] ?? 0);
    if ($hasSktm === 1 && !empty($data['sktm_file_path'])) {
        $breakdown['sktm'] = ['label' => 'SKTM Availability (Yes, with document)', 'points' => 15];
        $totalScore += 15;
    } else {
        $breakdown['sktm'] = ['label' => 'SKTM Availability (No)', 'points' => 0];
    }

    $housing = $data['housing_status'] ?? 'MILIK_LAYAK';
    if ($housing === 'KONTRAK') {
        $breakdown['housing'] = ['label' => 'Housing Status (Rented / Living with Relatives)', 'points' => 10];
        $totalScore += 10;
    } elseif ($housing === 'MILIK_SEDERHANA') {
        $breakdown['housing'] = ['label' => 'Housing Status (Self-Owned Simple House)', 'points' => 5];
        $totalScore += 5;
    } else {
        $breakdown['housing'] = ['label' => 'Housing Status (Self-Owned Standard/Luxury House)', 'points' => 0];
    }

    $recommendation = $totalScore >= 70 ? 'Recommended for Home Survey' : 'Not Recommended';

    return [
        'score' => $totalScore,
        'recommendation' => $recommendation,
        'breakdown' => $breakdown
    ];
}

function getStatusLabel(string $status): string
{
    $labels = [
        'PENDING_REVIEW' => 'Pending Document Review',
        'APPROVED_FOR_SURVEY' => 'Approved for Home Survey',
        'AID_APPROVED' => 'Aid Approved',
        'AID_REJECTED' => 'Rejected'
    ];

    return $labels[$status] ?? $status;
}

function getStatusBadgeClass(string $status): string
{
    $classes = [
        'PENDING_REVIEW' => 'bg-yellow-100 text-yellow-800',
        'APPROVED_FOR_SURVEY' => 'bg-blue-100 text-blue-800',
        'AID_APPROVED' => 'bg-green-100 text-green-800',
        'AID_REJECTED' => 'bg-red-100 text-red-800'
    ];

    return $classes[$status] ?? 'bg-gray-100 text-gray-800';
}