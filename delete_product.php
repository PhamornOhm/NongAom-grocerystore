<?php
include "db.php";
session_start();

if (!isset($_SESSION["Role"]) || $_SESSION["Role"] != "Admin") {
    echo "<script>alert('คุณไม่มีสิทธิ์เข้าถึงหน้านี้'); window.location='login.php';</script>";
    exit();
}

if (!isset($_GET["id"]) || empty($_GET["id"])) {
    echo "<script>alert('ไม่มีสินค้าที่จะลบ'); window.location='admin_products.php';</script>";
    exit();
}

$product_id = intval($_GET["id"]); // แปลงให้เป็นตัวเลข

if ($product_id > 0) {
    $stmt = $conn->prepare("DELETE FROM Product WHERE ProductID = ?");
    $stmt->bind_param("i", $product_id);

    if ($stmt->execute()) {
        echo "<script>alert('ลบสินค้าสำเร็จ'); window.location='admin_products.php';</script>";
    } else {
        echo "<script>alert('เกิดข้อผิดพลาดในการลบสินค้า');</script>";
    }
    
    $stmt->close();
} else {
    echo "<script>alert('รหัสสินค้าไม่ถูกต้อง'); window.location='admin_products.php';</script>";
}
?>
