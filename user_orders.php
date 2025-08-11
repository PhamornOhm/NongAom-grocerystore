<?php 
include 'db.php'; 
session_start();  

// ตรวจสอบว่ามีการเข้าสู่ระบบหรือไม่ 
if (!isset($_SESSION['UserID'])) {     
    header("Location: login.php");
    exit();
}  

$user_id = $_SESSION['UserID']; // ดึง UserID จาก session 

// ดึงข้อมูลคำสั่งซื้อและตรวจสอบว่ามีการอัปโหลดสลิปหรือไม่
$sql = "SELECT o.*, 
        (SELECT COUNT(*) FROM PaymentSlips WHERE OrderID = o.OrderID) AS HasSlip 
        FROM `orders` o 
        WHERE o.UserID = '$user_id' 
        ORDER BY o.OrderDate DESC"; 
$result = $conn->query($sql);  

// ตรวจสอบว่าคำสั่ง SQL ทำงานสำเร็จหรือไม่ 
if (!$result) {     
    die("Query Failed: " . $conn->error); 
} 

// ดึงข้อมูลผู้ใช้
$user_sql = "SELECT * FROM User WHERE UserID = '$user_id'";
$user_result = $conn->query($user_sql);
$user = $user_result->fetch_assoc();
?>  

<!DOCTYPE html> 
<html lang="th"> 
<head>     
    <meta charset="UTF-8">     
    <meta name="viewport" content="width=device-width, initial-scale=1.0">     
    <title>ประวัติคำสั่งซื้อของฉัน</title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>
    <style>         
        body {             
            font-family: 'Kanit', sans-serif;             
            background-color: #f8f9fa;
            color: #333;
        }
        
        .container {
            padding: 30px 15px;
        }
        
        .page-header {
            background-color: #ffffff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.05);
            margin-bottom: 25px;
            position: relative;
            overflow: hidden;
        }
        
        .page-header::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 5px;
            height: 100%;
            background: #28a745;
        }
        
        .page-header h2 {
            margin: 0;
            font-weight: 600;
            color: #333;
        }
        
        .order-card {
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
            overflow: hidden;
            transition: transform 0.2s;
        }
        
        .order-card:hover {
            transform: translateY(-5px);
        }
        
        .order-header {
            padding: 15px 20px;
            border-bottom: 1px solid #f1f1f1;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background-color: #f8f9fa;
        }
        
        .order-header .order-id {
            font-weight: 600;
            font-size: 18px;
            color: #333;
        }
        
        .order-header .order-date {
            color: #6c757d;
            font-size: 14px;
        }
        
        .order-body {
            padding: 20px;
        }
        
        .status-row {
            display: flex;
            flex-wrap: wrap;
            margin-bottom: 15px;
        }
        
        .status-item {
            flex: 1;
            min-width: 150px;
            margin-bottom: 10px;
        }
        
        .status-label {
            font-size: 13px;
            color: #6c757d;
            margin-bottom: 5px;
        }
        
        .status-value {
            font-weight: 500;
        }
        
        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .badge-pending {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .badge-shipped {
            background-color: #cce5ff;
            color: #004085;
        }
        
        .badge-delivered {
            background-color: #d4edda;
            color: #155724;
        }
        
        .badge-cancelled {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .badge-paid {
            background-color: #d4edda;
            color: #155724;
        }
        
        .badge-unpaid {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .action-button {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 4px;
            font-size: 14px;
            font-weight: 500;
            text-decoration: none;
            text-align: center;
            transition: all 0.2s;
        }
        
        .btn-view {
            background-color: #28a745;
            color: white;
        }
        
        .btn-view:hover {
            background-color: #218838;
            color: white;
            text-decoration: none;
        }
        
        .btn-back {
            background-color: #6c757d;
            color: white;
        }
        
        .btn-back:hover {
            background-color: #5a6268;
            color: white;
            text-decoration: none;
        }
        
        .icon-text {
            margin-right: 5px;
        }
        
        .no-orders {
            background-color: #fff;
            border-radius: 8px;
            padding: 40px 20px;
            text-align: center;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.05);
        }
        
        .no-orders i {
            font-size: 50px;
            color: #6c757d;
            margin-bottom: 15px;
        }
        
        .no-orders h3 {
            font-weight: 500;
            margin-bottom: 15px;
        }
        
        .user-info {
            margin-bottom: 20px;
            display: flex;
            align-items: center;
        }
        
        .user-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background-color: #28a745;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            font-weight: 600;
            margin-right: 15px;
        }
        
        .user-details h4 {
            margin: 0;
            font-size: 18px;
            font-weight: 600;
        }
        
        .user-details p {
            margin: 0;
            color: #6c757d;
            font-size: 14px;
        }
        
        @media (max-width: 768px) {
            .status-item {
                flex: 0 0 50%;
            }
        }
    </style> 
</head> 
<body>     
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <a href="user_products.php" class="btn btn-back">
                <i class="fas fa-arrow-left icon-text"></i>กลับไปหน้าสินค้า
            </a>
        </div>
        
        <div class="page-header">
            <div class="user-info">
                <div class="user-avatar">
                    <?= strtoupper(substr($user['FullName'], 0, 1)) ?>
                </div>
                <div class="user-details">
                    <h4><?= $user['FullName'] ?></h4>
                    <p><?= $user['Username'] ?></p>
                </div>
            </div>
            <h2>ประวัติคำสั่งซื้อของฉัน</h2>
        </div>
        
        <?php if ($result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <div class="order-card">
                    <div class="order-header">
                        <div class="order-id">
                            <i class="fas fa-shopping-bag icon-text"></i>คำสั่งซื้อ #<?= $row['OrderID'] ?>
                        </div>
                        <div class="order-date">
                            <i class="far fa-calendar-alt icon-text"></i><?= date('d/m/Y', strtotime($row['OrderDate'])) ?>
                        </div>
                    </div>
                    <div class="order-body">
                        <div class="status-row">
                            <div class="status-item">
                                <div class="status-label">สถานะคำสั่งซื้อ</div>
                                <div class="status-value">
                                    <?php 
                                    $orderStatusClass = '';
                                    $orderStatusText = '';
                                    
                                    switch ($row['OrderStatus']) {
                                        case 'Pending':
                                            $orderStatusClass = 'badge-pending';
                                            $orderStatusText = 'รอดำเนินการ';
                                            break;
                                        case 'Shipped':
                                            $orderStatusClass = 'badge-shipped';
                                            $orderStatusText = 'จัดส่งแล้ว';
                                            break;
                                        case 'Delivered':
                                            $orderStatusClass = 'badge-delivered';
                                            $orderStatusText = 'จัดส่งเรียบร้อย';
                                            break;
                                        case 'Cancelled':
                                            $orderStatusClass = 'badge-cancelled';
                                            $orderStatusText = 'ยกเลิก';
                                            break;
                                        default:
                                            $orderStatusClass = 'badge-pending';
                                            $orderStatusText = $row['OrderStatus'];
                                    }
                                    ?>
                                    <span class="status-badge <?= $orderStatusClass ?>">
                                        <?= $orderStatusText ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="status-item">
                                <div class="status-label">วิธีชำระเงิน</div>
                                <div class="status-value">
                                    <?php 
                                    $paymentMethod = '';
                                    $paymentIcon = '';
                                    
                                    switch ($row['PaymentMethod']) {
                                        case 'Cash':
                                            $paymentMethod = 'เงินสด';
                                            $paymentIcon = 'fa-money-bill-wave';
                                            break;
                                        case 'Credit Card':
                                            $paymentMethod = 'บัตรเครดิต';
                                            $paymentIcon = 'fa-credit-card';
                                            break;
                                        case 'Bank Transfer':
                                            $paymentMethod = 'โอนเงิน';
                                            $paymentIcon = 'fa-university';
                                            break;
                                        default:
                                            $paymentMethod = $row['PaymentMethod'];
                                            $paymentIcon = 'fa-money-bill';
                                    }
                                    ?>
                                    <i class="fas <?= $paymentIcon ?> icon-text"></i><?= $paymentMethod ?>
                                </div>
                            </div>
                            
                            <div class="status-item">
                                <div class="status-label">สถานะชำระเงิน</div>
                                <div class="status-value">
                                    <?php if ($row['PaymentStatus'] == 'Paid'): ?>
                                        <span class="status-badge badge-paid">
                                            <i class="fas fa-check-circle icon-text"></i>ชำระแล้ว
                                        </span>
                                    <?php else: ?>
                                        <span class="status-badge badge-unpaid">
                                            <i class="fas fa-clock icon-text"></i>รอชำระเงิน
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="status-item">
                                <div class="status-label">สลิปการชำระเงิน</div>
                                <div class="status-value">
                                    <?php if ($row['HasSlip'] > 0): ?>
                                        <span class="status-badge badge-paid">
                                            <i class="fas fa-receipt icon-text"></i>มีสลิป
                                        </span>
                                    <?php else: ?>
                                        <span class="status-badge badge-unpaid">
                                            <i class="fas fa-times-circle icon-text"></i>ไม่มีสลิป
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="text-right">
                            <a href="order_details.php?OrderID=<?= $row['OrderID'] ?>" class="action-button btn-view">
                                <i class="fas fa-eye icon-text"></i>ดูรายละเอียด
                            </a>
                            
                            <?php if ($row['PaymentStatus'] == 'Pending'): ?>
                                <a href="upload_slip.php?order_id=<?= $row['OrderID'] ?>" class="action-button btn-view ml-2">
                                    <i class="fas fa-upload icon-text"></i>อัปโหลดสลิป
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="no-orders">
                <i class="fas fa-shopping-cart"></i>
                <h3>คุณยังไม่มีคำสั่งซื้อ</h3>
                <p>เริ่มช้อปปิ้งและสั่งซื้อสินค้าเพื่อดูประวัติคำสั่งซื้อของคุณที่นี่</p>
                <a href="user_products.php" class="btn btn-success mt-3">
                    <i class="fas fa-shopping-bag icon-text"></i>เลือกซื้อสินค้า
                </a>
            </div>
        <?php endif; ?>
    </div>
</body> 
</html>