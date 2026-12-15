<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = getDatabase();

$search = trim($_GET['search'] ?? '');
$application = null;
$notFound = false;

if ($search !== '') {
    $stmt = $pdo->prepare('SELECT * FROM applications WHERE nisn = ? OR application_code = ?');
    $stmt->execute([$search, $search]);
    $application = $stmt->fetch();

    if (!$application) {
        $notFound = true;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Application - Student Financial Aid</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="bg-gray-50 min-h-screen">
    <div class="max-w-2xl mx-auto px-4 py-8">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 md:p-8">
            <div class="text-center mb-8">
                <h1 class="text-3xl font-bold text-gray-900">Track Application Status</h1>
                <p class="text-gray-600 mt-2">Enter your NISN or Application Code to check your application status</p>
            </div>

            <form method="GET" class="mb-8">
                <div class="flex gap-3">
                    <input type="text" name="search" value="<?= e($search) ?>" placeholder="Enter NISN or Application Code (e.g., AID-2026-A1B2)"
                        class="flex-1 px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent text-lg"
                        required autofocus>
                    <button type="submit" class="bg-blue-600 text-white px-6 py-3 rounded-lg font-medium hover:bg-blue-700 transition focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                        Search
                    </button>
                </div>
            </form>

            <?php if ($notFound): ?>
                <div class="bg-red-50 border border-red-200 text-red-800 rounded-lg p-4 mb-6" role="alert">
                    <p class="font-medium">Application Not Found</p>
                    <p class="text-sm mt-1">No application found for "<?= e($search) ?>". Please check your NISN or Application Code and try again.</p>
                </div>
            <?php elseif ($application): ?>
                <div class="space-y-4">
                    <div class="bg-gray-50 rounded-lg p-4 border border-gray-200">
                        <div class="flex items-center justify-between mb-3">
                            <h2 class="text-lg font-semibold text-gray-900">Application Details</h2>
                            <span class="px-3 py-1 rounded-full text-sm font-medium <?= getStatusBadgeClass($application['current_status']) ?>">
                                <?= e(getStatusLabel($application['current_status'])) ?>
                            </span>
                        </div>
                        <div class="grid grid-cols-2 gap-3 text-sm">
                            <div>
                                <p class="text-gray-500">Application Code</p>
                                <p class="font-mono font-medium"><?= e($application['application_code']) ?></p>
                            </div>
                            <div>
                                <p class="text-gray-500">NISN</p>
                                <p class="font-medium"><?= e($application['nisn']) ?></p>
                            </div>
                            <div>
                                <p class="text-gray-500">Student Name</p>
                                <p class="font-medium"><?= e($application['full_name']) ?></p>
                            </div>
                            <div>
                                <p class="text-gray-500">Grade / Class</p>
                                <p class="font-medium"><?= e($application['grade_class']) ?></p>
                            </div>
                            <div>
                                <p class="text-gray-500">Phone Number</p>
                                <p class="font-medium"><?= e($application['phone_number']) ?></p>
                            </div>
                            <div>
                                <p class="text-gray-500">Submitted</p>
                                <p class="font-medium"><?= e(date('d M Y H:i', strtotime($application['created_at']))) ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                        <h3 class="font-semibold text-blue-900 mb-2">Preliminary Assessment Result</h3>
                        <div class="grid grid-cols-2 gap-3 text-sm">
                            <div>
                                <p class="text-blue-700">System Score</p>
                                 <p class="text-2xl font-bold text-blue-900"><?= e((string)$application['total_score']) ?>/100</p>
                            </div>
                            <div>
                                <p class="text-blue-700">Recommendation</p>
                                <p class="font-medium text-blue-900"><?= e($application['system_recommendation']) ?></p>
                            </div>
                        </div>
                    </div>

                    <?php if (!empty($application['assessor_notes'])): ?>
                        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                            <h3 class="font-semibold text-yellow-900 mb-2">Assessor Notes</h3>
                            <p class="text-yellow-800"><?= e($application['assessor_notes']) ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="mt-8 text-center">
                <a href="index.php" class="text-blue-600 hover:underline">Submit New Application</a>
                <span class="mx-2 text-gray-400">|</span>
                <a href="login.php" class="text-blue-600 hover:underline">Assessor Login</a>
            </div>
        </div>
    </div>
</body>
</html>