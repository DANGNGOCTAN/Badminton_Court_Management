<?php
require_once 'includes/data_functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $startDate = $_GET['start_date'] ?? date('Y-m-d');
    $endDate = $_GET['end_date'] ?? date('Y-m-d', strtotime('+6 days'));
    $courtId = $_GET['court_id'] ?? null;
    
    try {
        $bookings = getBookingsByDateRange($startDate, $endDate);
        
        // Lọc theo court nếu có
        if ($courtId) {
            $bookings = array_filter($bookings, function($booking) use ($courtId) {
                return $booking['court_id'] == $courtId;
            });
        }
        
        echo json_encode([
            'success' => true,
            'bookings' => array_values($bookings)
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage()
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'error' => 'Invalid request method'
    ]);
}
?>
