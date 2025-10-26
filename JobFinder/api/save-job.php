<?php
header('Content-Type: application/json');
session_start();

// Check if user is logged in and is an applicant
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'applicant') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

require_once __DIR__ . '/../config/database.php';

$jobId = $_GET['job_id'] ?? null;
$action = $_GET['action'] ?? ''; // 'save' or 'unsave'

if (!$jobId || !in_array($action, ['save', 'unsave'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit();
}

try {
    if ($action === 'save') {
        // Check if already saved
        $stmt = $pdo->prepare("SELECT id FROM saved_jobs WHERE job_id = ? AND applicant_id = ?");
        $stmt->execute([$jobId, $_SESSION['user_id']]);
        
        if (!$stmt->fetch()) {
            // Not saved yet, save it
            $stmt = $pdo->prepare("INSERT INTO saved_jobs (job_id, applicant_id) VALUES (?, ?)");
            $stmt->execute([$jobId, $_SESSION['user_id']]);
        }
        
        echo json_encode(['success' => true, 'action' => 'saved']);
    } else {
        // Unsave the job
        $stmt = $pdo->prepare("DELETE FROM saved_jobs WHERE job_id = ? AND applicant_id = ?");
        $stmt->execute([$jobId, $_SESSION['user_id']]);
        
        echo json_encode(['success' => true, 'action' => 'unsaved']);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
