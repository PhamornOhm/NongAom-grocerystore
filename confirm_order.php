<?php
// ส่วนนี้ควรเพิ่มในหน้า confirm_order.php

session_start();
include "db.php";

// ตรวจสอบว่ามีการล็อกอินหรือไม่
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

// ดึงข้อมูลตะกร้าสินค้า
$cart = isset($_SESSION["cart"]) ? $_SESSION["cart"] : [];
$user_id = $_SESSION["user_id"];

// คำนวณราคารวมทั้งหมด
$total_price = 0;
foreach ($cart as $product_id => $qty) {
    $sql = "SELECT Price FROM Product WHERE ProductID = " . intval($product_id);
    $result = $conn->query($sql);
    if ($result && $row = $result->fetch_assoc()) {
        $total_price += ($row["Price"] * $qty);
    }
}

// หากมีการอัปโหลดสลิป
$payment_method = "Bank Transfer"; // กำหนดเป็น Bank Transfer สำหรับการโอนเงิน
$payment_status = "Pending"; // ใช้ตามโครงสร้างฐานข้อมูล
$order_status = "Pending";
$slip_url = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES["payment_slip"])) {
    $upload_dir = "uploads/slips/";
    
    // สร้างโฟลเดอร์หากยังไม่มี
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $file_extension = pathinfo($_FILES["payment_slip"]["name"], PATHINFO_EXTENSION);
    $new_filename = "slip_" . time() . "_" . $user_id . "." . $file_extension;
    $target_file = $upload_dir . $new_filename;
    
    // ตรวจสอบว่าไฟล์เป็นรูปภาพจริงหรือไม่
    $check = getimagesize($_FILES["payment_slip"]["tmp_name"]);
    if ($check !== false) {
        // ตรวจสอบขนาดไฟล์ (ไม่เกิน 5MB)
        if ($_FILES["payment_slip"]["size"] < 5000000) {
            // อัปโหลดไฟล์
            if (move_uploaded_file($_FILES["payment_slip"]["tmp_name"], $target_file)) {
                $slip_url = $target_file;
                $payment_status = "Paid"; // ปรับเป็น "Paid" ตามโครงสร้างฐานข้อมูล
                
                // สร้างคำสั่งซื้อในฐานข้อมูล Orders
                $order_date = date("Y-m-d");
                $order_sql = "INSERT INTO Orders (UserID, OrderDate, OrderStatus, PaymentMethod, PaymentStatus) 
                             VALUES ('$user_id', '$order_date', '$order_status', '$payment_method', '$payment_status')";
                
                if ($conn->query($order_sql) === TRUE) {
                    $order_id = $conn->insert_id;
                    
                    // เพิ่มข้อมูลสลิปในตาราง OrderStatusChange
                    $slip_sql = "INSERT INTO OrderStatusChange (OrderID, NewStatus, ChangeDate) 
                                VALUES ('$order_id', 'Pending', '$order_date')";
                    $conn->query($slip_sql);
                    
                    // บันทึกข้อมูลการชำระเงินด้วยสลิป (ต้องสร้างตารางเพิ่มเติม)
                    // สร้างตาราง PaymentSlips ก่อนใช้โค้ดส่วนนี้
                    $conn->query("CREATE TABLE IF NOT EXISTS PaymentSlips (
                        SlipID INT PRIMARY KEY AUTO_INCREMENT,
                        OrderID INT NOT NULL,
                        SlipURL VARCHAR(255) NOT NULL,
                        UploadDate DATETIME NOT NULL,
                        FOREIGN KEY (OrderID) REFERENCES Orders(OrderID)
                    )");
                    
                    $slip_insert = "INSERT INTO PaymentSlips (OrderID, SlipURL, UploadDate) 
                                   VALUES ('$order_id', '$slip_url', NOW())";
                    $conn->query($slip_insert);
                    
                    // เพิ่มรายการสินค้าในคำสั่งซื้อ
                    foreach ($cart as $product_id => $qty) {
                        $product_sql = "SELECT Price FROM Product WHERE ProductID = " . intval($product_id);
                        $product_result = $conn->query($product_sql);
                        
                        if ($product_result && $product_row = $product_result->fetch_assoc()) {
                            $item_price = $product_row["Price"];
                            $item_total = $item_price * $qty;
                            
                            // เพิ่มข้อมูลลงในตาราง OrderDetail
                            $item_sql = "INSERT INTO OrderDetail (OrderID, ProductID, Quantity, UnitPrice, TotalPrice, UserID) 
                                       VALUES ('$order_id', '$product_id', '$qty', '$item_price', '$item_total', '$user_id')";
                            $conn->query($item_sql);
                            
                            // อัปเดตสต็อกสินค้า
                            $update_stock = "UPDATE Product SET StockQuantity = StockQuantity - $qty WHERE ProductID = $product_id";
                            $conn->query($update_stock);
                        }
                    }
                    
                    // ล้างตะกร้าสินค้า
                    unset($_SESSION["cart"]);
                    
                    // แสดงข้อความสำเร็จ
                    echo "<script>alert('สั่งซื้อสำเร็จ! เลขที่คำสั่งซื้อของคุณคือ $order_id'); window.location='user_orders.php';</script>";
                    exit();
                } else {
                    $error_message = "เกิดข้อผิดพลาดในการสั่งซื้อ: " . $conn->error;
                }
            } else {
                $error_message = "เกิดข้อผิดพลาดในการอัปโหลดไฟล์";
            }
        } else {
            $error_message = "ขนาดไฟล์ใหญ่เกินไป (ไม่เกิน 5MB)";
        }
    } else {
        $error_message = "ไฟล์ที่อัปโหลดไม่ใช่รูปภาพ";
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ยืนยันคำสั่งซื้อ</title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.0.0/dist/css/bootstrap.min.css">
    <style>
        body {
            font-family: 'Kanit', sans-serif;
            background-color: #f5f5f5;
            padding: 20px;
        }
        
        .order-container {
            max-width: 800px;
            margin: 0 auto;
            background-color: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        
        h1, h2 {
            color: #333;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        
        th {
            background-color: #f2f2f2;
        }
        
        .total-row {
            font-weight: bold;
            font-size: 1.2em;
        }
        
        .payment-section {
            background-color: #f9f9f9;
            padding: 15px;
            border-radius: 5px;
            margin-top: 20px;
        }
        
        .button-container {
            margin-top: 20px;
            text-align: right;
        }
        
        .preview-container {
            margin-top: 15px;
            text-align: center;
        }
        
        #imagePreview {
            max-width: 100%;
            max-height: 300px;
            display: none;
            margin: 10px auto;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        
        .btn-back {
            background-color: #6c757d;
            color: white;
        }
        
        .btn-confirm {
            background-color: #28a745;
            color: white;
        }
    </style>
</head>
<body>
    <div class="order-container">
        <h1>ยืนยันคำสั่งซื้อ</h1>
        
        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger"><?= $error_message ?></div>
        <?php endif; ?>
        
        <?php if (empty($cart)): ?>
            <div class="alert alert-info">ไม่มีสินค้าในตะกร้า</div>
            <a href="user_products.php" class="btn btn-primary">กลับไปเลือกสินค้า</a>
        <?php else: ?>
            <table>
                <tr>
                    <th>สินค้า</th>
                    <th>ราคาต่อชิ้น</th>
                    <th>จำนวน</th>
                    <th>ราคารวม</th>
                </tr>
                
                <?php 
                $total = 0;
                foreach ($cart as $product_id => $qty): 
                    $sql = "SELECT ProductName, Price FROM Product WHERE ProductID = " . intval($product_id);
                    $result = $conn->query($sql);
                    if ($result && $row = $result->fetch_assoc()):
                        $item_total = $row["Price"] * $qty;
                        $total += $item_total;
                ?>
                    <tr>
                        <td><?= $row["ProductName"] ?></td>
                        <td><?= number_format($row["Price"], 2) ?> บาท</td>
                        <td><?= $qty ?></td>
                        <td><?= number_format($item_total, 2) ?> บาท</td>
                    </tr>
                <?php 
                    endif;
                endforeach; 
                ?>
                
                <tr class="total-row">
                    <td colspan="3">ราคารวมทั้งสิ้น</td>
                    <td><?= number_format($total, 2) ?> บาท</td>
                </tr>
            </table>
            
            <div class="payment-section">
                <h2>ชำระเงิน</h2>
                <p>กรุณาโอนเงินมาที่บัญชี:</p>
                <div class="card mb-3">
                    <div class="card-body">
                        <h5 class="card-title">ธนาคารกสิกรไทย</h5>
                        <p class="card-text">ชื่อบัญชี: ภมรมนตรี สิงห์ชาติ<br>
                        เลขที่บัญชี: 123-4-56789-0</p>
                    </div>
                </div>
                
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="payment_slip">แนบสลิปการโอนเงิน:</label>
                        <input type="file" class="form-control-file" id="payment_slip" name="payment_slip" required onchange="previewImage(this)">
                        <small class="form-text text-muted">รองรับไฟล์ .jpg, .jpeg, .png ขนาดไม่เกิน 5MB</small>
                    </div>
                    
                    <div class="preview-container">
                        <img id="imagePreview" src="#" alt="ตัวอย่างสลิป">
                    </div>
                    
                    <div class="button-container">
                        <a href="user_products.php" class="btn btn-back">กลับไปหน้าสินค้า</a>
                        <button type="submit" class="btn btn-confirm">ยืนยันการสั่งซื้อ</button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
        function previewImage(input) {
            var preview = document.getElementById('imagePreview');
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                };
                
                reader.readAsDataURL(input.files[0]);
            } else {
                preview.src = '';
                preview.style.display = 'none';
            }
        }
    </script>
</body>
</html>