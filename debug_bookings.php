<?php
session_start();
require_once 'config/database.php';

echo "<h2>Debug Booking Information</h2>";
echo "<p>Session User ID: " . (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'NOT SET') . "</p>";
echo "<p>Session Username: " . (isset($_SESSION['username']) ? $_SESSION['username'] : 'NOT SET') . "</p>";

if (isset($_SESSION['user_id'])) {
    // Check if user exists in database
    $userCheck = $pdo->prepare("SELECT * FROM accounts WHERE account_id = ?");
    $userCheck->execute([$_SESSION['user_id']]);
    $user = $userCheck->fetch();
    
    echo "<h3>User in Database:</h3>";
    echo "<pre>" . print_r($user, true) . "</pre>";
    
    // Check bookings with different query
    $stmt = $pdo->prepare("SELECT * FROM booking WHERE account_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $bookings = $stmt->fetchAll();
    
    echo "<h3>Direct Booking Query (without JOIN):</h3>";
    echo "<p>Number of bookings: " . count($bookings) . "</p>";
    echo "<pre>" . print_r($bookings, true) . "</pre>";
    
    // Check with JOIN
    $stmt2 = $pdo->prepare("
        SELECT b.*, c.court_name 
        FROM booking b 
        LEFT JOIN court c ON b.court_id = c.court_id 
        WHERE b.account_id = ? 
        ORDER BY b.booking_date DESC, b.start_time DESC
    ");
    $stmt2->execute([$_SESSION['user_id']]);
    $bookingsWithCourt = $stmt2->fetchAll();
    
    echo "<h3>Booking Query with LEFT JOIN:</h3>";
    echo "<p>Number of bookings: " . count($bookingsWithCourt) . "</p>";
    echo "<pre>" . print_r($bookingsWithCourt, true) . "</pre>";
    
    // Check all courts
    $courtStmt = $pdo->prepare("SELECT * FROM court");
    $courtStmt->execute();
    $courts = $courtStmt->fetchAll();
    
    echo "<h3>All Courts:</h3>";
    echo "<pre>" . print_r($courts, true) . "</pre>";
    
    // Check all bookings
    $allBookings = $pdo->prepare("SELECT * FROM booking LIMIT 10");
    $allBookings->execute();
    $all = $allBookings->fetchAll();
    
    echo "<h3>All Bookings (first 10):</h3>";
    echo "<pre>" . print_r($all, true) . "</pre>";
} else {
    echo "<p>User not logged in!</p>";
}
?>