<?php
include "db.php";
session_start();

if (!isset($_SESSION["Role"]) || $_SESSION["Role"] != "Admin") {
    echo "<script>alert('คุณไม่มีสิทธิ์เข้าถึงหน้านี้'); window.location='login.php';</script>";
    exit();
}

if (!isset($_GET["id"])) {
    echo "<script>alert('ไม่มีสินค้าที่จะแก้ไข'); window.location='admin_products.php';</script>";
    exit();
}

$product_id = $_GET["id"];
$result = $conn->query("SELECT * FROM Product WHERE ProductID = $product_id");
$product = $result->fetch_assoc();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $product_name = $_POST["product_name"];
    $description = $_POST["description"];
    $category = $_POST["category"];
    $price = $_POST["price"];
    $stock_quantity = $_POST["stock_quantity"];

    if ($_FILES["image"]["error"] == 0) {
        $target_dir = "uploads/";
        $target_file = $target_dir . basename($_FILES["image"]["name"]);
        $upload_ok = 1;
        $image_file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        $check = getimagesize($_FILES["image"]["tmp_name"]);
        if ($check === false) {
            echo "<script>alert('ไฟล์ที่อัปโหลดไม่ใช่รูปภาพ');</script>";
            $upload_ok = 0;
        }

        if (!in_array($image_file_type, ["jpg", "png", "jpeg", "gif"])) {
            echo "<script>alert('อนุญาตเฉพาะไฟล์ JPG, PNG, JPEG, GIF เท่านั้น');</script>";
            $upload_ok = 0;
        }

        if ($upload_ok == 1) {
            if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
                $image_url = $target_file;
            } else {
                echo "<script>alert('เกิดข้อผิดพลาดในการอัปโหลดรูปภาพ');</script>";
            }
        }
    } else {
        $image_url = $product['ImageURL'];
    }

    $sql = "UPDATE Product SET 
                ProductName='$product_name', 
                Description='$description', 
                Category='$category', 
                Price='$price', 
                StockQuantity='$stock_quantity', 
                ImageURL='$image_url' 
            WHERE ProductID=$product_id";

    if ($conn->query($sql) === TRUE) {
        echo "<script>alert('อัปเดตสินค้าสำเร็จ'); window.location='admin_products.php';</script>";
    } else {
        echo "<script>alert('เกิดข้อผิดพลาด');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แก้ไขสินค้า</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="card shadow p-4">
            <h2 class="text-center mb-4">แก้ไขสินค้า</h2>
            <form method="POST" enctype="multipart/form-data">
                <div class="mb-3">
                    <label class="form-label">ชื่อสินค้า:</label>
                    <input type="text" name="product_name" class="form-control" value="<?= $product['ProductName'] ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">รายละเอียดสินค้า:</label>
                    <textarea name="description" class="form-control" rows="3"><?= $product['Description'] ?></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">หมวดหมู่สินค้า:</label>
                    <select name="category" class="form-select" required>
                        <option value="เครื่องดื่ม" <?= $product['Category'] == 'เครื่องดื่ม' ? 'selected' : '' ?>>เครื่องดื่ม</option>
                        <option value="ขนม" <?= $product['Category'] == 'ขนม' ? 'selected' : '' ?>>ขนม</option>
                        <option value="ของใช้ในบ้าน" <?= $product['Category'] == 'ของใช้ในบ้าน' ? 'selected' : '' ?>>ของใช้ในบ้าน</option>
                        <option value="ผักและผลไม้" <?= $product['Category'] == 'ผักและผลไม้' ? 'selected' : '' ?>>ผักและผลไม้</option>
                        <option value="อาหารแห้ง" <?= $product['Category'] == 'อาหารแห้ง' ? 'selected' : '' ?>>อาหารแห้ง</option>

                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">ราคา:</label>
                    <input type="number" name="price" class="form-control" step="0.01" value="<?= $product['Price'] ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">จำนวนสินค้าในสต๊อก:</label>
                    <input type="number" name="stock_quantity" class="form-control" value="<?= $product['StockQuantity'] ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">อัปโหลดรูปภาพสินค้า (ถ้ามี):</label>
                    <input type="file" name="image" class="form-control">
                    <div class="mt-2">
                        <img src="<?= $product['ImageURL'] ?>" width="100" class="border rounded">
                    </div>
                </div>

                <div class="text-center">
                    <button type="submit" class="btn btn-primary">อัปเดตสินค้า</button>
                    <a href="admin_products.php" class="btn btn-secondary">กลับไปหน้ารายการสินค้า</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
