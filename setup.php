<?php
/**
 * PurrVet Setup Script
 * Run this file once to set up the database automatically
 */

require_once 'config/database.php';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PurrVet Setup</title>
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .setup-container {
            background: white;
            border-radius: 20px;
            padding: 50px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.15);
            max-width: 600px;
            text-align: center;
        }

        .logo {
            font-size: 4rem;
            color: #667eea;
            margin-bottom: 20px;
        }

        h1 {
            font-size: 2.5rem;
            color: #2d3748;
            margin-bottom: 10px;
        }

        .subtitle {
            color: #718096;
            margin-bottom: 40px;
            font-size: 1.1rem;
        }

        .btn {
            padding: 15px 30px;
            background: linear-gradient(45deg, #4facfe 0%, #00f2fe 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s ease;
            margin: 10px;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(79, 172, 254, 0.3);
        }

        .status {
            padding: 15px;
            margin: 20px 0;
            border-radius: 10px;
            display: none;
        }

        .status.success {
            background: #f0fff4;
            color: #22543d;
            border: 1px solid #9ae6b4;
        }

        .status.error {
            background: #fed7d7;
            color: #822727;
            border: 1px solid #feb2b2;
        }

        .instructions {
            text-align: left;
            background: #f7fafc;
            padding: 30px;
            border-radius: 15px;
            margin-top: 30px;
        }

        .instructions h3 {
            color: #2d3748;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .instructions ul {
            margin-left: 20px;
        }

        .instructions li {
            margin-bottom: 10px;
            color: #4a5568;
        }

        .credentials {
            background: #667eea;
            color: white;
            padding: 20px;
            border-radius: 12px;
            margin-top: 20px;
        }

        .credentials h4 {
            margin-bottom: 15px;
            font-size: 1.2rem;
        }

        .cred-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            padding: 8px 0;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
    </style>
</head>
<body>
    <div class="setup-container">
        <i class="fas fa-cat logo"></i>
        <h1>PurrVet Setup</h1>
        <p class="subtitle">Cat Veterinary Management System</p>

        <div id="status" class="status"></div>

        <button id="setupBtn" class="btn" onclick="runSetup()">
            <i class="fas fa-database"></i>
            Setup Database
        </button>

        <div class="instructions">
            <h3><i class="fas fa-info-circle"></i> Setup Instructions</h3>
            <ul>
                <li>Make sure XAMPP is running (Apache + MySQL)</li>
                <li>Click "Setup Database" to create the database schema</li>
                <li>The system will create sample data for testing</li>
                <li>After setup, you can access the application at the main page</li>
            </ul>
        </div>

        <div class="credentials">
            <h4><i class="fas fa-key"></i> Default Login Credentials</h4>
            <div class="cred-item">
                <span><strong>Admin:</strong></span>
                <span>admin / admin123</span>
            </div>
            <div class="cred-item">
                <span><strong>Veterinarian:</strong></span>
                <span>drsmith / vet123</span>
            </div>
        </div>

        <div style="margin-top: 30px;">
            <a href="index.html" class="btn" style="background: #48bb78;">
                <i class="fas fa-sign-in-alt"></i>
                Go to Login
            </a>
        </div>
    </div>

    <script>
        async function runSetup() {
            const statusDiv = document.getElementById('status');
            const setupBtn = document.getElementById('setupBtn');
            
            statusDiv.style.display = 'block';
            statusDiv.className = 'status';
            statusDiv.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Setting up database...';
            
            setupBtn.disabled = true;
            setupBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Setting up...';

            try {
                const response = await fetch('database/run_setup.php', {
                    method: 'POST'
                });
                
                const result = await response.json();
                
                if (result.success) {
                    statusDiv.className = 'status success';
                    statusDiv.innerHTML = '<i class="fas fa-check-circle"></i> ' + result.message;
                    setupBtn.innerHTML = '<i class="fas fa-check"></i> Setup Complete';
                } else {
                    statusDiv.className = 'status error';
                    statusDiv.innerHTML = '<i class="fas fa-exclamation-triangle"></i> ' + result.message;
                    setupBtn.disabled = false;
                    setupBtn.innerHTML = '<i class="fas fa-database"></i> Retry Setup';
                }
            } catch (error) {
                statusDiv.className = 'status error';
                statusDiv.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Setup failed: ' + error.message;
                setupBtn.disabled = false;
                setupBtn.innerHTML = '<i class="fas fa-database"></i> Retry Setup';
            }
        }
    </script>
</body>
</html>
