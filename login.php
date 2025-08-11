<?php
include "db.php";
session_start();
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST["username"];
    $password = $_POST["password"];

    $sql = "SELECT * FROM User WHERE Username = '$username' AND Password  = '$password'";
    $result = $conn->query($sql);

    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        $_SESSION["UserID"] = $user["UserID"];
        $_SESSION["Username"] = $user["Username"];
        $_SESSION["Role"] = $user["Role"];
        $_SESSION["user_id"] = $user["UserID"];

        if ($user["Role"] == "Admin") {
            header("Location: admin_products.php"); // ไปหน้าแอดมิน
        } else {
            header("Location: user_products.php"); // ไปหน้าผู้ใช้ทั่วไป
        }
        exit();
    } else {
        echo "<script>alert('ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง');</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ</title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {  
            font-family: 'Kanit', sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background-color: #121212;
            background-image: url('https://images.unsplash.com/photo-1557682250-43c8ba82cae7?q=80&w=2029&auto=format&fit=crop');
            background-size: cover;
            background-position: center;
            position: relative;
        }
        
        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            z-index: 1;
        }
        
        .login-container {
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: 400px;
            padding: 20px;
        }
        
        .login {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 16px;
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.1);
            padding: 40px 30px;
            text-align: center;
            color: white;
            transition: transform 0.3s ease;
        }
        
        .login:hover {
            transform: translateY(-5px);
        }
        
        .login h2 {
            margin-bottom: 30px;
            font-weight: 500;
            color: #fff;
            position: relative;
            padding-bottom: 15px;
        }
        
        .login h2::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 4px;
            background: linear-gradient(to right, #3498db, #1abc9c);
            border-radius: 2px;
        }
        
        .input-group {
            position: relative;
            margin-bottom: 25px;
        }
        
        .input-group i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #aaa;
        }
        
        .login input {
            width: 100%;
            padding: 15px 15px 15px 45px;
            border: none;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            color: white;
            font-family: 'Kanit', sans-serif;
            font-size: 16px;
            transition: all 0.3s;
            outline: none;
        }
        
        .login input::placeholder {
            color: rgba(255, 255, 255, 0.6);
        }
        
        .login input:focus {
            box-shadow: 0 0 0 2px rgba(52, 152, 219, 0.5);
            background: rgba(255, 255, 255, 0.15);
        }
        
        .login button {
            width: 100%;
            padding: 15px;
            margin-top: 15px;
            background: linear-gradient(to right, #3498db, #1abc9c);
            border: none;
            border-radius: 8px;
            color: white;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            font-family: 'Kanit', sans-serif;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(52, 152, 219, 0.4);
        }
        
        .login button:hover {
            background: linear-gradient(to right, #2980b9, #16a085);
            transform: translateY(-2px);
            box-shadow: 0 7px 20px rgba(52, 152, 219, 0.6);
        }
        
        .login a {
            color: #3498db;
            text-decoration: none;
            transition: color 0.3s;
        }
        
        .login a:hover {
            color: #1abc9c;
            text-decoration: underline;
        }
        
        .login p {
            margin-top: 25px;
            color: rgba(255, 255, 255, 0.8);
        }
        
        @media (max-width: 480px) {
            .login-container {
                padding: 15px;
            }
            
            .login {
                padding: 30px 20px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <form method="POST" class="login">
            <h2>เข้าสู่ระบบ</h2>
            
            <div class="input-group">
                <i class="fas fa-user"></i>
                <input type="text" name="username" placeholder="ชื่อผู้ใช้" required>
            </div>
            
            <div class="input-group">
                <i class="fas fa-lock"></i>
                <input type="password" name="password" placeholder="รหัสผ่าน" required>
            </div>
            
            <button type="submit">เข้าสู่ระบบ</button>
            
            <p>ยังไม่มีบัญชี? <a href="register.php">ลงทะเบียนที่นี่</a></p>
        </form>
    </div>
</body>
</html>