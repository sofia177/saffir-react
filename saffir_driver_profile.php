<?php
// saffir_driver_profile.php - Driver Profile & Activation Page
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/header.php';

requireRole('driver');

$user = getCurrentUser();
$errorMsg = null;
$successMsg = null;

// Fetch fresh user data to get phone, license_path, and profile_confirmed status
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user['id']]);
$dbUser = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_update_profile'])) {
    $phone = trim($_POST['phone'] ?? '');
    
    // Handle File Upload
    $licensePath = $dbUser['license_path'] ?? null;
    $uploadSuccess = true;
    
    if (isset($_FILES['license_file']) && $_FILES['license_file']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $tmpName = $_FILES['license_file']['tmp_name'];
        $fileName = basename($_FILES['license_file']['name']);
        // Sanitize and generate a unique name
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowedExts = ['jpg', 'jpeg', 'png', 'pdf'];
        
        if (in_array($ext, $allowedExts)) {
            $newFileName = 'license_' . $user['id'] . '_' . time() . '.' . $ext;
            $destPath = $uploadDir . $newFileName;
            
            if (move_uploaded_file($tmpName, $destPath)) {
                $licensePath = 'uploads/' . $newFileName;
            } else {
                $errorMsg = "Failed to save uploaded file.";
                $uploadSuccess = false;
            }
        } else {
            $errorMsg = "Invalid file type. Only JPG, PNG, and PDF are allowed.";
            $uploadSuccess = false;
        }
    } else if (empty($licensePath)) {
        // If they didn't upload a file and don't already have one
        $errorMsg = "Please upload a valid driving license.";
        $uploadSuccess = false;
    }
    
    if (empty($phone)) {
        $errorMsg = "Phone number is required.";
        $uploadSuccess = false;
    }
    
    if ($uploadSuccess && !$errorMsg) {
        try {
            // Update database and activate
            $stmt = $db->prepare("UPDATE users SET phone = ?, license_path = ?, profile_confirmed = 1 WHERE id = ?");
            $stmt->execute([$phone, $licensePath, $user['id']]);
            $successMsg = "Profile successfully updated and activated!";
            
            // Refresh data
            $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$user['id']]);
            $dbUser = $stmt->fetch();
        } catch(PDOException $e) {
            $errorMsg = "Database error: " . $e->getMessage();
        }
    }
}
?>

<div class="container animate-slide-in">
    <div style="max-width: 600px; margin: 0 auto; margin-bottom: 40px;">
        <h1 style="text-align: center; margin-bottom: 16px;">Driver Profile</h1>
        
        <?php if ($dbUser['profile_confirmed']): ?>
            <div class="alert alert-success" style="text-align: center;">
                <i class="fa-solid fa-circle-check"></i> Your driver profile is active and fully verified!
            </div>
            <div style="text-align: center; margin-bottom: 32px;">
                <a href="saffir_driver_home.php" class="btn btn-primary"><i class="fa-solid fa-road"></i> Go to Shift Dashboard</a>
            </div>
        <?php else: ?>
            <div class="alert alert-warning" style="text-align: center;">
                <i class="fa-solid fa-triangle-exclamation"></i> <strong>Action Required:</strong> You must complete your profile and upload your driving license to unlock your driver dashboard and begin accepting shifts.
            </div>
        <?php endif; ?>
        
        <?php if ($errorMsg): ?>
            <div class="alert alert-danger"><i class="fa-solid fa-xmark"></i> <?php echo htmlspecialchars($errorMsg); ?></div>
        <?php endif; ?>
        <?php if ($successMsg): ?>
            <div class="alert alert-success"><i class="fa-solid fa-check"></i> <?php echo htmlspecialchars($successMsg); ?></div>
        <?php endif; ?>

        <div class="card" style="padding: 32px;">
            <h3 style="margin-bottom: 24px; color: var(--primary);"><i class="fa-solid fa-id-card-clip" style="color: var(--secondary);"></i> Profile Information</h3>
            
            <form method="POST" action="saffir_driver_profile.php" enctype="multipart/form-data">
                <div class="form-group">
                    <label class="form-label">Full Name (Read-Only)</label>
                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($dbUser['name']); ?>" disabled style="background-color: var(--grey-100);">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Email (Read-Only)</label>
                    <input type="email" class="form-control" value="<?php echo htmlspecialchars($dbUser['email']); ?>" disabled style="background-color: var(--grey-100);">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Phone Number</label>
                    <input type="tel" class="form-control" name="phone" value="<?php echo htmlspecialchars($dbUser['phone'] ?? ''); ?>" placeholder="05XX XX XX XX" required>
                </div>
                
                <div class="form-group" style="margin-bottom: 32px;">
                    <label class="form-label">Driving License Document</label>
                    <?php if (!empty($dbUser['license_path'])): ?>
                        <div style="margin-bottom: 12px; font-size: 0.9rem; color: var(--success);">
                            <i class="fa-solid fa-file-check"></i> License already uploaded (<a href="<?php echo htmlspecialchars($dbUser['license_path']); ?>" target="_blank" style="color: var(--secondary);">View Document</a>). You can upload a new one to replace it.
                        </div>
                    <?php endif; ?>
                    <input type="file" class="form-control" name="license_file" accept=".jpg,.jpeg,.png,.pdf" <?php echo empty($dbUser['license_path']) ? 'required' : ''; ?>>
                    <small style="color: var(--grey-600); display: block; margin-top: 8px;">Allowed formats: JPG, PNG, PDF. Max size: 5MB.</small>
                </div>
                
                <button type="submit" name="action_update_profile" class="btn btn-primary" style="width: 100%; font-size: 1.1rem; padding: 12px;">
                    <?php if ($dbUser['profile_confirmed']): ?>
                        <i class="fa-solid fa-save"></i> Save Changes
                    <?php else: ?>
                        <i class="fa-solid fa-unlock-keyhole"></i> Activate Account
                    <?php endif; ?>
                </button>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
