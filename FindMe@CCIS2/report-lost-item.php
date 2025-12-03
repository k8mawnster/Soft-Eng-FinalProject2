<?php
require_once 'includes/db_connect.php';
// Enforce user must be logged in as a Student
check_login('Student'); 

$user_id = $_SESSION['user_id'];
$message = '';
$success_flag = false;
$categories = [];

// 1. Fetch categories for the select box
try {
    $stmt = $db->query("SELECT category_id, name FROM categories ORDER BY name");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Handle error gracefully
}

// 2. Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_name = trim($_POST['item-name']);
    $category_id = $_POST['category'];
    $description = trim($_POST['description']);
    $date_lost = $_POST['date-lost']; // dd/mm/yy format
    $location = trim($_POST['location']);
    
    // --- File Upload Handling (Placeholder Logic) ---
    // In a real application, you'd process $_FILES['fileUpload'] here
    $image_url = 'uploads/placeholder_lost.png'; 
    
    // Convert date from dd/mm/yy to YYYY-MM-DD for MySQL
    $date_parts = explode('/', $date_lost);
    if (count($date_parts) === 3) {
        // Correctly format date parts (assuming 2-digit year means 20xx)
        $mysql_date = date('Y-m-d', strtotime("20{$date_parts[2]}-{$date_parts[1]}-{$date_parts[0]}"));
    } else {
        $mysql_date = date('Y-m-d'); // Default to today if format is bad
    }

    // Basic Validation
    if (empty($item_name) || empty($category_id) || empty($description) || empty($date_lost) || empty($location)) {
        $message = "Please fill in all required fields.";
    } else {
        try {
            // Insert item into items table
            $stmt = $db->prepare("INSERT INTO items (name, category_id, description, image_url, date_reported, last_known_location, item_status, verification_status, reported_by_user_id) VALUES (:name, :cat_id, :desc, :url, :date, :loc, 'Lost', 'Pending', :user_id)");
            
            $stmt->bindParam(':name', $item_name);
            $stmt->bindParam(':cat_id', $category_id);
            $stmt->bindParam(':desc', $description);
            $stmt->bindParam(':url', $image_url);
            $stmt->bindParam(':date', $mysql_date);
            $stmt->bindParam(':loc', $location);
            $stmt->bindParam(':user_id', $user_id);
            
            if ($stmt->execute()) {
                $message = "Your lost item report has been submitted and is now pending verification.";
                $success_flag = true;
            } else {
                $message = "Failed to submit report due to a database issue.";
            }
        } catch (PDOException $e) {
            $message = "Database Error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FindMe@CCIS - Report Lost Item</title>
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

    <div class="main-content-wrapper">
         <a href="student-dashboard.php" class="back-link">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
            
            <div class="page-header-text" style="padding-top: 50px; max-width: 600px; margin: 0 auto; width: 90%;">
                <h2>REPORT LOST ITEM</h2>
                <p>Help us get your item back to you.</p>
            </div>

        <div class="report-container">
            <div class="report-form-wrapper">

            <form id="lostItemForm" method="POST" action="report-lost-item.php" enctype="multipart/form-data">
                
                <div class="form-group">
                    <label>Upload Photo</label>
                    <div class="upload-box" onclick="document.getElementById('fileUpload').click();">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <!-- FIX: Element to display the selected filename -->
                        <p id="filenameDisplay">Click to upload a photo of your lost item (JPG or PNG)</p>
                        <input type="file" id="fileUpload" name="fileUpload" accept=".jpg, .jpeg, .png" style="display: none;">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="item-name">Item Name</label>
                        <input type="text" id="item-name" name="item-name" placeholder="Name" required>
                    </div>
                    <div class="form-group">
                        <label for="category">Category</label>
                        <select id="category" name="category" required>
                            <option value="" disabled selected>Select Category</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat['category_id']); ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" placeholder="Provide detailed description of your lost item (color, brand, distinguishing marks, etc.)" style="resize: none;"></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="date-lost">Date Lost</label>
                        <div style="position: relative;">
                             <input type="text" id="date-lost" name="date-lost" placeholder="dd/mm/yy" maxlength="8" inputmode="numeric" style="padding-right: 30px;">
                             <i class="fas fa-calendar-alt" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); color: #666;"></i>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="location">Last Known Location</label>
                        <input type="text" id="location" name="location" placeholder="Location">
                    </div>
                </div>
            
                <div class="form-actions">
                    <button type="submit" class="btn-submit" onclick="return showConfirmationModal()">Submit Report</button> 
                    <button type="button" class="btn-cancel">Cancel</button>
                </div>
            </form>
            </div>
        </div>
    </div>

    <footer class="footer">
        Lost and Found Management System 2025.
    </footer>

    <!-- MODALS -->
    <div id="confirmationModal" class="modal-backdrop modal-confirmation">
        <div class="modal-content">
            <i class="fas fa-times" style="position: absolute; top: 15px; right: 15px; cursor: pointer;" onclick="closeModal('confirmationModal')"></i>
            <h3>Confirmation</h3>
            <p>Are you sure with the item details?</p>
            <div class="modal-actions">
                <!-- Change to trigger form submission upon OK -->
                <button class="btn-modal-ok" onclick="document.getElementById('lostItemForm').submit();">OK</button>
                <button class="btn-modal-exit" onclick="closeModal('confirmationModal')">Exit</button>
            </div>
        </div>
    </div>

    <div id="successModal" class="modal-backdrop modal-success" style="display: <?php echo $success_flag ? 'flex' : 'none'; ?>;">
        <div class="modal-content">
            <div class="icon-circle">
                <i class="fas fa-check"></i>
            </div>
            <p><?php echo $message ?: 'Your lost item report has been submitted and is now pending verification.'; ?></p>
        </div>
    </div>

    <script>
        // Auto-format the Date Lost input as dd/mm/yy while typing
        (function() {
            const el = document.getElementById('date-lost');
            if (!el) return;

            function formatDateDigits(digits) {
                if (!digits) return '';
                if (digits.length <= 2) return digits;
                if (digits.length <= 4) return digits.slice(0,2) + '/' + digits.slice(2);
                return digits.slice(0,2) + '/' + digits.slice(2,4) + '/' + digits.slice(4,6);
            }

            el.addEventListener('input', function(e) {
                const selectionStart = el.selectionStart;
                const oldValue = el.value;
                const digits = oldValue.replace(/\D/g, '').slice(0,6);
                const formatted = formatDateDigits(digits);
                el.value = formatted;

                if (selectionStart === oldValue.length) {
                    el.selectionStart = el.selectionEnd = el.value.length;
                }
            });
            el.addEventListener('paste', function(e) {
                e.preventDefault();
                const text = (e.clipboardData || window.clipboardData).getData('text');
                const digits = text.replace(/\D/g, '').slice(0,6);
                el.value = formatDateDigits(digits);
            });
            el.addEventListener('focus', function() {
                el.selectionStart = el.selectionEnd = el.value.length;
            });
        })();

        // *** THE FIX IS HERE ***
        document.getElementById('fileUpload').addEventListener('change', function(e) {
            const fileNameDisplay = document.getElementById('filenameDisplay');
            if (e.target.files.length > 0) {
                // Display the selected file name
                fileNameDisplay.textContent = 'File selected: ' + e.target.files[0].name;
            } else {
                // Reset to default text if file is cleared
                fileNameDisplay.textContent = 'Click to upload a photo of your lost item (JPG or PNG)';
            }
        });

        // Shows the confirmation dialog
        function showConfirmationModal() {
            // Check HTML validity first
            if (document.getElementById('lostItemForm').checkValidity()) {
                document.getElementById('confirmationModal').style.display = 'flex';
                return false; // Prevent immediate form submission
            }
            return true; // Let browser handle invalid fields
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        // Auto-hide the success modal if it appears on page load
        if (<?php echo $success_flag ? 'true' : 'false'; ?>) {
             setTimeout(() => {
                closeModal('successModal');
            }, 3000); 
        }
    </script>
</body>
</html>

<?php
require_once 'includes/db_connect.php';
// Enforce user must be logged in as a Student
check_login('Student'); 

$user_id = $_SESSION['user_id'];
$message = '';
$success_flag = false;
$categories = [];

// 1. Fetch categories for the select box
try {
    $stmt = $db->query("SELECT category_id, name FROM categories ORDER BY name");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Handle error gracefully
}

// 2. Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_name = trim($_POST['item-name']);
    $category_id = $_POST['category'];
    $description = trim($_POST['description']);
    $date_lost = $_POST['date-lost']; 
    $location = trim($_POST['location']);
    
    $image_url = 'uploads/default_item.png'; // Default if no upload or upload fails
    
    // --- START REAL FILE UPLOAD HANDLING ---
    if (isset($_FILES['fileUpload']) && $_FILES['fileUpload']['error'] === UPLOAD_ERR_OK) {
        $file_tmp_path = $_FILES['fileUpload']['tmp_name'];
        $file_name = basename($_FILES['fileUpload']['name']);
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed_exts = ['jpg', 'jpeg', 'png'];

        if (in_array($file_ext, $allowed_exts)) {
            // Generate unique filename to prevent overwrites
            $new_file_name = uniqid('item_', true) . '.' . $file_ext;
            $upload_path = 'uploads/' . $new_file_name;

            // CRITICAL STEP: Move the uploaded file from temp location
            if (move_uploaded_file($file_tmp_path, $upload_path)) {
                $image_url = $upload_path;
            } else {
                $message = "Error saving uploaded file. Check folder permissions.";
            }
        } else {
             $message = "Invalid file type. Only JPG and PNG are allowed.";
        }
    }
    // --- END REAL FILE UPLOAD HANDLING ---


    // Convert date from dd/mm/yy to YYYY-MM-DD for MySQL
    $date_parts = explode('/', $date_lost);
    if (count($date_parts) === 3) {
        $mysql_date = date('Y-m-d', strtotime("20{$date_parts[2]}-{$date_parts[1]}-{$date_parts[0]}"));
    } else {
        $mysql_date = date('Y-m-d');
    }

    // Basic Validation
    if ($message || empty($item_name) || empty($category_id) || empty($description) || empty($date_lost) || empty($location)) {
        if (!$message) $message = "Please fill in all required fields.";
    } else {
        try {
            // Insert item into items table
            $stmt = $db->prepare("INSERT INTO items (name, category_id, description, image_url, date_reported, last_known_location, item_status, verification_status, reported_by_user_id) VALUES (:name, :cat_id, :desc, :url, :date, :loc, 'Lost', 'Pending', :user_id)");
            
            $stmt->bindParam(':name', $item_name);
            $stmt->bindParam(':cat_id', $category_id);
            $stmt->bindParam(':desc', $description);
            $stmt->bindParam(':url', $image_url);
            $stmt->bindParam(':date', $mysql_date);
            $stmt->bindParam(':loc', $location);
            $stmt->bindParam(':user_id', $user_id);
            
            if ($stmt->execute()) {
                $message = "Your lost item report has been submitted and is now pending verification.";
                $success_flag = true;
            } else {
                $message = "Failed to submit report due to a database issue.";
            }
        } catch (PDOException $e) {
            $message = "Database Error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FindMe@CCIS - Report Lost Item</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
<!-- ... (HTML structure is the same) ... -->
    <script>
        // Auto-format the Date Lost input as dd/mm/yy while typing
        (function() {
            const el = document.getElementById('date-lost');
            if (!el) return;

            function formatDateDigits(digits) {
                if (!digits) return '';
                if (digits.length <= 2) return digits;
                if (digits.length <= 4) return digits.slice(0,2) + '/' + digits.slice(2);
                return digits.slice(0,2) + '/' + digits.slice(2,4) + '/' + digits.slice(4,6);
            }

            el.addEventListener('input', function(e) {
                const selectionStart = el.selectionStart;
                const oldValue = el.value;
                const digits = oldValue.replace(/\D/g, '').slice(0,6);
                const formatted = formatDateDigits(digits);
                el.value = formatted;

                if (selectionStart === oldValue.length) {
                    el.selectionStart = el.selectionEnd = el.value.length;
                }
            });
            el.addEventListener('paste', function(e) {
                e.preventDefault();
                const text = (e.clipboardData || window.clipboardData).getData('text');
                const digits = text.replace(/\D/g, '').slice(0,6);
                el.value = formatDateDigits(digits);
            });
            el.addEventListener('focus', function() {
                el.selectionStart = el.selectionEnd = el.value.length;
            });
        })();

        // FIX: Display filename when a file is selected
        document.getElementById('fileUpload').addEventListener('change', function(e) {
            const fileNameDisplay = document.getElementById('filenameDisplay');
            if (e.target.files.length > 0) {
                // Display the selected file name
                fileNameDisplay.textContent = 'File selected: ' + e.target.files[0].name;
            } else {
                // Reset to default text if file is cleared
                fileNameDisplay.textContent = 'Click to upload a photo of your lost item (JPG or PNG)';
            }
        });

        // Shows the confirmation dialog
        function showConfirmationModal() {
            // Check HTML validity first
            if (document.getElementById('lostItemForm').checkValidity()) {
                document.getElementById('confirmationModal').style.display = 'flex';
                return false; // Prevent immediate form submission
            }
            return true; // Let browser handle invalid fields
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        // Auto-hide the success modal if it appears on page load
        if (<?php echo $success_flag ? 'true' : 'false'; ?>) {
             setTimeout(() => {
                closeModal('successModal');
            }, 3000); 
        }
    </script>
</body>
</html>