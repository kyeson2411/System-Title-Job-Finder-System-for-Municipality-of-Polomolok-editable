<?php
session_start();
require_once __DIR__ . '/../config/database.php';

// Check if user is logged in and is an applicant
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'applicant') {
    header('Location: /JobFinder/auth/login.php');
    exit();
}

$applicantId = $_SESSION['user_id'];

// Get search and filter parameters
$search = $_GET['search'] ?? '';
$location = $_GET['location'] ?? '';
$jobType = $_GET['job_type'] ?? '';
$experience = $_GET['experience'] ?? '';

// Build the base query
$query = "
    SELECT j.*, e.company_name, 
           (SELECT COUNT(*) FROM saved_jobs sj WHERE sj.job_id = j.id AND sj.applicant_id = :applicant_id) as is_saved
    FROM jobs j 
    JOIN employers e ON j.employer_id = e.id 
    WHERE j.status = 'active'
";

$params = [':applicant_id' => $applicantId];

// Add search conditions
if (!empty($search)) {
    $query .= " AND (j.title LIKE :search OR j.description LIKE :search OR e.company_name LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($location)) {
    $query .= " AND j.location LIKE :location";
    $params[':location'] = "%$location%";
}

if (!empty($jobType)) {
    $query .= " AND j.job_type = :job_type";
    $params[':job_type'] = $jobType;
}

if (!empty($experience)) {
    $query .= " AND j.experience_level = :experience";
    $params[':experience'] = $experience;
}

// Add sorting
$sort = $_GET['sort'] ?? 'newest';
switch ($sort) {
    case 'oldest':
        $query .= " ORDER BY j.created_at ASC";
        break;
    case 'title_asc':
        $query .= " ORDER BY j.title ASC";
        break;
    case 'title_desc':
        $query .= " ORDER BY j.title DESC";
        break;
    case 'company':
        $query .= " ORDER BY e.company_name ASC";
        break;
    default: // newest
        $query .= " ORDER BY j.created_at DESC";
}

// Pagination
$jobsPerPage = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $jobsPerPage;

// Get total count for pagination
$countQuery = "SELECT COUNT(*) as total FROM ($query) as count_query";
$countStmt = $pdo->prepare($countQuery);

// Bind parameters for count query
foreach ($params as $key => $value) {
    if ($key !== ':limit' && $key !== ':offset') {
        $countStmt->bindValue($key, $value);
    }
}

$countStmt->execute();
$totalJobs = $countStmt->fetch()['total'];
$totalPages = ceil($totalJobs / $jobsPerPage);

// Add pagination to the query
$query .= " LIMIT :limit OFFSET :offset";

// Prepare and execute the main query
$stmt = $pdo->prepare($query);

// Bind parameters including pagination
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}

$stmt->bindValue(':limit', $jobsPerPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$jobs = $stmt->fetchAll();

// Get job types for filter dropdown
$jobTypesStmt = $pdo->query("SELECT DISTINCT job_type FROM jobs WHERE status = 'active' ORDER BY job_type");
$jobTypes = $jobTypesStmt->fetchAll(PDO::FETCH_COLUMN);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Jobs - JobFinder</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <!-- Navigation -->
    <nav class="bg-blue-600 text-white p-4">
        <div class="container mx-auto flex justify-between items-center">
            <a href="/JobFinder" class="text-2xl font-bold">JobFinder</a>
            <div class="flex items-center space-x-4">
                <a href="dashboard.php" class="hover:bg-blue-700 px-3 py-1 rounded">Dashboard</a>
                <a href="profile.php" class="hover:bg-blue-700 px-3 py-1 rounded">Profile</a>
                <a href="../auth/logout.php" class="bg-white text-blue-600 px-4 py-1 rounded hover:bg-gray-100">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mx-auto px-4 py-8">
        <div class="flex flex-col md:flex-row gap-8">
            <!-- Filters Sidebar -->
            <div class="w-full md:w-1/4">
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h2 class="text-xl font-bold mb-4">Filter Jobs</h2>
                    
                    <form method="GET" action="" class="space-y-4">
                        <!-- Search -->
                        <div>
                            <label for="search" class="block text-sm font-medium text-gray-700 mb-1">Keywords</label>
                            <input type="text" name="search" id="search" 
                                   class="w-full border border-gray-300 rounded-md py-2 px-3 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                   value="<?php echo htmlspecialchars($search); ?>"
                                   placeholder="Job title, company, or keywords">
                        </div>
                        
                        <!-- Location -->
                        <div>
                            <label for="location" class="block text-sm font-medium text-gray-700 mb-1">Location</label>
                            <input type="text" name="location" id="location" 
                                   class="w-full border border-gray-300 rounded-md py-2 px-3 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                   value="<?php echo htmlspecialchars($location); ?>"
                                   placeholder="City, state, or remote">
                        </div>
                        
                        <!-- Job Type -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Job Type</label>
                            <div class="space-y-2">
                                <div class="flex items-center">
                                    <input id="job_type_all" name="job_type" type="radio" 
                                           class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300" 
                                           value="" <?php echo empty($jobType) ? 'checked' : ''; ?>>
                                    <label for="job_type_all" class="ml-2 text-sm text-gray-700">All Types</label>
                                </div>
                                <?php foreach ($jobTypes as $type): ?>
                                    <div class="flex items-center">
                                        <input id="job_type_<?php echo preg_replace('/[^a-z0-9]/', '_', strtolower($type)); ?>" 
                                               name="job_type" type="radio" 
                                               class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300" 
                                               value="<?php echo htmlspecialchars($type); ?>"
                                               <?php echo $jobType === $type ? 'checked' : ''; ?>>
                                        <label for="job_type_<?php echo preg_replace('/[^a-z0-9]/', '_', strtolower($type)); ?>" 
                                               class="ml-2 text-sm text-gray-700">
                                            <?php echo htmlspecialchars($type); ?>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <!-- Experience Level -->
                        <div>
                            <label for="experience" class="block text-sm font-medium text-gray-700 mb-1">Experience Level</label>
                            <select name="experience" id="experience" 
                                    class="w-full border border-gray-300 rounded-md py-2 px-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">All Experience Levels</option>
                                <option value="Entry Level" <?php echo $experience === 'Entry Level' ? 'selected' : ''; ?>>Entry Level</option>
                                <option value="Mid Level" <?php echo $experience === 'Mid Level' ? 'selected' : ''; ?>>Mid Level</option>
                                <option value="Senior Level" <?php echo $experience === 'Senior Level' ? 'selected' : ''; ?>>Senior Level</option>
                                <option value="Executive" <?php echo $experience === 'Executive' ? 'selected' : ''; ?>>Executive</option>
                            </select>
                        </div>
                        
                        <!-- Sort By -->
                        <div>
                            <label for="sort" class="block text-sm font-medium text-gray-700 mb-1">Sort By</label>
                            <select name="sort" id="sort" 
                                    class="w-full border border-gray-300 rounded-md py-2 px-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest First</option>
                                <option value="oldest" <?php echo $sort === 'oldest' ? 'selected' : ''; ?>>Oldest First</option>
                                <option value="title_asc" <?php echo $sort === 'title_asc' ? 'selected' : ''; ?>>Title (A-Z)</option>
                                <option value="title_desc" <?php echo $sort === 'title_desc' ? 'selected' : ''; ?>>Title (Z-A)</option>
                                <option value="company" <?php echo $sort === 'company' ? 'selected' : ''; ?>>Company Name</option>
                            </select>
                        </div>
                        
                        <div class="pt-2">
                            <button type="submit" class="w-full bg-blue-600 text-white py-2 px-4 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                Apply Filters
                            </button>
                        </div>
                        
                        <?php if (!empty($search) || !empty($location) || !empty($jobType) || !empty($experience)): ?>
                            <div class="pt-2">
                                <a href="browse-jobs.php" class="block text-center text-sm text-blue-600 hover:underline">
                                    Clear All Filters
                                </a>
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
                
                <!-- Saved Searches (optional) -->
                <div class="bg-white rounded-lg shadow-md p-6 mt-6">
                    <h3 class="font-medium mb-2">Saved Searches</h3>
                    <p class="text-sm text-gray-600 mb-3">Save your search criteria to quickly find new jobs.</p>
                    <button type="button" class="w-full text-center text-blue-600 text-sm font-medium hover:underline">
                        <i class="far fa-save mr-1"></i> Save this search
                    </button>
                </div>
            </div>
            
            <!-- Job Listings -->
            <div class="w-full md:w-3/4">
                <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6">
                        <div>
                            <h1 class="text-2xl font-bold">
                                <?php 
                                $resultCount = count($jobs);
                                $totalText = $totalJobs > 0 ? " of $totalJobs" : '';
                                echo "$resultCount" . ($totalText ? "$totalText" : '') . ' Jobs Found';
                                ?>
                            </h1>
                        </div>
                    </div>
                    
                    <?php if (empty($jobs)): ?>
                        <div class="text-center py-12">
                            <div class="text-gray-400 mb-4">
                                <i class="fas fa-search text-5xl"></i>
                            </div>
                            <h3 class="text-lg font-medium text-gray-900 mb-2">No jobs found</h3>
                            <p class="text-gray-500 mb-4">Try adjusting your search or filter to find what you're looking for.</p>
                            <a href="browse-jobs.php" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                                Clear all filters
                            </a>
                        </div>
                    <?php else: ?>
                        <div id="job-listings" class="space-y-4">
                            <?php foreach ($jobs as $job): ?>
                                <div class="job-item border border-gray-200 rounded-lg p-6 hover:shadow-md transition-shadow">
                                    <div class="flex flex-col sm:flex-row justify-between">
                                        <div class="flex-1">
                                            <div class="flex items-start">
                                                <div class="flex-shrink-0 h-12 w-12 rounded-full bg-gray-200 flex items-center justify-center text-gray-500 text-lg font-bold mr-4">
                                                    <?php echo strtoupper(substr($job['company_name'], 0, 2)); ?>
                                                </div>
                                                <div>
                                                    <h3 class="text-lg font-medium text-gray-900">
                                                        <a href="job-details.php?id=<?php echo $job['id']; ?>" class="hover:text-blue-600">
                                                            <?php echo htmlspecialchars($job['title']); ?>
                                                        </a>
                                                    </h3>
                                                    <p class="text-gray-600">
                                                        <?php echo htmlspecialchars($job['company_name']); ?>
                                                        <span class="mx-2">•</span>
                                                        <span class="text-gray-500">
                                                            <i class="fas fa-map-marker-alt mr-1"></i>
                                                            <?php echo $job['location'] ? htmlspecialchars($job['location']) : 'Remote'; ?>
                                                        </span>
                                                    </p>
                                                    <div class="mt-2 flex flex-wrap gap-2">
                                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                                            <?php echo htmlspecialchars($job['job_type']); ?>
                                                        </span>
                                                        <?php if ($job['salary']): ?>
                                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                                <i class="fas fa-dollar-sign mr-1"></i>
                                                                <?php echo htmlspecialchars($job['salary']); ?>
                                                            </span>
                                                        <?php endif; ?>
                                                        <?php if ($job['experience_level']): ?>
                                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                                                <i class="fas fa-briefcase mr-1"></i>
                                                                <?php echo htmlspecialchars($job['experience_level']); ?>
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="mt-4 sm:mt-0 flex items-start sm:items-center space-x-3">
                                            <button type="button" 
                                                    class="save-job-toggle p-2 rounded-full text-gray-400 hover:bg-gray-100 hover:text-yellow-500" 
                                                    data-job-id="<?php echo $job['id']; ?>"
                                                    title="<?php echo $job['is_saved'] ? 'Remove from saved jobs' : 'Save job'; ?>">
                                                <i class="<?php echo $job['is_saved'] ? 'fas' : 'far'; ?> fa-bookmark text-xl"></i>
                                            </button>
                                            <a href="job-apply.php?job_id=<?php echo $job['id']; ?>" 
                                               class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                                Apply Now
                                            </a>
                                        </div>
                                    </div>
                                    <div class="mt-4 pt-4 border-t border-gray-100">
                                        <p class="text-sm text-gray-600 line-clamp-2">
                                            <?php 
                                            $description = strip_tags($job['description']);
                                            echo strlen($description) > 200 ? substr($description, 0, 200) . '...' : $description;
                                            ?>
                                        </p>
                                        <div class="mt-3 flex items-center justify-between">
                                            <span class="text-xs text-gray-500">
                                                Posted <?php echo date('M d, Y', strtotime($job['created_at'])); ?>
                                            </span>
                                            <a href="job-details.php?id=<?php echo $job['id']; ?>" class="text-sm font-medium text-blue-600 hover:text-blue-800">
                                                View Details <span aria-hidden="true">&rarr;</span>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- Pagination -->
                        <?php if ($totalPages > 1): ?>
                            <div class="mt-8 flex items-center justify-between">
                                <div class="text-sm text-gray-700">
                                    Showing <span class="font-medium"><?php echo ($offset + 1); ?></span> to 
                                    <span class="font-medium"><?php echo min($offset + count($jobs), $totalJobs); ?></span> of 
                                    <span class="font-medium"><?php echo $totalJobs; ?></span> results
                                </div>
                                <div class="flex-1 flex justify-end">
                                    <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px" aria-label="Pagination">
                                        <?php if ($page > 1): ?>
                                            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" 
                                               class="relative inline-flex items-center px-2 py-2 rounded-l-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
                                                <span class="sr-only">Previous</span>
                                                <i class="fas fa-chevron-left h-5 w-5"></i>
                                            </a>
                                        <?php endif; ?>
                                        
                                        <?php 
                                        $startPage = max(1, $page - 2);
                                        $endPage = min($totalPages, $startPage + 4);
                                        $startPage = max(1, $endPage - 4);
                                        
                                        if ($startPage > 1) {
                                            echo '<a href="?' . http_build_query(array_merge($_GET, ['page' => 1])) . '" class="relative inline-flex items-center px-4 py-2 border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">1</a>';
                                            if ($startPage > 2) {
                                                echo '<span class="relative inline-flex items-center px-4 py-2 border border-gray-300 bg-white text-sm font-medium text-gray-700">...</span>';
                                            }
                                        }
                                        
                                        for ($i = $startPage; $i <= $endPage; $i++) {
                                            if ($i == $page) {
                                                echo '<span class="relative inline-flex items-center px-4 py-2 border border-blue-500 bg-blue-50 text-sm font-medium text-blue-600">' . $i . '</span>';
                                            } else {
                                                echo '<a href="?' . http_build_query(array_merge($_GET, ['page' => $i])) . '" class="relative inline-flex items-center px-4 py-2 border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">' . $i . '</a>';
                                            }
                                        }
                                        
                                        if ($endPage < $totalPages) {
                                            if ($endPage < $totalPages - 1) {
                                                echo '<span class="relative inline-flex items-center px-4 py-2 border border-gray-300 bg-white text-sm font-medium text-gray-700">...</span>';
                                            }
                                            echo '<a href="?' . http_build_query(array_merge($_GET, ['page' => $totalPages])) . '" class="relative inline-flex items-center px-4 py-2 border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">' . $totalPages . '</a>';
                                        }
                                        ?>
                                        
                                        <?php if ($page < $totalPages): ?>
                                            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" 
                                               class="relative inline-flex items-center px-2 py-2 rounded-r-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
                                                <span class="sr-only">Next</span>
                                                <i class="fas fa-chevron-right h-5 w-5"></i>
                                            </a>
                                        <?php endif; ?>
                                    </nav>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // Toggle between grid and list view
        $('#grid-view').on('click', function() {
            $('#job-listings').removeClass('space-y-4').addClass('grid grid-cols-1 md:grid-cols-2 gap-6');
            $('.job-item').addClass('h-full');
            $(this).addClass('bg-blue-600 text-white').removeClass('text-gray-900');
            $('#list-view').removeClass('bg-blue-600 text-white').addClass('text-gray-900');
        });

        $('#list-view').on('click', function() {
            $('#job-listings').removeClass('grid grid-cols-1 md:grid-cols-2 gap-6').addClass('space-y-4');
            $('.job-item').removeClass('h-full');
            $(this).addClass('bg-blue-600 text-white').removeClass('text-gray-900');
            $('#grid-view').removeClass('bg-blue-600 text-white').addClass('text-gray-900');
        });

        // Handle save job toggle
        $('.save-job-toggle').on('click', function() {
            const button = $(this);
            const jobId = button.data('job-id');
            const isSaved = button.find('i').hasClass('fas');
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
                        const icon = button.find('i');
                        if (action === 'save') {
                            icon.removeClass('far').addClass('fas text-yellow-500');
                            button.attr('title', 'Remove from saved jobs');
                        } else {
                            icon.removeClass('fas text-yellow-500').addClass('far');
                            button.attr('title', 'Save job');
                        }
                    } else {
                        alert('Error: ' + response.message);
                    }
                },
                error: function() {
                    alert('An error occurred. Please try again.');
                }
            });
        });
    </script>
</body>
</html>
