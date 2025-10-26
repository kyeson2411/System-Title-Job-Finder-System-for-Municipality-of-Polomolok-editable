<?php
session_start();
require_once __DIR__ . '/../config/database.php';

// Check if user is logged in and is an applicant
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'applicant') {
    header('Location: /JobFinder/auth/login.php');
    exit();
}

$applicantId = $_SESSION['user_id'];
$jobId = $_GET['id'] ?? 0;

// Get job details with company information
$stmt = $pdo->prepare("
    SELECT j.*, e.company_name, e.website, e.company_description as about_company,
           (SELECT COUNT(*) FROM saved_jobs sj WHERE sj.job_id = j.id AND sj.applicant_id = :applicant_id) as is_saved,
           (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.id AND a.applicant_id = :applicant_id2) as has_applied
    FROM jobs j 
    JOIN employers e ON j.employer_id = e.id 
    WHERE j.id = :job_id
");

$stmt->execute([
    ':applicant_id' => $applicantId,
    ':applicant_id2' => $applicantId,
    ':job_id' => $jobId
]);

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
    <title><?php echo htmlspecialchars($job['title']); ?> - JobFinder</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .job-description ul, .job-description ol {
            margin-left: 1.5rem;
            margin-bottom: 1rem;
        }
        .job-description ul {
            list-style-type: disc;
        }
        .job-description ol {
            list-style-type: decimal;
        }
        .job-description p {
            margin-bottom: 1rem;
        }
        .job-description h2, 
        .job-description h3, 
        .job-description h4 {
            font-weight: 600;
            margin-top: 1.5rem;
            margin-bottom: 1rem;
        }
        .job-description h2 {
            font-size: 1.5rem;
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 0.5rem;
        }
        .job-description h3 {
            font-size: 1.25rem;
        }
        .job-description h4 {
            font-size: 1.1rem;
        }
        .job-description a {
            color: #3b82f6;
            text-decoration: underline;
        }
        .job-description a:hover {
            color: #2563eb;
        }
    </style>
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

    <div class="container mx-auto px-4 py-8">
        <div class="flex flex-col lg:flex-row gap-8">
            <!-- Main Content -->
            <div class="w-full lg:w-2/3">
                <!-- Job Header -->
                <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6">
                        <div>
                            <div class="flex items-center mb-2">
                                <h1 class="text-2xl font-bold text-gray-900"><?php echo htmlspecialchars($job['title']); ?></h1>
                                <?php if ($job['is_saved']): ?>
                                    <span class="ml-3 px-2 py-1 text-xs font-medium rounded-full bg-yellow-100 text-yellow-800">
                                        <i class="fas fa-bookmark mr-1"></i> Saved
                                    </span>
                                <?php endif; ?>
                                <?php if ($job['has_applied']): ?>
                                    <span class="ml-2 px-2 py-1 text-xs font-medium rounded-full bg-green-100 text-green-800">
                                        <i class="fas fa-check-circle mr-1"></i> Applied
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="flex flex-wrap items-center text-gray-600 text-sm">
                                <span class="flex items-center mr-4 mb-1 sm:mb-0">
                                    <i class="fas fa-building mr-1"></i>
                                    <?php echo htmlspecialchars($job['company_name']); ?>
                                </span>
                                <span class="flex items-center mr-4 mb-1 sm:mb-0">
                                    <i class="fas fa-map-marker-alt mr-1"></i>
                                    <?php echo $job['location'] ? htmlspecialchars($job['location']) : 'Remote'; ?>
                                </span>
                                <span class="flex items-center mr-4 mb-1 sm:mb-0">
                                    <i class="far fa-clock mr-1"></i>
                                    <?php echo htmlspecialchars($job['job_type']); ?>
                                </span>
                                <?php if ($job['salary']): ?>
                                    <span class="flex items-center">
                                        <i class="fas fa-dollar-sign mr-1"></i>
                                        <?php echo htmlspecialchars($job['salary']); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="mt-4 sm:mt-0 flex flex-col sm:flex-row space-y-2 sm:space-y-0 sm:space-x-2">
                            <button type="button" 
                                    class="save-job-toggle flex items-center justify-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                                    data-job-id="<?php echo $job['id']; ?>"
                                    data-is-saved="<?php echo $job['is_saved'] ? 'true' : 'false'; ?>">
                                <i class="<?php echo $job['is_saved'] ? 'fas' : 'far'; ?> fa-bookmark mr-2"></i>
                                <?php echo $job['is_saved'] ? 'Saved' : 'Save Job'; ?>
                            </button>
                            <?php if (!$job['has_applied']): ?>
                                <a href="job-apply.php?job_id=<?php echo $job['id']; ?>" 
                                   class="inline-flex items-center justify-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                    <i class="fas fa-paper-plane mr-2"></i> Apply Now
                                </a>
                            <?php else: ?>
                                <button type="button" 
                                        class="inline-flex items-center justify-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-green-600 cursor-default">
                                    <i class="fas fa-check-circle mr-2"></i> Applied
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="border-t border-gray-200 pt-6">
                        <div class="flex flex-wrap gap-4 mb-6">
                            <div class="bg-gray-50 px-4 py-3 rounded-lg">
                                <p class="text-xs text-gray-500">Experience</p>
                                <p class="font-medium"><?php echo htmlspecialchars($job['experience_level']); ?></p>
                            </div>
                            <div class="bg-gray-50 px-4 py-3 rounded-lg">
                                <p class="text-xs text-gray-500">Job Type</p>
                                <p class="font-medium"><?php echo htmlspecialchars($job['job_type']); ?></p>
                            </div>
                            <div class="bg-gray-50 px-4 py-3 rounded-lg">
                                <p class="text-xs text-gray-500">Location</p>
                                <p class="font-medium"><?php echo $job['location'] ? htmlspecialchars($job['location']) : 'Remote'; ?></p>
                            </div>
                            <?php if ($job['salary']): ?>
                                <div class="bg-gray-50 px-4 py-3 rounded-lg">
                                    <p class="text-xs text-gray-500">Salary</p>
                                    <p class="font-medium"><?php echo htmlspecialchars($job['salary']); ?></p>
                                </div>
                            <?php endif; ?>
                            <div class="bg-gray-50 px-4 py-3 rounded-lg">
                                <p class="text-xs text-gray-500">Posted</p>
                                <p class="font-medium"><?php echo date('M d, Y', strtotime($job['created_at'])); ?></p>
                            </div>
                        </div>
                        
                        <?php if ($job['website'] || $job['about_company']): ?>
                            <div class="bg-blue-50 p-4 rounded-lg mb-6">
                                <h3 class="font-medium text-lg mb-2">About <?php echo htmlspecialchars($job['company_name']); ?></h3>
                                <?php if ($job['about_company']): ?>
                                    <p class="text-gray-700 mb-3"><?php echo nl2br(htmlspecialchars($job['about_company'])); ?></p>
                                <?php endif; ?>
                                <?php if ($job['website']): ?>
                                    <a href="<?php echo htmlspecialchars($job['website']); ?>" 
                                       target="_blank" 
                                       rel="noopener noreferrer"
                                       class="inline-flex items-center text-blue-600 hover:text-blue-800">
                                        <i class="fas fa-external-link-alt mr-1"></i>
                                        Visit Company Website
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="job-description">
                            <h2 class="text-xl font-bold mb-4">Job Description</h2>
                            <div class="prose max-w-none">
                                <?php echo nl2br(htmlspecialchars($job['description'])); ?>
                            </div>
                            
                            <?php if (!empty($job['requirements'])): ?>
                                <h3 class="text-lg font-semibold mt-6 mb-3">Requirements</h3>
                                <div class="prose max-w-none">
                                    <?php echo nl2br(htmlspecialchars($job['requirements'])); ?>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($job['benefits'])): ?>
                                <h3 class="text-lg font-semibold mt-6 mb-3">Benefits</h3>
                                <div class="prose max-w-none">
                                    <?php echo nl2br(htmlspecialchars($job['benefits'])); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="mt-8 pt-6 border-t border-gray-200">
                            <?php if (!$job['has_applied']): ?>
                                <a href="job-apply.php?job_id=<?php echo $job['id']; ?>" 
                                   class="inline-flex items-center justify-center px-6 py-3 border border-transparent text-base font-medium rounded-md shadow-sm text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                    <i class="fas fa-paper-plane mr-2"></i> Apply for this position
                                </a>
                            <?php else: ?>
                                <div class="flex items-center">
                                    <div class="flex-shrink-0">
                                        <i class="h-5 w-5 text-green-500 fas fa-check-circle"></i>
                                    </div>
                                    <div class="ml-3">
                                        <p class="text-sm font-medium text-green-800">You've already applied to this position on <?php echo date('M d, Y', strtotime($job['applied_at'] ?? 'now')); ?></p>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <div class="mt-4">
                                <a href="browse-jobs.php" class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                                    <i class="fas fa-arrow-left mr-1"></i> Back to all jobs
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Similar Jobs -->
                <?php if (!empty($similarJobs)): ?>
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <h2 class="text-xl font-bold mb-4">Similar Jobs</h2>
                        <div class="space-y-4">
                            <?php foreach ($similarJobs as $similarJob): ?>
                                <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition-shadow">
                                    <div class="flex justify-between">
                                        <div>
                                            <h3 class="font-medium text-gray-900">
                                                <a href="job-details.php?id=<?php echo $similarJob['id']; ?>" class="hover:text-blue-600">
                                                    <?php echo htmlspecialchars($similarJob['title']); ?>
                                                </a>
                                            </h3>
                                            <p class="text-sm text-gray-600">
                                                <?php echo htmlspecialchars($similarJob['company_name']); ?>
                                                <span class="mx-1">•</span>
                                                <?php echo $similarJob['location'] ? htmlspecialchars($similarJob['location']) : 'Remote'; ?>
                                                <span class="mx-1">•</span>
                                                <?php echo htmlspecialchars($similarJob['job_type']); ?>
                                            </p>
                                        </div>
                                        <div class="flex-shrink-0 ml-4">
                                            <a href="job-details.php?id=<?php echo $similarJob['id']; ?>" 
                                               class="inline-flex items-center px-3 py-1 border border-transparent text-sm leading-4 font-medium rounded-md text-blue-700 bg-blue-100 hover:bg-blue-200 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                                View
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Sidebar -->
            <div class="w-full lg:w-1/3 space-y-6">
                <!-- Company Card -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h3 class="font-medium text-lg mb-4">Company Overview</h3>
                    <div class="flex items-center mb-4">
                        <div class="h-16 w-16 rounded-full bg-blue-100 flex items-center justify-center text-2xl font-bold text-blue-600 mr-4">
                            <?php echo strtoupper(substr($job['company_name'], 0, 2)); ?>
                        </div>
                        <div>
                            <h4 class="font-medium"><?php echo htmlspecialchars($job['company_name']); ?></h4>
                            <?php if ($job['website']): ?>
                                <a href="<?php echo htmlspecialchars($job['website']); ?>" 
                                   target="_blank" 
                                   rel="noopener noreferrer"
                                   class="text-sm text-blue-600 hover:underline">
                                    Visit Website
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if ($job['about_company']): ?>
                        <p class="text-sm text-gray-600 mb-4 line-clamp-3">
                            <?php echo htmlspecialchars($job['about_company']); ?>
                        </p>
                    <?php endif; ?>
                    <button type="button" class="text-sm text-blue-600 hover:underline">
                        View all jobs at <?php echo htmlspecialchars($job['company_name']); ?>
                    </button>
                </div>
                
                <!-- Job Summary -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h3 class="font-medium text-lg mb-4">Job Summary</h3>
                    <ul class="space-y-3">
                        <li class="flex items-start">
                            <i class="fas fa-briefcase text-gray-400 mt-1 mr-3 w-4"></i>
                            <div>
                                <span class="text-sm text-gray-500">Job Type</span>
                                <p class="text-gray-900"><?php echo htmlspecialchars($job['job_type']); ?></p>
                            </div>
                        </li>
                        <li class="flex items-start">
                            <i class="fas fa-map-marker-alt text-gray-400 mt-1 mr-3 w-4"></i>
                            <div>
                                <span class="text-sm text-gray-500">Location</span>
                                <p class="text-gray-900"><?php echo $job['location'] ? htmlspecialchars($job['location']) : 'Remote'; ?></p>
                            </div>
                        </li>
                        <li class="flex items-start">
                            <i class="fas fa-dollar-sign text-gray-400 mt-1 mr-3 w-4"></i>
                            <div>
                                <span class="text-sm text-gray-500">Salary</span>
                                <p class="text-gray-900"><?php echo $job['salary'] ? htmlspecialchars($job['salary']) : 'Not specified'; ?></p>
                            </div>
                        </li>
                        <li class="flex items-start">
                            <i class="fas fa-chart-line text-gray-400 mt-1 mr-3 w-4"></i>
                            <div>
                                <span class="text-sm text-gray-500">Experience</span>
                                <p class="text-gray-900"><?php echo htmlspecialchars($job['experience_level']); ?></p>
                            </div>
                        </li>
                        <li class="flex items-start">
                            <i class="far fa-clock text-gray-400 mt-1 mr-3 w-4"></i>
                            <div>
                                <span class="text-sm text-gray-500">Posted</span>
                                <p class="text-gray-900"><?php echo date('M d, Y', strtotime($job['created_at'])); ?></p>
                            </div>
                        </li>
                    </ul>
                </div>
                
                <!-- Share Job -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h3 class="font-medium text-lg mb-4">Share This Job</h3>
                    <div class="flex space-x-3">
                        <a href="https://www.linkedin.com/shareArticle?mini=true&url=<?php echo urlencode('https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>" 
                           target="_blank" 
                           rel="noopener noreferrer"
                           class="flex items-center justify-center h-10 w-10 rounded-full bg-blue-600 text-white hover:bg-blue-700">
                            <i class="fab fa-linkedin-in"></i>
                        </a>
                        <a href="https://twitter.com/intent/tweet?url=<?php echo urlencode('https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>&text=<?php echo urlencode('Check out this job: ' . $job['title'] . ' at ' . $job['company_name']); ?>" 
                           target="_blank" 
                           rel="noopener noreferrer"
                           class="flex items-center justify-center h-10 w-10 rounded-full bg-blue-400 text-white hover:bg-blue-500">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode('https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>" 
                           target="_blank" 
                           rel="noopener noreferrer"
                           class="flex items-center justify-center h-10 w-10 rounded-full bg-blue-800 text-white hover:bg-blue-900">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <button type="button" 
                                onclick="navigator.clipboard.writeText(window.location.href); alert('Link copied to clipboard!');"
                                class="flex items-center justify-center h-10 w-10 rounded-full bg-gray-200 text-gray-700 hover:bg-gray-300">
                            <i class="fas fa-link"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            // Toggle save job
            $('.save-job-toggle').on('click', function() {
                const button = $(this);
                const jobId = button.data('job-id');
                const isSaved = button.data('is-saved');
                const action = isSaved ? 'remove' : 'save';
                
                $.ajax({
                    url: '../api/save-job.php',
                    type: 'POST',
                    data: {
                        job_id: jobId,
                        action: action
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            // Toggle button state
                            const newIsSaved = !isSaved;
                            button.data('is-saved', newIsSaved);
                            
                            // Update button icon and text
                            const icon = button.find('i');
                            if (newIsSaved) {
                                icon.removeClass('far').addClass('fas');
                                button.html('<i class="fas fa-bookmark mr-2"></i> Saved');
                            } else {
                                icon.removeClass('fas').addClass('far');
                                button.html('<i class="far fa-bookmark mr-2"></i> Save Job');
                            }
                            
                            // Show success message
                            alert(response.message);
                        } else {
                            alert('Error: ' + response.message);
                        }
                    },
                    error: function() {
                        alert('An error occurred. Please try again.');
                    }
                });
            });
        });
    </script>
</body>
</html>
