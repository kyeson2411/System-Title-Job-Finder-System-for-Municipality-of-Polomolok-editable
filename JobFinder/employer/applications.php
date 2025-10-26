<?php
session_start();
require_once __DIR__ . '/../config/database.php';

// Check if user is logged in and is an employer
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'employer') {
    header('Location: /JobFinder/auth/login.php');
    exit();
}

$employerId = $_SESSION['user_id'];
$error = '';
$success = '';

// Handle application status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $applicationId = $_POST['application_id'] ?? 0;
    $status = $_POST['status'] ?? '';
    
    try {
        $stmt = $pdo->prepare("
            UPDATE applications a 
            JOIN jobs j ON a.job_id = j.id 
            SET a.status = ? 
            WHERE a.id = ? AND j.employer_id = ?
        
        ");
        $stmt->execute([$status, $applicationId, $employerId]);
        
        if ($stmt->rowCount() > 0) {
            $success = 'Application status updated successfully';
        } else {
            $error = 'Failed to update application status';
        }
    } catch (PDOException $e) {
        $error = 'An error occurred while updating the application status';
    }
}

// Get filter parameters
$statusFilter = $_GET['status'] ?? '';
$jobFilter = $_GET['job_id'] ?? '';
$experienceFilter = $_GET['experience'] ?? '';
$searchTerm = $_GET['search'] ?? '';

// Build the base query
$query = "
    SELECT a.*, j.title as job_title, j.experience_level as required_experience,
           CONCAT(ap.first_name, ' ', ap.last_name) as applicant_name,
           ap.email as applicant_email, ap.phone as applicant_phone
    FROM applications a
    JOIN jobs j ON a.job_id = j.id
    JOIN applicants ap ON a.applicant_id = ap.id
    WHERE j.employer_id = ?
";

$params = [$employerId];

// Apply filters
if (!empty($statusFilter)) {
    $query .= " AND a.status = ?";
    $params[] = $statusFilter;
}

if (!empty($jobFilter)) {
    $query .= " AND j.id = ?";
    $params[] = $jobFilter;
}

if (!empty($experienceFilter)) {
    $query .= " AND a.experience_level = ?";
    $params[] = $experienceFilter;
}

if (!empty($searchTerm)) {
    $query .= " AND (ap.first_name LIKE ? OR ap.last_name LIKE ? OR j.title LIKE ?)";
    $searchParam = "%$searchTerm%";
    $params = array_merge($params, [$searchParam, $searchParam, $searchParam]);
}

$query .= " ORDER BY a.applied_at DESC";

// Get applications
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$applications = $stmt->fetchAll();

// Get employer's jobs for filter
$stmt = $pdo->prepare("SELECT id, title FROM jobs WHERE employer_id = ? ORDER BY title");
$stmt->execute([$employerId]);
$jobs = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Applications - JobFinder</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <!-- Navigation -->
    <nav class="bg-blue-600 text-white p-4">
        <div class="container mx-auto flex justify-between items-center">
            <a href="/JobFinder" class="text-2xl font-bold">JobFinder</a>
            <div class="flex items-center space-x-4">
                <span class="font-medium"><?php echo htmlspecialchars($_SESSION['company_name'] ?? 'Employer'); ?></span>
                <a href="profile.php" class="hover:bg-blue-700 px-3 py-1 rounded">Profile</a>
                <a href="../auth/logout.php" class="bg-white text-blue-600 px-4 py-1 rounded hover:bg-gray-100">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mx-auto px-4 py-8">
        <div class="flex flex-col md:flex-row gap-8">
            <!-- Sidebar -->
            <div class="w-full md:w-1/4">
                <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                    <div class="space-y-2">
                        <a href="dashboard.php" class="flex items-center space-x-2 text-gray-700 hover:text-blue-600 p-2 rounded hover:bg-blue-50">
                            <i class="fas fa-tachometer-alt w-5"></i>
                            <span>Dashboard</span>
                        </a>
                        <a href="post-job.php" class="flex items-center space-x-2 text-gray-700 hover:text-blue-600 p-2 rounded hover:bg-blue-50">
                            <i class="fas fa-plus-circle w-5"></i>
                            <span>Post a Job</span>
                        </a>
                        <a href="applications.php" class="flex items-center space-x-2 bg-blue-50 text-blue-600 font-medium p-2 rounded">
                            <i class="fas fa-file-alt w-5"></i>
                            <span>Applications</span>
                        </a>
                        <a href="profile.php" class="flex items-center space-x-2 text-gray-700 hover:text-blue-600 p-2 rounded hover:bg-blue-50">
                            <i class="fas fa-user-edit w-5"></i>
                            <span>Edit Profile</span>
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="w-full md:w-3/4">
                <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                    <div class="flex justify-between items-center mb-6">
                        <h1 class="text-2xl font-bold">Job Applications</h1>
                    </div>

                    <?php if (!empty($success)): ?>
                        <div class="mb-4 p-4 bg-green-100 text-green-700 rounded">
                            <?php echo htmlspecialchars($success); ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($error)): ?>
                        <div class="mb-4 p-4 bg-red-100 text-red-700 rounded">
                            <?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>

                    <!-- Filters -->
                    <div class="bg-gray-50 p-4 rounded-lg mb-6">
                        <form method="GET" class="space-y-4">
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                                    <select name="status" class="w-full border border-gray-300 rounded-md p-2">
                                        <option value="">All Status</option>
                                        <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="reviewed" <?php echo $statusFilter === 'reviewed' ? 'selected' : ''; ?>>Reviewed</option>
                                        <option value="interviewed" <?php echo $statusFilter === 'interviewed' ? 'selected' : ''; ?>>Interviewed</option>
                                        <option value="accepted" <?php echo $statusFilter === 'accepted' ? 'selected' : ''; ?>>Accepted</option>
                                        <option value="rejected" <?php echo $statusFilter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                    </select>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Job</label>
                                    <select name="job_id" class="w-full border border-gray-300 rounded-md p-2">
                                        <option value="">All Jobs</option>
                                        <?php foreach ($jobs as $job): ?>
                                            <option value="<?php echo $job['id']; ?>" <?php echo $jobFilter == $job['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($job['title']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Experience Level</label>
                                    <select name="experience" class="w-full border border-gray-300 rounded-md p-2">
                                        <option value="">All Levels</option>
                                        <option value="Entry Level" <?php echo $experienceFilter === 'Entry Level' ? 'selected' : ''; ?>>Entry Level</option>
                                        <option value="Mid Level" <?php echo $experienceFilter === 'Mid Level' ? 'selected' : ''; ?>>Mid Level</option>
                                        <option value="Senior Level" <?php echo $experienceFilter === 'Senior Level' ? 'selected' : ''; ?>>Senior Level</option>
                                        <option value="Executive" <?php echo $experienceFilter === 'Executive' ? 'selected' : ''; ?>>Executive</option>
                                    </select>
                                </div>
                                
                                <div class="flex items-end">
                                    <div class="flex-1">
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                                        <div class="flex">
                                            <input type="text" name="search" value="<?php echo htmlspecialchars($searchTerm); ?>" 
                                                   placeholder="Applicant or job title" 
                                                   class="flex-1 border border-gray-300 rounded-l-md p-2 focus:ring-blue-500 focus:border-blue-500">
                                            <button type="submit" class="bg-blue-600 text-white px-4 rounded-r-md hover:bg-blue-700">
                                                <i class="fas fa-search"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="flex justify-end">
                                <a href="applications.php" class="text-sm text-gray-600 hover:text-gray-800">Clear filters</a>
                            </div>
                        </form>
                    </div>

                    <?php if (empty($applications)): ?>
                        <div class="text-center py-8">
                            <i class="fas fa-inbox text-4xl text-gray-400 mb-2"></i>
                            <p class="text-gray-600">No applications found matching your criteria.</p>
                        </div>
                    <?php else: ?>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Applicant</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Job Title</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Experience</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Applied</th>
                                        <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach ($applications as $application): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="font-medium text-gray-900"><?php echo htmlspecialchars($application['applicant_name']); ?></div>
                                                <div class="text-sm text-gray-500"><?php echo htmlspecialchars($application['applicant_email']); ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($application['job_title']); ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <?php 
                                                $experienceClass = '';
                                                $requiredExp = $application['required_experience'];
                                                $applicantExp = $application['experience_level'];
                                                
                                                if ($applicantExp === $requiredExp) {
                                                    $experienceClass = 'bg-green-100 text-green-800';
                                                } elseif (
                                                    ($requiredExp === 'Mid Level' && $applicantExp === 'Senior Level') ||
                                                    ($requiredExp === 'Entry Level' && ($applicantExp === 'Mid Level' || $applicantExp === 'Senior Level'))
                                                ) {
                                                    $experienceClass = 'bg-blue-100 text-blue-800';
                                                } else {
                                                    $experienceClass = 'bg-yellow-100 text-yellow-800';
                                                }
                                                ?>
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $experienceClass; ?>">
                                                    <?php echo htmlspecialchars($application['experience_level']); ?>
                                                </span>
                                                <?php if ($application['experience_level'] !== $application['required_experience']): ?>
                                                    <div class="text-xs text-gray-500 mt-1">Requires: <?php echo htmlspecialchars($application['required_experience']); ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <?php 
                                                $statusClass = [
                                                    'pending' => 'bg-yellow-100 text-yellow-800',
                                                    'reviewed' => 'bg-blue-100 text-blue-800',
                                                    'interviewed' => 'bg-purple-100 text-purple-800',
                                                    'accepted' => 'bg-green-100 text-green-800',
                                                    'rejected' => 'bg-red-100 text-red-800'
                                                ][$application['status']] ?? 'bg-gray-100 text-gray-800';
                                                ?>
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $statusClass; ?>">
                                                    <?php echo ucfirst(htmlspecialchars($application['status'])); ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                <?php echo date('M j, Y', strtotime($application['applied_at'])); ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                                <div class="space-x-2">
                                                    <a href="application-details.php?id=<?php echo $application['id']; ?>" 
                                                       class="text-blue-600 hover:text-blue-900">View</a>
                                                    <button onclick="showStatusModal(<?php echo $application['id']; ?>, '<?php echo $application['status']; ?>')" 
                                                            class="text-indigo-600 hover:text-indigo-900">
                                                        Update Status
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Status Update Modal -->
                        <div id="statusModal" class="fixed z-10 inset-0 overflow-y-auto hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
                            <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                                <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true" onclick="hideStatusModal()"></div>
                                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
                                <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                                    <form method="POST" action="">
                                        <input type="hidden" name="application_id" id="applicationId">
                                        <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                                            <div class="sm:flex sm:items-start">
                                                <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-blue-100 sm:mx-0 sm:h-10 sm:w-10">
                                                    <i class="fas fa-edit text-blue-600"></i>
                                                </div>
                                                <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                                                    <h3 class="text-lg leading-6 font-medium text-gray-900" id="modal-title">
                                                        Update Application Status
                                                    </h3>
                                                    <div class="mt-4">
                                                        <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                                                        <select name="status" id="statusSelect" class="w-full border border-gray-300 rounded-md p-2">
                                                            <option value="pending">Pending</option>
                                                            <option value="reviewed">Reviewed</option>
                                                            <option value="interviewed">Interviewed</option>
                                                            <option value="accepted">Accepted</option>
                                                            <option value="rejected">Rejected</option>
                                                        </select>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                                            <button type="submit" name="update_status" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-blue-600 text-base font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:ml-3 sm:w-auto sm:text-sm">
                                                Update Status
                                            </button>
                                            <button type="button" onclick="hideStatusModal()" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                                                Cancel
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        function showStatusModal(applicationId, currentStatus) {
            document.getElementById('applicationId').value = applicationId;
            document.getElementById('statusSelect').value = currentStatus;
            document.getElementById('statusModal').classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        }
        
        function hideStatusModal() {
            document.getElementById('statusModal').classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }
    </script>
</body>
</html>
