<?php
session_start();
include "db.php";

// ตรวจสอบว่ามีการส่งคำค้นหาหรือไม่
// ตรวจสอบค่าที่ส่งมาจาก GET
$search_query = "";
$active_category = ""; // ตัวแปรเก็บประเภทที่ถูกเลือก

if (isset($_GET["search"])) {
    $search_query = $_GET["search"];
}

if (isset($_GET["category"])) {
    $active_category = $_GET["category"];
}

// สร้างคำสั่ง SQL ตามเงื่อนไขที่เลือก
$sql = "SELECT * FROM Product WHERE 1";

if ($search_query !== "") {
    $sql .= " AND ProductName LIKE '%$search_query%'";
}

if ($active_category !== "") {
    $sql .= " AND Category = '" . $conn->real_escape_string($active_category) . "'";
}

$result = $conn->query($sql);


// ตรวจสอบการเพิ่มสินค้าลงตะกร้า
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["product_id"])) {
    $product_id = $_POST["product_id"];
    
    // เพิ่มการตรวจสอบสต็อกก่อนเพิ่มลงตะกร้า
    $stock_check = "SELECT StockQuantity FROM Product WHERE ProductID = " . intval($product_id);
    $stock_result = $conn->query($stock_check);
    
    if ($stock_result && $stock_row = $stock_result->fetch_assoc()) {
        if ($stock_row["StockQuantity"] > 0) {
            // มีสินค้าในสต็อก สามารถเพิ่มลงตะกร้าได้
            if (!isset($_SESSION["cart"])) {
                $_SESSION["cart"] = [];
            }
            
            // ตรวจสอบว่าจำนวนที่จะเพิ่มไม่เกินจำนวนในสต็อก
            $current_qty = isset($_SESSION["cart"][$product_id]) ? $_SESSION["cart"][$product_id] : 0;
            
            if ($current_qty < $stock_row["StockQuantity"]) {
                // ยังสามารถเพิ่มได้อีก
                if (isset($_SESSION["cart"][$product_id])) {
                    $_SESSION["cart"][$product_id]++;
                } else {
                    $_SESSION["cart"][$product_id] = 1;
                }
                echo "<script>alert('เพิ่มสินค้าเข้าตะกร้าแล้ว'); window.location='user_products.php';</script>";
            } else {
                // ไม่สามารถเพิ่มได้ เนื่องจากเกินจำนวนในสต็อก
                echo "<script>alert('ไม่สามารถเพิ่มสินค้าได้ เนื่องจากจำนวนในตะกร้าเท่ากับจำนวนในสต็อกแล้ว'); window.location='user_products.php';</script>";
            }
        } else {
            // สินค้าหมด
            echo "<script>alert('สินค้าหมด ไม่สามารถเพิ่มลงตะกร้าได้'); window.location='user_products.php';</script>";
        }
    }
}

// ลบสินค้าจากตะกร้า
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["remove_id"])) {
    $remove_id = $_POST["remove_id"];
    if (isset($_SESSION["cart"][$remove_id])) {
        unset($_SESSION["cart"][$remove_id]);
        echo "<script>alert('ลบสินค้าจากตะกร้าแล้ว'); window.location='user_products.php';</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สินค้าในร้าน</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.0.0/dist/css/bootstrap.min.css" integrity="sha384-Gn5384xqQ1aoWXA+058RXPxPg6fy4IWvTNh0E263XmFcJlSAwiGgFAW/dAiS6JXm" crossorigin="anonymous">
    <script src="https://code.jquery.com/jquery-3.2.1.slim.min.js" integrity="sha384-KJ3o2DKtIkvYIK3UENzmM7KCkRr/rE9/Qpg6aAZGJwFDMVNA/GpGFF93hXpG5KkN" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.12.9/dist/umd/popper.min.js" integrity="sha384-ApNbgh9B+Y1QKtv3Rn7W3mgPxhU9K/ScQsAP7hUibX39j7fakFPskvXusvfa0b4Q" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.0.0/dist/js/bootstrap.min.js" integrity="sha384-JZR6Spejh4U02d8jOt6vLEHfe/JQGiRRSQQxSfFWpi1MquVdAyjUar5+76PVCmYl" crossorigin="anonymous"></script>
    <!-- <link rel="stylesheet" href="user_pro.css"> -->
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body { 
            font-family: 'Kanit', sans-serif;
            background-color: #f5f5f5;
        }
        
        nav {
            width: 100%;
            height: 7vw;
            background-color: #28b463;
            box-shadow: 0 5px 8px rgba(0, 0, 0, 0.2);
        }
        
        .nav-container {
            max-width: 90vw;
            height: 100%;
            margin: 0 auto;
            display: flex;
            justify-content: flex-end;
            align-items: center;
        }
        
        .nav-menu {
            display: flex;
            list-style: none;
            margin: 0;
            padding: 0;
            align-items: center;
        }
        
        .nav-menu li {
            margin-left: 10px;
        }
        
        .cart-btn {
            background-color: #e74c3c;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 50px;
            cursor: pointer;
            font-weight: 500;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
            transition: all 0.2s;
        }
        
        .cart-btn:hover {
            background-color: #c0392b;
            transform: translateY(-2px);
        }
        
        .nav-link {
            display: inline-block;
            background-color: white;
            color: #333;
            padding: 8px 15px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 500;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
            transition: all 0.2s;
        }
        
        .nav-link:hover {
            background-color: #f8f9fa;
            transform: translateY(-2px);
            text-decoration: none;
            color: #333;
        }
        
        .category-buttons {
            margin-bottom: 15px;
        }
        
        .category-buttons button {
            margin: 5px;
            padding: 10px 15px;
            font-size: 16px;
        }
        
        .btn-success {
            background-color: rgb(37, 155, 54) !important;
            color: white;
        }
        
        .btn-info {
            background-color: #17a2b8 !important;
            color: white;
        }
        
        .btn-primary {
            background-color: #007bff !important;
            color: white;
        }
        
        .search {
            margin: 20px auto;
            max-width: 90vw;
        }
        
        .search form {
            display: flex;
            margin-bottom: 15px;
        }
        
        .search input {
            flex-grow: 1;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px 0 0 5px;
            font-family: 'Kanit', sans-serif;
        }
        
        .search button {
            padding: 10px 15px;
            background-color: #28b463;
            color: white;
            border: none;
            border-radius: 0 5px 5px 0;
            cursor: pointer;
        }
        
        .product-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            padding: 10px;
            max-width: 90vw;
            margin: 0 auto;
        }
        
        .product-card {
            position: relative;
            border: 1px solid #ddd;
            border-radius: 10px;
            padding: 15px;
            background-color: white;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            display: flex;
            flex-direction: column;
        }
        
        .product-card img {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 5px;
            margin-bottom: 10px;
        }
        
        .product-card h3 {
            font-size: 18px;
            margin: 10px 0;
            text-align: left;
        }
        
        .product-card .Des {
            text-align: left;
            color: #666;
            margin-bottom: 10px;
        }
        
        .product-card .price {
            font-weight: bold;
            color: white;
            background-color: #333;
            padding: 5px 10px;
            border-radius: 20px;
            position: absolute;
            top: 10px;
            left: 10px;
        }
        
        .product-card button {
            background-color: #28b463;
            color: white;
            border: none;
            padding: 10px;
            border-radius: 5px;
            cursor: pointer;
            margin-top: auto;
            transition: background-color 0.3s;
        }
        
        .product-card button:hover {
            background-color: #219a52;
        }
        
        .product-card button:disabled {
            background-color: #ccc;
            cursor: not-allowed;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 100;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            justify-content: center;
            align-items: center;
        }
        
        .modal-content {
            background-color: white;
            padding: 20px;
            border-radius: 10px;
            width: 80%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .close-btn {
            position: absolute;
            top: 10px;
            right: 15px;
            font-size: 20px;
            cursor: pointer;
        }
        
        .modal-content table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        
        .modal-content th, .modal-content td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        
        .modal-content th {
            background-color: #f8f9fa;
        }
        
        footer {
            background-color: #28b463;
            color: white;
            text-align: center;
            padding: 20px;
            margin-top: 30px;
        }
        
    
        .stock-indicator {
            position: absolute;
            top: 10px;
            right: 10px;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        
        .in-stock {
            background-color: #d4edda;
            color: #155724;
        }
        
        .low-stock {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .out-of-stock {
            background-color: #f8d7da;
            color: #721c24;
        }
        .logo {
    width: 130px; /* ปรับขนาดกว้าง */
    height: auto; /* ให้คงสัดส่วนเดิม */
     border-radius: 10px;
     margin-right: 800px;
     background-color: #28b463;

    }   
   
        @media (max-width: 768px) {
            .product-container {
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            }
            
            nav {
                height: auto;
                padding: 10px 0;
            }
            
            .nav-container {
                flex-direction: column;
                align-items: center;
            }
            
            .nav-menu {
                flex-wrap: wrap;
                justify-content: center;
                margin-top: 10px;
            }
            
            .nav-menu li {
                margin: 5px;
            }
            
            .search form {
                flex-direction: column;
            }
            
            .search input, .search button {
                width: 100%;
                border-radius: 5px;
                margin-bottom: 10px;
            }
        }
    </style>
</head>
<body>

<nav>

  <div class="nav-container">
  <img  src="uploads/ต้นคูณกาแฟสด.png" alt="Logo" class="logo">
    <ul class="nav-menu">

      <li>
        <button class="cart-btn" onclick="openCart()">
          🛒 ตะกร้าสินค้า (<?= isset($_SESSION["cart"]) ? array_sum($_SESSION["cart"]) : 0 ?>)
        </button>
      </li>
      <li>
        <a href="user_profile.php" class="nav-link"><i class="fa-solid fa-user"></i>  โปรไฟล์</a>
      </li>
      <li>
        <a href="user_orders.php" class="nav-link"><i class="fa-sharp fa-solid fa-box"></i> ดูออเดอร์</a>
      </li>
      <li>
        <a href="testcase.php" class="nav-link"><i class="fa-solid fa-circle-user"></i> กรณีศึกษา และ ผู้จัดทำ</a>
      </li>
      <li>
        <a href="logout.php" class="nav-link"><i class="fa-solid fa-right-from-bracket"></i> ออกจากระบบ</a>
      </li>
    </ul>

  </div>

</nav>

<div class="search">
  <form method="GET">
    <input type="text" name="search" placeholder="ค้นหาสินค้า..." value="<?= htmlspecialchars($search_query) ?>">
    <button type="submit">ค้นหา</button>
  </form>
    
  <div class="category-buttons">
    <button class="btn <?= $active_category == "" ? "btn-success" : "btn-info" ?>" onclick="window.location='user_products.php'">
      ทั้งหมด
    </button>
    
    <?php
    $category_sql = "SELECT DISTINCT Category FROM Product";
    $category_result = $conn->query($category_sql);
    
    while ($category_row = $category_result->fetch_assoc()) { 
      $category = $category_row['Category'];
      $isActive = ($category == $active_category) ? "btn-primary" : "btn-success"; 
    ?>
      <button class="btn <?= $isActive ?>" onclick="window.location='user_products.php?category=<?= urlencode($category) ?>'">
        <?= htmlspecialchars($category) ?>
      </button>
    <?php } ?>
  </div>
</div>

<div class="product-container">
  <?php while ($row = $result->fetch_assoc()) { 
 
    $stock_class = '';
    $stock_text = '';
    
    if ($row["StockQuantity"] <= 0) {
      $stock_class = 'out-of-stock';
      $stock_text = 'สินค้าหมด';
    } elseif ($row["StockQuantity"] <= 5) {
      $stock_class = 'low-stock';
      $stock_text = 'เหลือน้อย';
    } else {
      $stock_class = 'in-stock';
      $stock_text = 'พร้อมขาย';
    }
  ?>
    <div class="product-card">
      <span class="stock-indicator <?= $stock_class ?>"><?= $stock_text ?></span>
      <p class="price"><?= number_format($row["Price"], 2) ?> บาท</p>
      <img src="<?= $row['ImageURL'] ?>" alt="<?= $row['ProductName'] ?>">
      <h3><?= $row["ProductName"] ?></h3>
      <p class="Des"><?= $row["Description"] ?></p>
      <p><strong>จำนวนคงเหลือ: <?= $row["StockQuantity"] ?></strong></p>


      <?php if ($row["StockQuantity"] > 0) { ?>
        <form method="POST">
          <input type="hidden" name="product_id" value="<?= $row['ProductID'] ?>">
          <button type="submit">🛒 หยิบใส่ตะกร้า</button>
        </form>
      <?php } else { ?>
        <button disabled>🚫 สินค้าหมด</button>
      <?php } ?>
    </div>
  <?php } ?>
</div>


<div id="cartModal" class="modal">
  <div class="modal-content">
    <span class="close-btn" onclick="closeCart()">✖</span>
    <h2>🛒 ตะกร้าสินค้า</h2>

    <?php if (empty($_SESSION["cart"])) { ?>
      <p>ตะกร้าว่างเปล่า</p>
    <?php } else { ?>
      <table>
        <tr>
          <th>ชื่อสินค้า</th>
          <th>จำนวน</th>
          <th>ราคาต่อชิ้น</th>
          <th>รวม</th>
          <th>ลบ</th>
        </tr>

        <?php 

        $total_price = 0;
        if (isset($_SESSION["cart"])) {
          foreach ($_SESSION["cart"] as $id => $qty) {
            $productResult = $conn->query("SELECT ProductName, Price FROM Product WHERE ProductID = $id");
  
            if ($productResult) {
              $product = $productResult->fetch_assoc();
              $item_price = $product["Price"] * $qty;
              $total_price += $item_price;
        ?>
              <tr>
                <td><?= $product["ProductName"] ?></td>
                <td><?= $qty ?></td>
                <td><?= number_format($product["Price"], 2) ?> บาท</td>
                <td><?= number_format($item_price, 2) ?> บาท</td>
                <td>
                  <form method="POST">
                    <input type="hidden" name="remove_id" value="<?= $id ?>">
                    <button type="submit">❌</button>
                  </form>
                </td>
              </tr>
        <?php
            } else {
              echo "<tr><td colspan='5'>ไม่สามารถดึงข้อมูลสินค้าได้</td></tr>";
            }
          }
        }
        ?>
        <tr style="font-weight: bold; background-color: #f8f9fa;">
          <td colspan="3" style="text-align: right;">ยอดรวมทั้งสิ้น:</td>
          <td><?= number_format($total_price, 2) ?> บาท</td>
          <td></td>
        </tr>
      </table>
      <form method="POST" action="confirm_order.php">
        <button type="submit" class="btn btn-success" style="margin-top: 15px; width: 100%;">✅ ยืนยันคำสั่งซื้อ</button>
      </form>
    <?php } ?>
  </div>
</div>

<footer><p>Copyright@ 66310032@go.buu.ac.th</p></footer>

<script>
  function openCart() {
    document.getElementById("cartModal").style.display = "flex";
  }

  function closeCart() {
    document.getElementById("cartModal").style.display = "none";
  }
</script>

</body>
</html>