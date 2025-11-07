<?php
/**
 * Database Setup Runner
 * This script executes the SQL setup file
 */

header('Content-Type: application/json');

try {
    // Read the SQL setup file
    $sqlFile = __DIR__ . '/setup.sql';
    
    if (!file_exists($sqlFile)) {
        throw new Exception('Setup SQL file not found');
    }
    
    $sql = file_get_contents($sqlFile);
    
    if ($sql === false) {
        throw new Exception('Could not read SQL setup file');
    }
    
    // Connect to MySQL without database first
    $host = 'localhost';
    $username = 'root';
    $password = '';
    
    $conn = new PDO("mysql:host=$host", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Split SQL into individual statements
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    
    // Execute each statement
    foreach ($statements as $statement) {
        if (!empty($statement)) {
            $conn->exec($statement);
        }
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Database setup completed successfully! The cat veterinary clinic database has been created with sample data.'
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Setup error: ' . $e->getMessage()
    ]);
}
?>
