<?php
include 'db.php';
session_start();

// ตรวจสอบว่ามีการล็อกอินหรือไม่
if (!isset($_SESSION['UserID'])) {
    header("Location: login.php");
    exit();
}

$current_user_id = $_SESSION['UserID'];

// ตรวจสอบว่ามีการส่ง OrderID มาหรือไม่
if (!isset($_GET['OrderID']) || empty(trim($_GET['OrderID']))) {
    header("Location: user_orders.php");
    exit();
}

$order_id = mysqli_real_escape_string($conn, $_GET['OrderID']);

// ดึงข้อมูลคำสั่งซื้อ
$order_sql = "SELECT * FROM orders WHERE OrderID = '$order_id'";
$order_result = $conn->query($order_sql);

if (!$order_result || $order_result->num_rows == 0) {
    header("Location: user_orders.php");
    exit();
}

$order = $order_result->fetch_assoc();

// ตรวจสอบว่าผู้ใช้เป็นเจ้าของออเดอร์นี้หรือเป็นแอดมิน
if ($_SESSION['UserID'] != $order['UserID']) {
    $check_admin = "SELECT Role FROM User WHERE UserID = '$current_user_id'";
    $admin_result = $conn->query($check_admin);
    if (!$admin_result || $admin_result->num_rows == 0 || $admin_result->fetch_assoc()['Role'] != 'Admin') {
        header("Location: user_orders.php");
        exit();
    }
}

// ดึงข้อมูลรายการสินค้า
$sql = "SELECT od.*, p.ProductName, p.Price, p.ImageURL 
        FROM orderdetail od
        LEFT JOIN product p ON od.ProductID = p.ProductID
        WHERE od.OrderID = '$order_id'";

$result = $conn->query($sql);

if (!$result) {
    header("Location: user_orders.php");
    exit();
}

// ดึงข้อมูลสลิปการชำระเงิน (ถ้ามี)
$slip_sql = "SELECT * FROM PaymentSlips WHERE OrderID = '$order_id' ORDER BY UploadDate DESC LIMIT 1";
$slip_result = $conn->query($slip_sql);
$slip = $slip_result && $slip_result->num_rows > 0 ? $slip_result->fetch_assoc() : null;

// คำนวณยอดรวมทั้งหมด
$total_amount = 0;
$items = [];
while ($row = $result->fetch_assoc()) {
    $quantity = $row['Quantity'] ?? 0;
    $price = $row['Price'] ?? 0;
    $total_price = (!empty($row['TotalPrice']) && $row['TotalPrice'] > 0) ? 
                    $row['TotalPrice'] : 
                    ($quantity * $price);
    $total_amount += $total_price;
    $items[] = $row;
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายละเอียดคำสั่งซื้อ #<?= $order_id ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #333;
            --secondary-color: #666;
            --accent-color: #4CAF50;
            --background-color: #f9f9f9;
            --card-color: white;
            --border-color: #eee;
            --text-color: #333;
            --secondary-text-color: #666;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Prompt', sans-serif;
            background-color: var(--background-color);
            color: var(--text-color);
            line-height: 1.6;
            padding: 20px;
        }
        
        .container {
            max-width: 900px;
            margin: 0 auto;
        }
        
        .page-title {
            margin-bottom: 30px;
            text-align: center;
            position: relative;
        }
        
        .page-title h1 {
            font-size: 28px;
            font-weight: 500;
            color: var(--primary-color);
        }
        
        .page-title p {
            color: var(--secondary-text-color);
            font-size: 14px;
        }
        
        .card {
            background-color: var(--card-color);
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            padding: 30px;
            margin-bottom: 20px;
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 15px;
        }
        
        .card-title {
            font-weight: 500;
            font-size: 18px;
            color: var(--primary-color);
        }
        
        .order-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .info-item {
            margin-bottom: 15px;
        }
        
        .info-label {
            font-size: 13px;
            color: var(--secondary-text-color);
            margin-bottom: 5px;
        }
        
        .info-value {
            font-weight: 500;
        }
        
        .status-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .status-pending {
            background-color: #FFF3CD;
            color: #856404;
        }
        
        .status-shipped {
            background-color: #CCE5FF;
            color: #004085;
        }
        
        .status-delivered {
            background-color: #D4EDDA;
            color: #155724;
        }
        
        .status-cancelled {
            background-color: #F8D7DA;
            color: #721C24;
        }
        
        .status-paid {
            background-color: #D4EDDA;
            color: #155724;
        }
        
        .status-unpaid {
            background-color: #F8D7DA;
            color: #721C24;
        }
        
        .product-list {
            margin-bottom: 20px;
        }
        
        .product-item {
            display: flex;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid var(--border-color);
        }
        
        .product-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 4px;
            margin-right: 15px;
        }
        
        .product-details {
            flex-grow: 1;
        }
        
        .product-name {
            font-weight: 500;
            margin-bottom: 5px;
        }
        
        .product-price {
            color: var(--secondary-text-color);
            font-size: 14px;
        }
        
        .product-quantity {
            font-size: 14px;
            color: var(--secondary-text-color);
            margin-right: 15px;
        }
        
        .product-total {
            font-weight: 500;
            text-align: right;
            min-width: 100px;
        }
        
        .order-summary {
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid var(--border-color);
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
        }
        
        .summary-row.total {
            font-weight: 600;
            font-size: 18px;
            padding-top: 10px;
            margin-top: 10px;
            border-top: 1px solid var(--border-color);
        }
        
        .payment-info {
            text-align: center;
            margin-top: 20px;
        }
        
        .slip-image {
            max-width: 100%;
            max-height: 300px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            margin: 15px auto;
        }
        
        .btn {
            display: inline-block;
            padding: 10px 20px;
            border-radius: 4px;
            text-decoration: none;
            font-weight: 500;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s;
            border: none;
            font-family: 'Prompt', sans-serif;
        }
        
        .btn-primary {
            background-color: var(--accent-color);
            color: white;
        }
        
        .btn-primary:hover {
            background-color: #3d8b40;
        }
        
        .btn-secondary {
            background-color: #eee;
            color: var(--primary-color);
        }
        
        .btn-secondary:hover {
            background-color: #ddd;
        }
        
        .action-bar {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
        }
        
        @media (max-width: 768px) {
            .order-info {
                grid-template-columns: 1fr;
            }
            
            .product-item {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .product-image {
                margin-bottom: 10px;
            }
            
            .product-total {
                text-align: left;
                margin-top: 10px;
            }
            
            .action-bar {
                flex-direction: column;
                gap: 10px;
            }
            
            .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="page-title">
            <h1>รายละเอียดคำสั่งซื้อ</h1>
            <p>คำสั่งซื้อ #<?= $order_id ?> - <?= date('d/m/Y', strtotime($order['OrderDate'])) ?></p>
        </div>
        
        <div class="card">
            <div class="card-header">
                <div class="card-title">สถานะคำสั่งซื้อ</div>
                <div>
                    <?php 
                    $orderStatusClass = '';
                    $orderStatusText = '';
                    
                    switch ($order['OrderStatus']) {
                        case 'Pending':
                            $orderStatusClass = 'status-pending';
                            $orderStatusText = 'รอดำเนินการ';
                            break;
                        case 'Shipped':
                            $orderStatusClass = 'status-shipped';
                            $orderStatusText = 'จัดส่งแล้ว';
                            break;
                        case 'Delivered':
                            $orderStatusClass = 'status-delivered';
                            $orderStatusText = 'จัดส่งเรียบร้อย';
                            break;
                        case 'Cancelled':
                            $orderStatusClass = 'status-cancelled';
                            $orderStatusText = 'ยกเลิก';
                            break;
                        default:
                            $orderStatusClass = 'status-pending';
                            $orderStatusText = $order['OrderStatus'];
                    }
                    ?>
                    <span class="status-badge <?= $orderStatusClass ?>"><?= $orderStatusText ?></span>
                    
                    <?php if ($order['PaymentStatus'] == 'Paid'): ?>
                        <span class="status-badge status-paid">ชำระเงินแล้ว</span>
                    <?php else: ?>
                        <span class="status-badge status-unpaid">รอชำระเงิน</span>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="order-info">
                <div>
                    <div class="info-item">
                        <div class="info-label">วันที่สั่งซื้อ</div>
                        <div class="info-value"><?= date('d/m/Y', strtotime($order['OrderDate'])) ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">วิธีชำระเงิน</div>
                        <div class="info-value">
                            <?php 
                            switch ($order['PaymentMethod']) {
                                case 'Cash':
                                    echo 'เงินสด';
                                    break;
                                case 'Credit Card':
                                    echo 'บัตรเครดิต';
                                    break;
                                case 'Bank Transfer':
                                    echo 'โอนเงิน';
                                    break;
                                default:
                                    echo $order['PaymentMethod'];
                            }
                            ?>
                        </div>
                    </div>
                </div>
                <div>
                    <?php if ($slip): ?>
                    <div class="info-item">
                        <div class="info-label">วันที่ชำระเงิน</div>
                        <div class="info-value"><?= date('d/m/Y H:i', strtotime($slip['UploadDate'])) ?></div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="product-list">
                <?php foreach ($items as $item): 
                    $quantity = $item['Quantity'] ?? 0;
                    $price = $item['Price'] ?? 0;
                    $total_price = (!empty($item['TotalPrice']) && $item['TotalPrice'] > 0) ? 
                                    $item['TotalPrice'] : 
                                    ($quantity * $price);
                ?>
                <div class="product-item">
                    <img src="<?= $item['ImageURL'] ?? 'placeholder.jpg' ?>" alt="<?= $item['ProductName'] ?>" class="product-image">
                    <div class="product-details">
                        <div class="product-name"><?= $item['ProductName'] ?></div>
                        <div class="product-price"><?= number_format($price, 2) ?> บาท</div>
                    </div>
                    <div class="product-quantity">x<?= $quantity ?></div>
                    <div class="product-total"><?= number_format($total_price, 2) ?> บาท</div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="order-summary">
                <div class="summary-row total">
                    <div>ยอดรวมทั้งสิ้น</div>
                    <div><?= number_format($total_amount, 2) ?> บาท</div>
                </div>
            </div>
            
            <?php if ($slip): ?>
            <div class="payment-info">
                <h3>หลักฐานการชำระเงิน</h3>
                <img src="<?= $slip['SlipURL'] ?>" alt="สลิปการชำระเงิน" class="slip-image">
            </div>
            <?php endif; ?>
        </div>
        
        <div class="action-bar">
            <a href="user_orders.php" class="btn btn-secondary">กลับไปหน้าคำสั่งซื้อ</a>
            
            <?php if ($order['PaymentStatus'] == 'Pending'): ?>
            <a href="upload_slip.php?order_id=<?= $order_id ?>" class="btn btn-primary">อัปโหลดสลิปการชำระเงิน</a>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>