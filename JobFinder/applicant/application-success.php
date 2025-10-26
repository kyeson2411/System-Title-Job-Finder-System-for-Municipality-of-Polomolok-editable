<?php
session_start();
require_once __DIR__ . '/../config/database.php';

// Check if user is logged in and is an applicant
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'applicant') {
    header('Location: /JobFinder/auth/login.php');
    exit();
}

$jobId = $_GET['job_id'] ?? 0;

// Get job details
$stmt = $pdo->prepare("
    SELECT j.*, e.company_name 
    FROM jobs j 
    JOIN employers e ON j.employer_id = e.id 
    WHERE j.id = ?
");
$stmt->execute([$jobId]);
$job = $stmt->fetch();

if (!$job) {
    header('Location: /JobFinder/404.php');
    exit();
}

// Get similar jobs
$similarJobsStmt = $pdo->prepare("
    SELECT j.*, e.company_name 
    FROM jobs j 
    JOIN employers e ON j.employer_id = e.id 
    WHERE j.id != :job_id 
    AND (j.job_type = :job_type OR j.experience_level = :experience_level)
    AND j.status = 'active'
    ORDER BY j.created_at DESC 
    LIMIT 3
");

$similarJobsStmt->execute([
    ':job_id' => $jobId,
    ':job_type' => $job['job_type'],
    ':experience_level' => $job['experience_level']
]);

$similarJobs = $similarJobsStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application Submitted - JobFinder</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-blue-600 text-white p-4">
        <div class="container mx-auto flex justify-between items-center">
            <a href="/JobFinder" class="text-2xl font-bold">JobFinder</a>
            <div class="flex items-center space-x-4">
                <a href="dashboard.php" class="hover:bg-blue-700 px-3 py-1 rounded">Dashboard</a>
                <a href="browse-jobs.php" class="hover:bg-blue-700 px-3 py-1 rounded">Browse Jobs</a>
                <a href="profile.php" class="hover:bg-blue-700 px-3 py-1 rounded">Profile</a>
                <a href="../auth/logout.php" class="bg-white text-blue-600 px-4 py-1 rounded hover:bg-gray-100">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mx-auto px-4 py-12">
        <div class="max-w-3xl mx-auto text-center">
            <div class="bg-white rounded-lg shadow-md p-8">
                <div class="mx-auto flex items-center justify-center h-24 w-24 rounded-full bg-green-100">
                    <i class="fas fa-check-circle text-5xl text-green-600"></i>
                </div>
                <h1 class="mt-6 text-3xl font-bold text-gray-900">Application Submitted!</h1>
                <p class="mt-4 text-lg text-gray-600">
                    Thank you for applying for <span class="font-medium"><?php echo htmlspecialchars($job['title']); ?></span> 
                    at <span class="font-medium"><?php echo htmlspecialchars($job['company_name']); ?></span>.
                </p>
                <p class="mt-2 text-gray-600">
                    We've sent a confirmation email to your registered email address.
                </p>
                
                <div class="mt-8 border-t border-gray-200 pt-6">
                    <h2 class="text-lg font-medium text-gray-900">What's next?</h2>
                    <ul class="mt-4 space-y-4 text-left max-w-md mx-auto">
                        <li class="flex items-start">
                            <div class="flex-shrink-0 h-6 w-6 text-green-500">
                                <i class="fas fa-envelope"></i>
                            </div>
                            <p class="ml-3 text-gray-600">
                                The employer will review your application and contact you if you're selected for an interview.
                            </p>
                        </li>
                        <li class="flex items-start">
                            <div class="flex-shrink-0 h-6 w-6 text-green-500">
                                <i class="fas fa-search"></i>
                            </div>
                            <p class="ml-3 text-gray-600">
                                You can track the status of your application in your <a href="dashboard.php" class="text-blue-600 hover:underline">dashboard</a>.
                            </p>
                        </li>
                        <li class="flex items-start">
                            <div class="flex-shrink-0 h-6 w-6 text-green-500">
                                <i class="fas fa-briefcase"></i>
                            </div>
                            <p class="ml-3 text-gray-600">
                                Keep exploring <a href="browse-jobs.php" class="text-blue-600 hover:underline">other job opportunities</a> that match your skills.
                            </p>
                        </li>
                    </ul>
                </div>
                
                <div class="mt-10 flex justify-center space-x-4">
                    <a href="job-details.php?id=<?php echo $jobId; ?>" class="inline-flex items-center px-4 py-2 border border-gray-300 shadow-sm text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                        <i class="fas fa-arrow-left mr-2"></i> Back to Job
                    </a>
                    <a href="dashboard.php#applications" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                        View My Applications
                    </a>
                </div>
            </div>
            
            <?php if (!empty($similarJobs)): ?>
                <div class="mt-12 text-left">
                    <h2 class="text-xl font-bold text-gray-900 mb-6">Similar Jobs You Might Like</h2>
                    <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                        <?php foreach ($similarJobs as $similarJob): ?>
                            <div class="bg-white rounded-lg shadow-md overflow-hidden border border-gray-200 hover:shadow-lg transition-shadow">
                                <div class="p-6">
                                    <div class="flex items-center mb-4">
                                        <div class="h-12 w-12 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 font-bold text-lg mr-4">
                                            <?php echo strtoupper(substr($similarJob['company_name'], 0, 2)); ?>
                                        </div>
                                        <div>
                                            <h3 class="font-medium text-gray-900">
                                                <a href="job-details.php?id=<?php echo $similarJob['id']; ?>" class="hover:text-blue-600">
                                                    <?php echo htmlspecialchars($similarJob['title']); ?>
                                                </a>
                                            </h3>
                                            <p class="text-sm text-gray-600">
                                                <?php echo htmlspecialchars($similarJob['company_name']); ?>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="mt-4">
                                        <div class="flex items-center text-sm text-gray-500 mb-2">
                                            <i class="fas fa-map-marker-alt mr-2"></i>
                                            <?php echo $similarJob['location'] ? htmlspecialchars($similarJob['location']) : 'Remote'; ?>
                                        </div>
                                        <div class="flex items-center text-sm text-gray-500">
                                            <i class="fas fa-briefcase mr-2"></i>
                                            <?php echo htmlspecialchars($similarJob['job_type']); ?>
                                        </div>
                                        <?php if ($similarJob['salary']): ?>
                                            <div class="mt-2">
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                    <i class="fas fa-dollar-sign mr-1"></i>
                                                    <?php echo htmlspecialchars($similarJob['salary']); ?>
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="mt-6">
                                        <a href="job-apply.php?job_id=<?php echo $similarJob['id']; ?>" class="w-full inline-flex justify-center items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                            Apply Now
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <footer class="bg-white mt-12">
        <div class="container mx-auto px-4 py-8 border-t border-gray-200">
            <div class="flex flex-col md:flex-row justify-between items-center">
                <div class="text-center md:text-left mb-4 md:mb-0">
                    <p class="text-sm text-gray-500">&copy; <?php echo date('Y'); ?> JobFinder. All rights reserved.</p>
                </div>
                <div class="flex space-x-6">
                    <a href="#" class="text-gray-400 hover:text-gray-500">
                        <span class="sr-only">Privacy</span>
                        <span class="text-sm">Privacy Policy</span>
                    </a>
                    <a href="#" class="text-gray-400 hover:text-gray-500">
                        <span class="sr-only">Terms</span>
                        <span class="text-sm">Terms of Service</span>
                    </a>
                    <a href="#" class="text-gray-400 hover:text-gray-500">
                        <span class="sr-only">Contact</span>
                        <span class="text-sm">Contact Us</span>
                    </a>
                </div>
            </div>
        </div>
    </footer>
</body>
</html>
