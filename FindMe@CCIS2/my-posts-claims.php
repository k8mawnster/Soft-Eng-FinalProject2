<?php
require_once 'includes/db_connect.php';
// Enforce user must be logged in as a Student
check_login('Student'); 

$user_id = $_SESSION['user_id'];

// --- Functions to get user-specific data ---

function get_user_posts($db, $user_id) {
    // Selects user's reported items (Lost or Found)
    $stmt = $db->prepare("
        SELECT 
            i.item_id, i.name, i.description, i.image_url, 
            DATE_FORMAT(i.date_reported, '%d-%m-%Y') AS date_reported_formatted, 
            i.last_known_location, i.item_status, i.verification_status, 
            c.name AS category
        FROM items i
        JOIN categories c ON i.category_id = c.category_id
        WHERE i.reported_by_user_id = :user_id
        ORDER BY i.date_reported DESC
    ");
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function get_user_claims($db, $user_id) {
    // Selects user's claims and joins to get the item details
    $stmt = $db->prepare("
        SELECT 
            c.claim_id, c.claim_status, c.claim_date,
            i.item_id, i.name AS item_name, i.item_status AS item_found_status, i.image_url, 
            i.last_known_location,
            c.proof_description, c.proof_photo_url, c.claimer_full_name, c.claimer_course_section
        FROM claims c
        JOIN items i ON c.item_id = i.item_id
        WHERE c.claimed_by_user_id = :user_id
        ORDER BY c.claim_date DESC
    ");
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// --- Fetch data and set tab logic ---
$user_posts = get_user_posts($db, $user_id);
$user_claims = get_user_claims($db, $user_id);

// Logic for Tab Switching
$active_tab = isset($_GET['view']) && $_GET['view'] === 'claims' ? 'claims' : 'posts';
$display_list = ($active_tab === 'posts') ? $user_posts : $user_claims;

// Function to map status to CSS class
function get_status_tag_class($status_value) {
    $status = strtolower($status_value);
    switch ($status) {
        case 'pending': return 'tag-pending';
        case 'approved':
        case 'verified':
        case 'resolved': return 'tag-approved';
        case 'under review': return 'tag-under-review';
        case 'rejected': return 'tag-lost-indicator'; // Red color for rejection
        default: return 'tag-under-review';
    }
}

// Prepare data for JavaScript
$user_posts_json = json_encode($user_posts);
$user_claims_json = json_encode($user_claims);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FindMe@CCIS - My Activity</title>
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
            <i class="fas fa-cog"></i>
            <i class="fas fa-user-circle"></i>
            <span><?php echo $_SESSION['user_name'] ?? 'Student'; ?></span>
        </div>
    </header>

    <div class="main-content-wrapper" style="justify-content: flex-start;">
        <div class="my-activity-container">
            
            <a href="student-dashboard.php" class="back-link" style="margin-bottom: 25px; display: inline-flex;">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>

            <div class="page-header-text">
                <h2>MY POSTS & CLAIMS</h2>
                <p>Track your reported items and claim requests</p>
            </div>

            <!-- TAB NAVIGATION -->
            <div class="tab-navigation">
                <a href="?view=posts" class="tab-button <?php echo ($active_tab === 'posts' ? 'active' : ''); ?>">Posts (<?php echo count($user_posts); ?>)</a>
                <a href="?view=claims" class="tab-button <?php echo ($active_tab === 'claims' ? 'active' : ''); ?>">Claims (<?php echo count($user_claims); ?>)</a>
            </div>

            <!-- ACTIVITY LIST -->
            <div class="activity-list">
                
                <?php if (empty($display_list)): ?>
                    <p style="text-align: center; margin-top: 50px;">
                        You have no <?php echo $active_tab; ?> to display yet.
                    </p>
                <?php else: ?>
                
                    <?php foreach ($display_list as $item): ?>
                    
                    <div class="activity-item-card">
                        <div class="activity-item-info">
                            <div class="activity-item-image-box">
                                <img src="<?php echo htmlspecialchars($item['image_url'] ?? 'placeholder_default.png'); ?>" alt="<?php echo htmlspecialchars($item['name'] ?? $item['item_name']); ?>">
                            </div>
                            <div class="activity-item-details">
                                <h4><?php echo htmlspecialchars($item['name'] ?? $item['item_name']); ?></h4>
                                
                                <?php if ($active_tab === 'posts'): ?>
                                    <!-- POSTS TAB DETAILS -->
                                    <p><?php echo htmlspecialchars($item['category'] ?? 'N/A'); ?></p>
                                    <p><?php echo htmlspecialchars(substr($item['description'], 0, 30) . '...'); ?></p>
                                    <div class="activity-item-meta">
                                        <span><i class="fas fa-calendar-alt"></i> <?php echo htmlspecialchars($item['date_reported_formatted']); ?></span>
                                        <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($item['last_known_location']); ?></span>
                                    </div>
                                <?php else: ?>
                                    <!-- CLAIMS TAB DETAILS -->
                                    <p>Item: <?php echo htmlspecialchars($item['item_name']); ?></p>
                                    <p>Claimant Info: <?php echo htmlspecialchars($item['claimer_full_name']); ?> (<?php echo htmlspecialchars($item['claimer_course_section']); ?>)</p>
                                    <div class="activity-item-meta">
                                        <span><i class="fas fa-calendar-alt"></i> Claimed: <?php echo htmlspecialchars(date('d-m-Y', strtotime($item['claim_date']))); ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="activity-actions">
                            <?php if ($active_tab === 'posts'): 
                                // POSTS ACTIONS/STATUS
                                $status = $item['verification_status'];
                                $tag_class = get_status_tag_class($status);
                            ?>
                                <span class="status-label <?php echo $tag_class; ?>"><?php echo htmlspecialchars($status); ?></span>
                                <!-- Pass item_id for posts -->
                                <button class="btn-view-details" onclick="showDetailsModal(<?php echo $item['item_id']; ?>, 'posts')" style="margin-top: 5px;">View Details</button>
                            
                            <?php else: 
                                // CLAIMS ACTIONS/STATUS
                                $claim_status = $item['claim_status'];
                                $item_status = $item['item_found_status'];
                                $claim_tag = get_status_tag_class($claim_status);
                                $item_tag = strtolower($item_status) == 'lost' ? 'tag-lost-indicator' : 'tag-found-indicator';
                            ?>
                                <span class="status-label <?php echo $claim_tag; ?>"><?php echo htmlspecialchars($claim_status); ?></span>
                                <span class="status-label <?php echo $item_tag; ?>" style="min-width: unset;"><?php echo htmlspecialchars($item_status); ?></span>
                                <!-- Pass claim_id for claims -->
                                <button class="btn-view-details" onclick="showDetailsModal(<?php echo $item['claim_id']; ?>, 'claims')" style="margin-top: 5px;">View Details</button>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <footer class="footer">
        Lost and Found Management System 2025.
    </footer>

    <!-- ============================================== -->
    <!-- MODAL FOR VIEW DETAILS -->
    <!-- ============================================== -->
    <div id="detailsModal" class="modal-backdrop">
        <div class="modal-content modal-details" style="max-width: 500px;">
            <div class="details-header">
                <h3 id="modal-title">Post Details</h3>
                <i class="fas fa-times" style="cursor: pointer;" onclick="closeModal('detailsModal')"></i>
            </div>
            <div id="modal-details-body">
                <p>Loading details...</p>
            </div>
        </div>
    </div>

    <script>
        // Data passed from PHP for quick access
        const postsData = <?php echo $user_posts_json; ?>;
        const claimsData = <?php echo $user_claims_json; ?>;

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        /**
         * Finds item/claim data by ID and type.
         */
        function getDataById(id, type) {
            if (type === 'posts') {
                return postsData.find(item => item.item_id === id);
            } else if (type === 'claims') {
                return claimsData.find(item => item.claim_id === id);
            }
            return null;
        }

        /**
         * Populates and displays the generic details modal.
         */
        function showDetailsModal(id, type) {
            const data = getDataById(id, type);
            const body = document.getElementById('modal-details-body');
            const modalTitle = document.getElementById('modal-title');
            
            if (!data) {
                body.innerHTML = '<p>Details not found for this entry.</p>';
                document.getElementById('detailsModal').style.display = 'flex';
                return;
            }
            
            // Set Modal Title based on type
            modalTitle.textContent = type === 'posts' ? 'Item Report Details' : 'Claim Request Details';
            
            let contentHtml;

            if (type === 'posts') {
                // Formatting content for POSTS (Reported Items)
                contentHtml = `
                    <div class="details-image" style="height: auto;">
                        <img src="${data.image_url}" alt="${data.name}" style="max-height: 250px; width: auto;">
                    </div>
                    <div class="details-content">
                        <h4 style="font-size: 1.3em;">${data.name}</h4>
                        <div class="detail-row"><i class="fas fa-folder"></i><span>Category: ${data.category}</span></div>
                        <div class="detail-row"><i class="fas fa-calendar-alt"></i><span>Reported: ${data.date_reported_formatted}</span></div>
                        <div class="detail-row"><i class="fas fa-map-marker-alt"></i><span>Location: ${data.last_known_location}</span></div>
                        <div class="detail-row"><i class="fas fa-eye"></i><span>Status: <strong>${data.verification_status}</strong></span></div>
                        
                        <div style="margin-top: 15px; border-top: 1px solid #eee; padding-top: 10px;">
                            <p style="font-weight: bold; margin-bottom: 5px;">Description:</p>
                            <span>${data.description}</span>
                        </div>
                    </div>
                `;
            } else {
                // Formatting content for CLAIMS (Claim Requests)
                contentHtml = `
                    <div class="details-image" style="height: auto;">
                        <img src="${data.image_url}" alt="${data.item_name}" style="max-height: 250px; width: auto;">
                    </div>
                    <div class="details-content">
                        <h4 style="font-size: 1.3em;">Claim for: ${data.item_name}</h4>
                        <div class="detail-row"><i class="fas fa-eye"></i><span>Claim Status: <strong>${data.claim_status}</strong></span></div>
                        <div style="margin-top: 15px; border-top: 1px solid #eee; padding-top: 10px;">
                            <p style="font-weight: bold; margin-bottom: 5px;">Claimant Information</p>
                            <div class="detail-row">Name: <strong>${data.claimer_full_name}</strong></div>
                            <div class="detail-row">Course/Section: ${data.claimer_course_section}</div>
                        </div>

                        <div style="margin-top: 15px; border-top: 1px solid #eee; padding-top: 10px;">
                            <p style="font-weight: bold; margin-bottom: 5px;">Proof of Ownership</p>
                            <p>${data.proof_description}</p>
                            <a href="${data.proof_photo_url}" target="_blank" style="color: var(--color-blue-dark); text-decoration: underline; font-size: 0.9em; display: ${data.proof_photo_url ? 'block' : 'none'};">View Proof Photo</a>
                        </div>
                    </div>
                `;
            }

            body.innerHTML = contentHtml;
            document.getElementById('detailsModal').style.display = 'flex';
        }
    </script>
</body>
</html>