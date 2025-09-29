<?php
require_once __DIR__ . '/../../config/database.php';

// Get all promotions
try {
    $stmt = $pdo->query("SELECT * FROM promotion ORDER BY promotion_id DESC");
    $promotions = $stmt->fetchAll();
    
    echo "Number of promotions: " . count($promotions) . "\n\n";
    
    foreach ($promotions as $promo) {
        echo "ID: " . $promo['promotion_id'] . "\n";
        echo "Title: " . $promo['title'] . "\n";
        echo "Description: " . $promo['description'] . "\n";
        echo "Start Date: " . $promo['start_date'] . "\n";
        echo "End Date: " . $promo['end_date'] . "\n";
        echo "Status: " . ($promo['status'] ? 'Active' : 'Inactive') . "\n";
        echo "----------------------------\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
