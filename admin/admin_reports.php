<?php
require_once '../config/database.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$currentUser = getCurrentUser($pdo);

if (!$currentUser) {
    header("Location: ../auth/login.php");
    exit();
}

if (!isAdmin($pdo)) {
    header("Location: ../index.php");
    exit();
}

// Debug: Check if we can connect to database
error_log("Admin Reports: User ID " . ($currentUser['id'] ?? 'unknown') . " accessing reports");

// Get reports with filters
$status = $_GET['status'] ?? 'pending';
$type = $_GET['type'] ?? 'all';
$limit = 50;

// First, let's check if post_reports table exists
try {
    $checkTable = $pdo->query("SHOW TABLES LIKE 'post_reports'");
    $tableExists = $checkTable->fetch();
    
    if (!$tableExists) {
        // Create the table if it doesn't exist
        $createTableSQL = "
            CREATE TABLE post_reports (
                id INT AUTO_INCREMENT PRIMARY KEY,
                reporter_id INT NOT NULL,
                post_id INT NOT NULL,
                reason TEXT NOT NULL,
                description TEXT,
                report_type VARCHAR(50) NOT NULL,
                status ENUM('pending', 'reviewed', 'resolved', 'dismissed') DEFAULT 'pending',
                admin_notes TEXT,
                admin_action VARCHAR(50),
                reviewed_by INT,
                reviewed_at TIMESTAMP NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )
        ";
        $pdo->exec($createTableSQL);
        error_log("Created post_reports table");
    }
} catch (PDOException $e) {
    error_log("Table check error: " . $e->getMessage());
}

// Build base query with proper error handling
$reports = [];
try {
    // First, let's see what's in the table
    $testQuery = "SELECT COUNT(*) as count FROM post_reports";
    $testStmt = $pdo->query($testQuery);
    $testResult = $testStmt->fetch();
    error_log("Total reports in database: " . ($testResult['count'] ?? 0));
    
    // Build the main query
    $query = "
        SELECT 
            r.*,
            reporter.full_name as reporter_name,
            reporter.username as reporter_username,
            reporter.profile_pic as reporter_avatar,
            post_user.full_name as post_author_name,
            post_user.username as post_author_username,
            p.content as post_content,
            p.media_type,
            p.image,
            p.video,
            p.user_id as post_author_id,
            u_admin.full_name as admin_name
        FROM post_reports r
        LEFT JOIN users reporter ON r.reporter_id = reporter.id
        LEFT JOIN posts p ON r.post_id = p.id
        LEFT JOIN users post_user ON p.user_id = post_user.id
        LEFT JOIN users u_admin ON r.reviewed_by = u_admin.id
    ";
    
    $whereConditions = [];
    $params = [];
    
    if ($status !== 'all') {
        $whereConditions[] = "r.status = ?";
        $params[] = $status;
    }
    
    if ($type !== 'all') {
        $whereConditions[] = "r.report_type = ?";
        $params[] = $type;
    }
    
    if (!empty($whereConditions)) {
        $query .= " WHERE " . implode(" AND ", $whereConditions);
    }
    
    $query .= " ORDER BY r.created_at DESC LIMIT " . (int)$limit;
    
    error_log("Executing query: " . substr($query, 0, 200) . "...");
    error_log("Params: " . json_encode($params));
    
    $stmt = $pdo->prepare($query);
    if (!empty($params)) {
        $stmt->execute($params);
    } else {
        $stmt->execute();
    }
    
    $reports = $stmt->fetchAll();
    error_log("Fetched " . count($reports) . " reports");
    
    // Debug: Show first report if exists
    if (!empty($reports)) {
        error_log("First report sample: " . json_encode($reports[0]));
    }
    
} catch (PDOException $e) {
    error_log("Reports query error: " . $e->getMessage());
    $reports = [];
}

// Get stats
try {
    // Total reports
    $totalQuery = "SELECT COUNT(*) as total FROM post_reports";
    $stmt = $pdo->query($totalQuery);
    $total = $stmt->fetch()['total'] ?? 0;
    
    // Pending reports
    $pendingQuery = "SELECT COUNT(*) as pending FROM post_reports WHERE status = 'pending'";
    $stmt = $pdo->query($pendingQuery);
    $pending = $stmt->fetch()['pending'] ?? 0;
    
    // Reviewed reports
    $reviewedQuery = "SELECT COUNT(*) as reviewed FROM post_reports WHERE status = 'reviewed'";
    $stmt = $pdo->query($reviewedQuery);
    $reviewed = $stmt->fetch()['reviewed'] ?? 0;
    
    // Resolved reports
    $resolvedQuery = "SELECT COUNT(*) as resolved FROM post_reports WHERE status = 'resolved'";
    $stmt = $pdo->query($resolvedQuery);
    $resolved = $stmt->fetch()['resolved'] ?? 0;
    
    // Dismissed reports
    $dismissedQuery = "SELECT COUNT(*) as dismissed FROM post_reports WHERE status = 'dismissed'";
    $stmt = $pdo->query($dismissedQuery);
    $dismissed = $stmt->fetch()['dismissed'] ?? 0;
    
    $stats = [
        'total' => $total,
        'pending' => $pending,
        'reviewed' => $reviewed,
        'resolved' => $resolved,
        'dismissed' => $dismissed
    ];
    
    error_log("Stats: " . json_encode($stats));
    
} catch (PDOException $e) {
    error_log("Stats query error: " . $e->getMessage());
    $stats = [
        'total' => 0,
        'pending' => 0,
        'reviewed' => 0,
        'resolved' => 0,
        'dismissed' => 0
    ];
}

// Handle admin actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        $reportId = $_POST['report_id'] ?? 0;
        
        error_log("Admin action: $action on report $reportId");
        
        try {
            switch ($action) {
                case 'review':
                    $stmt = $pdo->prepare("
                        UPDATE post_reports 
                        SET status = 'reviewed', reviewed_by = :admin_id, reviewed_at = NOW() 
                        WHERE id = :report_id
                    ");
                    $stmt->execute([
                        ':admin_id' => $currentUser['id'],
                        ':report_id' => $reportId
                    ]);
                    $_SESSION['success'] = "Report marked as reviewed!";
                    break;
                    
                case 'resolve':
                    $notes = $_POST['notes'] ?? '';
                    $stmt = $pdo->prepare("
                        UPDATE post_reports 
                        SET status = 'resolved', admin_notes = :notes, 
                            reviewed_by = :admin_id, reviewed_at = NOW() 
                        WHERE id = :report_id
                    ");
                    $stmt->execute([
                        ':notes' => $notes,
                        ':admin_id' => $currentUser['id'],
                        ':report_id' => $reportId
                    ]);
                    $_SESSION['success'] = "Report resolved successfully!";
                    break;
                    
                case 'dismiss':
                    $stmt = $pdo->prepare("
                        UPDATE post_reports 
                        SET status = 'dismissed', reviewed_by = :admin_id, reviewed_at = NOW() 
                        WHERE id = :report_id
                    ");
                    $stmt->execute([
                        ':admin_id' => $currentUser['id'],
                        ':report_id' => $reportId
                    ]);
                    $_SESSION['success'] = "Report dismissed!";
                    break;
                    
                case 'delete_post':
                    $postId = $_POST['post_id'] ?? 0;
                    if ($postId > 0) {
                        // Get report info
                        $stmt = $pdo->prepare("SELECT * FROM post_reports WHERE id = :report_id");
                        $stmt->execute([':report_id' => $reportId]);
                        $report = $stmt->fetch();
                        
                        if ($report) {
                            // Delete the post
                            $stmt = $pdo->prepare("DELETE FROM posts WHERE id = :post_id");
                            $stmt->execute([':post_id' => $postId]);
                            
                            // Mark report as resolved
                            $stmt = $pdo->prepare("
                                UPDATE post_reports 
                                SET status = 'resolved', admin_action = 'post_deleted',
                                    admin_notes = CONCAT(COALESCE(admin_notes, ''), '\nPost deleted by admin'),
                                    reviewed_by = :admin_id, reviewed_at = NOW()
                                WHERE id = :report_id
                            ");
                            $stmt->execute([
                                ':admin_id' => $currentUser['id'],
                                ':report_id' => $reportId
                            ]);
                            $_SESSION['success'] = "Post deleted and report resolved!";
                        }
                    }
                    break;
                    
                case 'test_insert':
                    // Test function to insert a sample report
                    $stmt = $pdo->prepare("
                        INSERT INTO post_reports (reporter_id, post_id, reason, description, report_type, status)
                        VALUES (:reporter_id, :post_id, :reason, :description, :report_type, 'pending')
                    ");
                    $stmt->execute([
                        ':reporter_id' => $currentUser['id'],
                        ':post_id' => 1,
                        ':reason' => 'Test Report',
                        ':description' => 'This is a test report inserted via admin panel',
                        ':report_type' => 'other'
                    ]);
                    $_SESSION['success'] = "Test report inserted successfully!";
                    break;
            }
            
            header("Location: admin_reports.php?status=" . urlencode($status));
            exit();
            
        } catch (PDOException $e) {
            error_log("Admin action error: " . $e->getMessage());
            $_SESSION['error'] = "Error: " . $e->getMessage();
            header("Location: admin_reports.php?status=" . urlencode($status));
            exit();
        }
    }
}

// Show messages
$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success']);
unset($_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Management - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        :root {
            --primary: #ff4500;
            --secondary: #ff8c00;
            --dark: #1a1a1a;
            --light: #f5f5f5;
            --gray: #e0e0e0;
            --dark-gray: #333;
            --success: #28a745;
            --danger: #dc3545;
            --warning: #ffc107;
            --info: #17a2b8;
        }

        body {
            background-color: #f8f9fa;
            color: var(--dark);
            padding: 20px;
        }

        .admin-container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .admin-header {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }

        .admin-title {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 10px;
            background: linear-gradient(to right, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .admin-subtitle {
            color: var(--dark-gray);
            font-size: 16px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            text-align: center;
            cursor: pointer;
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card.total { border-top: 4px solid var(--info); }
        .stat-card.pending { border-top: 4px solid var(--warning); }
        .stat-card.reviewed { border-top: 4px solid var(--info); }
        .stat-card.resolved { border-top: 4px solid var(--success); }
        .stat-card.dismissed { border-top: 4px solid #6c757d; }

        .stat-value {
            font-size: 36px;
            font-weight: 700;
            display: block;
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 14px;
            color: var(--dark-gray);
            font-weight: 500;
        }

        .filters {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }

        .filter-row {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            align-items: center;
        }

        .filter-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .filter-label {
            font-weight: 500;
            color: var(--dark);
        }

        .filter-select {
            padding: 8px 15px;
            border: 2px solid var(--gray);
            border-radius: 8px;
            font-size: 14px;
            min-width: 150px;
        }

        .btn-filter {
            padding: 8px 20px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-filter:hover {
            background: #e03e00;
        }

        .reports-list {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .report-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }

        .report-header {
            padding: 20px;
            background: #f8f9fa;
            border-bottom: 1px solid var(--gray);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .report-info {
            display: flex;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            overflow: hidden;
        }

        .user-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .user-info {
            display: flex;
            flex-direction: column;
        }

        .user-name {
            font-weight: 500;
            color: var(--dark);
        }

        .user-username {
            font-size: 13px;
            color: var(--dark-gray);
        }

        .report-meta {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: center;
        }

        .report-type {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            background: rgba(0,0,0,0.1);
        }

        .report-time {
            font-size: 13px;
            color: var(--dark-gray);
        }

        .report-status {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            color: white;
        }

        .status-pending { background: var(--warning); }
        .status-reviewed { background: var(--info); }
        .status-resolved { background: var(--success); }
        .status-dismissed { background: #6c757d; }

        .report-body {
            padding: 20px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }

        @media (max-width: 768px) {
            .report-body {
                grid-template-columns: 1fr;
            }
        }

        .report-details {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .detail-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .detail-label {
            font-size: 12px;
            color: var(--dark-gray);
            font-weight: 500;
        }

        .detail-value {
            font-size: 14px;
            color: var(--dark);
        }

        .post-preview {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            border: 1px solid var(--gray);
        }

        .post-content {
            margin-bottom: 15px;
            line-height: 1.5;
            max-height: 100px;
            overflow-y: auto;
        }

        .post-media {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .media-preview {
            width: 80px;
            height: 80px;
            border-radius: 8px;
            overflow: hidden;
            cursor: pointer;
        }

        .media-preview img,
        .media-preview video {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .report-actions {
            padding: 20px;
            background: #f8f9fa;
            border-top: 1px solid var(--gray);
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .action-btn {
            padding: 8px 16px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }

        .btn-view {
            background: var(--info);
            color: white;
        }

        .btn-view:hover {
            background: #138496;
        }

        .btn-review {
            background: #6c757d;
            color: white;
        }

        .btn-review:hover {
            background: #545b62;
        }

        .btn-resolve {
            background: var(--success);
            color: white;
        }

        .btn-resolve:hover {
            background: #218838;
        }

        .btn-dismiss {
            background: var(--warning);
            color: white;
        }

        .btn-dismiss:hover {
            background: #e0a800;
        }

        .btn-delete {
            background: var(--danger);
            color: white;
        }

        .btn-delete:hover {
            background: #c82333;
        }

        .action-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .modal-content {
            background: white;
            border-radius: 15px;
            padding: 30px;
            max-width: 500px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-title {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 20px;
            color: var(--dark);
        }

        .modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 30px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background: #e03e00;
        }

        .btn-secondary {
            background: var(--gray);
            color: var(--dark);
        }

        .btn-secondary:hover {
            background: #d0d0d0;
        }

        .btn-danger {
            background: var(--danger);
            color: white;
        }

        .btn-danger:hover {
            background: #c82333;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark);
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid var(--gray);
            border-radius: 8px;
            font-size: 14px;
        }

        .form-textarea {
            min-height: 100px;
            resize: vertical;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }

        .empty-icon {
            font-size: 64px;
            color: var(--gray);
            margin-bottom: 20px;
        }

        .empty-title {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 10px;
            color: var(--dark);
        }

        .empty-text {
            color: var(--dark-gray);
            margin-bottom: 20px;
        }

          .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
            animation: slideIn 0.3s ease;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        @keyframes slideIn {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
    </style>
</head>
<body>
        <div class="admin-container">
        <!-- Success/Error Messages -->
        <?php if ($success): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
        </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
        </div>
        <?php endif; ?>
        
        <!-- Header -->
        <div class="admin-header">
            <h1 class="admin-title">Report Management</h1>
            <p class="admin-subtitle">
                <?php 
                $statusText = $status === 'all' ? 'All' : ucfirst($status);
                echo "Showing $statusText Reports (" . count($reports) . " found)";
                ?>
            </p>
        </div>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card total" onclick="filterReports('all')">
                <span class="stat-value"><?php echo $stats['total']; ?></span>
                <span class="stat-label">Total Reports</span>
            </div>
            <div class="stat-card pending" onclick="filterReports('pending')">
                <span class="stat-value"><?php echo $stats['pending']; ?></span>
                <span class="stat-label">Pending Review</span>
            </div>
            <div class="stat-card reviewed" onclick="filterReports('reviewed')">
                <span class="stat-value"><?php echo $stats['reviewed']; ?></span>
                <span class="stat-label">Under Review</span>
            </div>
            <div class="stat-card resolved" onclick="filterReports('resolved')">
                <span class="stat-value"><?php echo $stats['resolved']; ?></span>
                <span class="stat-label">Resolved</span>
            </div>
            <div class="stat-card dismissed" onclick="filterReports('dismissed')">
                <span class="stat-value"><?php echo $stats['dismissed']; ?></span>
                <span class="stat-label">Dismissed</span>
            </div>
        </div>

        <!-- Filters -->
        <div class="filters">
            <form method="GET" class="filter-row">
                <div class="filter-group">
                    <span class="filter-label">Status:</span>
                    <select name="status" class="filter-select" onchange="this.form.submit()">
                        <option value="all" <?php echo $status == 'all' ? 'selected' : ''; ?>>All Status</option>
                        <option value="pending" <?php echo $status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="reviewed" <?php echo $status == 'reviewed' ? 'selected' : ''; ?>>Reviewed</option>
                        <option value="resolved" <?php echo $status == 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                        <option value="dismissed" <?php echo $status == 'dismissed' ? 'selected' : ''; ?>>Dismissed</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <span class="filter-label">Type:</span>
                    <select name="type" class="filter-select" onchange="this.form.submit()">
                        <option value="all" <?php echo $type == 'all' ? 'selected' : ''; ?>>All Types</option>
                        <option value="spam" <?php echo $type == 'spam' ? 'selected' : ''; ?>>Spam</option>
                        <option value="inappropriate" <?php echo $type == 'inappropriate' ? 'selected' : ''; ?>>Inappropriate</option>
                        <option value="violence" <?php echo $type == 'violence' ? 'selected' : ''; ?>>Violence</option>
                        <option value="hate_speech" <?php echo $type == 'hate_speech' ? 'selected' : ''; ?>>Hate Speech</option>
                        <option value="harassment" <?php echo $type == 'harassment' ? 'selected' : ''; ?>>Harassment</option>
                        <option value="copyright" <?php echo $type == 'copyright' ? 'selected' : ''; ?>>Copyright</option>
                        <option value="other" <?php echo $type == 'other' ? 'selected' : ''; ?>>Other</option>
                    </select>
                </div>
                
                <button type="submit" class="btn-filter">
                    <i class="fas fa-filter"></i> Apply Filters
                </button>
            </form>
        </div>

        <!-- Reports List -->
        <div class="reports-list">
            <?php if (empty($reports)): ?>
                <div class="empty-state">
                    <div class="empty-icon">
                        <i class="fas fa-flag"></i>
                    </div>
                    <h3 class="empty-title">No Reports Found</h3>
                    <p class="empty-text">There are no reports with the selected filters.</p>
                    <a href="admin_reports.php" class="btn btn-primary">
                        <i class="fas fa-redo"></i> Reset Filters
                    </a>
                </div>
            <?php else: ?>
                <?php foreach ($reports as $report): ?>
                <div class="report-card" id="report-<?php echo $report['id']; ?>">
                    <!-- Report Header -->
                    <div class="report-header">
                        <div class="report-info">
                            <div class="user-avatar">
                                <?php $avatar = !empty($report['reporter_avatar']) ? $report['reporter_avatar'] : 'default_profile.jpg'; ?>
                                <img src="../uploads/profile/<?php echo htmlspecialchars($avatar); ?>" 
                                     alt="<?php echo htmlspecialchars($report['reporter_name'] ?? 'Unknown User'); ?>">
                            </div>
                            <div class="user-info">
                                <div class="user-name">
                                    <?php echo htmlspecialchars($report['reporter_name'] ?? 'Unknown User'); ?>
                                </div>
                                <div class="user-username">
                                    @<?php echo htmlspecialchars($report['reporter_username'] ?? 'unknown'); ?>
                                </div>
                            </div>
                            <div class="report-meta">
                                <span class="report-type">
                                    <?php 
                                    $reportType = $report['report_type'] ?? 'other';
                                    echo ucfirst(str_replace('_', ' ', $reportType)); 
                                    ?>
                                </span>
                                <span class="report-time">
                                    <?php echo date('M j, Y g:i A', strtotime($report['created_at'])); ?>
                                </span>
                            </div>
                        </div>
                        <span class="report-status status-<?php echo $report['status']; ?>">
                            <?php echo ucfirst($report['status']); ?>
                        </span>
                    </div>

                    <!-- Report Body -->
                    <div class="report-body">
                        <!-- Report Details -->
                        <div class="report-details">
                            <div class="detail-group">
                                <span class="detail-label">Reason for Report</span>
                                <span class="detail-value"><?php echo htmlspecialchars($report['reason'] ?? 'No reason provided'); ?></span>
                            </div>
                            
                            <?php if (!empty($report['description'])): ?>
                            <div class="detail-group">
                                <span class="detail-label">Additional Details</span>
                                <span class="detail-value"><?php echo nl2br(htmlspecialchars($report['description'])); ?></span>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($report['post_author_name'])): ?>
                            <div class="detail-group">
                                <span class="detail-label">Reported Content Author</span>
                                <span class="detail-value">
                                    <?php echo htmlspecialchars($report['post_author_name']); ?>
                                    (@<?php echo htmlspecialchars($report['post_author_username']); ?>)
                                </span>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($report['admin_notes'])): ?>
                            <div class="detail-group">
                                <span class="detail-label">Admin Notes</span>
                                <span class="detail-value"><?php echo nl2br(htmlspecialchars($report['admin_notes'])); ?></span>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($report['reviewed_by']): ?>
                            <div class="detail-group">
                                <span class="detail-label">Reviewed By</span>
                                <span class="detail-value">
                                    <?php echo htmlspecialchars($report['admin_name']); ?>
                                    on <?php echo date('M j, Y g:i A', strtotime($report['reviewed_at'])); ?>
                                </span>
                            </div>
                            <?php endif; ?>
                        </div>

                        <!-- Post Preview -->
                        <div class="post-preview">
                            <?php if (!empty($report['post_content'])): ?>
                            <div class="post-content">
                                <?php echo nl2br(htmlspecialchars(substr($report['post_content'], 0, 200))); ?>
                                <?php if (strlen($report['post_content']) > 200): ?>...<?php endif; ?>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($report['media_type'] === 'image' && !empty($report['image'])): ?>
                            <div class="post-media">
                                <div class="media-preview" onclick="previewMedia('../uploads/posts/<?php echo $report['image']; ?>', 'image')">
                                    <img src="../uploads/posts/<?php echo $report['image']; ?>" alt="Post Image">
                                </div>
                            </div>
                            <?php elseif ($report['media_type'] === 'video' && !empty($report['video'])): ?>
                            <div class="post-media">
                                <div class="media-preview" onclick="previewMedia('../uploads/posts/<?php echo $report['video']; ?>', 'video')">
                                    <video>
                                        <source src="../uploads/posts/<?php echo $report['video']; ?>" type="video/mp4">
                                    </video>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Report Actions -->
                    <div class="report-actions">
                        <?php if ($report['status'] === 'pending'): ?>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="review">
                            <input type="hidden" name="report_id" value="<?php echo $report['id']; ?>">
                            <button type="submit" class="action-btn btn-review">
                                <i class="fas fa-eye"></i> Mark as Reviewed
                            </button>
                        </form>
                        
                        <button class="action-btn btn-resolve" onclick="openResolveModal(<?php echo $report['id']; ?>)">
                            <i class="fas fa-check"></i> Resolve Report
                        </button>
                        
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="dismiss">
                            <input type="hidden" name="report_id" value="<?php echo $report['id']; ?>">
                            <button type="submit" class="action-btn btn-dismiss" onclick="return confirm('Dismiss this report?')">
                                <i class="fas fa-times"></i> Dismiss Report
                            </button>
                        </form>
                        
                        <?php if (!empty($report['post_id'])): ?>
                        <button class="action-btn btn-delete" onclick="openDeleteModal(<?php echo $report['id']; ?>, <?php echo $report['post_id']; ?>)">
                            <i class="fas fa-trash"></i> Delete Post
                        </button>
                        <?php endif; ?>
                        
                        <?php elseif ($report['status'] === 'reviewed'): ?>
                        <button class="action-btn btn-resolve" onclick="openResolveModal(<?php echo $report['id']; ?>)">
                            <i class="fas fa-check"></i> Resolve Report
                        </button>
                        
                        <?php if (!empty($report['post_id'])): ?>
                        <button class="action-btn btn-delete" onclick="openDeleteModal(<?php echo $report['id']; ?>, <?php echo $report['post_id']; ?>)">
                            <i class="fas fa-trash"></i> Delete Post
                        </button>
                        <?php endif; ?>
                        <?php endif; ?>
                        
                        <?php if ($report['status'] === 'resolved' || $report['status'] === 'dismissed'): ?>
                        <span style="color: var(--dark-gray); font-size: 14px;">
                            This report has been <?php echo $report['status']; ?>.
                        </span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Resolve Modal -->
    <div id="resolveModal" class="action-modal">
        <div class="modal-content">
            <h3 class="modal-title">Resolve Report</h3>
            <form id="resolveForm" method="POST">
                <input type="hidden" name="action" value="resolve">
                <input type="hidden" name="report_id" id="resolveReportId">
                
                <div class="form-group">
                    <label class="form-label">Resolution Notes</label>
                    <textarea name="notes" class="form-control form-textarea" 
                              placeholder="Add notes about how this report was resolved..."></textarea>
                </div>
                
                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('resolveModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Resolve Report</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Post Modal -->
    <div id="deleteModal" class="action-modal">
        <div class="modal-content">
            <h3 class="modal-title">Delete Post</h3>
            <p>Are you sure you want to delete this post? This action cannot be undone.</p>
            <form id="deleteForm" method="POST">
                <input type="hidden" name="action" value="delete_post">
                <input type="hidden" name="report_id" id="deleteReportId">
                <input type="hidden" name="post_id" id="deletePostId">
                
                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('deleteModal')">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete Post</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Media Preview Modal -->
    <div id="previewModal" class="action-modal">
        <div class="modal-content" style="max-width: 90%; background: transparent;">
            <button onclick="closeModal('previewModal')" style="position: absolute; top: 20px; right: 20px; background: rgba(255,255,255,0.2); color: white; border: none; border-radius: 50%; width: 40px; height: 40px; cursor: pointer; font-size: 20px;">
                <i class="fas fa-times"></i>
            </button>
            <div id="previewContent"></div>
        </div>
    </div>

    <script>
        // Filter reports
        function filterReports(status) {
            window.location.href = `admin_reports.php?status=${status}`;
        }

        // Modal functions
        function openResolveModal(reportId) {
            document.getElementById('resolveReportId').value = reportId;
            document.getElementById('resolveModal').style.display = 'flex';
        }

        function openDeleteModal(reportId, postId) {
            document.getElementById('deleteReportId').value = reportId;
            document.getElementById('deletePostId').value = postId;
            document.getElementById('deleteModal').style.display = 'flex';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        function previewMedia(src, type) {
            const previewContent = document.getElementById('previewContent');
            if (type === 'video') {
                previewContent.innerHTML = `
                    <video controls autoplay style="max-width: 100%; max-height: 80vh;">
                        <source src="${src}" type="video/mp4">
                    </video>
                `;
            } else {
                previewContent.innerHTML = `
                    <img src="${src}" alt="Preview" style="max-width: 100%; max-height: 80vh; border-radius: 10px;">
                `;
            }
            document.getElementById('previewModal').style.display = 'flex';
        }

        // Close modals on outside click
        document.querySelectorAll('.action-modal').forEach(modal => {
            modal.addEventListener('click', function(e) {
                if (e.target === this) {
                    this.style.display = 'none';
                }
            });
        });
    </script>
</body>
</html>