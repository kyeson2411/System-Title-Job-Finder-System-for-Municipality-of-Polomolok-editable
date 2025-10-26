<?php
session_start();
require_once __DIR__ . '/../config/database.php';

$userType = $_GET['type'] ?? 'applicant';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $company = $_POST['company'] ?? '';
    
    // Check if passwords match
    if ($password !== $confirmPassword) {
        $error = 'Passwords do not match';
    } else {
        // First check if email already exists in either table
        try {
            $stmt = $pdo->prepare("SELECT 'employer' as user_type FROM employers WHERE email = ? UNION SELECT 'applicant' as user_type FROM applicants WHERE email = ?");
            $stmt->execute([$email, $email]);
            $existingUser = $stmt->fetch();
            
            if ($existingUser) {
                $error = 'This email is already registered as a ' . $existingUser['user_type'] . '. Please use a different email or login instead.';
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $pdo->beginTransaction();
                
                try {
                    if ($userType === 'employer') {
                        $stmt = $pdo->prepare("INSERT INTO employers (company_name, email, password) VALUES (?, ?, ?)");
                        $stmt->execute([$company, $email, $hashedPassword]);
                        $userId = $pdo->lastInsertId();
                        $redirect = '/JobFinder/employer/dashboard.php';
                    } else {
                        $stmt = $pdo->prepare("INSERT INTO applicants (first_name, last_name, email, password) VALUES (?, ?, ?, ?)");
                        $stmt->execute([$name, '', $email, $hashedPassword]);
                        $userId = $pdo->lastInsertId();
                        $redirect = '/JobFinder/applicant/dashboard.php';
                    }
                    
                    $pdo->commit();
                    
                    $_SESSION['user_id'] = $userId;
                    $_SESSION['user_type'] = $userType;
                    header("Location: $redirect");
                    exit();
                    
                } catch (PDOException $e) {
                    $pdo->rollBack();
                    error_log("Registration error: " . $e->getMessage());
                    $error = 'Registration failed. Please try again. Error: ' . $e->getMessage();
                }
            }
        } catch (PDOException $e) {
            error_log("Database error during registration: " . $e->getMessage());
            $error = 'An error occurred while checking email availability. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - JobFinder</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-md w-full space-y-8 bg-white p-8 rounded-lg shadow-md">
            <div>
                <h2 class="mt-6 text-center text-3xl font-extrabold text-gray-900">
                    Create your <?php echo $userType === 'employer' ? 'Employer' : 'Applicant'; ?> account
                </h2>
                <p class="mt-2 text-center text-sm text-gray-600">
                    Or 
                    <a href="login.php" class="font-medium text-blue-600 hover:text-blue-500">
                        sign in to your account
                    </a>
                </p>
            </div>
            
            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative" role="alert">
                    <span class="block sm:inline"><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>
            
            <form class="mt-8 space-y-6" action="" method="POST">
                <div class="rounded-md shadow-sm -space-y-px">
                    <?php if ($userType === 'employer'): ?>
                        <div>
                            <label for="company" class="sr-only">Company Name</label>
                            <input id="company" name="company" type="text" required 
                                   class="appearance-none rounded-none relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-t-md focus:outline-none focus:ring-blue-500 focus:border-blue-500 focus:z-10 sm:text-sm" 
                                   placeholder="Company Name"
                                   value="<?php echo isset($_POST['company']) ? htmlspecialchars($_POST['company']) : ''; ?>">
                        </div>
                        <div>
                            <label for="name" class="sr-only">Your Name</label>
                            <input id="name" name="name" type="text" required 
                                   class="appearance-none rounded-none relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 focus:outline-none focus:ring-blue-500 focus:border-blue-500 focus:z-10 sm:text-sm" 
                                   placeholder="Your Name"
                                   value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                        </div>
                    <?php else: ?>
                        <div>
                            <label for="name" class="sr-only">Full Name</label>
                            <input id="name" name="name" type="text" required 
                                   class="appearance-none rounded-none relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-t-md focus:outline-none focus:ring-blue-500 focus:border-blue-500 focus:z-10 sm:text-sm" 
                                   placeholder="Full Name"
                                   value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                        </div>
                    <?php endif; ?>
                    
                    <div>
                        <label for="email" class="sr-only">Email address</label>
                        <input id="email" name="email" type="email" autocomplete="email" required 
                               class="appearance-none rounded-none relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 focus:outline-none focus:ring-blue-500 focus:border-blue-500 focus:z-10 sm:text-sm" 
                               placeholder="Email address"
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    </div>
                    <div>
                        <label for="password" class="sr-only">Password</label>
                        <input id="password" name="password" type="password" autocomplete="new-password" required 
                               class="appearance-none rounded-none relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 focus:outline-none focus:ring-blue-500 focus:border-blue-500 focus:z-10 sm:text-sm" 
                               placeholder="Password">
                    </div>
                    <div>
                        <label for="confirm_password" class="sr-only">Confirm Password</label>
                        <input id="confirm_password" name="confirm_password" type="password" autocomplete="new-password" required 
                               class="appearance-none rounded-none relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-b-md focus:outline-none focus:ring-blue-500 focus:border-blue-500 focus:z-10 sm:text-sm" 
                               placeholder="Confirm Password">
                    </div>
                </div>

                <div>
                    <button type="submit" class="group relative w-full flex justify-center py-2 px-4 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                        Register
                    </button>
                </div>
            </form>
            
            <div class="text-center">
                <p class="text-sm text-gray-600">
                    <?php if ($userType === 'employer'): ?>
                        Looking for a job? <a href="register.php?type=applicant" class="font-medium text-blue-600 hover:text-blue-500">Register as an applicant</a>
                    <?php else: ?>
                        Hiring? <a href="register.php?type=employer" class="font-medium text-blue-600 hover:text-blue-500">Register as an employer</a>
                    <?php endif; ?>
                </p>
            </div>
        </div>
    </div>
</body>
</html>
