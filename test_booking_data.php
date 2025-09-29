<?php
session_start();
require_once 'config/database.php';

// Test session
echo "<h2>Session Test</h2>";
echo "<p>User ID: " . (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'NOT SET') . "</p>";
echo "<p>Username: " . (isset($_SESSION['username']) ? $_SESSION['username'] : 'NOT SET') . "</p>";

// Test database connection
echo "<h2>Database Test</h2>";
try {
    $test = $pdo->query("SELECT COUNT(*) as count FROM booking");
    $result = $test->fetch();
    echo "<p>Total bookings in database: " . $result['count'] . "</p>";
    
    if (isset($_SESSION['user_id'])) {
        $userBookings = $pdo->prepare("SELECT COUNT(*) as count FROM booking WHERE account_id = ?");
        $userBookings->execute([$_SESSION['user_id']]);
        $userResult = $userBookings->fetch();
        echo "<p>Bookings for user " . $_SESSION['user_id'] . ": " . $userResult['count'] . "</p>";
        
        // Add some test data if none exists
        if ($userResult['count'] == 0) {
            echo "<h3>Creating test booking...</h3>";
            
            // First get a court
            $courtQuery = $pdo->query("SELECT court_id FROM court LIMIT 1");
            $court = $courtQuery->fetch();
            
            if ($court) {
                $insertBooking = $pdo->prepare("
                    INSERT INTO booking (account_id, court_id, booking_date, start_time, end_time, total_price, status, payment_method) 
                    VALUES (?, ?, '2025-09-26', '08:00:00', '09:00:00', 100000, 'confirmed', 'cod')
                ");
                $insertBooking->execute([$_SESSION['user_id'], $court['court_id']]);
                echo "<p>Test booking created!</p>";
                
                // Check again
                $userBookings2 = $pdo->prepare("SELECT COUNT(*) as count FROM booking WHERE account_id = ?");
                $userBookings2->execute([$_SESSION['user_id']]);
                $userResult2 = $userBookings2->fetch();
                echo "<p>Bookings for user after insert: " . $userResult2['count'] . "</p>";
            } else {
                echo "<p>No courts found in database!</p>";
                
                // Create a test court
                $insertCourt = $pdo->prepare("INSERT INTO court (court_name, hourly_rate) VALUES ('Sân test', 50000)");
                $insertCourt->execute();
                echo "<p>Test court created!</p>";
                
                $courtId = $pdo->lastInsertId();
                $insertBooking = $pdo->prepare("
                    INSERT INTO booking (account_id, court_id, booking_date, start_time, end_time, total_price, status, payment_method) 
                    VALUES (?, ?, '2025-09-26', '08:00:00', '09:00:00', 100000, 'confirmed', 'cod')
                ");
                $insertBooking->execute([$_SESSION['user_id'], $courtId]);
                echo "<p>Test booking with test court created!</p>";
            }
        }
    }
    
} catch (Exception $e) {
    echo "<p>Database error: " . $e->getMessage() . "</p>";
}
?>

<a href="my_bookings.php">Go back to My Bookings</a>