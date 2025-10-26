<?php
session_start();
require_once __DIR__ . '/../config/database.php';

// Check if user is logged in and is an applicant
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'applicant') {
    header('Location: /JobFinder/auth/login.php');
    exit();
}

$applicantId = $_SESSION['user_id'];
$success = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Basic information
    $name = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $headline = trim($_POST['headline']);
    $summary = trim($_POST['summary']);
    $location = trim($_POST['location']);
    $website = trim($_POST['website']);
    $currentSalary = trim($_POST['current_salary']);
    $expectedSalary = trim($_POST['expected_salary']);
    $noticePeriod = trim($_POST['notice_period']);
    
    try {
        // Update basic information
        $stmt = $pdo->prepare("
            UPDATE applicants SET 
                name = ?, 
                phone = ?, 
                headline = ?, 
                summary = ?, 
                location = ?, 
                website = ?, 
                current_salary = ?, 
                expected_salary = ?, 
                notice_period = ?,
                updated_at = NOW()
            WHERE id = ?
        
        ");
        
        $stmt->execute([
            $name, 
            $phone, 
            $headline, 
            $summary, 
            $location, 
            $website, 
            $currentSalary, 
            $expectedSalary, 
            $noticePeriod,
            $applicantId
        ]);
        
        // Handle skills
        if (isset($_POST['skills']) && is_array($_POST['skills'])) {
            // Delete existing skills
            $stmt = $pdo->prepare("DELETE FROM applicant_skills WHERE applicant_id = ?");
            $stmt->execute([$applicantId]);
            
            // Insert new skills
            $stmt = $pdo->prepare("INSERT INTO applicant_skills (applicant_id, skill_name, experience_level, years_of_experience) VALUES (?, ?, ?, ?)");
            
            foreach ($_POST['skills'] as $skill) {
                if (!empty($skill['name'])) {
                    $stmt->execute([
                        $applicantId,
                        $skill['name'],
                        $skill['level'] ?? 'Intermediate',
                        $skill['years'] ?? 1
                    ]);
                }
            }
        }
        
        $success = 'Profile updated successfully!';
    } catch (PDOException $e) {
        $error = 'An error occurred while updating your profile. Please try again.';
        // For debugging: $error = 'Error: ' . $e->getMessage();
    }
}

// Get applicant data
$stmt = $pdo->prepare("SELECT * FROM applicants WHERE id = ?");
$stmt->execute([$applicantId]);
$applicant = $stmt->fetch();

// Get applicant skills
$stmt = $pdo->prepare("SELECT * FROM applicant_skills WHERE applicant_id = ?");
$stmt->execute([$applicantId]);
$skills = $stmt->fetchAll();

// If no skills exist, add an empty one for the form
if (empty($skills)) {
    $skills = [['id' => '', 'skill_name' => '', 'experience_level' => 'Intermediate', 'years_of_experience' => 1]];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - JobFinder</title>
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
                <a href="dashboard.php" class="hover:bg-blue-700 px-3 py-1 rounded">Dashboard</a>
                <a href="../auth/logout.php" class="bg-white text-blue-600 px-4 py-1 rounded hover:bg-gray-100">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mx-auto px-4 py-8">
        <div class="flex flex-col md:flex-row gap-8">
            <!-- Sidebar -->
            <div class="w-full md:w-1/4">
                <div class="bg-white rounded-lg shadow-md p-6">
                    <div class="text-center mb-4">
                        <div class="w-24 h-24 bg-blue-100 rounded-full mx-auto flex items-center justify-center text-3xl text-blue-600 mb-3">
                            <i class="fas fa-user"></i>
                        </div>
                        <h3 class="text-lg font-semibold"><?php echo htmlspecialchars($applicant['name']); ?></h3>
                        <p class="text-gray-600 text-sm"><?php echo htmlspecialchars($applicant['headline'] ?? 'Job Seeker'); ?></p>
                    </div>
                    <div class="space-y-2">
                        <a href="dashboard.php" class="flex items-center space-x-2 text-gray-700 hover:text-blue-600 p-2 rounded hover:bg-blue-50">
                            <i class="fas fa-tachometer-alt w-5"></i>
                            <span>Dashboard</span>
                        </a>
                        <a href="profile.php" class="flex items-center space-x-2 text-blue-600 font-medium p-2 rounded bg-blue-50">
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
            </div>
            
            <!-- Main Content -->
            <div class="w-full md:w-3/4">
                <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                    <div class="flex justify-between items-center mb-6">
                        <h1 class="text-2xl font-bold">Edit Profile</h1>
                    </div>
                    
                    <?php if ($success): ?>
                        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-6" role="alert">
                            <span class="block sm:inline"><?php echo htmlspecialchars($success); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-6" role="alert">
                            <span class="block sm:inline"><?php echo htmlspecialchars($error); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <form action="" method="POST" class="space-y-6">
                        <!-- Basic Information -->
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <h2 class="text-lg font-medium mb-4">Basic Information</h2>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label for="name" class="block text-sm font-medium text-gray-700">Full Name <span class="text-red-500">*</span></label>
                                    <input type="text" name="name" id="name" required
                                           class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                           value="<?php echo htmlspecialchars($applicant['name']); ?>">
                                </div>
                                <div>
                                    <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
                                    <input type="email" name="email" id="email" readonly
                                           class="mt-1 block w-full border border-gray-300 bg-gray-100 rounded-md shadow-sm py-2 px-3 focus:outline-none"
                                           value="<?php echo htmlspecialchars($applicant['email']); ?>">
                                </div>
                                <div>
                                    <label for="phone" class="block text-sm font-medium text-gray-700">Phone</label>
                                    <input type="tel" name="phone" id="phone"
                                           class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                           value="<?php echo htmlspecialchars($applicant['phone'] ?? ''); ?>">
                                </div>
                                <div>
                                    <label for="location" class="block text-sm font-medium text-gray-700">Location</label>
                                    <input type="text" name="location" id="location"
                                           class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                           value="<?php echo htmlspecialchars($applicant['location'] ?? ''); ?>">
                                </div>
                            </div>
                            
                            <div class="mt-4">
                                <label for="headline" class="block text-sm font-medium text-gray-700">Professional Headline</label>
                                <input type="text" name="headline" id="headline"
                                       class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                       value="<?php echo htmlspecialchars($applicant['headline'] ?? ''); ?>"
                                       placeholder="e.g. Senior Software Engineer">
                            </div>
                            
                            <div class="mt-4">
                                <label for="summary" class="block text-sm font-medium text-gray-700">Professional Summary</label>
                                <textarea name="summary" id="summary" rows="4"
                                          class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                          placeholder="Briefly describe your professional background and skills"><?php echo htmlspecialchars($applicant['summary'] ?? ''); ?></textarea>
                            </div>
                            
                            <div class="mt-4">
                                <label for="website" class="block text-sm font-medium text-gray-700">Website/Portfolio</label>
                                <input type="url" name="website" id="website"
                                       class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                       value="<?php echo htmlspecialchars($applicant['website'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <!-- Salary Information -->
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <h2 class="text-lg font-medium mb-4">Salary Information</h2>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                <div>
                                    <label for="current_salary" class="block text-sm font-medium text-gray-700">Current Salary</label>
                                    <div class="mt-1 relative rounded-md shadow-sm">
                                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                            <span class="text-gray-500 sm:text-sm">$</span>
                                        </div>
                                        <input type="text" name="current_salary" id="current_salary"
                                               class="focus:ring-blue-500 focus:border-blue-500 block w-full pl-7 pr-12 sm:text-sm border-gray-300 rounded-md"
                                               placeholder="0.00"
                                               value="<?php echo htmlspecialchars($applicant['current_salary'] ?? ''); ?>">
                                        <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                                            <span class="text-gray-500 sm:text-sm" id="price-currency">USD</span>
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    <label for="expected_salary" class="block text-sm font-medium text-gray-700">Expected Salary</label>
                                    <div class="mt-1 relative rounded-md shadow-sm">
                                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                            <span class="text-gray-500 sm:text-sm">$</span>
                                        </div>
                                        <input type="text" name="expected_salary" id="expected_salary"
                                               class="focus:ring-blue-500 focus:border-blue-500 block w-full pl-7 pr-12 sm:text-sm border-gray-300 rounded-md"
                                               placeholder="0.00"
                                               value="<?php echo htmlspecialchars($applicant['expected_salary'] ?? ''); ?>">
                                        <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                                            <span class="text-gray-500 sm:text-sm" id="price-currency">USD</span>
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    <label for="notice_period" class="block text-sm font-medium text-gray-700">Notice Period</label>
                                    <select name="notice_period" id="notice_period"
                                            class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                                        <option value="">Select notice period</option>
                                        <option value="Immediately available" <?php echo (isset($applicant['notice_period']) && $applicant['notice_period'] === 'Immediately available') ? 'selected' : ''; ?>>Immediately available</option>
                                        <option value="1 week" <?php echo (isset($applicant['notice_period']) && $applicant['notice_period'] === '1 week') ? 'selected' : ''; ?>>1 week</option>
                                        <option value="2 weeks" <?php echo (isset($applicant['notice_period']) && $applicant['notice_period'] === '2 weeks') ? 'selected' : ''; ?>>2 weeks</option>
                                        <option value="1 month" <?php echo (isset($applicant['notice_period']) && $applicant['notice_period'] === '1 month') ? 'selected' : ''; ?>>1 month</option>
                                        <option value="2 months" <?php echo (isset($applicant['notice_period']) && $applicant['notice_period'] === '2 months') ? 'selected' : ''; ?>>2 months</option>
                                        <option value="3 months" <?php echo (isset($applicant['notice_period']) && $applicant['notice_period'] === '3 months') ? 'selected' : ''; ?>>3 months</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Skills -->
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <div class="flex justify-between items-center mb-4">
                                <h2 class="text-lg font-medium">Skills</h2>
                                <button type="button" id="add-skill" class="inline-flex items-center px-3 py-1 border border-transparent text-sm leading-4 font-medium rounded-md text-blue-700 bg-blue-100 hover:bg-blue-200 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                    <i class="fas fa-plus mr-1"></i> Add Skill
                                </button>
                            </div>
                            
                            <div id="skills-container">
                                <?php foreach ($skills as $index => $skill): ?>
                                    <div class="skill-row grid grid-cols-1 md:grid-cols-12 gap-4 mb-4 items-end">
                                        <div class="md:col-span-5">
                                            <label class="block text-sm font-medium text-gray-700">Skill Name</label>
                                            <input type="text" name="skills[<?php echo $index; ?>][name]" 
                                                   class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                                   value="<?php echo htmlspecialchars($skill['skill_name']); ?>"
                                                   placeholder="e.g. JavaScript">
                                        </div>
                                        <div class="md:col-span-3">
                                            <label class="block text-sm font-medium text-gray-700">Experience Level</label>
                                            <select name="skills[<?php echo $index; ?>][level]" 
                                                    class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                                                <option value="Beginner" <?php echo ($skill['experience_level'] === 'Beginner') ? 'selected' : ''; ?>>Beginner</option>
                                                <option value="Intermediate" <?php echo ($skill['experience_level'] === 'Intermediate' || empty($skill['experience_level'])) ? 'selected' : ''; ?>>Intermediate</option>
                                                <option value="Advanced" <?php echo ($skill['experience_level'] === 'Advanced') ? 'selected' : ''; ?>>Advanced</option>
                                                <option value="Expert" <?php echo ($skill['experience_level'] === 'Expert') ? 'selected' : ''; ?>>Expert</option>
                                            </select>
                                        </div>
                                        <div class="md:col-span-3">
                                            <label class="block text-sm font-medium text-gray-700">Years of Experience</label>
                                            <input type="number" name="skills[<?php echo $index; ?>][years]" min="0" max="50" step="0.5"
                                                   class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                                   value="<?php echo !empty($skill['years_of_experience']) ? htmlspecialchars($skill['years_of_experience']) : '1'; ?>">
                                        </div>
                                        <div class="md:col-span-1 flex justify-end">
                                            <button type="button" class="remove-skill text-red-600 hover:text-red-800">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <!-- Resume/CV Upload -->
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <h2 class="text-lg font-medium mb-4">Resume/CV</h2>
                            <div class="flex items-center">
                                <?php if (!empty($applicant['resume_url'])): ?>
                                    <div class="flex-1">
                                        <p class="text-sm text-gray-600">Current resume: <a href="<?php echo htmlspecialchars($applicant['resume_url']); ?>" class="text-blue-600 hover:underline" target="_blank">View Resume</a></p>
                                        <p class="text-xs text-gray-500 mt-1">Last updated: <?php echo date('M d, Y', strtotime($applicant['updated_at'])); ?></p>
                                    </div>
                                <?php else: ?>
                                    <div class="flex-1">
                                        <p class="text-sm text-gray-600">No resume uploaded yet.</p>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <label class="cursor-pointer bg-white py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                        <span>Upload New</span>
                                        <input type="file" class="sr-only" accept=".pdf,.doc,.docx">
                                    </label>
                                    <p class="mt-1 text-xs text-gray-500">PDF, DOC, DOCX (Max: 5MB)</p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Submit Button -->
                        <div class="flex justify-end pt-4 border-t border-gray-200">
                            <button type="button" onclick="window.location.href='dashboard.php'" class="bg-white py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 mr-3">
                                Cancel
                            </button>
                            <button type="submit" class="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Add new skill row
        document.getElementById('add-skill').addEventListener('click', function() {
            const container = document.getElementById('skills-container');
            const index = document.querySelectorAll('.skill-row').length;
            
            const newRow = document.createElement('div');
            newRow.className = 'skill-row grid grid-cols-1 md:grid-cols-12 gap-4 mb-4 items-end';
            newRow.innerHTML = `
                <div class="md:col-span-5">
                    <label class="block text-sm font-medium text-gray-700">Skill Name</label>
                    <input type="text" name="skills[${index}][name]" 
                           class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                           placeholder="e.g. JavaScript">
                </div>
                <div class="md:col-span-3">
                    <label class="block text-sm font-medium text-gray-700">Experience Level</label>
                    <select name="skills[${index}][level]" 
                            class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        <option value="Beginner">Beginner</option>
                        <option value="Intermediate" selected>Intermediate</option>
                        <option value="Advanced">Advanced</option>
                        <option value="Expert">Expert</option>
                    </select>
                </div>
                <div class="md:col-span-3">
                    <label class="block text-sm font-medium text-gray-700">Years of Experience</label>
                    <input type="number" name="skills[${index}][years]" min="0" max="50" step="0.5" value="1"
                           class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div class="md:col-span-1 flex justify-end">
                    <button type="button" class="remove-skill text-red-600 hover:text-red-800">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `;
            
            container.appendChild(newRow);
            
            // Add event listener to the new remove button
            newRow.querySelector('.remove-skill').addEventListener('click', function() {
                container.removeChild(newRow);
                // Re-index the remaining skills
                reindexSkills();
            });
        });
        
        // Add event listeners to existing remove buttons
        document.querySelectorAll('.remove-skill').forEach(button => {
            button.addEventListener('click', function() {
                const row = this.closest('.skill-row');
                const container = document.getElementById('skills-container');
                
                // Only remove if there's more than one skill
                if (container.querySelectorAll('.skill-row').length > 1) {
                    container.removeChild(row);
                    reindexSkills();
                } else {
                    // Clear the inputs instead of removing the last row
                    const inputs = row.querySelectorAll('input[type="text"], input[type="number"]');
                    inputs.forEach(input => input.value = '');
                    const selects = row.querySelectorAll('select');
                    selects.forEach(select => select.selectedIndex = 1); // Reset to Intermediate
                }
            });
        });
        
        // Function to re-index skill inputs
        function reindexSkills() {
            const rows = document.querySelectorAll('.skill-row');
            rows.forEach((row, index) => {
                // Update the name attributes
                const skillName = row.querySelector('input[type="text"]');
                if (skillName) skillName.name = `skills[${index}][name]`;
                
                const experienceLevel = row.querySelector('select');
                if (experienceLevel) experienceLevel.name = `skills[${index}][level]`;
                
                const years = row.querySelector('input[type="number"]');
                if (years) years.name = `skills[${index}][years]`;
            });
        }
        
        // Initialize the skills if empty
        document.addEventListener('DOMContentLoaded', function() {
            const container = document.getElementById('skills-container');
            if (container.querySelectorAll('.skill-row').length === 0) {
                document.getElementById('add-skill').click();
            }
            
            // Format salary inputs
            const formatCurrency = (input) => {
                // Remove non-numeric characters
                let value = input.value.replace(/[^0-9]/g, '');
                
                // Format with commas
                if (value.length > 0) {
                    const number = parseInt(value, 10).toLocaleString();
                    input.value = number;
                } else {
                    input.value = '';
                }
            };
            
            const currentSalary = document.getElementById('current_salary');
            const expectedSalary = document.getElementById('expected_salary');
            
            if (currentSalary) {
                currentSalary.addEventListener('blur', () => formatCurrency(currentSalary));
            }
            
            if (expectedSalary) {
                expectedSalary.addEventListener('blur', () => formatCurrency(expectedSalary));
            }
        });
    </script>
</body>
</html>
