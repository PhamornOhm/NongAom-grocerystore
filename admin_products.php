<?php
include "db.php";
session_start();

if (!isset($_SESSION["Role"]) || $_SESSION["Role"] != "Admin") {
    echo "<script>alert('คุณไม่มีสิทธิ์เข้าถึงหน้านี้'); window.location='login.php';</script>";
    exit();
}

// ตรวจสอบการลบสินค้า
if (isset($_GET["delete"])) {
    $product_id = $_GET["delete"];
    $sql = "DELETE FROM Product WHERE ProductID = $product_id";
    if ($conn->query($sql) === TRUE) {
        echo "<script>alert('ลบสินค้าสำเร็จ'); window.location='admin_products.php';</script>";
    } else {
        echo "<script>alert('เกิดข้อผิดพลาด');</script>";
    }
}

// ค้นหาสินค้า
$search = isset($_GET['search']) ? $_GET['search'] : '';
$category = isset($_GET['category']) ? $_GET['category'] : '';

// Query สินค้าตามเงื่อนไขการค้นหา
$sql = "SELECT * FROM Product WHERE 1=1";
if (!empty($search)) {
    $sql .= " AND ProductName LIKE '%$search%'";
}
if (!empty($category)) {
    $sql .= " AND Category = '$category'";
}
$sql .= " ORDER BY ProductID DESC";

$result = $conn->query($sql);

// ดึงหมวดหมู่ทั้งหมด
$category_sql = "SELECT DISTINCT Category FROM Product ORDER BY Category";
$category_result = $conn->query($category_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">


    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
   
   
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.0.0/dist/css/bootstrap.min.css" integrity="sha384-Gn5384xqQ1aoWXA+058RXPxPg6fy4IWvTNh0E263XmFcJlSAwiGgFAW/dAiS6JXm" crossorigin="anonymous">
    <script src="https://code.jquery.com/jquery-3.2.1.slim.min.js" integrity="sha384-KJ3o2DKtIkvYIK3UENzmM7KCkRr/rE9/Qpg6aAZGJwFDMVNA/GpGFF93hXpG5KkN" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.12.9/dist/umd/popper.min.js" integrity="sha384-ApNbgh9B+Y1QKtv3Rn7W3mgPxhU9K/ScQsAP7hUibX39j7fakFPskvXusvfa0b4Q" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.0.0/dist/js/bootstrap.min.js" integrity="sha384-JZR6Spejh4U02d8jOt6vLEHfe/JQGiRRSQQxSfFWpi1MquVdAyjUar5+76PVCmYl" crossorigin="anonymous"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css">

    <title>Admin</title>
    <style>   
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body { 
            font-family: 'Kanit', sans-serif;
            background-color: #f5f5f5;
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
        
        /* สไตล์ใหม่สำหรับส่วนการจัดการสินค้า */
        .admin-container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 15px;
        }
        
        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .admin-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #333;
        }
        
        .admin-actions a {
            text-decoration: none;
        }
        
        .search-box {
            background-color: white;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .search-form {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .form-group {
            flex: 1;
            min-width: 200px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #555;
        }
        
        .product-table {
            background-color: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .product-table table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .product-table th {
            background-color: #f8f9fa;
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #dee2e6;
            font-weight: 500;
            color: #495057;
        }
        
        .product-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #dee2e6;
        }
        
        .product-table tr:last-child td {
            border-bottom: none;
        }
        
        .product-table tr:hover {
            background-color: #f8f9fa;
        }
        
        .product-table img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 4px;
        }
        
        .stock-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        
        .stock-high {
            background-color: #d1e7dd;
            color: #0f5132;
        }
        
        .stock-medium {
            background-color: #fff3cd;
            color: #664d03;
        }
        
        .stock-low {
            background-color: #f8d7da;
            color: #842029;
        }
        
        .action-buttons {
            display: flex;
            gap: 5px;
        }
        
        .action-buttons a {
            text-decoration: none;
            color: white;
        }
        
        .empty-message {
            text-align: center;
            padding: 30px;
            color: #6c757d;
        }
        .logo {
    width: 130px; /* ปรับขนาดกว้าง */
    height: auto; /* ให้คงสัดส่วนเดิม */
     border-radius: 10px;
   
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
    width: 150px; 
    height: auto; 
    display: block; 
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

    <div class="admin-container" data-aos="fade-up">
        <div class="admin-header">
            <div class="admin-title">
                <h2>รายการสินค้า (Admin)</h2>
                <p>จำนวนสินค้าทั้งหมด: <?= $result->num_rows ?> รายการ</p>
            </div>
            <div class="admin-actions">
                <a href="admin_add_product.php" class="btn btn-success">+ เพิ่มสินค้าใหม่</a>
            </div>
        </div>
        
        <div class="search-box">
            <form method="GET" class="search-form">
                <div class="form-group">
                    <label for="search">ค้นหาตามชื่อสินค้า</label>
                    <input type="text" class="form-control" id="search" name="search" placeholder="ชื่อสินค้า..." value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="form-group">
                    <label for="category">กรองตามหมวดหมู่</label>
                    <select class="form-control" id="category" name="category">
                        <option value="">ทั้งหมด</option>
                        <?php while($cat = $category_result->fetch_assoc()): ?>
                            <option value="<?= $cat['Category'] ?>" <?= $category == $cat['Category'] ? 'selected' : '' ?>>
                                <?= $cat['Category'] ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group" style="align-self: flex-end;">
                    <button type="submit" class="btn btn-primary">ค้นหา</button>
                    <?php if(!empty($search) || !empty($category)): ?>
                        <a href="admin_products.php" class="btn btn-secondary ml-2">ล้างการค้นหา</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
      <div class="product-table">
            <table>
                <thead>
                    <tr>
                        <th>รูปภาพ</th>
                        <th>ชื่อสินค้า</th>
                        <th>หมวดหมู่</th>
                        <th>ราคา</th>
                        <th>จำนวนในสต๊อก</th>
                        <th>จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($result->num_rows > 0): ?>
                        <?php while($row = $result->fetch_assoc()): 
                            // กำหนดสถานะสต็อก
                            $stock_class = '';
                            if($row['StockQuantity'] > 10) {
                                $stock_class = 'stock-high';
                            } elseif($row['StockQuantity'] > 0) {
                                $stock_class = 'stock-medium';
                            } else {
                                $stock_class = 'stock-low';
                            }
                        ?>
                            <tr>
                                <td><img src="<?= $row['ImageURL'] ?>" alt="<?= $row['ProductName'] ?>"></td>
                                <td><?= $row['ProductName'] ?></td>
                                <td><?= $row['Category'] ?></td>
                                <td><?= number_format($row['Price'], 2) ?> บาท</td>
                                <td><span class="stock-badge <?= $stock_class ?>"><?= $row['StockQuantity'] ?> ชิ้น</span></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="edit_product.php?id=<?= $row['ProductID'] ?>" class="btn btn-info btn-sm">แก้ไข</a>
                                        <a href="delete_product.php?id=<?= $row['ProductID'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('ยืนยันการลบสินค้านี้?')">ลบ</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="empty-message">ไม่พบสินค้าที่ตรงกับเงื่อนไขการค้นหา</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
<script>
    document.addEventListener("DOMContentLoaded", function () {
        AOS.init({
            duration: 650,
            once: true
        });
    });
</script>
</body>
</html>