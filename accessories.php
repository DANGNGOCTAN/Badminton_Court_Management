<?php
session_start();
require_once 'config/database.php';

$page_title = 'Phụ kiện - HP Badminton';

// Lấy danh sách phụ kiện
$stmt = $pdo->query("SELECT * FROM accessory WHERE stock_quantity > 0 ORDER BY accessory_id");
$accessories = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <h2 class="mb-4">Phụ Kiện Cầu Lông</h2>
    </div>
</div>

<div class="row">
    <?php foreach($accessories as $accessory): ?>
    <div class="col-md-6 col-lg-4 mb-4">
        <div class="card h-100">
            <div class="card-body">
                <h5 class="card-title"><?php echo htmlspecialchars($accessory['name']); ?></h5>
                <p class="card-text"><?php echo htmlspecialchars($accessory['description']); ?></p>
                <div class="d-flex justify-content-between align-items-center">
                    <span class="price-tag"><?php echo number_format($accessory['price']); ?> VNĐ</span>
                    <span class="badge bg-info">Còn <?php echo $accessory['stock_quantity']; ?></span>
                </div>
            </div>
            <div class="card-footer bg-transparent">
                <?php if(isset($_SESSION['user_id'])): ?>
                    <a href="order_accessory.php?id=<?php echo $accessory['accessory_id']; ?>" class="btn btn-primary w-100">
                        <i class="fas fa-shopping-cart"></i> Mua ngay
                    </a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-secondary w-100">
                        <i class="fas fa-sign-in-alt"></i> Đăng nhập để mua
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php include 'includes/footer.php'; ?>
