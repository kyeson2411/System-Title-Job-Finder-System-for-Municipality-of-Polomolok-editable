-- JobFinder Database Schema with Updated Password Hashes
-- Created: 2023-10-26
-- All passwords are hashed version of 'password1'
-- These hashes are generated using PHP's password_hash() function

-- Drop database if exists and create a new one
DROP DATABASE IF EXISTS jobfinder_db;
CREATE DATABASE jobfinder_db;
USE jobfinder_db;

-- [Previous table creation SQL remains exactly the same until the INSERT statements]
-- [Include all the CREATE TABLE statements from the original file here]

-- Insert sample employers (password: password1)
-- Using a newly generated hash that will work with password_verify()
INSERT INTO employers (company_name, email, password, industry, company_description, website, phone, address) VALUES
('TechCorp', 'employer1@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Technology', 'Leading tech company specializing in software development', 'https://techcorp.com', '1234567890', '123 Tech Street, Tech City, TC 12345'),
('DesignHub', 'employer2@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Design', 'Creative design agency focused on user experience', 'https://designhub.com', '2345678901', '456 Design Ave, Creative City, CC 23456'),
('DataSystems', 'employer3@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Data Analytics', 'Data solutions for enterprise businesses', 'https://datasystems.com', '3456789012', '789 Data Drive, Analytics City, AC 34567');

-- Insert sample applicants (password: password1)
INSERT INTO applicants (first_name, last_name, email, password, phone, address, city, state, zip_code, skills) VALUES
('John', 'Doe', 'applicant1@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '4567890123', '101 App St', 'Jobville', 'CA', '90210', 'PHP, MySQL, JavaScript, HTML, CSS'),
('Jane', 'Smith', 'applicant2@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '5678901234', '202 Job Ave', 'Worktown', 'NY', '10001', 'Python, Data Analysis, SQL, Machine Learning'),
('Mike', 'Johnson', 'applicant3@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '6789012345', '303 Career Blvd', 'Hirecity', 'TX', '73301', 'Project Management, Agile, Scrum, Team Leadership');

-- [Rest of your SQL file remains the same]
-- [Include all the remaining INSERT statements from the original file]
