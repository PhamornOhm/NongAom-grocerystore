<?php
session_start();
include "db.php";

// แสดงข้อผิดพลาด (เอาออกเมื่อใช้งานจริง)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// ตรวจสอบว่ามีการล็อกอินหรือไม่
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

// ตรวจสอบว่าผู้ใช้เป็นแอดมินหรือไม่
$user_id = $_SESSION["user_id"];
$check_admin_sql = "SELECT Role FROM User WHERE UserID = $user_id";
$check_admin_result = $conn->query($check_admin_sql);

if ($check_admin_result->num_rows == 0 || $check_admin_result->fetch_assoc()["Role"] !== "Admin") {
    header("Location: login.php");
    exit();
}

// ตรวจสอบว่ามีการส่ง ID คำสั่งซื้อหรือไม่
if (!isset($_GET["id"])) {
    header("Location: admin_orders.php");
    exit();
}

$order_id = intval($_GET["id"]);

// สร้างตาราง PaymentSlips หากยังไม่มี
$conn->query("CREATE TABLE IF NOT EXISTS PaymentSlips (
    SlipID INT PRIMARY KEY AUTO_INCREMENT,
    OrderID INT NOT NULL,
    SlipURL VARCHAR(255) NOT NULL,
    UploadDate DATETIME NOT NULL,
    FOREIGN KEY (OrderID) REFERENCES Orders(OrderID)
)");

// ดึงข้อมูลคำสั่งซื้อ
$order_sql = "SELECT o.*, u.Username, u.FullName
             FROM Orders o 
             JOIN User u ON o.UserID = u.UserID 
             WHERE o.OrderID = $order_id";
$order_result = $conn->query($order_sql);

if ($order_result->num_rows == 0) {
    header("Location: admin_orders.php");
    exit();
}

$order = $order_result->fetch_assoc();

// ดึงข้อมูลสลิปการชำระเงิน
$slip_sql = "SELECT * FROM PaymentSlips WHERE OrderID = $order_id ORDER BY UploadDate DESC LIMIT 1";
$slip_result = $conn->query($slip_sql);
$slip = $slip_result->num_rows > 0 ? $slip_result->fetch_assoc() : null;

// ดึงประวัติการเปลี่ยนสถานะ
$status_history_sql = "SELECT * FROM OrderStatusChange WHERE OrderID = $order_id ORDER BY ChangeDate DESC";
$status_history_result = $conn->query($status_history_sql);

// อัปเดตสถานะคำสั่งซื้อ
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["update_status"])) {
    $new_order_status = $_POST["order_status"];
    $new_payment_status = $_POST["payment_status"];
    $status_note = $_POST["status_note"];
    
    $update_sql = "UPDATE Orders SET 
                  OrderStatus = '" . $conn->real_escape_string($new_order_status) . "', 
                  PaymentStatus = '" . $conn->real_escape_string($new_payment_status) . "' 
                  WHERE OrderID = $order_id";
    
    if ($conn->query($update_sql) === TRUE) {
        // บันทึกการเปลี่ยนแปลงสถานะ
        $status_change_sql = "INSERT INTO OrderStatusChange (OrderID, NewStatus, ChangeDate) 
                            VALUES ($order_id, '" . $conn->real_escape_string($new_order_status) . "', NOW())";
        $conn->query($status_change_sql);
        
        echo "<script>alert('อัปเดตสถานะคำสั่งซื้อเรียบร้อยแล้ว'); window.location='admin_order_detail.php?id=$order_id';</script>";
    } else {
        echo "<script>alert('เกิดข้อผิดพลาด: " . $conn->error . "');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายละเอียดคำสั่งซื้อ #<?= $order_id ?> - แอดมิน</title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/css/bootstrap.min.css">
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        body {
            font-family: 'Kanit', sans-serif;
            background-color: #f5f5f5;
            padding: 20px;
        }
        
        .container {
            max-width: 1000px;
        }
        
        .section-card {
            background-color: white;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 0.9em;
            font-weight: bold;
        }
        
        .badge-pending {
            background-color: #ffc107;
            color: #212529;
        }
        
        .badge-paid {
            background-color: #28a745;
            color: white;
        }
        
        .badge-shipped {
            background-color: #17a2b8;
            color: white;
        }
        
        .badge-delivered {
            background-color: #007bff;
            color: white;
        }
        
        .badge-cancelled {
            background-color: #dc3545;
            color: white;
        }
        
        .order-items {
            margin-top: 15px;
        }
        
        .slip-image {
            max-width: 300px;
            max-height: 400px;
            border: 1px solid #ddd;
            border-radius: 5px;
            cursor: pointer;
        }
        
        .status-history {
            margin-top: 15px;
        }
        
        .status-history-item {
            padding: 10px;
            border-left: 3px solid #007bff;
            background-color: #f8f9fa;
            margin-bottom: 10px;
        }
        
        .modal-body img {
            max-width: 100%;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>รายละเอียดคำสั่งซื้อ #<?= $order_id ?></h2>
            <div>
                <a href="admin_orders.php" class="btn btn-secondary">กลับไปหน้าคำสั่งซื้อ</a>
            </div>
        </div>
        
        <div class="row">
            <div class="col-md-8">
                <!-- ข้อมูลคำสั่งซื้อ -->
                <div class="section-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <h4>ข้อมูลคำสั่งซื้อ</h4>
                        <div>
                            <span class="status-badge 
                                <?php 
                                switch ($order["OrderStatus"]) {
                                    case "Pending": echo "badge-pending"; break;
                                    case "Shipped": echo "badge-shipped"; break;
                                    case "Delivered": echo "badge-delivered"; break;
                                    case "Cancelled": echo "badge-cancelled"; break;
                                    default: echo "badge-pending";
                                }
                                ?>">
                                <?php 
                                switch ($order["OrderStatus"]) {
                                    case "Pending": echo "รอดำเนินการ"; break;
                                    case "Shipped": echo "จัดส่งแล้ว"; break;
                                    case "Delivered": echo "จัดส่งเรียบร้อย"; break;
                                    case "Cancelled": echo "ยกเลิก"; break;
                                    default: echo $order["OrderStatus"];
                                }
                                ?>
                            </span>
                            <span class="status-badge ml-2 <?= $order["PaymentStatus"] == "Paid" ? "badge-paid" : "badge-pending" ?>">
                                <?= $order["PaymentStatus"] == "Paid" ? "ชำระแล้ว" : "รอชำระเงิน" ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="row mt-3">
                        <div class="col-md-6">
                            <p><strong>วันที่สั่งซื้อ:</strong> <?= date("d/m/Y", strtotime($order["OrderDate"])) ?></p>
                            <p><strong>วิธีชำระเงิน:</strong> 
                                <?php 
                                switch ($order["PaymentMethod"]) {
                                    case "Cash": echo "เงินสด"; break;
                                    case "Credit Card": echo "บัตรเครดิต"; break;
                                    case "Bank Transfer": echo "โอนเงิน"; break;
                                    default: echo $order["PaymentMethod"];
                                }
                                ?>
                            </p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>ลูกค้า:</strong> <?= $order["FullName"] ?> (<?= $order["Username"] ?>)</p>
                            <?php if (isset($order["Email"])): ?>
                                <p><strong>อีเมล:</strong> <?= $order["Email"] ?></p>
                            <?php endif; ?>
                            <?php if (isset($order["Phone"])): ?>
                                <p><strong>เบอร์โทร:</strong> <?= $order["Phone"] ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="order-items">
                        <h5>รายการสินค้า</h5>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>สินค้า</th>
                                        <th>ราคาต่อชิ้น</th>
                                        <th>จำนวน</th>
                                        <th>ราคารวม</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $items_sql = "SELECT od.*, p.ProductName 
                                                 FROM OrderDetail od 
                                                 JOIN Product p ON od.ProductID = p.ProductID 
                                                 WHERE od.OrderID = $order_id";
                                    $items_result = $conn->query($items_sql);
                                    
                                    $total_amount = 0;
                                    while ($item = $items_result->fetch_assoc()):
                                        $total_amount += $item["TotalPrice"];
                                    ?>
                                        <tr>
                                            <td><?= $item["ProductName"] ?></td>
                                            <td><?= number_format($item["UnitPrice"], 2) ?> บาท</td>
                                            <td><?= $item["Quantity"] ?></td>
                                            <td><?= number_format($item["TotalPrice"], 2) ?> บาท</td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="3" class="text-right"><strong>ราคารวมทั้งสิ้น:</strong></td>
                                        <td><strong><?= number_format($total_amount, 2) ?> บาท</strong></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- สลิปการชำระเงิน -->
                <div class="section-card">
                    <h4>ข้อมูลการชำระเงิน</h4>
                    
                    <?php if ($slip): ?>
                        <p><strong>วันที่อัปโหลดสลิป:</strong> <?= date("d/m/Y H:i", strtotime($slip["UploadDate"])) ?></p>
                        <p><strong>สลิปการชำระเงิน:</strong></p>
                        <img src="<?= $slip["SlipURL"] ?>" class="slip-image" data-toggle="modal" data-target="#slipModal" alt="สลิปการชำระเงิน">
                        
                        <!-- Modal สำหรับดูรูปขนาดใหญ่ -->
                        <div class="modal fade" id="slipModal" tabindex="-1" role="dialog" aria-labelledby="slipModalLabel" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="slipModalLabel">สลิปการชำระเงิน</h5>
                                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                            <span aria-hidden="true">&times;</span>
                                        </button>
                                    </div>
                                    <div class="modal-body">
                                        <img src="<?= $slip["SlipURL"] ?>" class="img-fluid" alt="สลิปการชำระเงิน">
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning">
                            ยังไม่มีการอัปโหลดสลิปชำระเงิน
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="col-md-4">
                <!-- อัปเดตสถานะ -->
                <div class="section-card">
                    <h4>อัปเดตสถานะคำสั่งซื้อ</h4>
                    
                    <form method="POST">
                        <div class="form-group">
                            <label for="order_status">สถานะคำสั่งซื้อ:</label>
                            <select name="order_status" id="order_status" class="form-control">
                                <option value="Pending" <?= $order["OrderStatus"] == "Pending" ? "selected" : "" ?>>รอดำเนินการ</option>
                                <option value="Shipped" <?= $order["OrderStatus"] == "Shipped" ? "selected" : "" ?>>จัดส่งแล้ว</option>
                                <option value="Delivered" <?= $order["OrderStatus"] == "Delivered" ? "selected" : "" ?>>จัดส่งเรียบร้อย</option>
                                <option value="Cancelled" <?= $order["OrderStatus"] == "Cancelled" ? "selected" : "" ?>>ยกเลิก</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="payment_status">สถานะการชำระเงิน:</label>
                            <select name="payment_status" id="payment_status" class="form-control">
                                <option value="Pending" <?= $order["PaymentStatus"] == "Pending" ? "selected" : "" ?>>รอชำระเงิน</option>
                                <option value="Paid" <?= $order["PaymentStatus"] == "Paid" ? "selected" : "" ?>>ชำระเงินแล้ว</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="status_note">หมายเหตุ (ถ้ามี):</label>
                            <textarea name="status_note" id="status_note" class="form-control" rows="3"></textarea>
                        </div>
                        
                        <button type="submit" name="update_status" class="btn btn-primary btn-block">อัปเดตสถานะ</button>
                    </form>
                    
                    <!-- ประวัติการเปลี่ยนสถานะ -->
                    <div class="status-history">
                        <h5 class="mt-4">ประวัติการเปลี่ยนสถานะ</h5>
                        <?php if ($status_history_result->num_rows > 0): ?>
                            <?php while ($history = $status_history_result->fetch_assoc()): ?>
                                <div class="status-history-item">
                                    <strong>สถานะใหม่:</strong> 
                                    <?php 
                                    switch ($history["NewStatus"]) {
                                        case "Pending": echo "รอดำเนินการ"; break;
                                        case "Shipped": echo "จัดส่งแล้ว"; break;
                                        case "Delivered": echo "จัดส่งเรียบร้อย"; break;
                                        case "Cancelled": echo "ยกเลิก"; break;
                                        default: echo $history["NewStatus"];
                                    }
                                    ?>
                                    <br>
                                    <small class="text-muted">
                                        <?= date("d/m/Y H:i", strtotime($history["ChangeDate"])) ?>
                                    </small>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="alert alert-info mt-2">ยังไม่มีประวัติการเปลี่ยนสถานะ</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>