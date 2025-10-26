<?php
session_start();
require_once __DIR__ . '/../config/database.php';

// Check if user is logged in and is an applicant
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'applicant') {
    header('Location: /JobFinder/auth/login.php');
    exit();
}

// Get applicant details
$applicantId = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT *, CONCAT(first_name, ' ', last_name) as name FROM applicants WHERE id = ?");
$stmt->execute([$applicantId]);
$applicant = $stmt->fetch();

if (!$applicant) {
    // Handle case where applicant data is not found
    session_destroy();
    header('Location: /JobFinder/auth/login.php');
    exit();
}

// Get recent jobs with company name
$stmt = $pdo->prepare("
    SELECT j.*, e.company_name 
    FROM jobs j 
    JOIN employers e ON j.employer_id = e.id 
    WHERE j.status = 'active' 
    ORDER BY j.created_at DESC 
    LIMIT 5
");
$stmt->execute();
$recentJobs = $stmt->fetchAll();

// Get saved jobs with company name
$stmt = $pdo->prepare("
    SELECT j.*, e.company_name 
    FROM jobs j 
    JOIN employers e ON j.employer_id = e.id
    JOIN saved_jobs sj ON j.id = sj.job_id 
    WHERE sj.applicant_id = ?
    ORDER BY sj.saved_at DESC
");
$stmt->execute([$applicantId]);
$savedJobs = $stmt->fetchAll();

// Get applications
$stmt = $pdo->prepare("
    SELECT a.*, j.title as job_title, e.company_name, a.status as application_status 
    FROM applications a 
    JOIN jobs j ON a.job_id = j.id 
    JOIN employers e ON j.employer_id = e.id 
    WHERE a.applicant_id = ? 
    ORDER BY a.applied_at DESC
    LIMIT 5
");
$stmt->execute([$applicantId]);
$applications = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Applicant Dashboard - JobFinder</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <!-- Navigation -->
    <nav class="bg-blue-600 text-white p-4">
        <div class="container mx-auto flex justify-between items-center">
            <a href="/JobFinder" class="text-2xl font-bold">JobFinder</a>
            <div class="flex items-center space-x-4">
                <span class="font-medium">Welcome, <?php echo htmlspecialchars($applicant['name']); ?></span>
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
                            <i class="fas fa-user"></i>
                        </div>
                        <h3 class="text-lg font-semibold"><?php echo htmlspecialchars($applicant['name']); ?></h3>
                        <p class="text-gray-600 text-sm"><?php echo htmlspecialchars($applicant['email']); ?></p>
                    </div>
                    <div class="space-y-2">
                        <a href="dashboard.php" class="flex items-center space-x-2 text-blue-600 font-medium p-2 rounded hover:bg-blue-50">
                            <i class="fas fa-tachometer-alt w-5"></i>
                            <span>Dashboard</span>
                        </a>
                        <a href="profile.php" class="flex items-center space-x-2 text-gray-700 hover:text-blue-600 p-2 rounded hover:bg-blue-50">
                            <i class="fas fa-user-edit w-5"></i>
                            <span>Edit Profile</span>
                        </a>
                        <a href="saved-jobs.php" class="flex items-center space-x-2 text-gray-700 hover:text-blue-600 p-2 rounded hover:bg-blue-50">
                            <i class="fas fa-bookmark w-5"></i>
                            <span>Saved Jobs</span>
                        </a>
                        <a href="applications.php" class="flex items-center space-x-2 text-gray-700 hover:text-blue-600 p-2 rounded hover:bg-blue-50">
                            <i class="fas fa-file-alt w-5"></i>
                            <span>My Applications</span>
                        </a>
                    </div>
                </div>
                
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h3 class="font-semibold mb-4">Quick Stats</h3>
                    <div class="space-y-3">
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600">Applications</span>
                            <span class="font-medium"><?php echo count($applications); ?></span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600">Saved Jobs</span>
                            <span class="font-medium"><?php echo count($savedJobs); ?></span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="w-full md:w-3/4">
                <!-- Welcome Card -->
                <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                    <h2 class="text-2xl font-bold mb-2">Welcome back, <?php echo htmlspecialchars(explode(' ', $applicant['name'])[0]); ?>!</h2>
                    <p class="text-gray-600 mb-4">Here's what's happening with your job search.</p>
                    <a href="browse-jobs.php" class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                        <i class="fas fa-search mr-2"></i> Browse Jobs
                    </a>
                </div>
                
                <!-- Recent Applications -->
                <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                    <div class="flex justify-between items-center mb-4">
                        <h2 class="text-xl font-bold">Recent Applications</h2>
                        <a href="applications.php" class="text-sm text-blue-600 hover:underline">View All</a>
                    </div>
                    
                    <?php if (empty($applications)): ?>
                        <div class="text-center py-8">
                            <div class="text-gray-400 mb-4">
                                <i class="fas fa-file-alt text-5xl"></i>
                            </div>
                            <h3 class="text-lg font-medium text-gray-900 mb-2">No applications yet</h3>
                            <p class="text-gray-500 mb-4">Start applying to jobs to see your applications here</p>
                            <a href="browse-jobs.php" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                                <i class="fas fa-search mr-2"></i> Browse Jobs
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="space-y-4">
                            <?php foreach ($applications as $application): 
                                $statusClass = [
                                    'pending' => 'bg-yellow-100 text-yellow-800',
                                    'reviewed' => 'bg-blue-100 text-blue-800',
                                    'interviewed' => 'bg-purple-100 text-purple-800',
                                    'accepted' => 'bg-green-100 text-green-800',
                                    'rejected' => 'bg-red-100 text-red-800'
                                ][$application['application_status']] ?? 'bg-gray-100 text-gray-800';
                            ?>
                                <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition-shadow">
                                    <div class="flex justify-between items-start">
                                        <div>
                                            <h3 class="font-medium text-lg"><?php echo htmlspecialchars($application['job_title']); ?></h3>
                                            <p class="text-gray-600"><?php echo htmlspecialchars($application['company_name']); ?></p>
                                        </div>
                                        <span class="px-3 py-1 text-xs font-semibold rounded-full <?php echo $statusClass; ?>">
                                            <?php echo ucfirst($application['application_status']); ?>
                                        </span>
                                    </div>
                                    <div class="mt-2 text-sm text-gray-500">
                                        Applied on <?php echo date('M d, Y', strtotime($application['applied_at'])); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Recommended Jobs -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h2 class="text-xl font-bold">Recommended for You</h2>
                        <a href="browse-jobs.php" class="text-sm text-blue-600 hover:underline">View All Jobs</a>
                    </div>
                    
                    <?php if (empty($recentJobs)): ?>
                        <div class="text-center py-8">
                            <div class="text-gray-400 mb-4">
                                <i class="fas fa-briefcase text-5xl"></i>
                            </div>
                            <h3 class="text-lg font-medium text-gray-900 mb-2">No jobs available</h3>
                            <p class="text-gray-500">Check back later for new job postings</p>
                        </div>
                    <?php else: ?>
                        <div class="space-y-4">
                            <?php foreach ($recentJobs as $job): ?>
                                <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition-shadow">
                                    <div class="flex justify-between items-start">
                                        <div>
                                            <h3 class="font-medium text-lg">
                                                <a href="job-details.php?id=<?php echo $job['id']; ?>" class="hover:text-blue-600">
                                                    <?php echo htmlspecialchars($job['title']); ?>
                                                </a>
                                            </h3>
                                            <p class="text-gray-600"><?php echo htmlspecialchars($job['company_name']); ?></p>
                                            <div class="flex items-center mt-2 text-sm text-gray-500">
                                                <span class="flex items-center">
                                                    <i class="fas fa-map-marker-alt mr-1"></i>
                                                    <?php echo htmlspecialchars($job['location']); ?>
                                                </span>
                                                <span class="mx-2">•</span>
                                                <span><?php echo htmlspecialchars($job['job_type']); ?></span>
                                                <?php if ($job['salary']): ?>
                                                    <span class="mx-2">•</span>
                                                    <span><?php echo htmlspecialchars($job['salary']); ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <button class="text-gray-400 hover:text-yellow-500" 
                                                onclick="toggleSaveJob(<?php echo $job['id']; ?>, this)"
                                                title="Save job">
                                            <i class="far fa-bookmark text-xl"></i>
                                        </button>
                                    </div>
                                    <div class="mt-3 flex justify-between items-center">
                                        <span class="text-sm text-gray-500">
                                            Posted <?php echo date('M d', strtotime($job['created_at'])); ?>
                                        </span>
                                        <a href="job-apply.php?job_id=<?php echo $job['id']; ?>" 
                                           class="px-4 py-2 bg-blue-600 text-white text-sm rounded-md hover:bg-blue-700">
                                            Apply Now
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        function toggleSaveJob(jobId, button) {
            // Toggle the save state
            const icon = button.querySelector('i');
            const isSaved = icon.classList.contains('fas');
            
            // Toggle the icon
            if (isSaved) {
                icon.classList.remove('fas', 'text-yellow-500');
                icon.classList.add('far');
                // Call API to unsave
                fetch(`/JobFinder/api/save-job.php?job_id=${jobId}&action=unsave`, {
                    method: 'POST',
                    credentials: 'same-origin'
                });
            } else {
                icon.classList.remove('far');
                icon.classList.add('fas', 'text-yellow-500');
                // Call API to save
                fetch(`/JobFinder/api/save-job.php?job_id=${jobId}&action=save`, {
                    method: 'POST',
                    credentials: 'same-origin'
                });
            }
        }
    </script>
</body>
</html>
