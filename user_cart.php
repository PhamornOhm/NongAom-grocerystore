<form action="checkout.php" method="POST">
    <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">
    <label>เลือกวิธีการชำระเงิน:</label>
    <select name="payment_method" required>
        <option value="Credit Card">Credit Card</option>
        <option value="Bank Transfer">Bank Transfer</option>
        <option value="Cash on Delivery">Cash on Delivery</option>
    </select>
    <button type="submit" name="checkout">ยืนยันคำสั่งซื้อ</button>
</form>
