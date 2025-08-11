<?php
session_start();
include "db.php";

// ตรวจสอบว่ามีผู้ใช้ล็อกอินหรือไม่
if (!isset($_SESSION["user_id"])) {
    echo "<script>alert('กรุณาเข้าสู่ระบบ'); window.location='login.php';</script>";
    exit();
}

// ดึงข้อมูลผู้ใช้จากฐานข้อมูล
$user_id = $_SESSION["user_id"];
$sql = "SELECT * FROM user WHERE UserID = '$user_id'";
$result = $conn->query($sql);
$user = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>โปรไฟล์ผู้ใช้</title>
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
        p { font-size: 18px; margin: 10px 0; }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            text-decoration: none;
            color: white;
            border-radius: 5px;
            margin: 10px;
        }
        .edit-btn { background-color: #007bff; }
        .logout-btn { background-color: #dc3545; }
        .back-btn { background-color:rgb(40, 241, 0); }
    </style>
</head>
<body>

<div class="profile-container">
    <h2>โปรไฟล์ของคุณ</h2>
    <p><strong>ชื่อผู้ใช้:</strong> <?= htmlspecialchars($user["Username"]) ?></p>
    <p><strong>อีเมล:</strong> <?= htmlspecialchars($user["Email"]) ?></p>
    <p><strong>วันที่สมัคร:</strong> <?= htmlspecialchars($user["CreatedAt"]) ?></p>

    <a href="admin_edit_profile.php" class="btn edit-btn">แก้ไขโปรไฟล์</a>
    <a href="logout.php" class="btn logout-btn">ออกจากระบบ</a>
    <a href="admin_products.php" class="btn back-btn">กลับไปหน้าหลัก</a>

</div>

</body>
</html>
