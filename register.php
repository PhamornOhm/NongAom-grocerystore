<?php
include "db.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST["username"];
    $password = $_POST["password"];
    $fullname = $_POST["fullname"];
    $email = $_POST["email"];
    $role = "Customer";

    $sql = "INSERT INTO User (Username, Password, FullName, Email, Role) 
            VALUES ('$username', '$password', '$fullname', '$email', '$role')";

    if ($conn->query($sql) === TRUE) {
        echo "<script>alert('สมัครสมาชิกสำเร็จ!'); window.location='login.php';</script>";
    } else {
        echo "เกิดข้อผิดพลาด: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สมัครสมาชิก</title>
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
        
        .register-container {
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: 450px;
            padding: 20px;
        }
        
        .register-form {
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
        
        .register-form:hover {
            transform: translateY(-5px);
        }
        
        .register-form h2 {
            margin-bottom: 30px;
            font-weight: 500;
            color: #fff;
            position: relative;
            padding-bottom: 15px;
        }
        
        .register-form h2::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 4px;
            background: linear-gradient(to right, #e74c3c, #f39c12);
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
        
        .register-form input {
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
        
        .register-form input::placeholder {
            color: rgba(255, 255, 255, 0.6);
        }
        
        .register-form input:focus {
            box-shadow: 0 0 0 2px rgba(231, 76, 60, 0.5);
            background: rgba(255, 255, 255, 0.15);
        }
        
        .btn-container {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }
        
        .btn {
            flex: 1;
            padding: 15px;
            border: none;
            border-radius: 8px;
            color: white;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            font-family: 'Kanit', sans-serif;
            transition: all 0.3s;
        }
        
        .btn-register {
            background: linear-gradient(to right, #2ecc71, #27ae60);
            box-shadow: 0 4px 15px rgba(46, 204, 113, 0.4);
        }
        
        .btn-register:hover {
            background: linear-gradient(to right, #27ae60, #219651);
            transform: translateY(-2px);
            box-shadow: 0 7px 20px rgba(46, 204, 113, 0.6);
        }
        
        .btn-back {
            background: linear-gradient(to right, #e74c3c, #c0392b);
            box-shadow: 0 4px 15px rgba(231, 76, 60, 0.4);
        }
        
        .btn-back:hover {
            background: linear-gradient(to right, #c0392b, #a93226);
            transform: translateY(-2px);
            box-shadow: 0 7px 20px rgba(231, 76, 60, 0.6);
        }
        
        @media (max-width: 480px) {
            .register-container {
                padding: 15px;
            }
            
            .register-form {
                padding: 30px 20px;
            }
            
            .btn-container {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="register-container">
        <form method="POST" class="register-form">
            <h2>สมัครสมาชิก</h2>
            
            <div class="input-group">
                <i class="fas fa-user"></i>
                <input type="text" name="fullname" placeholder="ชื่อ-นามสกุล" required>
            </div>
            
            <div class="input-group">
                <i class="fas fa-user-tag"></i>
                <input type="text" name="username" placeholder="ชื่อผู้ใช้" required>
            </div>
            
            <div class="input-group">
                <i class="fas fa-envelope"></i>
                <input type="email" name="email" placeholder="อีเมล" required>
            </div>
            
            <div class="input-group">
                <i class="fas fa-lock"></i>
                <input type="password" name="password" placeholder="รหัสผ่าน" required>
            </div>
            
            <div class="btn-container">
                <button type="submit" class="btn btn-register">
                    <i class="fas fa-user-plus"></i> สมัครสมาชิก
                </button>
                
                <a href="login.php">
                    <button type="button" class="btn btn-back">
                        <i class="fas fa-arrow-left"></i> กลับไปหน้าเข้าสู่ระบบ
                    </button>
                </a>
            </div>
        </form>
    </div>
</body>
</html>