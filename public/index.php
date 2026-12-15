<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = getDatabase();

$errors = [];
$old = [];
$success = false;
$applicationCode = null;
$scoreResult = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nisn = sanitizeInput($_POST['nisn'] ?? '');
    $fullName = sanitizeInput($_POST['full_name'] ?? '');
    $gradeClass = sanitizeInput($_POST['grade_class'] ?? '');
    $phoneNumber = sanitizeInput($_POST['phone_number'] ?? '');
    $parentIncome = (int)($_POST['parent_income'] ?? 0);
    $dependentsCount = (int)($_POST['dependents_count'] ?? 0);
    $housingStatus = sanitizeInput($_POST['housing_status'] ?? '');
    $hasSktm = (int)($_POST['has_sktm'] ?? 0);

    $old = compact('nisn', 'fullName', 'gradeClass', 'phoneNumber', 'parentIncome', 'dependentsCount', 'housingStatus', 'hasSktm');

    if (!validateNisn($nisn)) {
        $errors['nisn'] = 'NISN must be exactly 10 digits';
    }

    if (strlen($fullName) < 3) {
        $errors['full_name'] = 'Full name must be at least 3 characters';
    }

    if (!validateGradeClass($gradeClass)) {
        $errors['grade_class'] = 'Invalid grade/class format';
    }

    if (!validatePhone($phoneNumber)) {
        $errors['phone_number'] = 'Phone number must be 10-14 digits';
    }

    if (!validateIncome($parentIncome)) {
        $errors['parent_income'] = 'Parent income must be a valid number >= 0';
    }

    if (!validateDependents($dependentsCount)) {
        $errors['dependents_count'] = 'Dependents count must be at least 1';
    }

    if (!validateHousingStatus($housingStatus)) {
        $errors['housing_status'] = 'Invalid housing status';
    }

    if ($hasSktm !== 0 && $hasSktm !== 1) {
        $errors['has_sktm'] = 'Invalid SKTM selection';
    }

    $sktmFilePath = null;
    $supportingFilePath = null;
    $existingApp = null;

    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT * FROM applications WHERE nisn = ?');
        $stmt->execute([$nisn]);
        $existingApp = $stmt->fetch();

        if ($existingApp && $existingApp['current_status'] !== 'AID_REJECTED') {
            $errors['nisn'] = 'Please contact assessor if you want to update your request information';
        }
    }

    if (empty($errors)) {
        if ($hasSktm === 1 && isset($_FILES['sktm_document']) && $_FILES['sktm_document']['error'] === UPLOAD_ERR_OK) {
            $sktmFilePath = moveUploadedFile($_FILES['sktm_document'], 'SKTM', $nisn);
            
            if ($existingApp && $existingApp['sktm_file_path'] && $existingApp['sktm_file_path'] !== $sktmFilePath) {
                $oldPath = __DIR__ . '/../uploads/documents/' . $existingApp['sktm_file_path'];
                if (file_exists($oldPath) && $existingApp['sktm_file_path'] !== 'sample_sktm.pdf') {
                    unlink($oldPath);
                }
            }
        }

        if (isset($_FILES['supporting_doc']) && $_FILES['supporting_doc']['error'] === UPLOAD_ERR_OK) {
            $supportingFilePath = moveUploadedFile($_FILES['supporting_doc'], 'SUPPORTING', $nisn);
            
            if ($existingApp && $existingApp['supporting_file_path'] && $existingApp['supporting_file_path'] !== $supportingFilePath) {
                $oldPath = __DIR__ . '/../uploads/documents/' . $existingApp['supporting_file_path'];
                if (file_exists($oldPath) && $existingApp['supporting_file_path'] !== 'sample_sktm.pdf') {
                    unlink($oldPath);
                }
            }
        }

        $scoreData = [
            'parent_income' => $parentIncome,
            'dependents_count' => $dependentsCount,
            'has_sktm' => $hasSktm,
            'housing_status' => $housingStatus,
            'sktm_file_path' => $sktmFilePath
        ];

        $scoreResult = calculateEligibilityScore($scoreData);

        if ($existingApp) {
            $applicationCode = $existingApp['application_code'];
            
            $stmt = $pdo->prepare(<<<SQL
UPDATE applications SET
    full_name = ?,
    grade_class = ?,
    phone_number = ?,
    parent_income = ?,
    dependents_count = ?,
    housing_status = ?,
    has_sktm = ?,
    sktm_file_path = ?,
    supporting_file_path = ?,
    total_score = ?,
    system_recommendation = ?,
    current_status = 'PENDING_REVIEW',
    assessor_notes = NULL,
    updated_at = CURRENT_TIMESTAMP
WHERE nisn = ?
SQL
            );

            $stmt->execute([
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
                $scoreResult['recommendation'],
                $nisn
            ]);
            
            $success = true;
        } else {
            $applicationCode = generateApplicationCode();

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

            $success = true;
        }
    }
}

$classes = [
    'X-A', 'X-B', 'X-C', 'X-D', 'X-E',
    'XI-IPA-1', 'XI-IPA-2', 'XI-IPS-1', 'XI-IPS-2',
    'XII-IPA-1', 'XII-IPA-2', 'XII-IPS-1', 'XII-IPS-2'
];

$housingOptions = [
    'KONTRAK' => 'Kontrak / Menumpang (Rented / Living with Relatives)',
    'MILIK_SEDERHANA' => 'Milik Sendiri - Sederhana (Self-Owned Simple House)',
    'MILIK_LAYAK' => 'Milik Sendiri - Layak Huni / Mewah (Self-Owned Standard/Luxury House)'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Financial Aid Application</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="bg-gray-50 min-h-screen">
    <div class="max-w-3xl mx-auto px-4 py-8">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 md:p-8">
            <div class="text-center mb-8">
                <h1 class="text-3xl font-bold text-gray-900">Student Financial Aid Application</h1>
                <p class="text-gray-600 mt-2">Fill out the form below to apply for financial assistance</p>
            </div>

            <?php if ($success): ?>
                <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg p-4 mb-6" role="alert">
                    <div class="flex items-center">
                        <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                        <div>
                            <p class="font-medium">Application Submitted Successfully!</p>
                            <p class="text-sm mt-1">Your Application Code: <strong class="font-mono text-lg"><?= e($applicationCode) ?></strong></p>
                            <p class="text-sm mt-1">System Recommendation: <strong><?= e($scoreResult['recommendation'] ?? '') ?></strong> (Score: <?= e((string)($scoreResult['score'] ?? '')) ?>/100)</p>
                            <p class="text-sm mt-2">Save your Application Code to track your application status.</p>
                        </div>
                    </div>
                    <div class="mt-4">
                        <a href="track.php" class="inline-block bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition">Track Application</a>
                        <a href="index.php" class="inline-block ml-2 bg-gray-200 text-gray-800 px-4 py-2 rounded-lg hover:bg-gray-300 transition">New Application</a>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!$success): ?>
                <?php if (!empty($errors)): ?>
                    <div class="bg-red-50 border border-red-200 text-red-800 rounded-lg p-4 mb-6" role="alert">
                        <p class="font-medium">Please fix the following errors:</p>
                        <ul class="list-disc list-inside mt-2 text-sm">
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data" id="applicationForm" novalidate>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="nisn" class="block text-sm font-medium text-gray-700 mb-1">NISN <span class="text-red-500">*</span></label>
                            <input type="text" id="nisn" name="nisn" value="<?= e($old['nisn'] ?? '') ?>" maxlength="10" pattern="[0-9]{10}" required
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent <?= isset($errors['nisn']) ? 'border-red-500' : '' ?>">
                            <?php if (isset($errors['nisn'])): ?>
                                <p class="mt-1 text-sm text-red-600"><?= e($errors['nisn']) ?></p>
                            <?php endif; ?>
                        </div>

                        <div>
                            <label for="full_name" class="block text-sm font-medium text-gray-700 mb-1">Full Name <span class="text-red-500">*</span></label>
                            <input type="text" id="full_name" name="full_name" value="<?= e($old['fullName'] ?? '') ?>" required
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent <?= isset($errors['full_name']) ? 'border-red-500' : '' ?>">
                            <?php if (isset($errors['full_name'])): ?>
                                <p class="mt-1 text-sm text-red-600"><?= e($errors['full_name']) ?></p>
                            <?php endif; ?>
                        </div>

                        <div>
                            <label for="grade_class" class="block text-sm font-medium text-gray-700 mb-1">Grade / Class <span class="text-red-500">*</span></label>
                            <select id="grade_class" name="grade_class" required
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent <?= isset($errors['grade_class']) ? 'border-red-500' : '' ?>">
                                <option value="">Select Grade/Class</option>
                                <?php foreach ($classes as $class): ?>
                                    <option value="<?= e($class) ?>" <?= ($old['gradeClass'] ?? '') === $class ? 'selected' : '' ?>><?= e($class) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['grade_class'])): ?>
                                <p class="mt-1 text-sm text-red-600"><?= e($errors['grade_class']) ?></p>
                            <?php endif; ?>
                        </div>

                        <div>
                            <label for="phone_number" class="block text-sm font-medium text-gray-700 mb-1">Phone Number <span class="text-red-500">*</span></label>
                            <input type="text" id="phone_number" name="phone_number" value="<?= e($old['phoneNumber'] ?? '') ?>" pattern="[0-9]{10,14}" required
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent <?= isset($errors['phone_number']) ? 'border-red-500' : '' ?>">
                            <?php if (isset($errors['phone_number'])): ?>
                                <p class="mt-1 text-sm text-red-600"><?= e($errors['phone_number']) ?></p>
                            <?php endif; ?>
                        </div>

                        <div>
                            <label for="parent_income" class="block text-sm font-medium text-gray-700 mb-1">Monthly Parental Income (IDR) <span class="text-red-500">*</span></label>
                            <input type="number" id="parent_income" name="parent_income" value="<?= e((string)($old['parentIncome'] ?? '')) ?>" min="0" max="999999999" required
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent <?= isset($errors['parent_income']) ? 'border-red-500' : '' ?>">
                            <?php if (isset($errors['parent_income'])): ?>
                                <p class="mt-1 text-sm text-red-600"><?= e($errors['parent_income']) ?></p>
                            <?php endif; ?>
                        </div>

                        <div>
                            <label for="dependents_count" class="block text-sm font-medium text-gray-700 mb-1">Number of Dependents <span class="text-red-500">*</span></label>
                            <input type="number" id="dependents_count" name="dependents_count" value="<?= e((string)($old['dependentsCount'] ?? '')) ?>" min="1" required
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent <?= isset($errors['dependents_count']) ? 'border-red-500' : '' ?>">
                            <?php if (isset($errors['dependents_count'])): ?>
                                <p class="mt-1 text-sm text-red-600"><?= e($errors['dependents_count']) ?></p>
                            <?php endif; ?>
                        </div>

                        <div>
                            <label for="housing_status" class="block text-sm font-medium text-gray-700 mb-1">Housing Status <span class="text-red-500">*</span></label>
                            <select id="housing_status" name="housing_status" required
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent <?= isset($errors['housing_status']) ? 'border-red-500' : '' ?>">
                                <option value="">Select Housing Status</option>
                                <?php foreach ($housingOptions as $value => $label): ?>
                                    <option value="<?= e($value) ?>" <?= ($old['housingStatus'] ?? '') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['housing_status'])): ?>
                                <p class="mt-1 text-sm text-red-600"><?= e($errors['housing_status']) ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="md:col-span-2">
                            <fieldset>
                                <legend class="block text-sm font-medium text-gray-700 mb-2">Do you have an SKTM (Certificate of Underprivileged)? <span class="text-red-500">*</span></legend>
                                <div class="flex gap-6">
                                    <label class="flex items-center">
                                        <input type="radio" name="has_sktm" value="1" <?= ($old['hasSktm'] ?? 0) === 1 ? 'checked' : '' ?>
                                            class="w-4 h-4 text-blue-600 border-gray-300 focus:ring-blue-500" onchange="toggleSktmUpload(true)">
                                        <span class="ml-2 text-sm text-gray-700">Yes</span>
                                    </label>
                                    <label class="flex items-center">
                                        <input type="radio" name="has_sktm" value="0" <?= ($old['hasSktm'] ?? 0) === 0 ? 'checked' : '' ?>
                                            class="w-4 h-4 text-blue-600 border-gray-300 focus:ring-blue-500" onchange="toggleSktmUpload(false)">
                                        <span class="ml-2 text-sm text-gray-700">No</span>
                                    </label>
                                </div>
                                <?php if (isset($errors['has_sktm'])): ?>
                                    <p class="mt-1 text-sm text-red-600"><?= e($errors['has_sktm']) ?></p>
                                <?php endif; ?>
                            </fieldset>
                        </div>

                        <div id="sktmUploadSection" class="md:col-span-2 <?= ($old['hasSktm'] ?? 0) !== 1 ? 'hidden' : '' ?>">
                            <label for="sktm_document" class="block text-sm font-medium text-gray-700 mb-1">SKTM Document (PDF/JPG/PNG, max 2MB) <span class="text-red-500">*</span></label>
                            <input type="file" id="sktm_document" name="sktm_document" accept=".pdf,.jpg,.jpeg,.png"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent <?= isset($errors['sktm_document']) ? 'border-red-500' : '' ?>">
                            <?php if (isset($errors['sktm_document'])): ?>
                                <p class="mt-1 text-sm text-red-600"><?= e($errors['sktm_document']) ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="md:col-span-2">
                            <label for="supporting_doc" class="block text-sm font-medium text-gray-700 mb-1">Supporting Document (Optional) - Payslip / Family Card (PDF/JPG/PNG, max 2MB)</label>
                            <input type="file" id="supporting_doc" name="supporting_doc" accept=".pdf,.jpg,.jpeg,.png"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent <?= isset($errors['supporting_doc']) ? 'border-red-500' : '' ?>">
                            <?php if (isset($errors['supporting_doc'])): ?>
                                <p class="mt-1 text-sm text-red-600"><?= e($errors['supporting_doc']) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="mt-8 flex flex-col sm:flex-row gap-4 justify-end">
                        <button type="submit" class="bg-blue-600 text-white px-6 py-3 rounded-lg font-medium hover:bg-blue-700 transition focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                            Submit Application
                        </button>
                        <a href="track.php" class="bg-gray-200 text-gray-800 px-6 py-3 rounded-lg font-medium hover:bg-gray-300 transition text-center focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2">
                            Track Existing Application
                        </a>
                    </div>
                </form>
            <?php endif; ?>
        </div>

        <div class="text-center mt-6 text-sm text-gray-500">
            <a href="login.php" class="text-blue-600 hover:underline">Assessor Login</a>
        </div>
    </div>

    <script src="assets/app.js"></script>
    <script>
        function toggleSktmUpload(show) {
            const section = document.getElementById('sktmUploadSection');
            const input = document.getElementById('sktm_document');
            if (show) {
                section.classList.remove('hidden');
                input.required = true;
            } else {
                section.classList.add('hidden');
                input.required = false;
            }
        }

        document.getElementById('applicationForm').addEventListener('submit', function(e) {
            const nisn = document.getElementById('nisn').value;
            if (!/^[0-9]{10}$/.test(nisn)) {
                e.preventDefault();
                alert('NISN must be exactly 10 digits');
                return false;
            }

            const phone = document.getElementById('phone_number').value;
            if (!/^[0-9]{10,14}$/.test(phone)) {
                e.preventDefault();
                alert('Phone number must be 10-14 digits');
                return false;
            }

            const income = document.getElementById('parent_income').value;
            if (income < 0) {
                e.preventDefault();
                alert('Income must be >= 0');
                return false;
            }

            const dependents = document.getElementById('dependents_count').value;
            if (dependents < 1) {
                e.preventDefault();
                alert('Dependents must be at least 1');
                return false;
            }

            const hasSktm = document.querySelector('input[name="has_sktm"]:checked')?.value;
            if (hasSktm === '1') {
                const fileInput = document.getElementById('sktm_document');
                if (!fileInput.files.length) {
                    e.preventDefault();
                    alert('SKTM document is required when SKTM is Yes');
                    return false;
                }
                const file = fileInput.files[0];
                if (file.size > 2 * 1024 * 1024) {
                    e.preventDefault();
                    alert('File size must not exceed 2 MB');
                    return false;
                }
                const allowedTypes = ['application/pdf', 'image/jpeg', 'image/png'];
                if (!allowedTypes.includes(file.type)) {
                    e.preventDefault();
                    alert('Only PDF, JPG, and PNG files are allowed');
                    return false;
                }
            }

            const supportingFile = document.getElementById('supporting_doc').files[0];
            if (supportingFile) {
                if (supportingFile.size > 2 * 1024 * 1024) {
                    e.preventDefault();
                    alert('Supporting document size must not exceed 2 MB');
                    return false;
                }
                const allowedTypes = ['application/pdf', 'image/jpeg', 'image/png'];
                if (!allowedTypes.includes(supportingFile.type)) {
                    e.preventDefault();
                    alert('Only PDF, JPG, and PNG files are allowed for supporting document');
                    return false;
                }
            }
        });
    </script>
</body>
</html>