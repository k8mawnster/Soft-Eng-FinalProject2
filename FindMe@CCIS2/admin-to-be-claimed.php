<?php
require_once 'includes/db_connect.php';
// check_login('Admin'); 

// Function to fetch all items that have a VERIFIED claim (ready for pickup)
function get_items_for_pickup($db) {
    $stmt = $db->query("
        SELECT 
            c.claim_id AS id, 
            c.claimer_full_name AS claimant_name, 
            DATE_FORMAT(c.claim_date, '%d-%m-%Y') AS approved_date,
            i.name AS item_name, 
            i.image_url AS item_image,
            i.last_known_location AS pick_up_location,
            cat.name AS item_category
        FROM claims c
        JOIN items i ON c.item_id = i.item_id
        JOIN categories cat ON i.category_id = cat.category_id
        WHERE c.claim_status = 'Verified' 
        ORDER BY c.claim_date ASC
    ");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$items_for_pickup = get_items_for_pickup($db);
$pickup_count = count($items_for_pickup);

// MOCK data needed for JS modal population (Used for Pick-up date/time structure)
$mock_claim_for_js = [
    'item_name' => 'iPhone 17 Pro Max', 
    'item_category' => 'Electronics',
    'claimant_name' => 'Shehynah Gapuzan', 
    'claimant_email' => 'shehynah@gmail.com', 
    'claimant_course' => 'BSIT 3A',
    'claim_date' => '02-12-2005',
    'pick_up_date' => '02-20-2205',
    'pick_up_time' => '9:00 am - 10:00 am',
    'proof_desc' => 'Show my photos in the phone gallery.',
    'proof_photo_url' => 'placeholder_orange_iphone.png',
    'item_image' => 'placeholder_orange_iphone.png',
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - To Be Claimed</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>

    <!-- CUSTOM HEADER -->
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
            <span>Admin User</span> 
        </div>
    </header>

    <!-- MAIN CONTENT WRAPPER -->
    <div class="main-content-wrapper">
        <div class="admin-list-container">
            
            <a href="admin-dashboard.php" class="back-link" style="margin-bottom: 25px; display: inline-flex;">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>

            <div class="page-header-text">
                <h2>TO BE CLAIMED</h2>
                <p>Items ready for pickup by approved claimants</p>
            </div>


            <!-- ITEM LIST (PHP LOOP) -->
            <?php if ($pickup_count === 0): ?>
                <p style="text-align: center; margin-top: 20px; color: #666;">No items are currently ready for pickup.</p>
            <?php else: ?>
                <?php foreach ($items_for_pickup as $item): ?>
                <div class="admin-item-card">
                    <div class="admin-item-details">
                        <div class="item-image-box">
                            <img src="<?php echo htmlspecialchars($item['item_image']); ?>" alt="<?php echo htmlspecialchars($item['item_name']); ?>">
                        </div>
                        <div class="item-details">
                            <h4><?php echo htmlspecialchars($item['item_name']); ?></h4>
                            <p><?php echo htmlspecialchars($item['item_category']); ?></p>
                            <p style="margin-top: 8px;">Claimant: <strong><?php echo htmlspecialchars($item['claimant_name']); ?></strong></p>
                            <p>Pick-up Date: <?php echo htmlspecialchars($item['approved_date']); ?></p>
                            <p>Pick-up Location: <?php echo htmlspecialchars($item['pick_up_location']); ?></p>
                            <p style="font-size: 0.9em; margin-top: 5px;">Approved Date: <?php echo htmlspecialchars($item['approved_date']); ?></p>
                        </div>
                    </div>

                    <div class="admin-actions">
                        <!-- Yellow tag for "Ready for Pick-up" -->
                        <span class="status-tag tag-ready-for-pickup" style="min-width: 130px; margin-bottom: 5px;">Ready for Pick-up</span>
                        
                        <button class="btn-view-details" onclick="showClaimDetailsModal(<?php echo $item['id']; ?>)">View Details</button>
                        <!-- Blue Mark as Resolved button -->
                        <button class="btn-mark-resolved" onclick="showResolveConfirmation(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['item_name']); ?>', '<?php echo htmlspecialchars($item['claimant_name']); ?>')"><i class="fas fa-check-circle"></i> Mark as Resolved</button>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- FOOTER -->
    <footer class="footer">
        Lost and Found Management System 2025.
    </footer>

    <!-- MODALS AND JS -->

    <!-- 1. CLAIM DETAILS MODAL (Reusable from Claim Forms) -->
    <div id="claimDetailsModal" class="modal-backdrop">
        <div class="modal-content modal-details">
            <div class="details-header">
                <h3>Claim Details</h3>
                <i class="fas fa-times" style="cursor: pointer;" onclick="closeModal('claimDetailsModal')"></i>
            </div>
            <div id="claim-details-body">
                <p>Loading pick-up details...</p>
            </div>
        </div>
    </div>
    
    <!-- 2. RESOLVE CONFIRMATION MODAL -->
    <div id="resolveConfirmationModal" class="modal-backdrop modal-confirmation">
        <div class="modal-content" style="max-width: 450px;">
            <i class="fas fa-times" style="position: absolute; top: 15px; right: 15px; cursor: pointer;" onclick="closeModal('resolveConfirmationModal')"></i>
            <h3>Confirmation</h3>
            <p id="resolve-confirm-text">Are you sure you want to mark "Item Name" as resolved?</p>
            <p style="font-size: 0.9em; margin-bottom: 25px;">This indicates that Claimant Name has successfully picked up the item.</p>
            <div class="modal-actions" style="justify-content: center;">
                <button class="btn-mark-resolved" onclick="processResolve()">Mark as Resolved</button> 
                <button class="btn-modal-exit" onclick="closeModal('resolveConfirmationModal')">Cancel</button>
            </div>
            <input type="hidden" id="resolve-claim-id">
        </div>
    </div>
    
    <script>
        // MOCK DATA: Used only for the simulated AJAX call to populate the modal details
        const mockClaimDetails = <?php echo json_encode($mock_claim_for_js); ?>;
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        // --- Resolve Modal (AJAX implementation) ---
        
        function showResolveConfirmation(id, item_name, claimant_name) {
            document.getElementById('resolve-claim-id').value = id;
            document.getElementById('resolve-confirm-text').innerHTML = `Are you sure you want to mark "<strong>${item_name}</strong>" as resolved?`;
            document.getElementById('resolveConfirmationModal').style.display = 'flex';
        }

        async function processResolve() {
            let claimId = document.getElementById('resolve-claim-id').value;

            closeModal('resolveConfirmationModal');
            
            try {
                // Fetch call to dedicated claim API endpoint
                const response = await fetch('api/claim_action.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({
                        id: claimId,
                        action: 'resolve'
                    })
                });

                const result = await response.json();
                
                if (result.success) {
                    alert(`Claim ${claimId} successfully marked as resolved.`);
                    window.location.reload(); 
                } else {
                    alert(`Error resolving claim: ${result.message}`);
                }
                
            } catch (error) {
                alert(`Network error during resolution: ${error.message}`);
                window.location.reload(); 
            }
        }

        // --- Claim Details Modal (Uses mock data for View Details) ---

        function fetchClaimDetails(id) {
            // NOTE: In a production app, this would be an AJAX call to get pickup data 
            return new Promise(resolve => {
                setTimeout(() => {
                    resolve(mockClaimDetails); 
                }, 500); 
            });
        }

        async function showClaimDetailsModal(id) {
            const body = document.getElementById('claim-details-body');
            body.innerHTML = '<p>Loading pick-up details...</p>';
            document.getElementById('claimDetailsModal').style.display = 'flex';

            try {
                const claim = await fetchClaimDetails(id); 

                if (!claim) {
                    body.innerHTML = '<p>Claim details not found.</p>';
                    return;
                }

                // Populate the modal content with dynamic data
                body.innerHTML = `
                    <div class="details-image" style="height: auto;">
                        <img src="${claim.item_image}" alt="${claim.item_name}" style="max-height: 250px;">
                    </div>
                    <div class="details-content" style="padding-top: 15px;">
                        <h4 style="font-size: 1.3em;">${claim.item_name}</h4>
                        <div class="detail-row"><i class="fas fa-folder"></i><span>Category: ${claim.item_category}</span></div>
                        
                        <h4 style="margin-top: 15px; border-top: 1px solid #eee; padding-top: 10px;">Claimant Information</h4>
                        <div class="detail-row">Name: <strong>${claim.claimant_name}</strong></div>
                        <div class="detail-row">E-mail: ${claim.claimant_email}</div>
                        <div class="detail-row">Course & Section: ${claim.claimant_course}</div>
                        
                        <h4 style="margin-top: 15px; border-top: 1px solid #eee; padding-top: 10px;">Pick-up Information</h4>
                        <div class="detail-row">Location: Lost and Found Office, CCIS</div>
                        <div class="detail-row">Date: ${claim.pick_up_date}</div>
                        <div class="detail-row">Time: ${claim.pick_up_time}</div>
                        <div class="detail-row">Requirements: School ID</div>

                        <span class="status-tag tag-ready-for-pickup" style="margin-top: 15px;">Ready for Pick-up</span>
                    </div>
                `;

            } catch (error) {
                body.innerHTML = `<p style="color: ${document.documentElement.style.getPropertyValue('--color-red') || 'red'};">Error loading details.</p>`;
                console.error("Error fetching claim details:", error);
            }
        }
    </script>
</body>
</html>