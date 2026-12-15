<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = getDatabase();

$search = trim($_GET['search'] ?? '');
$recFilter = $_GET['rec'] ?? '';
$statusFilter = $_GET['status'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 25;
$offset = ($page - 1) * $perPage;

$whereConditions = [];
$params = [];

if ($search !== '') {
    $whereConditions[] = '(full_name LIKE ? OR nisn LIKE ? OR application_code LIKE ?)';
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

if ($recFilter !== '') {
    $whereConditions[] = 'system_recommendation = ?';
    $params[] = $recFilter;
}

if ($statusFilter !== '') {
    $whereConditions[] = 'current_status = ?';
    $params[] = $statusFilter;
}

$whereClause = $whereConditions ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM applications $whereClause");
$countStmt->execute($params);
$totalRecords = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalRecords / $perPage));

if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $perPage;
}

$stmt = $pdo->prepare("SELECT * FROM applications $whereClause ORDER BY total_score DESC, created_at ASC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$applications = $stmt->fetchAll();

$totalStmt = $pdo->query('SELECT COUNT(*) FROM applications');
$totalApplications = (int)$totalStmt->fetchColumn();

$recommendedStmt = $pdo->query("SELECT COUNT(*) FROM applications WHERE total_score >= 70");
$recommendedCount = (int)$recommendedStmt->fetchColumn();

$surveyStmt = $pdo->query("SELECT COUNT(*) FROM applications WHERE current_status = 'APPROVED_FOR_SURVEY'");
$surveyCount = (int)$surveyStmt->fetchColumn();

$approvedStmt = $pdo->query("SELECT COUNT(*) FROM applications WHERE current_status = 'AID_APPROVED'");
$approvedCount = (int)$approvedStmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assessor Dashboard - Student Financial Aid</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="bg-gray-50 min-h-screen">
    <nav class="bg-white border-b border-gray-200 sticky top-0 z-10">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex items-center justify-between h-16">
                <div class="flex items-center gap-4">
                    <h1 class="text-xl font-bold text-gray-900">Assessor Dashboard</h1>
                    <span class="text-sm text-gray-500">Welcome, <?= e($_SESSION['assessor_name'] ?? 'Assessor') ?></span>
                </div>
                <div class="flex items-center gap-4">
                    <a href="logout.php" class="text-sm text-gray-600 hover:text-gray-900">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <main class="max-w-7xl mx-auto px-4 py-8">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <p class="text-sm text-gray-500">Total Applications</p>
                <p class="text-3xl font-bold text-gray-900 mt-1"><?= $totalApplications ?></p>
            </div>
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <p class="text-sm text-gray-500">Recommended for Survey</p>
                <p class="text-3xl font-bold text-blue-600 mt-1"><?= $recommendedCount ?></p>
            </div>
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <p class="text-sm text-gray-500">Scheduled for Home Survey</p>
                <p class="text-3xl font-bold text-yellow-600 mt-1"><?= $surveyCount ?></p>
            </div>
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <p class="text-sm text-gray-500">Aid Approved</p>
                <p class="text-3xl font-bold text-green-600 mt-1"><?= $approvedCount ?></p>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200">
            <div class="p-6 border-b border-gray-200">
                <form method="GET" class="flex flex-col sm:flex-row gap-4">
                    <div class="flex-1">
                        <label for="search" class="sr-only">Search</label>
                        <input type="text" id="search" name="search" value="<?= e($search) ?>" placeholder="Search by name, NISN, or Application Code"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    </div>
                    <div class="flex gap-3">
                        <select name="rec" id="rec" class="px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">All Recommendations</option>
                            <option value="Recommended for Home Survey" <?= $recFilter === 'Recommended for Home Survey' ? 'selected' : '' ?>>Recommended for Home Survey</option>
                            <option value="Not Recommended" <?= $recFilter === 'Not Recommended' ? 'selected' : '' ?>>Not Recommended</option>
                        </select>
                        <select name="status" id="status" class="px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">All Statuses</option>
                            <option value="PENDING_REVIEW" <?= $statusFilter === 'PENDING_REVIEW' ? 'selected' : '' ?>>Pending Review</option>
                            <option value="APPROVED_FOR_SURVEY" <?= $statusFilter === 'APPROVED_FOR_SURVEY' ? 'selected' : '' ?>>Approved for Survey</option>
                            <option value="AID_APPROVED" <?= $statusFilter === 'AID_APPROVED' ? 'selected' : '' ?>>Aid Approved</option>
                            <option value="AID_REJECTED" <?= $statusFilter === 'AID_REJECTED' ? 'selected' : '' ?>>Rejected</option>
                        </select>
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">Filter</button>
                        <?php if ($search || $recFilter || $statusFilter): ?>
                            <a href="dashboard.php" class="bg-gray-200 text-gray-800 px-4 py-2 rounded-lg hover:bg-gray-300 transition">Clear</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">#</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Application Code</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Student</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">NISN</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Score</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Recommendation</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Submitted</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php if (empty($applications)): ?>
                            <tr>
                                <td colspan="9" class="px-4 py-8 text-center text-gray-500">No applications found</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($applications as $index => $app): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3 text-sm text-gray-500"><?= $offset + $index + 1 ?></td>
                                    <td class="px-4 py-3 text-sm font-mono font-medium text-gray-900"><?= e($app['application_code']) ?></td>
                                    <td class="px-4 py-3 text-sm text-gray-900"><?= e($app['full_name']) ?></td>
                                    <td class="px-4 py-3 text-sm font-mono text-gray-500"><?= e($app['nisn']) ?></td>
                                    <td class="px-4 py-3 text-sm font-bold <?= $app['total_score'] >= 70 ? 'text-blue-600' : 'text-gray-600' ?>"><?= $app['total_score'] ?>/100</td>
                                    <td class="px-4 py-3 text-sm">
                                        <span class="px-2 py-1 rounded-full text-xs font-medium <?= $app['total_score'] >= 70 ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-800' ?>">
                                            <?= e($app['system_recommendation']) ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-sm">
                                        <span class="px-2 py-1 rounded-full text-xs font-medium <?= getStatusBadgeClass($app['current_status']) ?>">
                                            <?= e(getStatusLabel($app['current_status'])) ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-500"><?= e(date('d M Y', strtotime($app['created_at']))) ?></td>
                                    <td class="px-4 py-3 text-sm">
                                        <a href="detail.php?id=<?= $app['id'] ?>" class="text-blue-600 hover:text-blue-900 font-medium">View</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPages > 1): ?>
                <div class="p-4 border-t border-gray-200">
                    <nav class="flex items-center justify-between">
                        <p class="text-sm text-gray-600">
                            Showing <?= $offset + 1 ?> to <?= min($offset + $perPage, $totalRecords) ?> of <?= $totalRecords ?> results
                        </p>
                        <div class="flex gap-2">
                            <?php if ($page > 1): ?>
                                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" class="px-3 py-1 border border-gray-300 rounded-lg hover:bg-gray-50 text-sm">Previous</a>
                            <?php endif; ?>
                            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" class="px-3 py-1 rounded-lg text-sm <?= $i === $page ? 'bg-blue-600 text-white' : 'border border-gray-300 hover:bg-gray-50' ?>"><?= $i ?></a>
                            <?php endfor; ?>
                            <?php if ($page < $totalPages): ?>
                                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" class="px-3 py-1 border border-gray-300 rounded-lg hover:bg-gray-50 text-sm">Next</a>
                            <?php endif; ?>
                        </div>
                    </nav>
                </div>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>