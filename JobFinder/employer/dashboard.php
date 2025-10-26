<?php
session_start();
require_once __DIR__ . '/../config/database.php';

// Check if user is logged in and is an employer
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'employer') {
    header('Location: /JobFinder/auth/login.php');
    exit();
}

// Get employer details
$employerId = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM employers WHERE id = ?");
$stmt->execute([$employerId]);
$employer = $stmt->fetch();

// Get posted jobs
$stmt = $pdo->prepare("SELECT * FROM jobs WHERE employer_id = ? ORDER BY created_at DESC");
$stmt->execute([$employerId]);
$jobs = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employer Dashboard - JobFinder</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <!-- Navigation -->
    <nav class="bg-blue-600 text-white p-4">
        <div class="container mx-auto flex justify-between items-center">
            <a href="/JobFinder" class="text-2xl font-bold">JobFinder</a>
            <div class="flex items-center space-x-4">
                <span class="font-medium">Welcome, <?php echo htmlspecialchars($employer['company_name']); ?></span>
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
                    <div class="text-center mb-4">
                        <div class="w-24 h-24 bg-blue-100 rounded-full mx-auto flex items-center justify-center text-3xl text-blue-600 mb-3">
                            <i class="fas fa-building"></i>
                        </div>
                        <h3 class="text-lg font-semibold"><?php echo htmlspecialchars($employer['company_name']); ?></h3>
                        <p class="text-gray-600 text-sm"><?php echo htmlspecialchars($employer['email']); ?></p>
                    </div>
                    <div class="space-y-2">
                        <a href="dashboard.php" class="flex items-center space-x-2 text-blue-600 font-medium p-2 rounded hover:bg-blue-50">
                            <i class="fas fa-tachometer-alt w-5"></i>
                            <span>Dashboard</span>
                        </a>
                        <a href="post-job.php" class="flex items-center space-x-2 text-gray-700 hover:text-blue-600 p-2 rounded hover:bg-blue-50">
                            <i class="fas fa-plus-circle w-5"></i>
                            <span>Post a Job</span>
                        </a>
                        <a href="applications.php" class="flex items-center space-x-2 text-gray-700 hover:text-blue-600 p-2 rounded hover:bg-blue-50">
                            <i class="fas fa-file-alt w-5"></i>
                            <span>Applications</span>
                        </a>
                        <a href="profile.php" class="flex items-center space-x-2 text-gray-700 hover:text-blue-600 p-2 rounded hover:bg-blue-50">
                            <i class="fas fa-user-edit w-5"></i>
                            <span>Edit Profile</span>
                        </a>
                    </div>
                </div>
                
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h3 class="font-semibold mb-4">Quick Stats</h3>
                    <div class="space-y-3">
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600">Active Jobs</span>
                            <span class="font-medium"><?php echo count($jobs); ?></span>
                        </div>
                        <?php
                        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM applications a JOIN jobs j ON a.job_id = j.id WHERE j.employer_id = ?");
                        $stmt->execute([$employerId]);
                        $applicationsCount = $stmt->fetch()['count'];
                        ?>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600">Total Applications</span>
                            <span class="font-medium"><?php echo $applicationsCount; ?></span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="w-full md:w-3/4">
                <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="text-2xl font-bold">Your Job Postings</h2>
                        <a href="post-job.php" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 flex items-center">
                            <i class="fas fa-plus mr-2"></i> Post a Job
                        </a>
                    </div>
                    
                    <?php if (empty($jobs)): ?>
                        <div class="text-center py-8">
                            <div class="text-gray-400 mb-4">
                                <i class="fas fa-briefcase text-5xl"></i>
                            </div>
                            <h3 class="text-lg font-medium text-gray-900 mb-2">No jobs posted yet</h3>
                            <p class="text-gray-500 mb-4">Get started by posting your first job opening</p>
                            <a href="post-job.php" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                                <i class="fas fa-plus mr-2"></i> Post a Job
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Job Title</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Applications</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Posted</th>
                                        <th scope="col" class="relative px-6 py-3">
                                            <span class="sr-only">Actions</span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach ($jobs as $job): 
                                        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM applications WHERE job_id = ?");
                                        $stmt->execute([$job['id']]);
                                        $applicationCount = $stmt->fetch()['count'];
                                        $statusClass = $job['status'] === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800';
                                    ?>
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="flex items-center">
                                                    <div>
                                                        <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($job['title']); ?></div>
                                                        <div class="text-sm text-gray-500"><?php echo htmlspecialchars($job['job_type']); ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm text-gray-900"><?php echo $applicationCount; ?> applications</div>
                                                <?php if ($applicationCount > 0): ?>
                                                    <div class="text-sm text-blue-600">
                                                        <a href="job-applications.php?job_id=<?php echo $job['id']; ?>">View applications</a>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $statusClass; ?>">
                                                    <?php echo ucfirst($job['status']); ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                <?php echo date('M d, Y', strtotime($job['created_at'])); ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                                <a href="edit-job.php?id=<?php echo $job['id']; ?>" class="text-blue-600 hover:text-blue-900 mr-3">Edit</a>
                                                <a href="#" onclick="confirmDelete(<?php echo $job['id']; ?>)" class="text-red-600 hover:text-red-900">Delete</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Recent Applications -->
                <?php if (!empty($jobs)): 
                    $stmt = $pdo->prepare("
                        SELECT a.*, j.title as job_title, 
                               CONCAT(ap.first_name, ' ', ap.last_name) as applicant_name 
                        FROM applications a 
                        JOIN jobs j ON a.job_id = j.id 
                        JOIN applicants ap ON a.applicant_id = ap.id 
                        WHERE j.employer_id = ? 
                        ORDER BY a.applied_at DESC 
                        LIMIT 5
                    ");
                    $stmt->execute([$employerId]);
                    $recentApplications = $stmt->fetchAll();
                    
                    if (!empty($recentApplications)):
                ?>
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <h2 class="text-xl font-bold mb-4">Recent Applications</h2>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Applicant</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Job Title</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Applied</th>
                                        <th scope="col" class="relative px-6 py-3">
                                            <span class="sr-only">View</span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach ($recentApplications as $application): 
                                        $statusClass = [
                                            'pending' => 'bg-yellow-100 text-yellow-800',
                                            'reviewed' => 'bg-blue-100 text-blue-800',
                                            'interviewed' => 'bg-purple-100 text-purple-800',
                                            'accepted' => 'bg-green-100 text-green-800',
                                            'rejected' => 'bg-red-100 text-red-800'
                                        ][$application['status']] ?? 'bg-gray-100 text-gray-800';
                                    ?>
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($application['applicant_name']); ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm text-gray-900"><?php echo htmlspecialchars($application['job_title']); ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $statusClass; ?>">
                                                    <?php echo ucfirst($application['status']); ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                <?php echo date('M d, Y', strtotime($application['applied_at'])); ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                                <a href="view-application.php?id=<?php echo $application['id']; ?>" class="text-blue-600 hover:text-blue-900">View</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-4 text-right">
                            <a href="applications.php" class="text-sm text-blue-600 hover:text-blue-800">View all applications →</a>
                        </div>
                    </div>
                <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function confirmDelete(jobId) {
            if (confirm('Are you sure you want to delete this job posting? This action cannot be undone.')) {
                window.location.href = 'delete-job.php?id=' + jobId;
            }
        }
    </script>
</body>
</html>
