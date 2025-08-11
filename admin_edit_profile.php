<?php
session_start();
include "db.php";

// ตรวจสอบว่าผู้ใช้ล็อกอินหรือไม่
if (!isset($_SESSION["user_id"])) {
    echo "<script>alert('กรุณาเข้าสู่ระบบ'); window.location='login.php';</script>";
    exit();
}

$user_id = $_SESSION["user_id"];

// ดึงข้อมูลผู้ใช้จากฐานข้อมูล
$sql = "SELECT * FROM user WHERE UserID = '$user_id'";
$result = $conn->query($sql);
$user = $result->fetch_assoc();

// อัปเดตข้อมูลเมื่อกดปุ่มบันทึก
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST["username"];
    $email = $_POST["email"];

    $update_sql = "UPDATE user SET Username = '$username', Email = '$email' WHERE UserID = '$user_id'";
    if ($conn->query($update_sql) === TRUE) {
        echo "<script>alert('อัปเดตข้อมูลสำเร็จ'); window.location='admin_profile.php';</script>";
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
    <title>แก้ไขโปรไฟล์</title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@400;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; text-align: center; padding: 20px; }
        .profile-container {
            width: 50%;
            margin: auto;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            background-color: white;
        }
        h2 { color: #333; }
        form { display: flex; flex-direction: column; align-items: center; }
        input {
            padding: 10px;
            margin: 10px 0;
            width: 80%;
            border: 1px solid #ccc;
            border-radius: 5px;
        }
        .btn {
            padding: 10px 20px;
            text-decoration: none;
            color: white;
            border-radius: 5px;
            border: none;
            cursor: pointer;
        }
        .save-btn { background-color: #007bff; }
        .cancel-btn { background-color: #dc3545; }
    </style>
</head>
<body>

<div class="profile-container">
    <h2>แก้ไขโปรไฟล์</h2>
    <form method="post">
        <input type="text" name="username" value="<?= htmlspecialchars($user["Username"]) ?>" required>
        <input type="email" name="email" value="<?= htmlspecialchars($user["Email"]) ?>" required>
        <button type="submit" class="btn save-btn">บันทึก</button>
        <a href="admin_profile.php" class="btn cancel-btn">ยกเลิก</a>
    </form>
</div>

</body>
</html>
