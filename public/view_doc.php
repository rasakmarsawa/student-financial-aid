<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$pdo = getDatabase();

$id = (int)($_GET['id'] ?? 0);
$type = $_GET['type'] ?? '';

if ($id <= 0 || !in_array($type, ['sktm', 'supporting'], true)) {
    http_response_code(400);
    exit('Invalid request');
}

$stmt = $pdo->prepare('SELECT sktm_file_path, supporting_file_path FROM applications WHERE id = ?');
$stmt->execute([$id]);
$application = $stmt->fetch();

if (!$application) {
    http_response_code(404);
    exit('Application not found');
}

$filePath = $type === 'sktm' ? $application['sktm_file_path'] : $application['supporting_file_path'];

if (!$filePath) {
    http_response_code(404);
    exit('Document not found');
}

$fullPath = __DIR__ . '/../uploads/documents/' . $filePath;

if ($type === 'sktm' && $filePath === 'sample_sktm.pdf') {
    $fullPath = __DIR__ . '/../uploads/sample_sktm.pdf';
} elseif ($type === 'supporting' && $filePath === 'sample_sktm.pdf') {
    $fullPath = __DIR__ . '/../uploads/sample_sktm.pdf';
}

if (!file_exists($fullPath)) {
    http_response_code(404);
    exit('File not found on server');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mimeType = $finfo->file($fullPath);

$allowedMimes = ['application/pdf', 'image/jpeg', 'image/png'];
if (!in_array($mimeType, $allowedMimes, true)) {
    http_response_code(403);
    exit('File type not allowed');
}

header('Content-Type: ' . $mimeType);
header('Content-Length: ' . filesize($fullPath));
header('Content-Disposition: inline; filename="' . basename($filePath) . '"');
header('Cache-Control: private, max-age=3600');
header('X-Content-Type-Options: nosniff');

readfile($fullPath);
exit;