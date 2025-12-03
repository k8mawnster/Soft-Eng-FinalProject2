<?php
require_once 'includes/db_connect.php';
// Optional: check_login('Admin'); // Uncomment this when ready for production

// Function to fetch dashboard counts from the database
function get_dashboard_counts($db) {
    $counts = [];
    
    // Total number of pending posts for review
    $counts['pending_posts'] = $db->query("SELECT COUNT(*) FROM items WHERE verification_status = 'Pending'")->fetchColumn();
    
    // Total number of approved posts (ready for searching/claiming)
    $counts['approved_posts'] = $db->query("SELECT COUNT(*) FROM items WHERE verification_status = 'Approved'")->fetchColumn();
    
    // Total number of rejected posts
    $counts['rejected_posts'] = $db->query("SELECT COUNT(*) FROM items WHERE verification_status = 'Rejected'")->fetchColumn();
    
    // Total number of pending claim requests for verification
    $counts['claim_forms'] = $db->query("SELECT COUNT(*) FROM claims WHERE claim_status = 'Pending'")->fetchColumn();
    
    // Total number of approved/verified claims that have not been marked resolved (ready for pickup)
    $counts['to_be_claimed'] = $db->query("SELECT COUNT(*) FROM claims WHERE claim_status = 'Verified'")->fetchColumn();
    
    // Total number of cases marked 'Resolved'
    $counts['resolved_cases'] = $db->query("SELECT COUNT(*) FROM claims WHERE claim_status = 'Resolved'")->fetchColumn();
    
    // Total number of student users
    $counts['user_management'] = $db->query("SELECT COUNT(*) FROM users WHERE user_role = 'Student'")->fetchColumn();
    
    return $counts;
}

$counts = get_dashboard_counts($db);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FindMe@CCIS Dashboard</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>

    <!-- CUSTOM HEADER PROVIDED BY USER -->
    <header class="navbar">
        <div class="logo-area">
            <!-- IMPORTANT: Ensure you have an image file at "img/logo.png" -->
            <img src="img/logo.png" alt="FindMe@CCIS Logo" class="logo-image">
            <div class="logo-text">
                <h1>FindMe@CCIS</h1>
                <h3>Lost and Found Management System</h3>
            </div>
        </div>
        <div class="user-area">
            <i class="fas fa-cog"></i>
            <i class="fas fa-user-circle"></i>
            <span>Admin User</span>
        </div>
    </header>

    <main class="dashboard-container">
        <div class="dashboard-header">
            <h2>Dashboard</h2>
        </div>

        <div class="dashboard-grid">
            
            <!-- 1. Pending Posts (Yellow Card) -->
            <a href="admin-pending-posts.php" class="card-link">
                <div class="card card-yellow">
                    <div class="icon-box"><i class="fas fa-clock"></i></div>
                    <div class="text-box">Pending Posts (<?php echo $counts['pending_posts']; ?>)</div>
                </div>
            </a>

            <!-- 2. Approved Posts (Green Card) -->
            <a href="admin-approved-posts.php" class="card-link">
                <div class="card card-green">
                    <div class="icon-box"><i class="fas fa-check"></i></div>
                    <div class="text-box">Approved Posts (<?php echo $counts['approved_posts']; ?>)</div>
                </div>
            </a>

            <!-- 3. Rejected Posts (Red Card) -->
            <a href="admin-rejected-posts.php" class="card-link">
                <div class="card card-red">
                    <div class="icon-box"><i class="fas fa-times"></i></div>
                    <div class="text-box">Rejected Posts (<?php echo $counts['rejected_posts']; ?>)</div>
                </div>
            </a>

            <!-- 4. Claim Forms (Blue Card) -->
            <a href="admin-claim-forms.php" class="card-link">
                <div class="card card-blue-dark">
                    <div class="icon-box"><i class="fas fa-file-alt"></i></div>
                    <div class="text-box">Claim Forms (<?php echo $counts['claim_forms']; ?>)</div>
                </div>
            </a>

            <!-- 5. To be Claimed (Yellow Dark Card) -->
            <a href="admin-to-be-claimed.php" class="card-link">
                <div class="card card-yellow-dark">
                    <div class="icon-box"><i class="fas fa-box-open"></i></div>
                    <div class="text-box">To be Claimed (<?php echo $counts['to_be_claimed']; ?>)</div>
                </div>
            </a>

            <!-- 6. Resolved Cases (Light Blue Card) -->
            <a href="admin-resolved-cases.php" class="card-link">
                <div class="card card-blue-light">
                    <div class="icon-box"><i class="fas fa-trophy"></i></div>
                    <div class="text-box">Resolved Cases (<?php echo $counts['resolved_cases']; ?>)</div>
                </div>
            </a>

            <!-- 7. User Management (Grey Card) -->
            <a href="admin-user-management.php" class="card-link">
                <div class="card card-grey">
                    <div class="icon-box"><i class="fas fa-users"></i></div>
                    <div class="text-box">User Management (<?php echo $counts['user_management']; ?>)</div>
                </div>
            </a>

        </div>
    </main>

    <!-- FOOTER -->
    <footer class="footer">
        Lost and Found Management System 2025.
    </footer>

</body>
</html>