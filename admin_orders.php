<?php
session_start();
include "db.php";

// ตรวจสอบว่าเป็นแอดมินหรือไม่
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

// ตรวจสอบค่าที่ส่งมาจาก GET สำหรับการกรอง
$filter_status = "";
$filter_payment = "";

if (isset($_GET["status"])) {
    $filter_status = $_GET["status"];
}

if (isset($_GET["payment"])) {
    $filter_payment = $_GET["payment"];
}

// สร้างคำสั่ง SQL ตามเงื่อนไขการกรอง
$sql = "SELECT o.*, u.Username, u.FullName, 
        (SELECT COUNT(*) FROM PaymentSlips WHERE OrderID = o.OrderID) AS HasSlip 
        FROM Orders o 
        JOIN User u ON o.UserID = u.UserID 
        WHERE 1";

if ($filter_status !== "") {
    $sql .= " AND o.OrderStatus = '" . $conn->real_escape_string($filter_status) . "'";
}

if ($filter_payment !== "") {
    $sql .= " AND o.PaymentStatus = '" . $conn->real_escape_string($filter_payment) . "'";
}

$sql .= " ORDER BY o.OrderDate DESC";

$result = $conn->query($sql);

// นับจำนวนคำสั่งซื้อที่รอตรวจสอบ
$pending_sql = "SELECT COUNT(*) as pending_count FROM Orders WHERE PaymentStatus = 'Paid' AND OrderStatus = 'Pending'";
$pending_result = $conn->query($pending_sql);
$pending_row = $pending_result->fetch_assoc();
$pending_count = $pending_row['pending_count'];

// อัปเดตสถานะคำสั่งซื้อ (ถ้ามีการส่ง POST)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["update_order"])) {
    $order_id = $_POST["order_id"];
    $new_status = $_POST["order_status"];
    $new_payment = $_POST["payment_status"];
    
    $update_sql = "UPDATE Orders SET 
                  OrderStatus = '" . $conn->real_escape_string($new_status) . "', 
                  PaymentStatus = '" . $conn->real_escape_string($new_payment) . "' 
                  WHERE OrderID = " . intval($order_id);
    
    if ($conn->query($update_sql) === TRUE) {
        // บันทึกการเปลี่ยนแปลงสถานะ
        $status_sql = "INSERT INTO OrderStatusChange (OrderID, NewStatus, ChangeDate) 
                      VALUES ('" . intval($order_id) . "', '" . $conn->real_escape_string($new_status) . "', NOW())";
        $conn->query($status_sql);
        
        echo "<script>alert('อัปเดตสถานะคำสั่งซื้อเรียบร้อยแล้ว'); window.location='admin_orders.php';</script>";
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
    <title>จัดการคำสั่งซื้อ - แอดมิน</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #333;
            --light-gray: #f8f9fa;
            --dark-gray: #343a40;
            --success-color: #4CAF50;
            --danger-color: #F44336;
            --warning-color: #FFC107;
            --info-color: #2196F3;
            --border-color: #eeeeee;
            --shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            --radius: 8px;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Prompt', sans-serif;
            font-size: 14px;
            line-height: 1.6;
            background-color: #fafafa;
            color: #333;
        }
        nav {
            width: 100%;
            height: 7vw;
            background-color:rgb(0, 0, 0);
            box-shadow: 0 5px 8px 0 rgba(165, 150, 150, 0.5), 0 6px 20px 0 rgba(137, 138, 131, 0.877);
        }
        
        .nav-container {
            max-width: 90vw;
            height: 100%;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .menu-items {
            display: flex;
            align-items: center;
            margin-top: 25px;
            gap: 15px;
        }
        
        .menu-item {
            background-color:rgb(76, 222, 233);
            padding: 8px 15px;
            border-radius: 8px;
            color: #212529;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s;
            font-size: 14px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        
        .menu-item:hover {
            background-color: #e9ecef;
            text-decoration: none;
            color: #212529;
            transform: translateY(-2px);
        }
        
        .menu-item.active {
            background-color: #cfe2ff;
            color: #0a58ca;
        }
        
        .menu-logout {
            background-color: #f8d7da;
            color: #842029;
        }
        
        .menu-logout:hover {
            background-color: #f5c2c7;
            color: #842029;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .header h1 {
            font-size: 24px;
            font-weight: 500;
            color: var(--primary-color);
        }
        
        .btn-group {
            display: flex;
            gap: 10px;
        }
        
        .btn {
            display: inline-block;
            padding: 8px 16px;
            font-size: 14px;
            font-weight: 500;
            text-decoration: none;
            border-radius: var(--radius);
            cursor: pointer;
            border: none;
            transition: all 0.2s;
            font-family: 'Prompt', sans-serif;
        }
        
        .btn:hover {
            opacity: 0.9;
        }
        
        .btn-primary {
            background-color: var(--info-color);
            color: white;
        }
        
        .btn-secondary {
            background-color: var(--light-gray);
            color: var(--primary-color);
        }
        
        .btn-danger {
            background-color: var(--danger-color);
            color: white;
        }
        
        .btn-sm {
            padding: 5px 10px;
            font-size: 12px;
        }
        
        .layout {
            display: grid;
            grid-template-columns: 1fr 3fr;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .card {
            background-color: white;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            overflow: hidden;
        }
        
        .card-header {
            padding: 15px 20px;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .card-header h2 {
            font-size: 16px;
            font-weight: 500;
            margin: 0;
        }
        
        .card-body {
            padding: 20px;
        }
        
        .stats {
            text-align: center;
        }
        
        .stats-value {
            font-size: 36px;
            font-weight: 600;
            color: var(--danger-color);
            margin: 10px 0;
        }
        
        .filter-form {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: flex-end;
        }
        
        .form-group {
            margin-bottom: 10px;
            flex-grow: 1;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-size: 12px;
            color: #777;
        }
        
        select, input {
            width: 100%;
            padding: 8px 10px;
            border: 1px solid var(--border-color);
            border-radius: 4px;
            font-size: 14px;
            font-family: 'Prompt', sans-serif;
        }
        
        select:focus, input:focus {
            outline: none;
            border-color: var(--info-color);
        }
        
        .table-container {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            text-align: left;
            padding: 12px 15px;
            border-bottom: 1px solid var(--border-color);
        }
        
        th {
            background-color: #f5f5f5;
            font-weight: 500;
            color: #555;
        }
        
        tr:last-child td {
            border-bottom: none;
        }
        
        tr:hover {
            background-color: #f9f9f9;
        }
        
        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 500;
            text-align: center;
        }
        
        .badge-pending {
            background-color: #FFF8E1;
            color: #FF8F00;
        }
        
        .badge-paid {
            background-color: #E8F5E9;
            color: #388E3C;
        }
        
        .badge-shipped {
            background-color: #E3F2FD;
            color: #1976D2;
        }
        
        .badge-delivered {
            background-color: #E8F5E9;
            color: #388E3C;
        }
        
        .badge-cancelled {
            background-color: #FFEBEE;
            color: #D32F2F;
        }
        
        .badge-has-slip {
            background-color: #E8F5E9;
            color: #388E3C;
        }
        
        .badge-no-slip {
            background-color: #FFEBEE;
            color: #D32F2F;
        }
        
        .empty-state {
            padding: 30px;
            text-align: center;
            color: #777;
        }
        .logo {
    width: 130px; /* ปรับขนาดกว้าง */
    height: auto; /* ให้คงสัดส่วนเดิม */
     border-radius: 10px;
   
}
        @media (max-width: 768px) {
            .layout {
                grid-template-columns: 1fr;
            }
            
            .filter-form {
                flex-direction: column;
            }
            
            .btn-group {
                flex-direction: column;
            }
        }
        

        @media (max-width: 768px) {
            .menu-items {
                flex-wrap: wrap;
                justify-content: center;
                margin-top: 10px;
            }
            
            .nav-container {
                flex-direction: column;
                padding: 10px 0;
            }
            
            nav {
                height: auto;
                padding: 10px 0;
            }
            
            .search-form {
                flex-direction: column;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .action-buttons .btn {
                width: 100%;
                margin-bottom: 5px;
            }
            .logo {
    width: 150px; /* ปรับขนาดกว้าง */
    height: auto; /* ให้คงสัดส่วนเดิม */
    display: block; /* จัดให้อยู่ตรงกลาง */
    margin: 10px auto;
}
 
        }
    </style>
</head>
<body>

<nav>


<div class="nav-container">
<img  src="uploads/2.png" alt="Logo" class="logo">
    <div></div>
    <div class="menu-items">
    <a href="admin_products.php" class="menu-item active"><i class="fa-solid fa-house"></i> หน้าหลัก จัดการสินค้า</a>
        <a href="admin_orders.php" class="menu-item"><i class="fa-solid fa-magnifying-glass-dollar"></i> ดูออเดอร์ที่สั่งมา</a>
      
        <a href="admin_profile.php" class="menu-item"><i class="fa-solid fa-user"></i> โปรไฟล์</a>
        <a href="logout.php" class="menu-item menu-logout"> <i class="fa-solid fa-right-from-bracket"></i> ออกจากระบบ</a>
    </div>
</div>


</nav>

    <div class="container">
        <div class="header">
            <h1>จัดการคำสั่งซื้อ</h1>
            <div class="btn-group">
                <a href="admin_products.php" class="btn btn-secondary">หน้าหลักแอดมิน</a>
                <a href="logout.php" class="btn btn-danger">ออกจากระบบ</a>
            </div>
        </div>
        
        <div class="layout">
            <div class="card">
                <div class="card-header">
                    <h2>คำสั่งซื้อที่รอตรวจสอบ</h2>
                </div>
                <div class="card-body stats">
                    <div class="stats-value"><?= $pending_count ?></div>
                    <a href="admin_orders.php?status=Pending&payment=Paid" class="btn btn-primary btn-sm">ดูทั้งหมด</a>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h2>กรองคำสั่งซื้อ</h2>
                </div>
                <div class="card-body">
                    <form method="GET" class="filter-form">
                        <div class="form-group">
                            <label>สถานะคำสั่งซื้อ</label>
                            <select name="status">
                                <option value="" <?= $filter_status === "" ? "selected" : "" ?>>ทั้งหมด</option>
                                <option value="Pending" <?= $filter_status === "Pending" ? "selected" : "" ?>>รอดำเนินการ</option>
                                <option value="Shipped" <?= $filter_status === "Shipped" ? "selected" : "" ?>>จัดส่งแล้ว</option>
                                <option value="Delivered" <?= $filter_status === "Delivered" ? "selected" : "" ?>>จัดส่งเรียบร้อย</option>
                                <option value="Cancelled" <?= $filter_status === "Cancelled" ? "selected" : "" ?>>ยกเลิก</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>สถานะการชำระเงิน</label>
                            <select name="payment">
                                <option value="" <?= $filter_payment === "" ? "selected" : "" ?>>ทั้งหมด</option>
                                <option value="Pending" <?= $filter_payment === "Pending" ? "selected" : "" ?>>รอชำระเงิน</option>
                                <option value="Paid" <?= $filter_payment === "Paid" ? "selected" : "" ?>>ชำระเงินแล้ว</option>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">กรอง</button>
                        <a href="admin_orders.php" class="btn btn-secondary">ล้างตัวกรอง</a>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h2>รายการคำสั่งซื้อทั้งหมด</h2>
            </div>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>รหัส</th>
                            <th>วันที่</th>
                            <th>ลูกค้า</th>
                            <th>สถานะคำสั่งซื้อ</th>
                            <th>การชำระเงิน</th>
                            <th>สลิป</th>
                            <th>จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result->num_rows > 0): ?>
                            <?php while ($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td>#<?= $row["OrderID"] ?></td>
                                    <td><?= date("d/m/Y", strtotime($row["OrderDate"])) ?></td>
                                    <td><?= $row["FullName"] ?> <br><small><?= $row["Username"] ?></small></td>
                                    <td>
                                        <?php 
                                        $status_class = "";
                                        $status_text = "";
                                        
                                        switch ($row["OrderStatus"]) {
                                            case "Pending":
                                                $status_class = "badge-pending";
                                                $status_text = "รอดำเนินการ";
                                                break;
                                            case "Shipped":
                                                $status_class = "badge-shipped";
                                                $status_text = "จัดส่งแล้ว";
                                                break;
                                            case "Delivered":
                                                $status_class = "badge-delivered";
                                                $status_text = "จัดส่งเรียบร้อย";
                                                break;
                                            case "Cancelled":
                                                $status_class = "badge-cancelled";
                                                $status_text = "ยกเลิก";
                                                break;
                                            default:
                                                $status_class = "badge-pending";
                                                $status_text = $row["OrderStatus"];
                                        }
                                        ?>
                                        <span class="badge <?= $status_class ?>"><?= $status_text ?></span>
                                    </td>
                                    <td>
                                        <div>
                                            <?php 
                                            switch ($row["PaymentMethod"]) {
                                                case "Cash":
                                                    echo "เงินสด";
                                                    break;
                                                case "Credit Card":
                                                    echo "บัตรเครดิต";
                                                    break;
                                                case "Bank Transfer":
                                                    echo "โอนเงิน";
                                                    break;
                                                default:
                                                    echo $row["PaymentMethod"];
                                            }
                                            ?>
                                        </div>
                                        <div class="mt-2">
                                            <span class="badge <?= $row["PaymentStatus"] == "Paid" ? "badge-paid" : "badge-pending" ?>">
                                                <?= $row["PaymentStatus"] == "Paid" ? "ชำระแล้ว" : "รอชำระเงิน" ?>
                                            </span>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($row["HasSlip"] > 0): ?>
                                            <span class="badge badge-has-slip">มีสลิป</span>
                                        <?php else: ?>
                                            <span class="badge badge-no-slip">ไม่มีสลิป</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="admin_order_detail.php?id=<?= $row["OrderID"] ?>" class="btn btn-primary btn-sm">ดูรายละเอียด</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="empty-state">ไม่พบข้อมูลคำสั่งซื้อ</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>