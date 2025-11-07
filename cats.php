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

// Handle search and filtering
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_breed = isset($_GET['breed']) ? trim($_GET['breed']) : '';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Build query with search and filters
    $whereConditions = [];
    $params = [];
    
    if (!empty($search)) {
        $whereConditions[] = "(c.name LIKE ? OR co.first_name LIKE ? OR co.last_name LIKE ?)";
        $searchParam = "%$search%";
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
    }
    
    if (!empty($filter_breed)) {
        $whereConditions[] = "c.breed = ?";
        $params[] = $filter_breed;
    }
    
    $whereClause = !empty($whereConditions) ? "WHERE " . implode(" AND ", $whereConditions) : "";
    
    // Get cats with owner information
    $catsQuery = "SELECT c.*, co.first_name as owner_first_name, co.last_name as owner_last_name, 
                         co.phone as owner_phone, co.email as owner_email,
                         (SELECT COUNT(*) FROM appointments WHERE cat_id = c.id) as total_appointments
                  FROM cats c 
                  LEFT JOIN cat_owners co ON c.owner_id = co.id 
                  $whereClause
                  ORDER BY c.created_at DESC";
    
    $catsStmt = $db->prepare($catsQuery);
    $catsStmt->execute($params);
    $cats = $catsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get all breeds for filter dropdown
    $breedsQuery = "SELECT DISTINCT breed FROM cats WHERE breed IS NOT NULL AND breed != '' ORDER BY breed";
    $breedsStmt = $db->prepare($breedsQuery);
    $breedsStmt->execute();
    $breeds = $breedsStmt->fetchAll(PDO::FETCH_COLUMN);
    
} catch (Exception $e) {
    $cats = [];
    $breeds = [];
    $error = "Error loading cats: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cat Profiles - PurrVet Clinic</title>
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

        /* Sidebar Styles (same as dashboard) */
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

        .btn-primary {
            background: linear-gradient(45deg, #4facfe 0%, #00f2fe 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(79, 172, 254, 0.3);
        }

        .content-area {
            padding: 30px;
        }

        /* Search and Filters */
        .search-filters {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
            display: flex;
            gap: 20px;
            align-items: center;
            flex-wrap: wrap;
        }

        .search-group {
            flex: 1;
            min-width: 250px;
        }

        .search-input {
            width: 100%;
            padding: 12px 20px;
            padding-left: 45px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .search-input:focus {
            outline: none;
            border-color: #4facfe;
            box-shadow: 0 0 0 3px rgba(79, 172, 254, 0.1);
        }

        .search-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #999;
        }

        .filter-group {
            min-width: 150px;
        }

        .filter-select {
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 1rem;
            background: white;
            cursor: pointer;
        }

        /* Cats Grid */
        .cats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
        }

        .cat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            border: 1px solid #e2e8f0;
            transition: all 0.3s ease;
        }

        .cat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        }

        .cat-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        .cat-avatar-large {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(45deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
        }

        .cat-info h3 {
            font-size: 1.4rem;
            font-weight: 600;
            color: #2d3748;
            margin-bottom: 5px;
        }

        .cat-breed {
            color: #718096;
            font-size: 0.9rem;
        }

        .cat-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 20px;
        }

        .detail-item {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.9rem;
        }

        .detail-item i {
            width: 16px;
            color: #667eea;
        }

        .cat-owner {
            background: #f7fafc;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .cat-owner h4 {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 8px;
            color: #2d3748;
        }

        .cat-actions {
            display: flex;
            gap: 10px;
        }

        .btn-small {
            padding: 8px 15px;
            font-size: 0.8rem;
            border-radius: 8px;
        }

        .btn-secondary {
            background: #e2e8f0;
            color: #4a5568;
        }

        .btn-secondary:hover {
            background: #cbd5e0;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }

        .empty-state i {
            font-size: 4rem;
            color: #cbd5e0;
            margin-bottom: 20px;
        }

        .empty-state h3 {
            font-size: 1.5rem;
            color: #4a5568;
            margin-bottom: 10px;
        }

        .empty-state p {
            color: #718096;
            margin-bottom: 20px;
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
                <h1 class="page-title">Cat Profiles</h1>
                <div class="header-actions">
                    <a href="add-cat.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i>
                        Add New Cat
                    </a>
                </div>
            </header>

            <div class="content-area">
                <!-- Search and Filters -->
                <div class="search-filters">
                    <form method="GET" style="display: contents;">
                        <div class="search-group" style="position: relative;">
                            <i class="fas fa-search search-icon"></i>
                            <input type="text" name="search" class="search-input" 
                                   placeholder="Search cats by name or owner..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        
                        <div class="filter-group">
                            <select name="breed" class="filter-select" onchange="this.form.submit()">
                                <option value="">All Breeds</option>
                                <?php foreach ($breeds as $breed): ?>
                                    <option value="<?php echo htmlspecialchars($breed); ?>" 
                                            <?php echo $filter_breed === $breed ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($breed); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn btn-secondary">
                            <i class="fas fa-filter"></i>
                            Filter
                        </button>
                        
                        <?php if (!empty($search) || !empty($filter_breed)): ?>
                            <a href="cats.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i>
                                Clear
                            </a>
                        <?php endif; ?>
                    </form>
                </div>

                <!-- Cats Grid -->
                <?php if (!empty($cats)): ?>
                    <div class="cats-grid">
                        <?php foreach ($cats as $cat): ?>
                            <div class="cat-card">
                                <div class="cat-header">
                                    <div class="cat-avatar-large">
                                        <i class="fas fa-cat"></i>
                                    </div>
                                    <div class="cat-info">
                                        <h3><?php echo htmlspecialchars($cat['name']); ?></h3>
                                        <div class="cat-breed"><?php echo htmlspecialchars($cat['breed'] ?? 'Mixed Breed'); ?></div>
                                    </div>
                                </div>

                                <div class="cat-details">
                                    <div class="detail-item">
                                        <i class="fas fa-venus-mars"></i>
                                        <span><?php echo ucfirst($cat['gender']); ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <i class="fas fa-weight"></i>
                                        <span><?php echo $cat['weight'] ? $cat['weight'] . ' kg' : 'N/A'; ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <i class="fas fa-birthday-cake"></i>
                                        <span><?php echo $cat['birth_date'] ? date('M j, Y', strtotime($cat['birth_date'])) : 'Unknown'; ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <i class="fas fa-calendar-check"></i>
                                        <span><?php echo $cat['total_appointments']; ?> visits</span>
                                    </div>
                                </div>

                                <?php if ($cat['owner_first_name'] || $cat['owner_last_name']): ?>
                                    <div class="cat-owner">
                                        <h4>Owner Information</h4>
                                        <p><strong><?php echo htmlspecialchars(trim($cat['owner_first_name'] . ' ' . $cat['owner_last_name'])); ?></strong></p>
                                        <?php if ($cat['owner_phone']): ?>
                                            <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($cat['owner_phone']); ?></p>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>

                                <div class="cat-actions">
                                    <a href="cat-profile.php?id=<?php echo $cat['id']; ?>" class="btn btn-primary btn-small">
                                        <i class="fas fa-eye"></i>
                                        View Profile
                                    </a>
                                    <a href="edit-cat.php?id=<?php echo $cat['id']; ?>" class="btn btn-secondary btn-small">
                                        <i class="fas fa-edit"></i>
                                        Edit
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-cat"></i>
                        <h3>No Cats Found</h3>
                        <p>
                            <?php if (!empty($search) || !empty($filter_breed)): ?>
                                No cats match your search criteria. Try adjusting your filters.
                            <?php else: ?>
                                Start managing your feline patients by adding their profiles.
                            <?php endif; ?>
                        </p>
                        <a href="add-cat.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i>
                            Add First Cat
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
        // Auto-submit search form when typing stops
        let searchTimeout;
        document.querySelector('[name="search"]').addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                this.form.submit();
            }, 500);
        });
    </script>
</body>
</html>
