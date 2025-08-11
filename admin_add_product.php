<?php
include "db.php";
session_start();

// ตรวจสอบสิทธิ์ Admin
if (!isset($_SESSION["Role"]) || $_SESSION["Role"] != "Admin") {
    echo "<script>alert('คุณไม่มีสิทธิ์เข้าถึงหน้านี้'); window.location='login.php';</script>";
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $product_name = $_POST["product_name"];
    $description = $_POST["description"];
    $category = $_POST["category"];
    $price = $_POST["price"];
    $stock_quantity = $_POST["stock_quantity"];
    $image_url = "";

    // ตรวจสอบการอัปโหลดรูปภาพ
    if (isset($_FILES["image"])) {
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
    }

    $sql = "INSERT INTO Product (ProductName, Description, Category, Price, StockQuantity, ImageURL)
            VALUES ('$product_name', '$description', '$category', '$price', '$stock_quantity', '$image_url')";

    if ($conn->query($sql) === TRUE) {
        echo "<script>alert('เพิ่มสินค้าสำเร็จ'); window.location='admin_products.php';</script>";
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
    <title>เพิ่มสินค้า</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background-color: #f4f4f4;
        }
        .container {
            width: 50%;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0px 0px 10px rgba(0, 0, 0, 0.1);
            margin: auto;
        }
        input, select, textarea {
            width: 100%;
            padding: 8px;
            margin: 5px 0;
            border: 1px solid #ccc;
            border-radius: 4px;
        }
        button {
            background-color: #28a745;
            color: white;
            padding: 10px;
            border: none;
            cursor: pointer;
            width: 100%;
        }
        button:hover {
            background-color: #218838;
        }
        .back-link {
            display: block;
            margin-top: 10px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>เพิ่มสินค้า</h2>
        <form method="POST" enctype="multipart/form-data">
            <label>ชื่อสินค้า:</label>
            <input type="text" name="product_name" required>

            <label>รายละเอียดสินค้า:</label>
            <textarea name="description"></textarea>

            <label>หมวดหมู่สินค้า:</label>
            <select name="category" required>
                <option value="เครื่องดื่ม">เครื่องดื่ม</option>
                <option value="อาหารแห้ง">ขนม</option>
                <option value="ของใช้ในบ้าน">ของใช้ในบ้าน</option>
                <option value="ผักและผลไม้">ผักและผลไม้</option>
                <option value="อาหารแห้ง">อาหารแห้ง</option>

            </select>

            <label>ราคา:</label>
            <input type="number" name="price" step="0.01" required>

            <label>จำนวนสินค้าในสต๊อก:</label>
            <input type="number" name="stock_quantity" required>

            <label>อัปโหลดรูปภาพสินค้า:</label>
            <input type="file" name="image" required>

            <button type="submit">เพิ่มสินค้า</button>
        </form>
        <a class="back-link" href="admin_products.php">กลับไปหน้ารายการสินค้า</a>
    </div>
</body>
</html>