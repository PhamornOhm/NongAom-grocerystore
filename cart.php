<?php
session_start();
include "db.php";

$cart = isset($_SESSION["cart"]) ? $_SESSION["cart"] : [];

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["remove_id"])) {
    unset($_SESSION["cart"][$_POST["remove_id"]]);
    echo "<script>alert('ลบสินค้าออกจากตะกร้าแล้ว'); window.location='cart.php';</script>";
}

// ตรวจสอบว่าผู้ใช้ยืนยันคำสั่งซื้อหรือไม่
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["confirm_order"])) {
    // ตรวจสอบว่า UserID มีอยู่ใน $_SESSION หรือไม่
    if (empty($_SESSION["UserID"])) {
        echo "<script>alert('กรุณาเข้าสู่ระบบ'); window.location='login.php';</script>";
        exit();
    }

    // สร้างคำสั่งซื้อใหม่
    $UserID = $_SESSION["UserID"];
    $order_date = date("Y-m-d H:i:s");

    // เพิ่มข้อมูลคำสั่งซื้อในตาราง orders
    $sql_order = "INSERT INTO orders (UserID, OrderDate) VALUES ('$UserID', '$order_date')";
    if ($conn->query($sql_order) === TRUE) {
        $order_id = $conn->insert_id; // ดึง OrderID ของคำสั่งซื้อที่เพิ่งเพิ่ม

        // เพิ่มสินค้าลงใน orderdetail
        foreach ($cart as $id => $qty) {
            $id = mysqli_real_escape_string($conn, $id); // ป้องกัน SQL Injection

            $result = $conn->query("SELECT Price FROM Product WHERE ProductID = '$id'");
            if ($result && $product = $result->fetch_assoc()) {
                $product_price = $product["Price"];
                $total_item_price = $product_price * $qty;

                // เพิ่ม UserID ลงไปใน orderdetail
                $sql_order_detail = "INSERT INTO orderdetail (OrderID, ProductID, Quantity, TotalPrice, UserID) 
                                     VALUES ('$order_id', '$id', '$qty', '$total_item_price', '$UserID')";
                $conn->query($sql_order_detail);
            }
        }

        // ล้างตะกร้า
        unset($_SESSION["cart"]);

        echo "<script>alert('การสั่งซื้อเสร็จสมบูรณ์'); window.location='user_products.php';</script>";
    } else {
        echo "เกิดข้อผิดพลาดในการบันทึกคำสั่งซื้อ: " . $conn->error;
    }
}
?>

<h2>ตะกร้าสินค้า</h2>
<a href="user_products.php">🔙 กลับไปหน้าสินค้า</a>

<?php if (empty($cart)) { ?>
    <p>ตะกร้าว่างเปล่า</p>
<?php } else { ?>
    <table border="1">
        <tr>
            <th>ชื่อสินค้า</th>
            <th>จำนวน</th>
            <th>ลบ</th>
        </tr>
        <?php foreach ($cart as $id => $qty) { 
            $id = mysqli_real_escape_string($conn, $id);
            $result = $conn->query("SELECT ProductName FROM Product WHERE ProductID = '$id'");
            if ($result && $product = $result->fetch_assoc()) {
        ?>
        <tr>
            <td><?= htmlspecialchars($product["ProductName"]) ?></td>
            <td><?= htmlspecialchars($qty) ?></td>
            <td>
                <form method="POST">
                    <input type="hidden" name="remove_id" value="<?= htmlspecialchars($id) ?>">
                    <button type="submit">❌ ลบ</button>
                </form>
            </td>
        </tr>
        <?php } } ?>
    </table>
    <form method="POST">
        <button type="submit" name="confirm_order">ยืนยันการสั่งซื้อ</button>
    </form>
<?php } ?>
