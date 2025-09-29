<?php
session_start();

// Kiểm tra đăng nhập và quyền admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

require_once '../config/database.php';
require_once '../includes/data_functions.php';

$page_title = "Quản lý đánh giá sân";

// Lấy thống kê đánh giá
$stmt = $pdo->query("
    SELECT 
        c.court_id,
        c.court_name,
        c.location,
        AVG(f.rating) as avg_rating,
        COUNT(f.feedback_id) as total_ratings,
        COUNT(CASE WHEN f.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as recent_ratings
    FROM court c
    LEFT JOIN feedback f ON c.court_id = f.court_id
    GROUP BY c.court_id, c.court_name, c.location
    ORDER BY avg_rating DESC, total_ratings DESC
");
$court_ratings = $stmt->fetchAll();

// Lấy đánh giá gần nhất
$stmt = $pdo->query("
    SELECT 
        f.*,
        a.username,
        c.court_name
    FROM feedback f
    INNER JOIN account a ON f.account_id = a.account_id
    INNER JOIN court c ON f.court_id = c.court_id
    ORDER BY f.created_at DESC
    LIMIT 20
");
$recent_feedbacks = $stmt->fetchAll();

$content = ob_start();
?>

<div class="container mt-4">
    <h2><i class="fas fa-star"></i> Quản lý đánh giá sân</h2>
    
    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-chart-bar"></i> Thống kê đánh giá theo sân</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Sân</th>
                                    <th>Địa điểm</th>
                                    <th>Đánh giá TB</th>
                                    <th>Tổng đánh giá</th>
                                    <th>Đánh giá 30 ngày</th>
                                    <th>Hành động</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($court_ratings as $court): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($court['court_name']); ?></td>
                                    <td><?php echo htmlspecialchars($court['location']); ?></td>
                                    <td>
                                        <?php if ($court['avg_rating']): ?>
                                            <div class="d-flex align-items-center">
                                                <span class="me-1"><?php echo number_format($court['avg_rating'], 1); ?></span>
                                                <div>
                                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                                        <i class="fa<?php echo $i <= round($court['avg_rating']) ? 's' : 'r'; ?> fa-star text-warning small"></i>
                                                    <?php endfor; ?>
                                                </div>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted">Chưa có</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-primary"><?php echo $court['total_ratings']; ?></span>
                                    </td>
                                    <td>
                                        <span class="badge bg-info"><?php echo $court['recent_ratings']; ?></span>
                                    </td>
                                    <td>
                                        <a href="court_feedbacks.php?court_id=<?php echo $court['court_id']; ?>" 
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-eye"></i> Xem chi tiết
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-clock"></i> Đánh giá gần nhất</h5>
                </div>
                <div class="card-body" style="max-height: 600px; overflow-y: auto;">
                    <?php if (empty($recent_feedbacks)): ?>
                        <p class="text-muted">Chưa có đánh giá nào.</p>
                    <?php else: ?>
                        <?php foreach ($recent_feedbacks as $feedback): ?>
                            <div class="feedback-item mb-3 p-3 border rounded">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <strong><?php echo htmlspecialchars($feedback['court_name']); ?></strong>
                                        <br>
                                        <small class="text-muted">bởi <?php echo htmlspecialchars($feedback['username']); ?></small>
                                    </div>
                                    <small class="text-muted"><?php echo date('d/m/Y H:i', strtotime($feedback['created_at'])); ?></small>
                                </div>
                                <div class="mb-2">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="fa<?php echo $i <= $feedback['rating'] ? 's' : 'r'; ?> fa-star text-warning"></i>
                                    <?php endfor; ?>
                                    <span class="ms-1">(<?php echo $feedback['rating']; ?>/5)</span>
                                </div>
                                <?php if ($feedback['comment']): ?>
                                    <p class="mb-0 small"><?php echo nl2br(htmlspecialchars($feedback['comment'])); ?></p>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.feedback-item {
    background-color: #f8f9fa;
}
</style>

<?php
$content = ob_get_clean();
include 'template.php';
?>
