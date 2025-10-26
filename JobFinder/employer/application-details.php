<?php
session_start();
require_once __DIR__ . '/../config/database.php';

// Check if user is logged in and is an employer
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'employer') {
    header('Location: /JobFinder/auth/login.php');
    exit();
}

$employerId = $_SESSION['user_id'];
$applicationId = $_GET['id'] ?? 0;
$error = '';
$success = '';

// Get application details
$stmt = $pdo->prepare("
    SELECT a.*, 
           j.title as job_title, j.description as job_description, j.requirements as job_requirements,
           j.experience_level as required_experience, j.job_type, j.location, j.salary,
           CONCAT(ap.first_name, ' ', ap.last_name) as applicant_name,
           ap.email as applicant_email, ap.phone as applicant_phone, ap.skills,
           ap.city, ap.state, ap.zip_code, ap.address,
           e.company_name, e.website, e.industry
    FROM applications a
    JOIN jobs j ON a.job_id = j.id
    JOIN applicants ap ON a.applicant_id = ap.id
    JOIN employers e ON j.employer_id = e.id
    WHERE a.id = ? AND j.employer_id = ?
");

$stmt->execute([$applicationId, $employerId]);
$application = $stmt->fetch();

if (!$application) {
    header('Location: applications.php');
    exit();
}

// Get applicant's documents
$stmt = $pdo->prepare("
    SELECT * FROM application_documents 
    WHERE application_id = ?
    ORDER BY created_at DESC
");
$stmt->execute([$applicationId]);
$documents = $stmt->fetchAll();

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $status = $_POST['status'] ?? '';
    $notes = $_POST['notes'] ?? '';
    
    try {
        $pdo->beginTransaction();
        
        // Update application status
        $stmt = $pdo->prepare("
            UPDATE applications 
            SET status = ?, updated_at = NOW()
            WHERE id = ?
        
        ");
        $stmt->execute([$status, $applicationId]);
        
        // Add note if provided
        if (!empty($notes)) {
            $stmt = $pdo->prepare("
                INSERT INTO application_notes (application_id, note, created_by, created_at)
                VALUES (?, ?, 'employer', NOW())
            
            ");
            $stmt->execute([$applicationId, $notes]);
        }
        
        $pdo->commit();
        $success = 'Application status updated successfully';
        
        // Refresh application data
        $stmt = $pdo->prepare("
            SELECT a.*, 
                   j.title as job_title, j.description as job_description, j.requirements as job_requirements,
                   j.experience_level as required_experience, j.job_type, j.location, j.salary,
                   CONCAT(ap.first_name, ' ', ap.last_name) as applicant_name,
                   ap.email as applicant_email, ap.phone as applicant_phone, ap.skills,
                   ap.city, ap.state, ap.zip_code, ap.address,
                   e.company_name, e.website, e.industry
            FROM applications a
            JOIN jobs j ON a.job_id = j.id
            JOIN applicants ap ON a.applicant_id = ap.id
            JOIN employers e ON j.employer_id = e.id
            WHERE a.id = ? AND j.employer_id = ?
        
        
        
        
        ");
        $stmt->execute([$applicationId, $employerId]);
        $application = $stmt->fetch();
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = 'An error occurred while updating the application status';
        error_log('Application update error: ' . $e->getMessage());
    }
}

// Get application notes
$stmt = $pdo->prepare("
    SELECT * FROM application_notes 
    WHERE application_id = ? 
    ORDER BY created_at DESC
");
$stmt->execute([$applicationId]);
$notes = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application Details - JobFinder</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <!-- Navigation -->
    <nav class="bg-blue-600 text-white p-4">
        <div class="container mx-auto flex justify-between items-center">
            <a href="/JobFinder" class="text-2xl font-bold">JobFinder</a>
            <div class="flex items-center space-x-4">
                <span class="font-medium"><?php echo htmlspecialchars($application['company_name']); ?></span>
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
                        <a href="applications.php" class="flex items-center space-x-2 text-blue-600 font-medium p-2 rounded bg-blue-50">
                            <i class="fas fa-file-alt w-5"></i>
                            <span>Applications</span>
                        </a>
                        <a href="profile.php" class="flex items-center space-x-2 text-gray-700 hover:text-blue-600 p-2 rounded hover:bg-blue-50">
                            <i class="fas fa-user-edit w-5"></i>
                            <span>Edit Profile</span>
                        </a>
                    </div>
                </div>
                
                <!-- Application Status -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h3 class="font-semibold mb-4">Application Status</h3>
                    <div class="space-y-4">
                        <div>
                            <p class="text-sm text-gray-600">Current Status</p>
                            <?php 
                            $statusClass = [
                                'pending' => 'bg-yellow-100 text-yellow-800',
                                'reviewed' => 'bg-blue-100 text-blue-800',
                                'interviewed' => 'bg-purple-100 text-purple-800',
                                'accepted' => 'bg-green-100 text-green-800',
                                'rejected' => 'bg-red-100 text-red-800'
                            ][$application['status']] ?? 'bg-gray-100 text-gray-800';
                            ?>
                            <span class="mt-1 inline-flex items-center px-3 py-1 rounded-full text-sm font-medium <?php echo $statusClass; ?>">
                                <?php echo ucfirst(htmlspecialchars($application['status'])); ?>
                            </span>
                        </div>
                        
                        <div>
                            <p class="text-sm text-gray-600">Applied On</p>
                            <p class="font-medium"><?php echo date('F j, Y', strtotime($application['applied_at'])); ?></p>
                        </div>
                        
                        <div>
                            <p class="text-sm text-gray-600">Last Updated</p>
                            <p class="font-medium"><?php echo date('F j, Y', strtotime($application['updated_at'])); ?></p>
                        </div>
                    </div>
                    
                    <form method="POST" class="mt-6 space-y-4">
                        <div>
                            <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Update Status</label>
                            <select id="status" name="status" class="w-full border border-gray-300 rounded-md p-2">
                                <option value="pending" <?php echo $application['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="reviewed" <?php echo $application['status'] === 'reviewed' ? 'selected' : ''; ?>>Reviewed</option>
                                <option value="interviewed" <?php echo $application['status'] === 'interviewed' ? 'selected' : ''; ?>>Interviewed</option>
                                <option value="accepted" <?php echo $application['status'] === 'accepted' ? 'selected' : ''; ?>>Accepted</option>
                                <option value="rejected" <?php echo $application['status'] === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                            </select>
                        </div>
                        
                        <div>
                            <label for="notes" class="block text-sm font-medium text-gray-700 mb-1">Add Note</label>
                            <textarea id="notes" name="notes" rows="3" class="w-full border border-gray-300 rounded-md p-2"></textarea>
                        </div>
                        
                        <button type="submit" name="update_status" class="w-full bg-blue-600 text-white py-2 px-4 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                            Update Status
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="w-full md:w-3/4 space-y-6">
                <?php if (!empty($success)): ?>
                    <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6" role="alert">
                        <p><?php echo htmlspecialchars($success); ?></p>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($error)): ?>
                    <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6" role="alert">
                        <p><?php echo htmlspecialchars($error); ?></p>
                    </div>
                <?php endif; ?>
                
                <!-- Application Header -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between">
                        <div>
                            <h1 class="text-2xl font-bold text-gray-900"><?php echo htmlspecialchars($application['applicant_name']); ?></h1>
                            <p class="text-lg text-gray-600">Application for <?php echo htmlspecialchars($application['job_title']); ?></p>
                        </div>
                        <div class="mt-4 md:mt-0">
                            <?php 
                            $experienceClass = $application['experience_level'] === $application['required_experience'] 
                                ? 'bg-green-100 text-green-800' 
                                : 'bg-yellow-100 text-yellow-800';
                            ?>
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium <?php echo $experienceClass; ?>">
                                <?php echo htmlspecialchars($application['experience_level']); ?>
                                <?php if ($application['experience_level'] !== $application['required_experience']): ?>
                                    <span class="ml-1 text-xs">(Requires: <?php echo htmlspecialchars($application['required_experience']); ?>)</span>
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <h3 class="text-lg font-medium text-gray-900 mb-2">Contact Information</h3>
                            <div class="space-y-2">
                                <p><span class="text-gray-600">Email:</span> <?php echo htmlspecialchars($application['applicant_email']); ?></p>
                                <p><span class="text-gray-600">Phone:</span> <?php echo htmlspecialchars($application['applicant_phone']); ?></p>
                                <p>
                                    <span class="text-gray-600">Location:</span> 
                                    <?php 
                                    $location = array_filter([
                                        $application['city'],
                                        $application['state'],
                                        $application['zip_code']
                                    ]);
                                    echo htmlspecialchars(implode(', ', $location));
                                    ?>
                                </p>
                            </div>
                        </div>
                        
                        <div>
                            <h3 class="text-lg font-medium text-gray-900 mb-2">Job Details</h3>
                            <div class="space-y-2">
                                <p><span class="text-gray-600">Job Type:</span> <?php echo htmlspecialchars($application['job_type']); ?></p>
                                <p><span class="text-gray-600">Location:</span> <?php echo htmlspecialchars($application['location']); ?></p>
                                <p><span class="text-gray-600">Salary:</span> <?php echo htmlspecialchars($application['salary']); ?></p>
                                <p><span class="text-gray-600">Required Experience:</span> <?php echo htmlspecialchars($application['required_experience']); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <?php if (!empty($application['skills'])): ?>
                        <div class="mt-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-2">Skills</h3>
                            <div class="flex flex-wrap gap-2">
                                <?php 
                                $skills = explode(',', $application['skills']);
                                foreach ($skills as $skill): 
                                    $skill = trim($skill);
                                    if (!empty($skill)):
                                ?>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                        <?php echo htmlspecialchars($skill); ?>
                                    </span>
                                <?php 
                                    endif;
                                endforeach; 
                                ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Documents -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h2 class="text-xl font-bold text-gray-900 mb-4">Application Documents</h2>
                    
                    <?php if (empty($documents)): ?>
                        <p class="text-gray-600">No documents found for this application.</p>
                    <?php else: ?>
                        <div class="space-y-4">
                            <?php 
                            $resume = null;
                            $coverLetter = null;
                            $otherDocs = [];
                            
                            foreach ($documents as $doc) {
                                if ($doc['document_type'] === 'resume') {
                                    $resume = $doc;
                                } elseif ($doc['document_type'] === 'cover_letter') {
                                    $coverLetter = $doc;
                                } else {
                                    $otherDocs[] = $doc;
                                }
                            }
                            ?>
                            
                            <?php if ($resume): ?>
                                <div class="border rounded-lg p-4">
                                    <div class="flex justify-between items-center">
                                        <div>
                                            <h3 class="font-medium text-gray-900">Resume</h3>
                                            <p class="text-sm text-gray-500">Uploaded on <?php echo date('F j, Y', strtotime($resume['created_at'])); ?></p>
                                        </div>
                                        <a href="/JobFinder/<?php echo htmlspecialchars($resume['file_path']); ?>" 
                                           target="_blank" 
                                           class="inline-flex items-center px-3 py-1 border border-transparent text-sm leading-4 font-medium rounded-md text-blue-700 bg-blue-100 hover:bg-blue-200 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                            <i class="fas fa-download mr-1"></i> Download
                                        </a>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($coverLetter): ?>
                                <div class="border rounded-lg p-4">
                                    <div class="flex justify-between items-center">
                                        <div>
                                            <h3 class="font-medium text-gray-900">Cover Letter</h3>
                                            <p class="text-sm text-gray-500">Uploaded on <?php echo date('F j, Y', strtotime($coverLetter['created_at'])); ?></p>
                                        </div>
                                        <a href="/JobFinder/<?php echo htmlspecialchars($coverLetter['file_path']); ?>" 
                                           target="_blank" 
                                           class="inline-flex items-center px-3 py-1 border border-transparent text-sm leading-4 font-medium rounded-md text-blue-700 bg-blue-100 hover:bg-blue-200 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                            <i class="fas fa-download mr-1"></i> Download
                                        </a>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($otherDocs)): ?>
                                <?php foreach ($otherDocs as $doc): ?>
                                    <div class="border rounded-lg p-4">
                                        <div class="flex justify-between items-center">
                                            <div>
                                                <h3 class="font-medium text-gray-900"><?php echo ucfirst(htmlspecialchars($doc['document_type'])); ?></h3>
                                                <p class="text-sm text-gray-500">Uploaded on <?php echo date('F j, Y', strtotime($doc['created_at'])); ?></p>
                                            </div>
                                            <a href="/JobFinder/<?php echo htmlspecialchars($doc['file_path']); ?>" 
                                               target="_blank" 
                                               class="inline-flex items-center px-3 py-1 border border-transparent text-sm leading-4 font-medium rounded-md text-blue-700 bg-blue-100 hover:bg-blue-200 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                                <i class="fas fa-download mr-1"></i> Download
                                            </a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Application Notes -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h2 class="text-xl font-bold text-gray-900">Application Notes</h2>
                    </div>
                    
                    <form method="POST" class="mb-6">
                        <div class="mb-4">
                            <label for="new_note" class="block text-sm font-medium text-gray-700 mb-2">Add a Note</label>
                            <textarea id="new_note" name="notes" rows="3" class="w-full border border-gray-300 rounded-md p-2" placeholder="Add a note about this application..."></textarea>
                        </div>
                        <div class="flex justify-end">
                            <button type="submit" name="add_note" class="bg-blue-600 text-white py-2 px-4 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                Add Note
                            </button>
                        </div>
                    </form>
                    
                    <div class="space-y-4">
                        <?php if (empty($notes)): ?>
                            <p class="text-gray-600 text-center py-4">No notes have been added to this application.</p>
                        <?php else: ?>
                            <?php foreach ($notes as $note): ?>
                                <div class="border-l-4 border-blue-500 pl-4 py-2">
                                    <div class="flex justify-between items-start">
                                        <div>
                                            <p class="text-sm text-gray-600">
                                                <?php echo $note['created_by'] === 'employer' ? 'You' : 'Applicant'; ?> 
                                                <span class="text-gray-400">on <?php echo date('F j, Y \a\t g:i a', strtotime($note['created_at'])); ?></span>
                                            </p>
                                            <p class="text-gray-800 mt-1"><?php echo nl2br(htmlspecialchars($note['note'])); ?></p>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
