<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = getDatabase();

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    header('Location: dashboard.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM applications WHERE id = ?');
$stmt->execute([$id]);
$application = $stmt->fetch();

if (!$application) {
    header('Location: dashboard.php');
    exit;
}

$message = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newStatus = $_POST['current_status'] ?? '';
    $assessorNotes = trim($_POST['assessor_notes'] ?? '');

    $validStatuses = ['PENDING_REVIEW', 'APPROVED_FOR_SURVEY', 'AID_APPROVED', 'AID_REJECTED'];

    if (!in_array($newStatus, $validStatuses, true)) {
        $error = 'Invalid status selected';
    } else {
        $stmt = $pdo->prepare('UPDATE applications SET current_status = ?, assessor_notes = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
        $stmt->execute([$newStatus, $assessorNotes, $id]);
        $message = 'Application updated successfully';
        
        $stmt = $pdo->prepare('SELECT * FROM applications WHERE id = ?');
        $stmt->execute([$id]);
        $application = $stmt->fetch();
    }
}

$scoreBreakdown = [];
if (!empty($application['sktm_file_path']) || !empty($application['supporting_file_path'])) {
    $scoreData = [
        'parent_income' => $application['parent_income'],
        'dependents_count' => $application['dependents_count'],
        'has_sktm' => $application['has_sktm'],
        'housing_status' => $application['housing_status'],
        'sktm_file_path' => $application['sktm_file_path']
    ];
    $scoreResult = calculateEligibilityScore($scoreData);
    $scoreBreakdown = $scoreResult['breakdown'];
}

$statusOptions = [
    'PENDING_REVIEW' => 'Pending Document Review',
    'APPROVED_FOR_SURVEY' => 'Approved for Home Survey',
    'AID_APPROVED' => 'Aid Approved',
    'AID_REJECTED' => 'Rejected'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application Detail - Student Financial Aid</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="bg-gray-50 min-h-screen">
    <nav class="bg-white border-b border-gray-200 sticky top-0 z-10">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex items-center justify-between h-16">
                <div class="flex items-center gap-4">
                    <a href="dashboard.php" class="text-gray-600 hover:text-gray-900">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                    </a>
                    <h1 class="text-xl font-bold text-gray-900">Application Detail</h1>
                    <span class="px-3 py-1 rounded-full text-sm font-medium <?= getStatusBadgeClass($application['current_status']) ?>">
                        <?= e(getStatusLabel($application['current_status'])) ?>
                    </span>
                </div>
                <div class="flex items-center gap-4">
                    <span class="text-sm text-gray-500"><?= e($_SESSION['assessor_name'] ?? 'Assessor') ?></span>
                    <a href="logout.php" class="text-sm text-gray-600 hover:text-gray-900">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <main class="max-w-7xl mx-auto px-4 py-8">
        <?php if ($message): ?>
            <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg p-4 mb-6" role="alert">
                <p class="font-medium"><?= e($message) ?></p>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="bg-red-50 border border-red-200 text-red-800 rounded-lg p-4 mb-6" role="alert">
                <p class="font-medium"><?= e($error) ?></p>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <h2 class="text-lg font-semibold text-gray-900 mb-4">Student Information</h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <p class="text-sm text-gray-500">Application Code</p>
                            <p class="font-mono font-medium text-gray-900"><?= e($application['application_code']) ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">NISN</p>
                            <p class="font-mono font-medium text-gray-900"><?= e($application['nisn']) ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Full Name</p>
                            <p class="font-medium text-gray-900"><?= e($application['full_name']) ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Grade / Class</p>
                            <p class="font-medium text-gray-900"><?= e($application['grade_class']) ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Phone Number</p>
                            <p class="font-medium text-gray-900"><?= e($application['phone_number']) ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Submitted</p>
                            <p class="font-medium text-gray-900"><?= e(date('d M Y H:i', strtotime($application['created_at']))) ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Monthly Parental Income</p>
                            <p class="font-medium text-gray-900"><?= formatCurrency($application['parent_income']) ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Dependents</p>
                            <p class="font-medium text-gray-900"><?= (int)$application['dependents_count'] ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Housing Status</p>
                            <p class="font-medium text-gray-900"><?= e($application['housing_status']) ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Has SKTM</p>
                            <p class="font-medium text-gray-900"><?= $application['has_sktm'] ? 'Yes' : 'No' ?></p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <h2 class="text-lg font-semibold text-gray-900 mb-4">Score Breakdown</h2>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="border-b border-gray-200">
                                    <th class="px-4 py-2 text-left text-sm font-medium text-gray-500">Criterion</th>
                                    <th class="px-4 py-2 text-right text-sm font-medium text-gray-500">Points</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <?php if (!empty($scoreBreakdown)): ?>
                                    <?php foreach ($scoreBreakdown as $key => $item): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-4 py-2 text-sm text-gray-900"><?= e($item['label']) ?></td>
                                            <td class="px-4 py-2 text-sm font-semibold text-gray-900"><?= $item['points'] ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <tr class="bg-gray-50 font-bold">
                                        <td class="px-4 py-2 text-sm text-gray-900">Total Score</td>
                                        <td class="px-4 py-2 text-sm text-gray-900"><?= $application['total_score'] ?>/100</td>
                                    </tr>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="2" class="px-4 py-4 text-center text-gray-500">Score breakdown not available for this record</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-4 p-4 bg-blue-50 rounded-lg">
                        <p class="text-sm text-blue-800"><strong>System Recommendation:</strong> <?= e($application['system_recommendation']) ?></p>
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <h2 class="text-lg font-semibold text-gray-900 mb-4">Documents</h2>
                    <div class="space-y-3">
                        <?php if ($application['sktm_file_path']): ?>
                            <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                                <div class="flex items-center gap-3">
                                    <svg class="w-10 h-10 text-red-500" fill="currentColor" viewBox="0 0 20 20"><path d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6H18a2 2 0 012 2v10a2 2 0 01-2 2H4a2 2 0 01-2-2V4z"></path></svg>
                                    <div>
                                        <p class="font-medium text-gray-900">SKTM Document</p>
                                        <p class="text-sm text-gray-500"><?= e($application['sktm_file_path']) ?></p>
                                    </div>
                                </div>
                                <a href="view_doc.php?id=<?= $application['id'] ?>&type=sktm" target="_blank" class="text-blue-600 hover:text-blue-900 font-medium text-sm">View</a>
                            </div>
                        <?php else: ?>
                            <div class="p-4 bg-gray-50 rounded-lg text-gray-500">No SKTM document uploaded</div>
                        <?php endif; ?>

                        <?php if ($application['supporting_file_path']): ?>
                            <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                                <div class="flex items-center gap-3">
                                    <svg class="w-10 h-10 text-green-500" fill="currentColor" viewBox="0 0 20 20"><path d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6H18a2 2 0 012 2v10a2 2 0 01-2 2H4a2 2 0 01-2-2V4z"></path></svg>
                                    <div>
                                        <p class="font-medium text-gray-900">Supporting Document</p>
                                        <p class="text-sm text-gray-500"><?= e($application['supporting_file_path']) ?></p>
                                    </div>
                                </div>
                                <a href="view_doc.php?id=<?= $application['id'] ?>&type=supporting" target="_blank" class="text-blue-600 hover:text-blue-900 font-medium text-sm">View</a>
                            </div>
                        <?php else: ?>
                            <div class="p-4 bg-gray-50 rounded-lg text-gray-500">No supporting document uploaded</div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <h2 class="text-lg font-semibold text-gray-900 mb-4">Assessor Decision</h2>
                    <form method="POST" class="space-y-4">
                        <div>
                            <label for="current_status" class="block text-sm font-medium text-gray-700 mb-1">Workflow Status</label>
                            <select id="current_status" name="current_status" required
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                <?php foreach ($statusOptions as $value => $label): ?>
                                    <option value="<?= e($value) ?>" <?= $application['current_status'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label for="assessor_notes" class="block text-sm font-medium text-gray-700 mb-1">Assessor Notes</label>
                            <textarea id="assessor_notes" name="assessor_notes" rows="4"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"><?= e($application['assessor_notes'] ?? '') ?></textarea>
                            <p class="mt-1 text-sm text-gray-500">Record document verification findings or field survey remarks</p>
                        </div>

                        <button type="submit" class="bg-blue-600 text-white px-6 py-3 rounded-lg font-medium hover:bg-blue-700 transition focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                            Update Application
                        </button>
                    </form>
                </div>
            </div>

            <div class="lg:col-span-1">
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 sticky top-24">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Quick Summary</h3>
                    <dl class="space-y-4">
                        <div>
                            <dt class="text-sm text-gray-500">Score</dt>
                            <dd class="text-3xl font-bold <?= $application['total_score'] >= 70 ? 'text-blue-600' : 'text-gray-600' ?>"><?= $application['total_score'] ?>/100</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500">Recommendation</dt>
                            <dd class="font-medium"><?= e($application['system_recommendation']) ?></dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500">Current Status</dt>
                            <dd>
                                <span class="px-2 py-1 rounded-full text-xs font-medium <?= getStatusBadgeClass($application['current_status']) ?>">
                                    <?= e(getStatusLabel($application['current_status'])) ?>
                                </span>
                            </dd>
                        </div>
                        <div class="pt-4 border-t border-gray-200">
                            <dt class="text-sm text-gray-500">Last Updated</dt>
                            <dd class="text-sm text-gray-900"><?= e(date('d M Y H:i', strtotime($application['updated_at']))) ?></dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
    </main>
</body>
</html>