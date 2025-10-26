<?php
session_start();
require_once __DIR__ . '/config/database.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JobFinder - Find Your Dream Job</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <!-- Navigation -->
    <nav class="bg-blue-600 text-white p-4">
        <div class="container mx-auto flex justify-between items-center">
            <a href="index.php" class="text-2xl font-bold">JobFinder</a>
            <div class="space-x-4">
                <a href="auth/login.php" class="hover:bg-blue-700 px-4 py-2 rounded">Login</a>
                <a href="auth/register.php" class="bg-white text-blue-600 px-4 py-2 rounded hover:bg-gray-100">Register</a>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <div class="bg-blue-700 text-white py-20">
        <div class="container mx-auto text-center">
            <h1 class="text-5xl font-bold mb-4">Find Your Dream Job Today</h1>
            <p class="text-xl mb-8">Join thousands of companies and candidates in the best job platform</p>
            <div class="flex justify-center space-x-4">
                <a href="auth/register.php?type=applicant" class="bg-white text-blue-700 px-8 py-3 rounded-lg font-semibold hover:bg-gray-100">I'm Looking for a Job</a>
                <a href="auth/register.php?type=employer" class="bg-transparent border-2 border-white text-white px-8 py-3 rounded-lg font-semibold hover:bg-blue-600">I'm Hiring</a>
            </div>
        </div>
    </div>

    <!-- Featured Jobs Section -->
    <div class="container mx-auto my-16 px-4">
        <h2 class="text-3xl font-bold text-center mb-8">Featured Jobs</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6" id="featured-jobs">
            <!-- Jobs will be loaded here via JavaScript -->
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-8">
        <div class="container mx-auto px-4">
            <div class="flex flex-col md:flex-row justify-between items-center">
                <div class="mb-4 md:mb-0">
                    <h3 class="text-xl font-bold">JobFinder</h3>
                    <p class="text-gray-400">Connecting talent with opportunity</p>
                </div>
                <div class="flex space-x-6">
                    <a href="#" class="hover:text-blue-400">About Us</a>
                    <a href="#" class="hover:text-blue-400">Contact</a>
                    <a href="#" class="hover:text-blue-400">Privacy Policy</a>
                    <a href="#" class="hover:text-blue-400">Terms of Service</a>
                </div>
            </div>
            <div class="border-t border-gray-700 mt-8 pt-8 text-center text-gray-400">
                <p>&copy; <?php echo date('Y'); ?> JobFinder. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script>
        // Load featured jobs
        document.addEventListener('DOMContentLoaded', function() {
            // This would be replaced with an actual API call in a real application
            const jobs = [
                { title: 'Senior Web Developer', company: 'Tech Corp', location: 'Remote', type: 'Full-time' },
                { title: 'UX/UI Designer', company: 'Design Studio', location: 'New York, NY', type: 'Contract' },
                { title: 'Marketing Manager', company: 'Digital Agency', location: 'San Francisco, CA', type: 'Full-time' }
            ];

            const jobsContainer = document.getElementById('featured-jobs');
            
            jobs.forEach(job => {
                const jobElement = document.createElement('div');
                jobElement.className = 'bg-white rounded-lg shadow-md p-6 hover:shadow-lg transition-shadow';
                jobElement.innerHTML = `
                    <h3 class="text-xl font-semibold mb-2">${job.title}</h3>
                    <p class="text-gray-600 mb-2">${job.company}</p>
                    <div class="flex justify-between items-center text-sm text-gray-500">
                        <span>${job.location}</span>
                        <span class="bg-blue-100 text-blue-800 text-xs px-2 py-1 rounded">${job.type}</span>
                    </div>
                    <a href="jobs/view.php?id=1" class="block mt-4 text-blue-600 hover:underline">View Details</a>
                `;
                jobsContainer.appendChild(jobElement);
            });
        });
    </script>
</body>
</html>
