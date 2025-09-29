<?php
require_once '../config/database.php';

echo "<h2>Sửa lỗi trạng thái tài khoản</h2>";

try {
    // Cập nhật các tài khoản có status = 'active' thành 1
    $stmt = $pdo->prepare("UPDATE account SET status = 1 WHERE status = 'active'");
    $updated1 = $stmt->execute();
    $count1 = $stmt->rowCount();
    
    // Cập nhật các tài khoản có status = 'inactive' thành 0
    $stmt = $pdo->prepare("UPDATE account SET status = 0 WHERE status = 'inactive'");
    $updated2 = $stmt->execute();
    $count2 = $stmt->rowCount();
    
    echo "<p>✅ Đã cập nhật $count1 tài khoản từ 'active' thành 1</p>";
    echo "<p>✅ Đã cập nhật $count2 tài khoản từ 'inactive' thành 0</p>";
    
    // Kiểm tra lại tất cả tài khoản
    $stmt = $pdo->query("SELECT account_id, username, status FROM account ORDER BY account_id");
    $accounts = $stmt->fetchAll();
    
    echo "<h3>Danh sách tài khoản sau khi sửa:</h3>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>Username</th><th>Status</th><th>Can Login?</th></tr>";
    
    foreach ($accounts as $account) {
        $canLogin = ($account['status'] == 1) ? 'YES' : 'NO';
        $statusDisplay = ($account['status'] == 1) ? 'Active (1)' : 'Inactive (' . $account['status'] . ')';
        
        echo "<tr>";
        echo "<td>" . $account['account_id'] . "</td>";
        echo "<td>" . htmlspecialchars($account['username']) . "</td>";
        echo "<td>" . $statusDisplay . "</td>";
        echo "<td style='color: " . ($canLogin == 'YES' ? 'green' : 'red') . "'>" . $canLogin . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (Exception $e) {
    echo "<p>❌ Lỗi: " . $e->getMessage() . "</p>";
}
?>

<br><br>
<a href="users.php">← Quay lại quản lý người dùng</a>