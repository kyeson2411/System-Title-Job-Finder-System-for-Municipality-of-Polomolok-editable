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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $requirements = trim($_POST['requirements']);
    $jobType = $_POST['job_type'];
    $location = trim($_POST['location']);
    $salary = trim($_POST['salary']);
    $experience = $_POST['experience'];
    $status = $_POST['status'];
    
    // Basic validation
    if (empty($title) || empty($description) || empty($requirements)) {
        $error = 'Please fill in all required fields';
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO jobs (
                    employer_id, 
                    title, 
                    description, 
                    requirements, 
                    job_type, 
                    location, 
                    salary, 
                    experience_level, 
                    status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            
            ");
            
            $stmt->execute([
                $employerId,
                $title,
                $description,
                $requirements,
                $jobType,
                $location,
                $salary,
                $experience,
                $status
            ]);
            
            $success = 'Job posted successfully!';
            // Reset form values
            $_POST = [];
            
        } catch (PDOException $e) {
            $error = 'An error occurred while posting the job. Please try again.';
            // For debugging: $error = 'Error: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Post a Job - JobFinder</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        textarea {
            min-height: 150px;
        }
    </style>
</head>
<body class="bg-gray-100">
    <!-- Navigation -->
    <nav class="bg-blue-600 text-white p-4">
        <div class="container mx-auto flex justify-between items-center">
            <a href="/JobFinder" class="text-2xl font-bold">JobFinder</a>
            <div class="flex items-center space-x-4">
                <a href="dashboard.php" class="hover:bg-blue-700 px-3 py-1 rounded">Dashboard</a>
                <a href="../auth/logout.php" class="bg-white text-blue-600 px-4 py-1 rounded hover:bg-gray-100">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mx-auto px-4 py-8">
        <div class="max-w-4xl mx-auto">
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex justify-between items-center mb-6">
                    <h1 class="text-2xl font-bold">Post a New Job</h1>
                    <a href="dashboard.php" class="text-blue-600 hover:text-blue-800 flex items-center">
                        <i class="fas fa-arrow-left mr-1"></i> Back to Dashboard
                    </a>
                </div>
                
                <?php if ($error): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-6" role="alert">
                        <span class="block sm:inline"><?php echo htmlspecialchars($error); ?></span>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-6" role="alert">
                        <span class="block sm:inline"><?php echo htmlspecialchars($success); ?></span>
                        <a href="post-job.php" class="font-semibold underline ml-4">Post another job</a>
                    </div>
                <?php endif; ?>
                
                <form action="" method="POST" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Job Title -->
                        <div class="col-span-2">
                            <label for="title" class="block text-sm font-medium text-gray-700">Job Title <span class="text-red-500">*</span></label>
                            <input type="text" name="title" id="title" required
                                   class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                   value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>">
                        </div>
                        
                        <!-- Job Type -->
                        <div>
                            <label for="job_type" class="block text-sm font-medium text-gray-700">Job Type <span class="text-red-500">*</span></label>
                            <select name="job_type" id="job_type" required
                                    class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                                <option value="">Select job type</option>
                                <option value="Full-time" <?php echo (isset($_POST['job_type']) && $_POST['job_type'] === 'Full-time') ? 'selected' : ''; ?>>Full-time</option>
                                <option value="Part-time" <?php echo (isset($_POST['job_type']) && $_POST['job_type'] === 'Part-time') ? 'selected' : ''; ?>>Part-time</option>
                                <option value="Contract" <?php echo (isset($_POST['job_type']) && $_POST['job_type'] === 'Contract') ? 'selected' : ''; ?>>Contract</option>
                                <option value="Temporary" <?php echo (isset($_POST['job_type']) && $_POST['job_type'] === 'Temporary') ? 'selected' : ''; ?>>Temporary</option>
                                <option value="Internship" <?php echo (isset($_POST['job_type']) && $_POST['job_type'] === 'Internship') ? 'selected' : ''; ?>>Internship</option>
                                <option value="Freelance" <?php echo (isset($_POST['job_type']) && $_POST['job_type'] === 'Freelance') ? 'selected' : ''; ?>>Freelance</option>
                            </select>
                        </div>
                        
                        <!-- Location -->
                        <div>
                            <label for="location" class="block text-sm font-medium text-gray-700">Location</label>
                            <input type="text" name="location" id="location"
                                   class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                   value="<?php echo htmlspecialchars($_POST['location'] ?? ''); ?>">
                            <p class="mt-1 text-sm text-gray-500">e.g. New York, NY or Remote</p>
                        </div>
                        
                        <!-- Salary -->
                        <div>
                            <label for="salary" class="block text-sm font-medium text-gray-700">Salary</label>
                            <input type="text" name="salary" id="salary"
                                   class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                   value="<?php echo htmlspecialchars($_POST['salary'] ?? ''); ?>">
                            <p class="mt-1 text-sm text-gray-500">e.g. $50,000 - $70,000 per year</p>
                        </div>
                        
                        <!-- Experience Level -->
                        <div>
                            <label for="experience" class="block text-sm font-medium text-gray-700">Experience Level</label>
                            <select name="experience" id="experience"
                                    class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                                <option value="">Select experience level</option>
                                <option value="Entry Level" <?php echo (isset($_POST['experience']) && $_POST['experience'] === 'Entry Level') ? 'selected' : ''; ?>>Entry Level</option>
                                <option value="Mid Level" <?php echo (isset($_POST['experience']) && $_POST['experience'] === 'Mid Level') ? 'selected' : ''; ?>>Mid Level</option>
                                <option value="Senior Level" <?php echo (isset($_POST['experience']) && $_POST['experience'] === 'Senior Level') ? 'selected' : ''; ?>>Senior Level</option>
                                <option value="Executive" <?php echo (isset($_POST['experience']) && $_POST['experience'] === 'Executive') ? 'selected' : ''; ?>>Executive</option>
                            </select>
                        </div>
                        
                        <!-- Status -->
                        <div>
                            <label for="status" class="block text-sm font-medium text-gray-700">Status <span class="text-red-500">*</span></label>
                            <select name="status" id="status" required
                                    class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                                <option value="active" <?php echo (isset($_POST['status']) && $_POST['status'] === 'active') ? 'selected' : 'selected'; ?>>Active</option>
                                <option value="inactive" <?php echo (isset($_POST['status']) && $_POST['status'] === 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                                <option value="draft" <?php echo (isset($_POST['status']) && $_POST['status'] === 'draft') ? 'selected' : ''; ?>>Draft</option>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Job Description -->
                    <div>
                        <label for="description" class="block text-sm font-medium text-gray-700">Job Description <span class="text-red-500">*</span></label>
                        <p class="mt-1 text-sm text-gray-500 mb-2">Describe the responsibilities of this job, required work experience, skills, or education.</p>
                        <textarea name="description" id="description" rows="6" required
                                  class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                    </div>
                    
                    <!-- Requirements -->
                    <div>
                        <label for="requirements" class="block text-sm font-medium text-gray-700">Requirements <span class="text-red-500">*</span></label>
                        <p class="mt-1 text-sm text-gray-500 mb-2">List the requirements and qualifications for this position.</p>
                        <textarea name="requirements" id="requirements" rows="6" required
                                  class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500"><?php echo htmlspecialchars($_POST['requirements'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="flex justify-end space-x-4 pt-4 border-t border-gray-200">
                        <button type="button" onclick="window.location.href='dashboard.php'" class="bg-white py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                            Cancel
                        </button>
                        <button type="submit" class="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                            Post Job
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
