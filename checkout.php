<?php
include 'db.php';

if (isset($_POST['checkout'])) {
    $user_id = $_POST['user_id'];
    $payment_method = $_POST['payment_method'];

    // คำนวณราคารวม
    $query = "SELECT SUM(price * quantity) AS total_price FROM cart WHERE user_id = '$user_id'";
    $result = $conn->query($query);
    $row = $result->fetch_assoc();
    $total_price = $row['total_price'];

    // บันทึกข้อมูลคำสั่งซื้อ
    $sql = "INSERT INTO `orders` (UserID, OrderStatus, PaymentMethod, PaymentStatus) 
            VALUES ('$user_id', 'Pending', '$payment_method', 'Unpaid')";
    if ($conn->query($sql)) {
        $order_id = $conn->insert_id;

        // ดึงสินค้าจากตะกร้ามาบันทึกใน OrderDetail
        $query = "SELECT * FROM cart WHERE user_id = '$user_id'";
        $result = $conn->query($query);

        while ($cart = $result->fetch_assoc()) {
            $product_id = $cart['product_id'];
            $quantity = $cart['quantity'];
            $unit_price = $cart['price'];
            $total_price = $unit_price * $quantity;

            $sql = "INSERT INTO OrderDetail (OrderID, ProductID, Quantity, UnitPrice, TotalPrice) 
                    VALUES ('$order_id', '$product_id', '$quantity', '$unit_price', '$total_price')";
            $conn->query($sql);
        }

        // ลบตะกร้าสินค้า
        $conn->query("DELETE FROM cart WHERE user_id = '$user_id'");

        echo "สั่งซื้อสำเร็จ!";
        header("Location: user_orders.php");
    } else {
        echo "เกิดข้อผิดพลาด: " . $conn->error;
    }
}
?>
