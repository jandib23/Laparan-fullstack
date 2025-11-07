<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: index.html');
    exit;
}

require_once 'config/database.php';

$user_name = $_SESSION['first_name'] . ' ' . $_SESSION['last_name'];
$user_role = $_SESSION['role'];

// Handle form submission
$success = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        // Get form data
        $catName = trim($_POST['cat_name']);
        $breed = trim($_POST['breed']);
        $color = trim($_POST['color']);
        $gender = $_POST['gender'];
        $birthDate = $_POST['birth_date'] ?: null;
        $weight = $_POST['weight'] ?: null;
        $microchipId = trim($_POST['microchip_id']) ?: null;
        $spayedNeutered = isset($_POST['spayed_neutered']) ? 1 : 0;
        $specialNotes = trim($_POST['special_notes']) ?: null;
        
        // Owner information
        $ownerFirstName = trim($_POST['owner_first_name']);
        $ownerLastName = trim($_POST['owner_last_name']);
        $ownerEmail = trim($_POST['owner_email']) ?: null;
        $ownerPhone = trim($_POST['owner_phone']);
        $ownerAddress = trim($_POST['owner_address']) ?: null;
        $emergencyContact = trim($_POST['emergency_contact']) ?: null;
        $emergencyPhone = trim($_POST['emergency_phone']) ?: null;
        
        // Validate required fields
        if (empty($catName) || empty($ownerFirstName) || empty($ownerLastName) || empty($ownerPhone)) {
            throw new Exception('Please fill in all required fields.');
        }
        
        $db->beginTransaction();
        
        // First, create or find the owner
        $ownerQuery = "INSERT INTO cat_owners (first_name, last_name, email, phone, address, emergency_contact, emergency_phone) 
                      VALUES (?, ?, ?, ?, ?, ?, ?)";
        $ownerStmt = $db->prepare($ownerQuery);
        $ownerStmt->execute([$ownerFirstName, $ownerLastName, $ownerEmail, $ownerPhone, $ownerAddress, $emergencyContact, $emergencyPhone]);
        $ownerId = $db->lastInsertId();
        
        // Then create the cat
        $catQuery = "INSERT INTO cats (name, breed, color, gender, birth_date, weight, microchip_id, spayed_neutered, owner_id, special_notes) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $catStmt = $db->prepare($catQuery);
        $catStmt->execute([$catName, $breed, $color, $gender, $birthDate, $weight, $microchipId, $spayedNeutered, $ownerId, $specialNotes]);
        
        $db->commit();
        $success = true;
        
        // Clear form data on success
        $_POST = [];
        
    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollback();
        }
        $error = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Cat - PurrVet Clinic</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #f8fafc;
            color: #333;
        }

        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar Styles */
        .sidebar {
            width: 280px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 0;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }

        .sidebar-header {
            padding: 30px 25px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
        }

        .clinic-logo {
            font-size: 3rem;
            margin-bottom: 10px;
            color: #fff;
        }

        .clinic-name {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .clinic-subtitle {
            font-size: 0.9rem;
            opacity: 0.8;
        }

        .nav-menu {
            padding: 20px 0;
        }

        .nav-item {
            margin-bottom: 5px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 15px 25px;
            color: white;
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }

        .nav-link:hover {
            background: rgba(255, 255, 255, 0.1);
            border-left-color: #fff;
            transform: translateX(5px);
        }

        .nav-link.active {
            background: rgba(255, 255, 255, 0.15);
            border-left-color: #fff;
        }

        .nav-link i {
            font-size: 1.2rem;
            margin-right: 15px;
            width: 20px;
            text-align: center;
        }

        .user-info {
            position: absolute;
            bottom: 20px;
            left: 0;
            right: 0;
            padding: 0 25px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            padding-top: 20px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 10px;
        }

        .user-name {
            font-weight: 600;
            font-size: 0.9rem;
            margin-bottom: 5px;
        }

        .user-role {
            font-size: 0.8rem;
            opacity: 0.8;
            text-transform: capitalize;
        }

        /* Main Content Styles */
        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 0;
        }

        .top-header {
            background: white;
            padding: 20px 30px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #e2e8f0;
        }

        .page-title {
            font-size: 1.8rem;
            font-weight: 600;
            color: #2d3748;
        }

        .header-actions {
            display: flex;
            gap: 15px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            font-size: 0.9rem;
        }

        .btn-secondary {
            background: #e2e8f0;
            color: #4a5568;
        }

        .btn-secondary:hover {
            background: #cbd5e0;
        }

        .content-area {
            padding: 30px;
        }

        /* Form Styles */
        .form-container {
            background: white;
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            max-width: 800px;
            margin: 0 auto;
        }

        .form-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .form-header h2 {
            font-size: 2rem;
            color: #2d3748;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
        }

        .form-header p {
            color: #718096;
        }

        .form-section {
            margin-bottom: 40px;
        }

        .section-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: #2d3748;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e2e8f0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #2d3748;
            font-weight: 500;
            font-size: 0.9rem;
        }

        .required {
            color: #e53e3e;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 1rem;
            font-family: inherit;
            transition: all 0.3s ease;
            background: white;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #4facfe;
            box-shadow: 0 0 0 3px rgba(79, 172, 254, 0.1);
        }

        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 10px;
        }

        .checkbox-group input[type="checkbox"] {
            width: auto;
        }

        .form-actions {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 40px;
        }

        .btn-primary {
            background: linear-gradient(45deg, #4facfe 0%, #00f2fe 100%);
            color: white;
            padding: 15px 30px;
            font-size: 1.1rem;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(79, 172, 254, 0.3);
        }

        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success {
            background: #f0fff4;
            color: #22543d;
            border: 1px solid #9ae6b4;
        }

        .alert-error {
            background: #fed7d7;
            color: #822727;
            border: 1px solid #feb2b2;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }

            .main-content {
                margin-left: 0;
            }

            .form-container {
                margin: 0 15px;
                padding: 25px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <nav class="sidebar">
            <div class="sidebar-header">
                <i class="fas fa-cat clinic-logo"></i>
                <div class="clinic-name">PurrVet</div>
                <div class="clinic-subtitle">Cat Care Management</div>
            </div>

            <div class="nav-menu">
                <div class="nav-item">
                    <a href="dashboard.php" class="nav-link">
                        <i class="fas fa-home"></i>
                        <span>Dashboard</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="cats.php" class="nav-link active">
                        <i class="fas fa-cat"></i>
                        <span>Cat Profiles</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="appointments.php" class="nav-link">
                        <i class="fas fa-calendar-alt"></i>
                        <span>Appointments</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="medical-records.php" class="nav-link">
                        <i class="fas fa-file-medical"></i>
                        <span>Medical Records</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="vaccinations.php" class="nav-link">
                        <i class="fas fa-syringe"></i>
                        <span>Vaccinations</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="owners.php" class="nav-link">
                        <i class="fas fa-users"></i>
                        <span>Cat Owners</span>
                    </a>
                </div>
            </div>

            <div class="user-info">
                <div class="user-avatar">
                    <i class="fas fa-user-md"></i>
                </div>
                <div class="user-name"><?php echo htmlspecialchars($user_name); ?></div>
                <div class="user-role"><?php echo htmlspecialchars($user_role); ?></div>
            </div>
        </nav>

        <!-- Main Content -->
        <main class="main-content">
            <header class="top-header">
                <h1 class="page-title">Add New Cat</h1>
                <div class="header-actions">
                    <a href="cats.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i>
                        Back to Cats
                    </a>
                </div>
            </header>

            <div class="content-area">
                <div class="form-container">
                    <div class="form-header">
                        <h2>
                            <i class="fas fa-cat" style="color: #667eea;"></i>
                            New Feline Patient
                        </h2>
                        <p>Add a new cat to your veterinary practice</p>
                    </div>

                    <?php if ($success): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i>
                            Cat profile created successfully!
                        </div>
                    <?php endif; ?>

                    <?php if ($error): ?>
                        <div class="alert alert-error">
                            <i class="fas fa-exclamation-triangle"></i>
                            <?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST">
                        <!-- Cat Information -->
                        <div class="form-section">
                            <h3 class="section-title">
                                <i class="fas fa-cat"></i>
                                Cat Information
                            </h3>
                            
                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="cat_name">Cat Name <span class="required">*</span></label>
                                    <input type="text" id="cat_name" name="cat_name" required 
                                           value="<?php echo htmlspecialchars($_POST['cat_name'] ?? ''); ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label for="breed">Breed</label>
                                    <input type="text" id="breed" name="breed" 
                                           value="<?php echo htmlspecialchars($_POST['breed'] ?? ''); ?>"
                                           placeholder="e.g., Persian, Siamese, Mixed">
                                </div>
                                
                                <div class="form-group">
                                    <label for="color">Color</label>
                                    <input type="text" id="color" name="color" 
                                           value="<?php echo htmlspecialchars($_POST['color'] ?? ''); ?>"
                                           placeholder="e.g., Black, Orange, Tabby">
                                </div>
                                
                                <div class="form-group">
                                    <label for="gender">Gender</label>
                                    <select id="gender" name="gender">
                                        <option value="unknown" <?php echo ($_POST['gender'] ?? '') === 'unknown' ? 'selected' : ''; ?>>Unknown</option>
                                        <option value="male" <?php echo ($_POST['gender'] ?? '') === 'male' ? 'selected' : ''; ?>>Male</option>
                                        <option value="female" <?php echo ($_POST['gender'] ?? '') === 'female' ? 'selected' : ''; ?>>Female</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label for="birth_date">Birth Date</label>
                                    <input type="date" id="birth_date" name="birth_date" 
                                           value="<?php echo htmlspecialchars($_POST['birth_date'] ?? ''); ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label for="weight">Weight (kg)</label>
                                    <input type="number" id="weight" name="weight" step="0.1" min="0" 
                                           value="<?php echo htmlspecialchars($_POST['weight'] ?? ''); ?>">
                                </div>
                                
                                <div class="form-group full-width">
                                    <label for="microchip_id">Microchip ID</label>
                                    <input type="text" id="microchip_id" name="microchip_id" 
                                           value="<?php echo htmlspecialchars($_POST['microchip_id'] ?? ''); ?>">
                                </div>
                                
                                <div class="form-group full-width">
                                    <div class="checkbox-group">
                                        <input type="checkbox" id="spayed_neutered" name="spayed_neutered" 
                                               <?php echo isset($_POST['spayed_neutered']) ? 'checked' : ''; ?>>
                                        <label for="spayed_neutered">Spayed/Neutered</label>
                                    </div>
                                </div>
                                
                                <div class="form-group full-width">
                                    <label for="special_notes">Special Notes</label>
                                    <textarea id="special_notes" name="special_notes" 
                                              placeholder="Any special behavioral notes, allergies, or medical conditions..."><?php echo htmlspecialchars($_POST['special_notes'] ?? ''); ?></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Owner Information -->
                        <div class="form-section">
                            <h3 class="section-title">
                                <i class="fas fa-user"></i>
                                Owner Information
                            </h3>
                            
                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="owner_first_name">First Name <span class="required">*</span></label>
                                    <input type="text" id="owner_first_name" name="owner_first_name" required 
                                           value="<?php echo htmlspecialchars($_POST['owner_first_name'] ?? ''); ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label for="owner_last_name">Last Name <span class="required">*</span></label>
                                    <input type="text" id="owner_last_name" name="owner_last_name" required 
                                           value="<?php echo htmlspecialchars($_POST['owner_last_name'] ?? ''); ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label for="owner_email">Email</label>
                                    <input type="email" id="owner_email" name="owner_email" 
                                           value="<?php echo htmlspecialchars($_POST['owner_email'] ?? ''); ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label for="owner_phone">Phone <span class="required">*</span></label>
                                    <input type="tel" id="owner_phone" name="owner_phone" required 
                                           value="<?php echo htmlspecialchars($_POST['owner_phone'] ?? ''); ?>">
                                </div>
                                
                                <div class="form-group full-width">
                                    <label for="owner_address">Address</label>
                                    <textarea id="owner_address" name="owner_address" 
                                              placeholder="Full address including city, state, zip..."><?php echo htmlspecialchars($_POST['owner_address'] ?? ''); ?></textarea>
                                </div>
                                
                                <div class="form-group">
                                    <label for="emergency_contact">Emergency Contact</label>
                                    <input type="text" id="emergency_contact" name="emergency_contact" 
                                           value="<?php echo htmlspecialchars($_POST['emergency_contact'] ?? ''); ?>"
                                           placeholder="Name of emergency contact">
                                </div>
                                
                                <div class="form-group">
                                    <label for="emergency_phone">Emergency Phone</label>
                                    <input type="tel" id="emergency_phone" name="emergency_phone" 
                                           value="<?php echo htmlspecialchars($_POST['emergency_phone'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i>
                                Create Cat Profile
                            </button>
                            <a href="cats.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i>
                                Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
