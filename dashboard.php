<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: index.html');
    exit;
}

require_once 'config/database.php';

// Get user info
$user_name = $_SESSION['first_name'] . ' ' . $_SESSION['last_name'];
$user_role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

// Get dashboard statistics
try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Count total cats
    $catQuery = "SELECT COUNT(*) as total_cats FROM cats";
    $catStmt = $db->prepare($catQuery);
    $catStmt->execute();
    $totalCats = $catStmt->fetch(PDO::FETCH_ASSOC)['total_cats'];
    
    // Count today's appointments
    $appointmentQuery = "SELECT COUNT(*) as today_appointments FROM appointments WHERE DATE(appointment_date) = CURDATE()";
    $appointmentStmt = $db->prepare($appointmentQuery);
    $appointmentStmt->execute();
    $todayAppointments = $appointmentStmt->fetch(PDO::FETCH_ASSOC)['today_appointments'];
    
    // Count pending vaccinations (due within next 30 days)
    $vaccinationQuery = "SELECT COUNT(*) as pending_vaccinations FROM vaccinations WHERE next_due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
    $vaccinationStmt = $db->prepare($vaccinationQuery);
    $vaccinationStmt->execute();
    $pendingVaccinations = $vaccinationStmt->fetch(PDO::FETCH_ASSOC)['pending_vaccinations'];
    
    // Get recent cats
    $recentCatsQuery = "SELECT c.*, co.first_name as owner_first_name, co.last_name as owner_last_name 
                       FROM cats c 
                       LEFT JOIN cat_owners co ON c.owner_id = co.id 
                       ORDER BY c.created_at DESC LIMIT 5";
    $recentCatsStmt = $db->prepare($recentCatsQuery);
    $recentCatsStmt->execute();
    $recentCats = $recentCatsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get upcoming appointments
    $upcomingQuery = "SELECT a.*, c.name as cat_name, co.first_name as owner_first_name, co.last_name as owner_last_name
                     FROM appointments a
                     JOIN cats c ON a.cat_id = c.id
                     LEFT JOIN cat_owners co ON c.owner_id = co.id
                     WHERE a.appointment_date >= NOW() AND a.status = 'scheduled'
                     ORDER BY a.appointment_date ASC LIMIT 5";
    $upcomingStmt = $db->prepare($upcomingQuery);
    $upcomingStmt->execute();
    $upcomingAppointments = $upcomingStmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $totalCats = 0;
    $todayAppointments = 0;
    $pendingVaccinations = 0;
    $recentCats = [];
    $upcomingAppointments = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PurrVet Dashboard - Cat Veterinary Management</title>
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

        .btn-primary {
            background: linear-gradient(45deg, #4facfe 0%, #00f2fe 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(79, 172, 254, 0.3);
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

        /* Dashboard Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            border: 1px solid #e2e8f0;
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        }

        .stat-card .icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            margin-bottom: 20px;
        }

        .stat-card.cats .icon {
            background: linear-gradient(45deg, #ff9a9e 0%, #fecfef 100%);
            color: #fff;
        }

        .stat-card.appointments .icon {
            background: linear-gradient(45deg, #a8edea 0%, #fed6e3 100%);
            color: #fff;
        }

        .stat-card.vaccinations .icon {
            background: linear-gradient(45deg, #ffecd2 0%, #fcb69f 100%);
            color: #fff;
        }

        .stat-card.health .icon {
            background: linear-gradient(45deg, #a8e6cf 0%, #88d8a3 100%);
            color: #fff;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: #2d3748;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #718096;
            font-weight: 500;
        }

        /* Content Cards */
        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-top: 30px;
        }

        .content-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            border: 1px solid #e2e8f0;
        }

        .content-card h3 {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 20px;
            color: #2d3748;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .cat-list, .appointment-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .cat-item, .appointment-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            background: #f7fafc;
            border-radius: 10px;
            transition: all 0.3s ease;
        }

        .cat-item:hover, .appointment-item:hover {
            background: #e2e8f0;
            transform: translateX(5px);
        }

        .cat-avatar, .appointment-icon {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            color: white;
            background: linear-gradient(45deg, #667eea 0%, #764ba2 100%);
        }

        .item-info h4 {
            font-weight: 600;
            color: #2d3748;
            margin-bottom: 3px;
        }

        .item-info p {
            color: #718096;
            font-size: 0.85rem;
        }

        .logout-btn {
            background: #e53e3e !important;
            color: white !important;
        }

        .logout-btn:hover {
            background: #c53030 !important;
            transform: translateY(-1px);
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

            .content-grid {
                grid-template-columns: 1fr;
            }

            .stats-grid {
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
                    <a href="dashboard.php" class="nav-link active">
                        <i class="fas fa-home"></i>
                        <span>Dashboard</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="cats.php" class="nav-link">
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
                <h1 class="page-title">Dashboard</h1>
                <div class="header-actions">
                    <a href="add-cat.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i>
                        Add New Cat
                    </a>
                    <a href="auth/logout.php" class="btn logout-btn">
                        <i class="fas fa-sign-out-alt"></i>
                        Logout
                    </a>
                </div>
            </header>

            <div class="content-area">
                <!-- Stats Cards -->
                <div class="stats-grid">
                    <div class="stat-card cats">
                        <div class="icon">
                            <i class="fas fa-cat"></i>
                        </div>
                        <div class="stat-number"><?php echo $totalCats; ?></div>
                        <div class="stat-label">Total Cats</div>
                    </div>

                    <div class="stat-card appointments">
                        <div class="icon">
                            <i class="fas fa-calendar-day"></i>
                        </div>
                        <div class="stat-number"><?php echo $todayAppointments; ?></div>
                        <div class="stat-label">Today's Appointments</div>
                    </div>

                    <div class="stat-card vaccinations">
                        <div class="icon">
                            <i class="fas fa-syringe"></i>
                        </div>
                        <div class="stat-number"><?php echo $pendingVaccinations; ?></div>
                        <div class="stat-label">Pending Vaccinations</div>
                    </div>

                    <div class="stat-card health">
                        <div class="icon">
                            <i class="fas fa-heart"></i>
                        </div>
                        <div class="stat-number">98%</div>
                        <div class="stat-label">Health Score</div>
                    </div>
                </div>

                <!-- Content Cards -->
                <div class="content-grid">
                    <div class="content-card">
                        <h3>
                            <i class="fas fa-cat" style="color: #667eea;"></i>
                            Recent Cats
                        </h3>
                        <div class="cat-list">
                            <?php if (!empty($recentCats)): ?>
                                <?php foreach ($recentCats as $cat): ?>
                                    <div class="cat-item">
                                        <div class="cat-avatar">
                                            <i class="fas fa-cat"></i>
                                        </div>
                                        <div class="item-info">
                                            <h4><?php echo htmlspecialchars($cat['name']); ?></h4>
                                            <p><?php echo htmlspecialchars($cat['breed'] ?? 'Mixed Breed'); ?> • Owner: <?php echo htmlspecialchars(($cat['owner_first_name'] ?? '') . ' ' . ($cat['owner_last_name'] ?? '')); ?></p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="cat-item">
                                    <div class="cat-avatar">
                                        <i class="fas fa-plus"></i>
                                    </div>
                                    <div class="item-info">
                                        <h4>No cats yet</h4>
                                        <p>Add your first feline patient</p>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="content-card">
                        <h3>
                            <i class="fas fa-calendar-alt" style="color: #4facfe;"></i>
                            Upcoming Appointments
                        </h3>
                        <div class="appointment-list">
                            <?php if (!empty($upcomingAppointments)): ?>
                                <?php foreach ($upcomingAppointments as $appointment): ?>
                                    <div class="appointment-item">
                                        <div class="appointment-icon">
                                            <i class="fas fa-clock"></i>
                                        </div>
                                        <div class="item-info">
                                            <h4><?php echo htmlspecialchars($appointment['cat_name']); ?></h4>
                                            <p><?php echo date('M j, Y g:i A', strtotime($appointment['appointment_date'])); ?> • <?php echo htmlspecialchars(ucfirst($appointment['appointment_type'])); ?></p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="appointment-item">
                                    <div class="appointment-icon">
                                        <i class="fas fa-calendar-plus"></i>
                                    </div>
                                    <div class="item-info">
                                        <h4>No upcoming appointments</h4>
                                        <p>Schedule a new appointment</p>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Add some interactivity
        document.querySelectorAll('.stat-card').forEach(card => {
            card.addEventListener('click', function() {
                // Add click animation
                this.style.transform = 'scale(0.95)';
                setTimeout(() => {
                    this.style.transform = '';
                }, 150);
            });
        });

        // Auto-refresh stats every 30 seconds
        setTimeout(function() {
            location.reload();
        }, 30000);
    </script>
</body>
</html>
