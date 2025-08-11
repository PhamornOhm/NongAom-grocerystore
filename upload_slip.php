<?php
session_start();
include "db.php";

// ตรวจสอบว่ามีการล็อกอินหรือไม่
if (!isset($_SESSION["UserID"])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION["UserID"];

// ตรวจสอบว่ามีการส่ง order_id หรือไม่
if (!isset($_GET["order_id"])) {
    header("Location: user_orders.php");
    exit();
}

$order_id = intval($_GET["order_id"]);

// ตรวจสอบว่าคำสั่งซื้อนี้เป็นของผู้ใช้นี้จริงหรือไม่
$order_sql = "SELECT * FROM Orders WHERE OrderID = '$order_id' AND UserID = '$user_id'";
$order_result = $conn->query($order_sql);

if ($order_result->num_rows == 0) {
    header("Location: user_orders.php");
    exit();
}

$order = $order_result->fetch_assoc();

// สร้างตาราง PaymentSlips หากยังไม่มี
$conn->query("CREATE TABLE IF NOT EXISTS PaymentSlips (
    SlipID INT PRIMARY KEY AUTO_INCREMENT,
    OrderID INT NOT NULL,
    SlipURL VARCHAR(255) NOT NULL,
    UploadDate DATETIME NOT NULL,
    FOREIGN KEY (OrderID) REFERENCES Orders(OrderID)
)");

// หากคำสั่งซื้อไม่ได้อยู่ในสถานะรอชำระเงิน และไม่ใช่สถานะยกเลิก
if ($order["PaymentStatus"] == "Paid" && $order["OrderStatus"] != "Cancelled") {
    $_SESSION["error_message"] = "คำสั่งซื้อนี้ได้ชำระเงินแล้ว";
    header("Location: user_orders.php");
    exit();
}

// ดึงข้อมูลผู้ใช้
$user_sql = "SELECT * FROM User WHERE UserID = '$user_id'";
$user_result = $conn->query($user_sql);
$user = $user_result->fetch_assoc();

// หากมีการอัปโหลดสลิป
$error_message = "";
$success_message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES["payment_slip"])) {
    $upload_dir = "uploads/slips/";
    
    // สร้างโฟลเดอร์หากยังไม่มี
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $file_extension = pathinfo($_FILES["payment_slip"]["name"], PATHINFO_EXTENSION);
    $new_filename = "slip_" . time() . "_" . $user_id . "_" . $order_id . "." . $file_extension;
    $target_file = $upload_dir . $new_filename;
    
    // ตรวจสอบว่าไฟล์เป็นรูปภาพจริงหรือไม่
    $check = getimagesize($_FILES["payment_slip"]["tmp_name"]);
    if ($check !== false) {
        // ตรวจสอบขนาดไฟล์ (ไม่เกิน 5MB)
        if ($_FILES["payment_slip"]["size"] < 5000000) {
            // ตรวจสอบประเภทไฟล์
            if ($file_extension == "jpg" || $file_extension == "jpeg" || $file_extension == "png") {
                // อัปโหลดไฟล์
                if (move_uploaded_file($_FILES["payment_slip"]["tmp_name"], $target_file)) {
                    // บันทึกข้อมูลสลิปลงฐานข้อมูล
                    $slip_sql = "INSERT INTO PaymentSlips (OrderID, SlipURL, UploadDate) 
                                VALUES ('$order_id', '$target_file', NOW())";
                    
                    if ($conn->query($slip_sql) === TRUE) {
                        // อัปเดตสถานะการชำระเงิน
                        $update_order = "UPDATE Orders SET PaymentStatus = 'Paid' WHERE OrderID = '$order_id'";
                        $conn->query($update_order);
                        
                        // บันทึกการเปลี่ยนสถานะ
                        $change_status = "INSERT INTO OrderStatusChange (OrderID, NewStatus, ChangeDate) 
                                        VALUES ('$order_id', 'Pending', NOW())";
                        $conn->query($change_status);
                        
                        $success_message = "อัปโหลดสลิปเรียบร้อยแล้ว เราจะตรวจสอบและอัปเดตสถานะคำสั่งซื้อของคุณโดยเร็วที่สุด";
                    } else {
                        $error_message = "เกิดข้อผิดพลาดในการบันทึกข้อมูล: " . $conn->error;
                    }
                } else {
                    $error_message = "เกิดข้อผิดพลาดในการอัปโหลดไฟล์";
                }
            } else {
                $error_message = "อนุญาตเฉพาะไฟล์ JPG, JPEG, PNG เท่านั้น";
            }
        } else {
            $error_message = "ขนาดไฟล์ใหญ่เกินไป (ไม่เกิน 5MB)";
        }
    } else {
        $error_message = "ไฟล์ที่อัปโหลดไม่ใช่รูปภาพ";
    }
}

// ดึงข้อมูลสลิปล่าสุด (ถ้ามี)
$slip_sql = "SELECT * FROM PaymentSlips WHERE OrderID = '$order_id' ORDER BY UploadDate DESC LIMIT 1";
$slip_result = $conn->query($slip_sql);
$slip = $slip_result->num_rows > 0 ? $slip_result->fetch_assoc() : null;

// ดึงรายการสินค้าในออเดอร์
$items_sql = "SELECT od.*, p.ProductName 
             FROM OrderDetail od 
             JOIN Product p ON od.ProductID = p.ProductID 
             WHERE od.OrderID = '$order_id'";
$items_result = $conn->query($items_sql);

// คำนวณยอดรวม
$total_amount = 0;
while ($item = $items_result->fetch_assoc()) {
    $total_amount += $item["TotalPrice"];
}
$items_result->data_seek(0); // รีเซ็ตตำแหน่งเริ่มต้นของ result set
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>อัปโหลดสลิปการชำระเงิน - คำสั่งซื้อ #<?= $order_id ?></title>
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
        
        .upload-section {
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.05);
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .order-summary {
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.05);
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #f1f1f1;
        }
        
        .bank-info {
            background-color: #f8f9fa;
            border-radius: 5px;
            padding: 15px;
            margin-bottom: 20px;
            border-left: 4px solid #28a745;
        }
        
        .bank-info p {
            margin-bottom: 5px;
        }
        
        .upload-area {
            border: 2px dashed #ddd;
            border-radius: 5px;
            padding: 30px;
            text-align: center;
            margin-bottom: 20px;
            transition: all 0.3s;
            cursor: pointer;
        }
        
        .upload-area:hover, .upload-area.dragover {
            border-color: #28a745;
            background-color: rgba(40, 167, 69, 0.05);
        }
        
        .upload-area i {
            font-size: 48px;
            color: #28a745;
            margin-bottom: 15px;
        }
        
        .uploaded-image {
            max-width: 100%;
            max-height: 300px;
            border-radius: 5px;
            margin-top: 15px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }
        
        .previewed-image {
            max-width: 100%;
            max-height: 300px;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            margin-top: 15px;
            display: none;
        }
        
        .upload-instructions {
            font-size: 14px;
            color: #6c757d;
            margin-top: 15px;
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
        
        .badge-paid {
            background-color: #d4edda;
            color: #155724;
        }
        
        .badge-cancelled {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .btn-back {
            background-color: #6c757d;
            color: white;
        }
        
        .btn-back:hover {
            background-color: #5a6268;
            color: white;
        }
        
        .btn-upload {
            background-color: #28a745;
            color: white;
        }
        
        .btn-upload:hover {
            background-color: #218838;
            color: white;
        }
        
        table {
            width: 100%;
        }
        
        th, td {
            padding: 10px 5px;
        }
        
        th {
            font-weight: 500;
            color: #6c757d;
            border-bottom: 1px solid #f1f1f1;
        }
        
        td {
            vertical-align: middle;
        }
        
        .total-row {
            font-weight: 600;
            border-top: 1px solid #f1f1f1;
        }
        
        @media (max-width: 768px) {
            .order-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .order-header .status {
                margin-top: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <a href="user_orders.php" class="btn btn-back">
                <i class="fas fa-arrow-left mr-2"></i>กลับไปหน้าคำสั่งซื้อ
            </a>
        </div>
        
        <div class="page-header">
            <h2>อัปโหลดสลิปการชำระเงิน</h2>
            <p class="mb-0">คำสั่งซื้อ #<?= $order_id ?> - <?= date('d/m/Y', strtotime($order["OrderDate"])) ?></p>
        </div>
        
        <?php if ($success_message): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle mr-2"></i><?= $success_message ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle mr-2"></i><?= $error_message ?>
            </div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-md-7">
                <div class="upload-section">
                    <div class="order-header">
                        <h4>แนบสลิปการชำระเงิน</h4>
                        <div class="status">
                            <?php if ($order["PaymentStatus"] == "Paid"): ?>
                                <span class="status-badge badge-paid">
                                    <i class="fas fa-check-circle mr-1"></i>ชำระเงินแล้ว
                                </span>
                            <?php else: ?>
                                <span class="status-badge badge-pending">
                                    <i class="fas fa-clock mr-1"></i>รอชำระเงิน
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="bank-info">
                        <h5 class="mb-3">ข้อมูลบัญชีธนาคาร</h5>
                        <p><strong>ธนาคาร:</strong> กสิกรไทย</p>
                        <p><strong>เลขที่บัญชี:</strong> 123-4-56789-0</p>
                        <p><strong>ชื่อบัญชี:</strong> ภมรมนตรี สิงห์ชาติ</p>
                        <p><strong>จำนวนเงินที่ต้องชำระ:</strong> <?= number_format($total_amount, 2) ?> บาท</p>
                    </div>
                    
                    <?php if ($slip): ?>
                        <div class="mb-4">
                            <h5>สลิปการชำระเงินล่าสุด</h5>
                            <p>อัปโหลดเมื่อ: <?= date('d/m/Y H:i', strtotime($slip["UploadDate"])) ?></p>
                            <img src="<?= $slip["SlipURL"] ?>" alt="สลิปการชำระเงิน" class="uploaded-image">
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" enctype="multipart/form-data" id="uploadForm">
                        <label for="payment_slip" class="upload-area" id="uploadArea">
                            <i class="fas fa-cloud-upload-alt"></i>
                            <h5>คลิกหรือลากไฟล์ภาพมาที่นี่</h5>
                            <p class="upload-instructions">รองรับไฟล์ JPG, JPEG, PNG ขนาดไม่เกิน 5MB</p>
                            <input type="file" id="payment_slip" name="payment_slip" style="display: none;" accept="image/jpeg, image/jpg, image/png" required onchange="previewImage(this)">
                        </label>
                        
                        <img id="imagePreview" class="previewed-image" src="#" alt="ตัวอย่างสลิป">
                        
                        <div class="text-center mt-4">
                            <button type="submit" class="btn btn-upload" id="uploadButton" disabled>
                                <i class="fas fa-upload mr-2"></i>อัปโหลดสลิป
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="col-md-5">
                <div class="order-summary">
                    <h4>สรุปรายการสั่งซื้อ</h4>
                    <div class="table-responsive mt-3">
                        <table>
                            <thead>
                                <tr>
                                    <th>สินค้า</th>
                                    <th class="text-center">จำนวน</th>
                                    <th class="text-right">ราคา</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($item = $items_result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= $item["ProductName"] ?></td>
                                        <td class="text-center"><?= $item["Quantity"] ?></td>
                                        <td class="text-right"><?= number_format($item["TotalPrice"], 2) ?> บาท</td>
                                    </tr>
                                <?php endwhile; ?>
                                <tr class="total-row">
                                    <td colspan="2" class="text-right">ยอดรวมทั้งสิ้น:</td>
                                    <td class="text-right"><?= number_format($total_amount, 2) ?> บาท</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <div class="order-summary mt-3">
                    <h4>คำแนะนำการชำระเงิน</h4>
                    <div class="mt-3">
                        <ol>
                            <li>โอนเงินตามจำนวนที่ระบุไว้ในคำสั่งซื้อ</li>
                            <li>บันทึกหลักฐานการชำระเงิน (สลิป)</li>
                            <li>อัปโหลดรูปภาพสลิปการชำระเงิน</li>
                            <li>รอการยืนยันการชำระเงินและการจัดส่งสินค้า</li>
                        </ol>
                        <div class="alert alert-info mt-3">
                            <i class="fas fa-info-circle mr-2"></i>ระบบจะอัปเดตสถานะการชำระเงินหลังจากทีมงานตรวจสอบแล้ว
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
    
        document.getElementById('payment_slip').addEventListener('change', function() {
            document.getElementById('uploadButton').disabled = !this.files.length;
        });
        
      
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
                preview.style.display = 'none';
            }
        }
        
      
        var uploadArea = document.getElementById('uploadArea');
        
        uploadArea.addEventListener('dragover', function(e) {
            e.preventDefault();
            this.classList.add('dragover');
        });
        
        uploadArea.addEventListener('dragleave', function() {
            this.classList.remove('dragover');
        });
        
        uploadArea.addEventListener('drop', function(e) {
            e.preventDefault();
            this.classList.remove('dragover');
            
            var fileInput = document.getElementById('payment_slip');
            fileInput.files = e.dataTransfer.files;
            
            var event = new Event('change');
            fileInput.dispatchEvent(event);
        });
    </script>
</body>
</html>