<?php
include "db.php";

if (isset($_GET["id"])) {
    $id = intval($_GET["id"]);

    // ตรวจสอบว่า Description อยู่ในตาราง Product หรือแยกต่างหาก
    $sql = "SELECT * FROM Product WHERE ProductID = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        echo "<img src='{$row['ImageURL']}' width='100%' style='border-radius:5px;'>";
        echo "<h3>{$row['ProductName']}</h3>";
        echo "<p><strong>หมวดหมู่:</strong> {$row['Category']}</p>";
        echo "<p class='price'><strong>ราคา:</strong> {$row['Price']} บาท</p>";
        echo "<p><strong>จำนวนคงเหลือ:</strong> {$row['StockQuantity']}</p>";

        // ตรวจสอบว่า Description มีค่าและไม่ใช่ NULL
        if (!empty($row['Description'])) {
            echo "<p><strong>รายละเอียด:</strong> {$row['Description']}</p>";
        } else {
            echo "<p><strong>รายละเอียด:</strong> ไม่มีข้อมูล</p>";
        }
    } else {
        echo "<p>ไม่พบข้อมูลสินค้า</p>";
    }

    $stmt->close();
}
?>
