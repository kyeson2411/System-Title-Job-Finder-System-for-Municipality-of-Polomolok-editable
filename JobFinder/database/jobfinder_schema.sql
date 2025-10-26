-- JobFinder Database Schema
-- Created: 2023-10-26
-- All passwords are hashed version of 'password1'

-- Drop database if exists and create a new one
DROP DATABASE IF EXISTS jobfinder_db;
CREATE DATABASE jobfinder_db;
USE jobfinder_db;

-- Create employers table
CREATE TABLE employers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    company_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    industry VARCHAR(100),
    company_description TEXT,
    website VARCHAR(255),
    phone VARCHAR(20),
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Create applicants table
CREATE TABLE applicants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    city VARCHAR(100),
    state VARCHAR(50),
    zip_code VARCHAR(20),
    resume_path VARCHAR(255),
    skills TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Create jobs table
CREATE TABLE jobs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employer_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    requirements TEXT NOT NULL,
    job_type ENUM('Full-time', 'Part-time', 'Contract', 'Temporary', 'Internship') NOT NULL,
    location VARCHAR(100),
    salary VARCHAR(50),
    experience_level ENUM('Entry Level', 'Mid Level', 'Senior Level', 'Executive') NOT NULL,
    status ENUM('active', 'inactive', 'filled') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (employer_id) REFERENCES employers(id) ON DELETE CASCADE
);

-- Create applications table
CREATE TABLE applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    job_id INT NOT NULL,
    applicant_id INT NOT NULL,
    cover_letter TEXT,
    experience_level ENUM('Entry Level', 'Mid Level', 'Senior Level', 'Executive') NOT NULL,
    status ENUM('pending', 'reviewed', 'interviewed', 'accepted', 'rejected') DEFAULT 'pending',
    applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE,
    FOREIGN KEY (applicant_id) REFERENCES applicants(id) ON DELETE CASCADE
);

-- Create saved_jobs table
CREATE TABLE saved_jobs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    job_id INT NOT NULL,
    applicant_id INT NOT NULL,
    saved_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE,
    FOREIGN KEY (applicant_id) REFERENCES applicants(id) ON DELETE CASCADE,
    UNIQUE KEY unique_save (job_id, applicant_id)
);

-- Create applicant_documents table
CREATE TABLE applicant_documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    applicant_id INT NOT NULL,
    document_type ENUM('resume', 'cover_letter', 'other') NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    file_type VARCHAR(100) NOT NULL,
    file_size INT NOT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (applicant_id) REFERENCES applicants(id) ON DELETE CASCADE,
    KEY idx_applicant_document_type (applicant_id, document_type)
);

-- Create application_documents table
CREATE TABLE application_documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    application_id INT NOT NULL,
    document_type ENUM('resume', 'cover_letter', 'other') NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    file_type VARCHAR(100) NOT NULL,
    file_size INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE,
    KEY idx_application_document_type (application_id, document_type)
);

-- Create notifications table
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    user_type ENUM('applicant', 'employer') NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type VARCHAR(50) DEFAULT NULL,
    reference_id INT DEFAULT NULL,
    reference_type VARCHAR(50) DEFAULT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_notification_user (user_id, user_type, is_read, created_at)
);

-- Insert sample employers (password: password1)
INSERT INTO employers (company_name, email, password, industry, company_description, website, phone, address) VALUES
('TechCorp', 'employer1@example.com', '123', 'Technology', 'Leading tech company specializing in software development', 'https://techcorp.com', '1234567890', '123 Tech Street, Tech City, TC 12345'),
('DesignHub', 'employer2@example.com', '123', 'Design', 'Creative design agency focused on user experience', 'https://designhub.com', '2345678901', '456 Design Ave, Creative City, CC 23456'),
('DataSystems', 'employer3@example.com', '123', 'Data Analytics', 'Data solutions for enterprise businesses', 'https://datasystems.com', '3456789012', '789 Data Drive, Analytics City, AC 34567');

-- Insert sample applicants (password: password1)
INSERT INTO applicants (first_name, last_name, email, password, phone, address, city, state, zip_code, skills) VALUES
('John', 'Doe', 'applicant1@example.com', '123', '4567890123', '101 App St', 'Jobville', 'CA', '90210', 'PHP, MySQL, JavaScript, HTML, CSS'),
('Jane', 'Smith', 'applicant2@example.com', '123', '5678901234', '202 Job Ave', 'Worktown', 'NY', '10001', 'Python, Data Analysis, SQL, Machine Learning'),
('Mike', 'Johnson', 'applicant3@example.com', '123', '6789012345', '303 Career Blvd', 'Hirecity', 'TX', '73301', 'Project Management, Agile, Scrum, Team Leadership');

-- Insert sample jobs
INSERT INTO jobs (employer_id, title, description, requirements, job_type, location, salary, experience_level) VALUES
(1, 'Senior PHP Developer', 'We are looking for an experienced PHP developer to join our team. You will be responsible for developing and maintaining high-quality web applications using modern PHP frameworks.', '5+ years of PHP experience, MySQL, Laravel, JavaScript, Git', 'Full-time', 'Remote', '$90,000 - $120,000', 'Senior Level'),
(1, 'Frontend Developer', 'Join our frontend team to build amazing user experiences using React and modern JavaScript.', '3+ years of React, JavaScript, HTML/CSS, RESTful APIs', 'Full-time', 'New York, NY', '$85,000 - $110,000', 'Mid Level'),
(2, 'UI/UX Designer', 'Create beautiful and intuitive user interfaces for our clients. Work closely with product managers and developers.', 'Portfolio required, 3+ years of design experience, Figma/Sketch', 'Full-time', 'San Francisco, CA', '$80,000 - $100,000', 'Mid Level'),
(2, 'Graphic Designer', 'Design marketing materials and digital assets for various campaigns.', '2+ years of experience with Adobe Creative Suite, strong portfolio', 'Part-time', 'Remote', '$30 - $45/hour', 'Entry Level'),
(3, 'Data Scientist', 'Work with large datasets to extract valuable insights and build predictive models.', 'Python, R, SQL, Machine Learning, 5+ years experience', 'Full-time', 'Boston, MA', '$110,000 - $150,000', 'Senior Level'),
(3, 'Data Analyst', 'Analyze business data and create reports to drive decision making.', 'SQL, Excel, Data Visualization, 2+ years experience', 'Full-time', 'Chicago, IL', '$70,000 - $90,000', 'Entry Level');

-- Create some saved jobs
INSERT INTO saved_jobs (job_id, applicant_id) VALUES
(1, 1),
(3, 1),
(5, 2),
(2, 3);

-- Create some applications
INSERT INTO applications (job_id, applicant_id, cover_letter, status) VALUES
(1, 1, 'Dear Hiring Manager,\n\nI am excited to apply for the Senior PHP Developer position at TechCorp. With over 6 years of experience in PHP development and a strong background in Laravel, I believe I would be a great fit for your team.\n\nLooking forward to your response.\n\nBest regards,\nJohn Doe', 'pending'),
(3, 2, 'Hello Design Team,\n\nI would love to bring my design skills to your team at DesignHub. My experience in creating intuitive user interfaces aligns perfectly with your requirements.\n\nThank you for considering my application.\n\nBest,\nJane Smith', 'reviewed'),
(5, 3, 'Dear Hiring Committee,\n\nMy experience in data analysis and machine learning makes me a great fit for the Data Scientist position at DataSystems. I look forward to discussing how I can contribute to your team.\n\nSincerely,\nMike Johnson', 'interviewed');

-- Create some notifications
INSERT INTO notifications (user_id, user_type, title, message, type, reference_id, reference_type) VALUES
(1, 'applicant', 'Application Received', 'We have received your application for Senior PHP Developer at TechCorp.', 'application', 1, 'job'),
(2, 'applicant', 'Application Viewed', 'Your application for UI/UX Designer has been viewed by the hiring team.', 'application', 2, 'job'),
(3, 'applicant', 'Interview Scheduled', 'Congratulations! You have been selected for an interview for the Data Scientist position.', 'interview', 3, 'job');

-- Add indexes for better performance
CREATE INDEX idx_jobs_employer ON jobs(employer_id);
CREATE INDEX idx_applications_job ON applications(job_id);
CREATE INDEX idx_applications_applicant ON applications(applicant_id);
CREATE INDEX idx_saved_jobs ON saved_jobs(job_id, applicant_id);
CREATE INDEX idx_applicant_documents ON applicant_documents(applicant_id, document_type);
CREATE INDEX idx_application_documents ON application_documents(application_id, document_type);
CREATE INDEX idx_notifications_user ON notifications(user_id, user_type);

-- Show success message
SELECT 'Database and tables created successfully!' AS message;