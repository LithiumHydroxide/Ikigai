<?php
$pageTitle = "Office Management";
require_once __DIR__ . '/../config/database.php';

// Calculate basePath for Admin folder
$basePath = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
if ($basePath === '/' || $basePath === '.') {
    $basePath = '';
}

include 'includes/header.php';

// Handle Add Office
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_office'])) {
    $title = $_POST['title'];
    $price = $_POST['price'];
    $location = $_POST['location'];
    $sq_ft = $_POST['sq_ft'];
    $capacity = $_POST['capacity'];
    $desc = $_POST['description'];
    
    // Handle Image Upload
    $image_url = '';
    if (isset($_FILES['office_image']) && $_FILES['office_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = __DIR__ . '/../uploads/offices/';
        
        // Create directory if it doesn't exist
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        // Get file info
        $file_tmp = $_FILES['office_image']['tmp_name'];
        $file_name = $_FILES['office_image']['name'];
        $file_size = $_FILES['office_image']['size'];
        $file_type = $_FILES['office_image']['type'];
        
        // Validate file type
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($file_type, $allowed_types)) {
            $_SESSION['error'] = "Invalid file type. Only JPG, PNG, GIF, and WEBP are allowed.";
            header("Location: {$basePath}/admin/offices.php");
            exit;
        }
        
        // Validate file size (max 5MB)
        if ($file_size > 5 * 1024 * 1024) {
            $_SESSION['error'] = "File size must be less than 5MB.";
            header("Location: {$basePath}/admin/offices.php");
            exit;
        }
        
        // Generate unique filename
        $file_extension = pathinfo($file_name, PATHINFO_EXTENSION);
        $new_file_name = 'office_' . time() . '_' . uniqid() . '.' . $file_extension;
        $upload_path = $upload_dir . $new_file_name;
        
        // Move uploaded file
        if (move_uploaded_file($file_tmp, $upload_path)) {
            // Store relative path in database
            $image_url = $basePath . '/uploads/offices/' . $new_file_name;
        } else {
            $_SESSION['error'] = "Failed to upload image. Please try again.";
            header("Location: {$basePath}/admin/offices.php");
            exit;
        }
    } else {
        // Use URL if provided
        $image_url = $_POST['image_url'] ?? '';
    }
    
    // Validate we have an image
    if (empty($image_url)) {
        $_SESSION['error'] = "Please provide an image URL or upload an image.";
        header("Location: {$basePath}/admin/offices.php");
        exit;
    }
    
    // Insert office
    $stmt = $pdo->prepare("INSERT INTO offices (title, description, location, price_monthly, sq_ft, capacity, image_url) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$title, $desc, $location, $price, $sq_ft, $capacity, $image_url]);
    
    $_SESSION['success'] = "Office added successfully!";
    header("Location: {$basePath}/admin/offices.php");
    exit;
}

// Handle Delete Office
if (isset($_GET['delete'])) {
    // Get office image to delete file
    $officeStmt = $pdo->prepare("SELECT image_url FROM offices WHERE id = ?");
    $officeStmt->execute([$_GET['delete']]);
    $office = $officeStmt->fetch();
    
    // Delete image file if it's an uploaded file
    if ($office && strpos($office['image_url'], '/uploads/offices/') !== false) {
        $file_path = __DIR__ . '/../' . ltrim($office['image_url'], '/');
        if (file_exists($file_path)) {
            unlink($file_path);
        }
    }
    
    // Delete office record
    $stmt = $pdo->prepare("DELETE FROM offices WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    
    $_SESSION['success'] = "Office deleted successfully!";
    header("Location: {$basePath}/admin/offices.php");
    exit;
}

$offices = $pdo->query("SELECT * FROM offices ORDER BY id DESC")->fetchAll();
?>

<?php if (isset($_SESSION['success'])): ?>
    <div style="background: #D1FAE5; color: #065F46; padding: 1rem; border-radius: var(--radius-sm); margin-bottom: 1.5rem; text-align: center;">
        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
    </div>
<?php endif; ?>
<?php if (isset($_SESSION['error'])): ?>
    <div style="background: #FEE2E2; color: #991B1B; padding: 1rem; border-radius: var(--radius-sm); margin-bottom: 1.5rem; text-align: center;">
        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
    </div>
<?php endif; ?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
    <h3>All Offices</h3>
    <button class="btn btn-primary btn-sm" onclick="document.getElementById('addOfficeModal').style.display='flex'">
        <i class="fas fa-plus"></i> Add Office
    </button>
</div>

<div class="table-container animate-in">
    <table class="data-table">
        <thead>
            <tr>
                <th>Image</th>
                <th>Title</th>
                <th>Location</th>
                <th>Price</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($offices as $office): ?>
            <tr>
                <td>
                    <img src="<?php echo htmlspecialchars($office['image_url']); ?>" 
                         style="width: 60px; height: 60px; object-fit: cover; border-radius: 4px;"
                         onerror="this.src='https://via.placeholder.com/60?text=No+Image'">
                </td>
                <td><?php echo htmlspecialchars($office['title']); ?></td>
                <td><?php echo htmlspecialchars($office['location']); ?></td>
                <td>KSh <?php echo number_format($office['price_monthly']); ?></td>
                <td>
                    <span class="status-badge status-<?php echo $office['status']; ?>">
                        <?php echo $office['status']; ?>
                    </span>
                </td>
                <td>
                    <a href="?delete=<?php echo $office['id']; ?>" 
                       class="btn btn-danger btn-sm" 
                       onclick="return confirm('Are you sure? This will delete the office and its image.')">
                        Delete
                    </a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Add Office Modal -->
<div id="addOfficeModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 2000; align-items: center; justify-content: center;">
    <div style="background: white; padding: 2rem; border-radius: var(--radius-md); width: 600px; max-width: 90%; max-height: 90vh; overflow-y: auto;">
        <div style="display: flex; justify-content: space-between; margin-bottom: 1.5rem;">
            <h3>Add New Office</h3>
            <span onclick="document.getElementById('addOfficeModal').style.display='none'" style="cursor: pointer; font-size: 1.5rem;">&times;</span>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <input type="text" name="title" placeholder="Office Title" required>
            <textarea name="description" placeholder="Description" rows="4" required></textarea>
            <input type="text" name="location" placeholder="Location" required>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                <input type="number" name="price" placeholder="Monthly Price (KSh)" required>
                <input type="number" name="sq_ft" placeholder="Sq Ft" required>
            </div>
            
            <input type="number" name="capacity" placeholder="Capacity (People)" required>
            
            <!-- Image Upload Section -->
            <div style="margin: 15px 0;">
                <label style="font-weight: 600; font-size: 0.9rem; display: block; margin-bottom: 8px;">Office Image</label>
                
                <!-- Upload Option -->
                <div style="border: 2px dashed #E2E8F0; border-radius: var(--radius-sm); padding: 1.5rem; text-align: center; margin-bottom: 10px;" 
                     id="uploadArea"
                     ondragover="event.preventDefault(); this.style.borderColor='var(--primary)';"
                     ondragleave="this.style.borderColor='#E2E8F0';"
                     ondrop="handleDrop(event)">
                    <i class="fas fa-cloud-upload-alt" style="font-size: 2rem; color: var(--primary); margin-bottom: 10px;"></i>
                    <p style="margin-bottom: 10px; color: var(--gray);">Drag & drop image here or click to browse</p>
                    <input type="file" name="office_image" id="officeImage" accept="image/*" style="display: none;" onchange="previewImage(this)">
                    <button type="button" class="btn btn-primary btn-sm" onclick="document.getElementById('officeImage').click()">
                        <i class="fas fa-folder-open"></i> Choose Image
                    </button>
                    <p style="font-size: 0.75rem; color: var(--gray); margin-top: 10px;">
                        Max size: 5MB | Formats: JPG, PNG, GIF, WEBP
                    </p>
                </div>
                
                <!-- Image Preview -->
                <div id="imagePreview" style="display: none; margin-top: 10px;">
                    <img id="previewImg" src="" style="max-width: 100%; max-height: 200px; border-radius: var(--radius-sm); border: 1px solid #E2E8F0;">
                    <button type="button" class="btn btn-danger btn-sm" style="margin-top: 10px;" onclick="removeImage()">
                        <i class="fas fa-trash"></i> Remove Image
                    </button>
                </div>
                
                <!-- OR Divider -->
                <div style="text-align: center; margin: 15px 0; color: var(--gray);">
                    <span>— OR —</span>
                </div>
                
                <!-- URL Option -->
                <input type="url" name="image_url" id="imageUrl" placeholder="Or paste image URL (https://...)" onchange="previewUrlImage(this.value)">
            </div>
            
            <button type="submit" name="add_office" class="btn btn-primary" style="width: 100%;">
                <i class="fas fa-plus"></i> Create Office
            </button>
        </form>
    </div>
</div>

<script>
// Image Preview for Upload
function previewImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('previewImg').src = e.target.result;
            document.getElementById('imagePreview').style.display = 'block';
            document.getElementById('imageUrl').value = '';
        }
        reader.readAsDataURL(input.files[0]);
        
        // Show file info
        const fileSize = (input.files[0].size / 1024 / 1024).toFixed(2);
        console.log('Selected file: ' + input.files[0].name + ' (' + fileSize + ' MB)');
    }
}

// Image Preview for URL
function previewUrlImage(url) {
    if (url) {
        document.getElementById('previewImg').src = url;
        document.getElementById('imagePreview').style.display = 'block';
        document.getElementById('officeImage').value = '';
    }
}

// Remove Image
function removeImage() {
    document.getElementById('imagePreview').style.display = 'none';
    document.getElementById('previewImg').src = '';
    document.getElementById('officeImage').value = '';
    document.getElementById('imageUrl').value = '';
}

// Drag and Drop
function handleDrop(event) {
    event.preventDefault();
    document.getElementById('uploadArea').style.borderColor = '#E2E8F0';
    
    const files = event.dataTransfer.files;
    if (files && files[0]) {
        document.getElementById('officeImage').files = files;
        previewImage(document.getElementById('officeImage'));
    }
}

// Validate form before submit
document.querySelector('form').addEventListener('submit', function(e) {
    const imageFile = document.getElementById('officeImage').value;
    const imageUrl = document.getElementById('imageUrl').value;
    
    if (!imageFile && !imageUrl) {
        e.preventDefault();
        alert('Please upload an image or provide an image URL.');
        return false;
    }
});
</script>

<?php include 'includes/footer.php'; ?>