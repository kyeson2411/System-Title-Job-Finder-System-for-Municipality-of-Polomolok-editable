<?php
session_start();
require_once __DIR__ . '/../config/database.php';

// Check if user is logged in and is an applicant
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'applicant') {
    header('Location: /JobFinder/auth/login.php');
    exit();
}

$applicantId = $_SESSION['user_id'];
$jobId = $_GET['job_id'] ?? 0;
$success = '';
$error = '';

// Get job details
$stmt = $pdo->prepare("
    SELECT j.*, e.company_name,
           CASE 
               WHEN j.experience_level = 'Entry Level' THEN 1
               WHEN j.experience_level = 'Mid Level' THEN 2
               WHEN j.experience_level = 'Senior Level' THEN 3
               WHEN j.experience_level = 'Executive' THEN 4
               ELSE 0 
           END as experience_rank
    FROM jobs j 
    JOIN employers e ON j.employer_id = e.id 
    WHERE j.id = ? AND j.status = 'active'
");
$stmt->execute([$jobId]);
$job = $stmt->fetch();

if (!$job) {
    header('Location: /JobFinder/404.php');
    exit();
}

// Check if already applied
$stmt = $pdo->prepare("SELECT * FROM applications WHERE job_id = ? AND applicant_id = ?");
$stmt->execute([$jobId, $applicantId]);
$existingApplication = $stmt->fetch();

if ($existingApplication) {
    header('Location: job-details.php?id=' . $jobId);
    exit();
}

// Get applicant profile
$stmt = $pdo->prepare("SELECT * FROM applicants WHERE id = ?");
$stmt->execute([$applicantId]);
$applicant = $stmt->fetch();

// Get applicant's resume and cover letter
$resumePath = '';
$coverLetterPath = '';
$resumeStmt = $pdo->prepare("SELECT * FROM applicant_documents WHERE applicant_id = ? AND document_type = 'resume' ORDER BY uploaded_at DESC LIMIT 1");
$resumeStmt->execute([$applicantId]);
$resume = $resumeStmt->fetch();
if ($resume) {
    $resumePath = $resume['file_path'];
}

$coverStmt = $pdo->prepare("SELECT * FROM applicant_documents WHERE applicant_id = ? AND document_type = 'cover_letter' ORDER BY uploaded_at DESC LIMIT 1");
$coverStmt->execute([$applicantId]);
$coverLetter = $coverStmt->fetch();
if ($coverLetter) {
    $coverLetterPath = $coverLetter['file_path'];
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = $_POST['full_name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $resumeOption = $_POST['resume_option'] ?? '';
    $coverLetterOption = $_POST['cover_letter_option'] ?? '';
    $additionalInfo = $_POST['additional_info'] ?? '';
    
    // Basic validation
    if (empty($fullName) || empty($email)) {
        $error = 'Please fill in all required fields';
    } else {
        try {
            $pdo->beginTransaction();
            
            // Handle file uploads
            $resumeFilename = '';
            $coverLetterFilename = '';
            $uploadDir = __DIR__ . '/../uploads/applications/';
            
            // Create upload directory if it doesn't exist
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            // Handle resume upload
            if ($resumeOption === 'new' && isset($_FILES['resume']) && $_FILES['resume']['error'] === UPLOAD_ERR_OK) {
                $resumeFile = $_FILES['resume'];
                $resumeExt = strtolower(pathinfo($resumeFile['name'], PATHINFO_EXTENSION));
                $resumeFilename = 'resume_' . $applicantId . '_' . time() . '.' . $resumeExt;
                $resumePath = $uploadDir . $resumeFilename;
                
                if (move_uploaded_file($resumeFile['tmp_name'], $resumePath)) {
                    // Save to database
                    $stmt = $pdo->prepare("
                        INSERT INTO applicant_documents (applicant_id, document_type, file_name, file_path, file_type, file_size)
                        VALUES (?, 'resume', ?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $applicantId,
                        $resumeFile['name'],
                        'uploads/applications/' . $resumeFilename,
                        $resumeFile['type'],
                        $resumeFile['size']
                    ]);
                    
                    $resumePath = 'uploads/applications/' . $resumeFilename;
                } else {
                    throw new Exception('Failed to upload resume');
                }
            } elseif ($resumeOption === 'existing' && $resumePath) {
                // Use existing resume
                $resumePath = $resumePath;
            } else {
                $error = 'Please upload a resume';
                throw new Exception($error);
            }
            
            // Handle cover letter upload
            if ($coverLetterOption === 'new' && isset($_FILES['cover_letter']) && $_FILES['cover_letter']['error'] === UPLOAD_ERR_OK) {
                $coverFile = $_FILES['cover_letter'];
                $coverExt = strtolower(pathinfo($coverFile['name'], PATHINFO_EXTENSION));
                $coverFilename = 'cover_' . $applicantId . '_' . time() . '.' . $coverExt;
                $coverPath = $uploadDir . $coverFilename;
                
                if (move_uploaded_file($coverFile['tmp_name'], $coverPath)) {
                    // Save to database
                    $stmt = $pdo->prepare("
                        INSERT INTO applicant_documents (applicant_id, document_type, file_name, file_path, file_type, file_size)
                        VALUES (?, 'cover_letter', ?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $applicantId,
                        $coverFile['name'],
                        'uploads/applications/' . $coverFilename,
                        $coverFile['type'],
                        $coverFile['size']
                    ]);
                    
                    $coverLetterPath = 'uploads/applications/' . $coverFilename;
                } else {
                    throw new Exception('Failed to upload cover letter');
                }
            } elseif ($coverLetterOption === 'existing' && $coverLetterPath) {
                // Use existing cover letter
                $coverLetterPath = $coverLetterPath;
            } else {
                $coverLetterPath = null; // Cover letter is optional
            }
            
            // Create application record
            
            // If they don't meet requirements but are willing to learn, mark as 'Entry Level'
            if (isset($_POST['willing_to_learn']) && !empty($_POST['willing_to_learn'])) {
                $experienceLevel = 'Entry Level';
            }
            
            // Create application
            $stmt = $pdo->prepare("INSERT INTO applications (job_id, applicant_id, cover_letter, additional_info, experience_level) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$jobId, $applicantId, $coverLetterPath, $additionalInfo, $experienceLevel]);
            $applicationId = $pdo->lastInsertId();
            
            // Link resume to application
            $stmt = $pdo->prepare("
                INSERT INTO application_documents (application_id, document_type, file_path, file_name, file_type, file_size)
                SELECT :app_id, 'resume', file_path, file_name, file_type, file_size
                FROM applicant_documents 
                WHERE file_path = :resume_path AND applicant_id = :applicant_id
            ");
            $stmt->execute([
                ':app_id' => $applicationId,
                ':resume_path' => $resumePath,
                ':applicant_id' => $applicantId
            ]);
            
            if ($coverLetterPath) {
                $stmt = $pdo->prepare("
                    INSERT INTO application_documents (application_id, document_type, file_path, file_name, file_type, file_size)
                    SELECT :app_id, 'cover_letter', file_path, file_name, file_type, file_size
                    FROM applicant_documents 
                    WHERE file_path = :cover_path AND applicant_id = :applicant_id
                ");
                
                $stmt->execute([
                    ':app_id' => $applicationId,
                    ':cover_path' => $coverLetterPath,
                    ':applicant_id' => $applicantId
                ]);
            }
            
            // Update application count for the job
            $stmt = $pdo->prepare("UPDATE jobs SET application_count = application_count + 1 WHERE id = ?");
            $stmt->execute([$jobId]);
            
            $pdo->commit();
            
            // Send notification to employer (in a real app, you'd use a queue system for this)
            $notificationMessage = "New application for {$job['title']} from {$fullName}";
            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, user_type, title, message, type, reference_id, reference_type, created_at)
                VALUES (?, 'employer', 'New Application', ?, 'application', ?, 'job', NOW())
            
            ");
            
            $stmt->execute([
                $job['employer_id'],
                $notificationMessage,
                $jobId
            ]);
            
            // Redirect to success page
            header('Location: application-success.php?job_id=' . $jobId);
            exit();
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = $error ?: 'An error occurred while submitting your application. Please try again.';
            error_log('Application error: ' . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apply for <?php echo htmlspecialchars($job['title']); ?> - JobFinder</title>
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

    <div class="container mx-auto px-4 py-8">
        <div class="max-w-4xl mx-auto">
            <!-- Progress Steps -->
            <div class="mb-8">
                <ol class="flex items-center w-full text-sm font-medium text-center text-gray-500">
                    <li class="flex items-center text-blue-600">
                        <span class="flex items-center justify-center w-8 h-8 bg-blue-100 rounded-full lg:h-10 lg:w-10">
                            <span class="text-sm font-medium">1</span>
                        </span>
                        <span class="ml-3">Application</span>
                    </li>
                    <li class="flex items-center after:content-[''] after:w-full after:h-1 after:border-b after:border-gray-200 after:border-1 after:inline-block ml-4">
                        <span class="flex items-center justify-center w-8 h-8 bg-gray-100 rounded-full lg:h-10 lg:w-10">
                            <span class="text-sm font-medium">2</span>
                        </span>
                        <span class="ml-3">Review</span>
                    </li>
                    <li class="flex items-center ml-4">
                        <span class="flex items-center justify-center w-8 h-8 bg-gray-100 rounded-full lg:h-10 lg:w-10">
                            <span class="text-sm font-medium">3</span>
                        </span>
                        <span class="ml-3">Submit</span>
                    </li>
                </ol>
            </div>
            
            <div class="bg-white rounded-lg shadow-md overflow-hidden">
                <div class="p-6 border-b border-gray-200">
                    <h1 class="text-2xl font-bold text-gray-900">
                        Apply for <?php echo htmlspecialchars($job['title']); ?>
                    </h1>
                    <p class="text-gray-600 mt-1">
                        at <?php echo htmlspecialchars($job['company_name']); ?>
                        <?php if ($job['location']): ?>
                            <span class="text-gray-500">• <?php echo htmlspecialchars($job['location']); ?></span>
                        <?php endif; ?>
                    </p>
                </div>
                
                <?php if ($error): ?>
                    <div class="bg-red-50 border-l-4 border-red-400 p-4 m-6">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <i class="fas fa-exclamation-circle h-5 w-5 text-red-400"></i>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm text-red-700"><?php echo htmlspecialchars($error); ?></p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <form method="POST" enctype="multipart/form-data" class="divide-y divide-gray-200">
                    <!-- Contact Information -->
                    <div class="p-6">
                        <h2 class="text-lg font-medium text-gray-900 mb-4">Contact Information</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="full_name" class="block text-sm font-medium text-gray-700">Full Name <span class="text-red-500">*</span></label>
                                <input type="text" id="full_name" name="full_name" required
                                       value="<?php echo htmlspecialchars($applicant['name'] ?? ''); ?>"
                                       class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            <div>
                                <label for="email" class="block text-sm font-medium text-gray-700">Email <span class="text-red-500">*</span></label>
                                <input type="email" id="email" name="email" required
                                       value="<?php echo htmlspecialchars($applicant['email'] ?? ''); ?>"
                                       class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            <div>
                                <label for="phone" class="block text-sm font-medium text-gray-700">Phone Number</label>
                                <input type="tel" id="phone" name="phone"
                                       value="<?php echo htmlspecialchars($applicant['phone'] ?? ''); ?>"
                                       class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Resume -->
                    <div class="p-6">
                        <h2 class="text-lg font-medium text-gray-900 mb-4">Resume <span class="text-red-500">*</span></h2>
                        
                        <?php if ($resumePath): ?>
                            <div class="mb-4">
                                <div class="flex items-center">
                                    <input id="resume_existing" name="resume_option" type="radio" value="existing" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300" checked>
                                    <label for="resume_existing" class="ml-2 block text-sm text-gray-700">
                                        Use existing resume
                                    </label>
                                </div>
                                <div class="ml-6 mt-2 text-sm text-gray-500">
                                    <p>Current resume: <?php echo htmlspecialchars(basename($resumePath)); ?></p>
                                    <a href="/JobFinder/<?php echo htmlspecialchars($resumePath); ?>" target="_blank" class="text-blue-600 hover:text-blue-800 mt-1 inline-block">
                                        <i class="fas fa-eye mr-1"></i> View
                                    </a>
                                </div>
                            </div>
                            
                            <div class="mb-2">
                                <div class="flex items-center">
                                    <input id="resume_new" name="resume_option" type="radio" value="new" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300">
                                    <label for="resume_new" class="ml-2 block text-sm text-gray-700">
                                        Upload new resume
                                    </label>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <div id="resume_upload" class="mt-2 <?php echo $resumePath ? 'hidden' : ''; ?>">
                            <div class="flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 border-dashed rounded-md">
                                <div class="space-y-1 text-center">
                                    <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48" aria-hidden="true">
                                        <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                    <div class="flex text-sm text-gray-600">
                                        <label for="resume" class="relative cursor-pointer bg-white rounded-md font-medium text-blue-600 hover:text-blue-500 focus-within:outline-none">
                                            <span>Upload a file</span>
                                            <input id="resume" name="resume" type="file" class="sr-only" <?php echo $resumePath ? '' : 'required'; ?>>
                                        </label>
                                        <p class="pl-1">or drag and drop</p>
                                    </div>
                                    <p class="text-xs text-gray-500">
                                        PDF, DOC, DOCX up to 5MB
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Cover Letter -->
                    <div class="p-6">
                        <h2 class="text-lg font-medium text-gray-900 mb-4">Cover Letter</h2>
                        
                        <?php if ($coverLetterPath): ?>
                            <div class="mb-4">
                                <div class="flex items-center">
                                    <input id="cover_existing" name="cover_letter_option" type="radio" value="existing" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300" checked>
                                    <label for="cover_existing" class="ml-2 block text-sm text-gray-700">
                                        Use existing cover letter
                                    </label>
                                </div>
                                <div class="ml-6 mt-2 text-sm text-gray-500">
                                    <p>Current cover letter: <?php echo htmlspecialchars(basename($coverLetterPath)); ?></p>
                                    <a href="/JobFinder/<?php echo htmlspecialchars($coverLetterPath); ?>" target="_blank" class="text-blue-600 hover:text-blue-800 mt-1 inline-block">
                                        <i class="fas fa-eye mr-1"></i> View
                                    </a>
                                </div>
                            </div>
                            
                            <div class="mb-2">
                                <div class="flex items-center">
                                    <input id="cover_new" name="cover_letter_option" type="radio" value="new" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300">
                                    <label for="cover_new" class="ml-2 block text-sm text-gray-700">
                                        Upload new cover letter
                                    </label>
                                </div>
                            </div>
                            
                            <div class="mb-2">
                                <div class="flex items-center">
                                    <input id="cover_none" name="cover_letter_option" type="radio" value="none" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300">
                                    <label for="cover_none" class="ml-2 block text-sm text-gray-700">
                                        Don't include a cover letter
                                    </label>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <div id="cover_upload" class="mt-2 <?php echo $coverLetterPath ? 'hidden' : ''; ?>">
                            <div class="flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 border-dashed rounded-md">
                                <div class="space-y-1 text-center">
                                    <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48" aria-hidden="true">
                                        <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                    <div class="flex text-sm text-gray-600">
                                        <label for="cover_letter" class="relative cursor-pointer bg-white rounded-md font-medium text-blue-600 hover:text-blue-500 focus-within:outline-none">
                                            <span>Upload a file</span>
                                            <input id="cover_letter" name="cover_letter" type="file" class="sr-only" <?php echo $coverLetterPath ? '' : ''; ?>>
                                        </label>
                                        <p class="pl-1">or drag and drop</p>
                                    </div>
                                    <p class="text-xs text-gray-500">
                                        PDF, DOC, DOCX up to 5MB
                                    </p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mt-4">
                            <label for="additional_info" class="block text-sm font-medium text-gray-700">Additional Information</label>
                            <div class="mt-1">
                                <textarea id="additional_info" name="additional_info" rows="4" class="shadow-sm focus:ring-blue-500 focus:border-blue-500 block w-full sm:text-sm border border-gray-300 rounded-md"><?php echo htmlspecialchars($_POST['additional_info'] ?? ''); ?></textarea>
                            </div>
                        </div>
                        
                        <!-- Experience Level -->
                        <div class="mt-6">
                            <h3 class="text-md font-medium text-gray-700 mb-3">Experience Level</h3>
                            <p class="text-sm text-gray-500 mb-3">The job requires: <span class="font-medium"><?php echo htmlspecialchars($job['experience_level']); ?></span></p>
                            <div class="space-y-2">
                                <div class="flex items-center">
                                    <input id="meets_requirements" name="meets_requirements" type="checkbox" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded" required>
                                    <label for="meets_requirements" class="ml-2 block text-sm text-gray-700">
                                        I confirm that I meet or exceed the required experience level for this position
                                    </label>
                                </div>
                                <div class="flex items-center">
                                    <input id="willing_to_learn" name="willing_to_learn" type="checkbox" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                    <label for="willing_to_learn" class="ml-2 block text-sm text-gray-700">
                                        I'm willing to learn and grow into this role (if you don't fully meet the requirements)
                                    </label>
                                </div>
                            </div>
                            <p class="mt-2 text-sm text-gray-500">
                                Let the employer know why you're a great fit for this position.
                            </p>
                        </div>
                    </div>
                    
                    <!-- Submit -->
                    <div class="bg-gray-50 px-6 py-4 flex justify-end">
                        <a href="job-details.php?id=<?php echo $jobId; ?>" class="bg-white py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                            Cancel
                        </a>
                        <button type="submit" class="ml-3 inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                            Submit Application
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            // Toggle resume upload
            $('input[name="resume_option"]').change(function() {
                if ($(this).val() === 'new') {
                    $('#resume_upload').removeClass('hidden');
                    $('#resume').prop('required', true);
                } else {
                    $('#resume_upload').addClass('hidden');
                    $('#resume').prop('required', false);
                }
            });
            
            // Toggle cover letter upload
            $('input[name="cover_letter_option"]').change(function() {
                if ($(this).val() === 'new') {
                    $('#cover_upload').removeClass('hidden');
                } else if ($(this).val() === 'none') {
                    $('#cover_upload').addClass('hidden');
                    $('#cover_letter').val('');
                } else {
                    $('#cover_upload').addClass('hidden');
                }
            });
            
            // Handle file input change
            $('input[type="file"]').change(function() {
                const fileName = $(this).val().split('\\').pop();
                if (fileName) {
                    $(this).siblings('label').find('span').text(fileName);
                }
            });
        });
    </script>
</body>
</html>
