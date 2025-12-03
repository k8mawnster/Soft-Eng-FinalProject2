<?php
require_once dirname(__FILE__) . '/includes/db_connect.php';
// Enforce user must be logged in as a Student
check_login('Student'); 

// Fetch current user data
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$user_course = get_user_course_code($db); 

$user_data = [];
try {
    $stmt = $db->prepare("SELECT student_id, email FROM users WHERE user_id = :id");
    $stmt->bindParam(':id', $user_id);
    $stmt->execute();
    $user_data = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Error fetching user details
    $user_data = ['student_id' => 'DB Error', 'email' => 'DB Error'];
}

$student_id = $user_data['student_id'] ?? 'N/A';
$user_email = $user_data['email'] ?? 'N/A';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FindMe@CCIS - Profile Settings</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>

    <header class="navbar">
        <div class="logo-area">
            <img src="img/logo.png" alt="FindMe@CCIS Logo" class="logo-image">
            <div class="logo-text">
                <h1>FindMe@CCIS</h1>
                <h3>Lost and Found Management System</h3>
            </div>
        </div>
        <div class="user-area">
             <!-- Notif Bell (Placeholder for consistency) -->
            <div class="notification-bell-container" style="margin-right: 15px;">
                <i class="fas fa-bell"></i>
            </div>
            <!-- Settings Icon (Active on this page) -->
            <i class="fas fa-cog" style="color: #ffd966; margin-right: 15px;"></i>
            <i class="fas fa-user-circle"></i>
            <span><?php echo htmlspecialchars($user_name); ?></span>
        </div>
    </header>

    <div class="main-content-wrapper" style="justify-content: flex-start;">
        <div class="admin-list-container" style="max-width: 600px; margin-top: 20px;">
            
            <a href="student-dashboard.php" class="back-link" style="margin-bottom: 25px; display: inline-flex;">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>

            <div class="profile-card">
                <div class="page-header-text" style="padding-left: 15px;">
                    <span class="pending-count-tag" style="background-color: var(--color-green-button-light); color: var(--color-white); min-width: 80px;">
                        Profile
                    </span>
                </div>
                
                <!-- Profile Display Card -->
                <div class="user-card" style="margin-top: 10px; box-shadow: none;">
                    <div class="user-info" style="align-items: flex-start; gap: 25px;">
                        <div class="user-icon-box" style="margin-top: 5px;">
                            <i class="fas fa-user-circle"></i>
                        </div>
                        <div class="user-details-text">
                            <h4><?php echo htmlspecialchars($user_name); ?></h4>
                            <p style="margin-top: 10px;">Student ID: <strong><?php echo htmlspecialchars($student_id); ?></strong></p>
                            <p>Course: <strong><?php echo htmlspecialchars($user_course); ?></strong></p>
                            <p>Password: **********</p>
                            <p style="margin-top: 10px;">Email: <?php echo htmlspecialchars($user_email); ?></p>
                        </div>
                    </div>
                    
                    <button class="btn-view-details" style="width: 80px; height: 30px; margin-top: 0;">Edit</button>
                </div>
            </div>
            
            <!-- Log Out Button -->
            <div style="text-align: right; margin-top: 30px;">
                <a href="logout.php" class="btn btn-delete-final" style="width: 120px; font-weight: bold; background-color: var(--color-red);">
                    Log out
                </a>
            </div>
            
            <!-- NOTE: You must create a simple logout.php file that destroys the session -->
        </div>
    </div>

    <footer class="footer">
        Lost and Found Management System 2025.
    </footer>

</body>
</html>