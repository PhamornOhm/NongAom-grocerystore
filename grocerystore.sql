-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 04, 2025 at 06:28 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `grocerystore`
--

-- --------------------------------------------------------

--
-- Table structure for table `orderdetail`
--

CREATE TABLE `orderdetail` (
  `OrderID` int(11) NOT NULL,
  `ProductID` int(11) NOT NULL,
  `Quantity` int(11) NOT NULL,
  `UnitPrice` decimal(10,2) NOT NULL,
  `TotalPrice` decimal(10,2) NOT NULL,
  `UserID` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orderdetail`
--

INSERT INTO `orderdetail` (`OrderID`, `ProductID`, `Quantity`, `UnitPrice`, `TotalPrice`, `UserID`) VALUES
(16, 3, 1, 0.00, 222.00, 6),
(17, 3, 1, 0.00, 222.00, 6),
(18, 3, 1, 0.00, 222.00, 6),
(19, 3, 1, 0.00, 222.00, 6),
(20, 3, 1, 0.00, 200.00, 6),
(21, 6, 1, 0.00, 15.00, 6),
(22, 8, 1, 0.00, 15.00, 6),
(23, 8, 1, 0.00, 15.00, 6),
(24, 5, 1, 0.00, 20.00, 6),
(25, 5, 2, 0.00, 40.00, 6),
(26, 6, 1, 0.00, 15.00, 6),
(27, 6, 1, 15.00, 15.00, 6),
(28, 8, 1, 15.00, 15.00, 6),
(29, 10, 1, 20.00, 20.00, 6),
(30, 8, 1, 15.00, 15.00, 7);

-- --------------------------------------------------------

--
-- Table structure for table `orderreport`
--

CREATE TABLE `orderreport` (
  `OrderID` int(11) NOT NULL,
  `CurrentStatus` enum('Pending','Shipped','Delivered','Cancelled') NOT NULL,
  `LastUpdated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `OrderID` int(11) NOT NULL,
  `UserID` int(11) DEFAULT NULL,
  `OrderDate` date NOT NULL,
  `OrderStatus` enum('Pending','Shipped','Delivered','Cancelled') NOT NULL,
  `PaymentMethod` enum('Cash','Credit Card','Bank Transfer') NOT NULL,
  `PaymentStatus` enum('Pending','Paid') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`OrderID`, `UserID`, `OrderDate`, `OrderStatus`, `PaymentMethod`, `PaymentStatus`) VALUES
(3, 6, '2025-02-13', 'Pending', 'Cash', 'Pending'),
(4, 6, '2025-02-13', 'Pending', 'Cash', 'Pending'),
(5, 6, '2025-02-13', 'Pending', 'Cash', 'Pending'),
(6, 6, '2025-02-13', 'Pending', 'Cash', 'Pending'),
(7, 6, '2025-02-13', 'Pending', 'Cash', 'Pending'),
(8, 6, '2025-02-13', 'Pending', 'Cash', 'Pending'),
(9, 6, '2025-02-13', 'Pending', 'Cash', 'Pending'),
(10, 6, '2025-02-13', 'Pending', 'Cash', 'Pending'),
(11, 6, '2025-02-13', 'Pending', 'Cash', 'Pending'),
(12, 6, '2025-02-13', 'Pending', 'Cash', 'Pending'),
(13, 6, '2025-02-13', 'Pending', 'Cash', 'Pending'),
(14, 6, '2025-02-13', 'Pending', 'Cash', 'Pending'),
(15, 6, '2025-02-13', 'Pending', 'Cash', 'Pending'),
(16, 6, '2025-02-14', 'Pending', 'Cash', 'Pending'),
(17, 6, '2025-02-14', 'Pending', 'Cash', 'Pending'),
(18, 6, '2025-02-14', 'Pending', 'Cash', 'Pending'),
(19, 6, '2025-02-14', 'Pending', 'Cash', 'Pending'),
(20, 6, '2025-03-24', 'Pending', 'Cash', 'Paid'),
(21, 6, '2025-03-24', 'Pending', 'Cash', 'Pending'),
(22, 6, '2025-03-24', 'Pending', 'Cash', 'Pending'),
(23, 6, '2025-03-24', 'Pending', 'Cash', 'Pending'),
(24, 6, '2025-03-24', 'Pending', 'Cash', 'Pending'),
(25, 6, '2025-03-24', 'Pending', 'Cash', 'Pending'),
(26, 6, '2025-04-03', 'Shipped', 'Cash', 'Paid'),
(27, 6, '2025-04-03', 'Shipped', 'Bank Transfer', 'Paid'),
(28, 6, '2025-04-03', 'Shipped', 'Bank Transfer', 'Paid'),
(29, 6, '2025-04-04', 'Pending', 'Bank Transfer', 'Paid'),
(30, 7, '2025-04-04', 'Pending', 'Bank Transfer', 'Paid');

-- --------------------------------------------------------

--
-- Table structure for table `orderstatuschange`
--

CREATE TABLE `orderstatuschange` (
  `OrderID` int(11) NOT NULL,
  `NewStatus` enum('Approved','Rejected','Pending') NOT NULL,
  `ChangeDate` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orderstatuschange`
--

INSERT INTO `orderstatuschange` (`OrderID`, `NewStatus`, `ChangeDate`) VALUES
(20, 'Pending', '2025-04-04'),
(26, 'Pending', '2025-04-04'),
(27, 'Pending', '2025-04-03'),
(28, 'Pending', '2025-04-03'),
(29, 'Pending', '2025-04-04'),
(30, 'Pending', '2025-04-04');

-- --------------------------------------------------------

--
-- Table structure for table `paymentslips`
--

CREATE TABLE `paymentslips` (
  `SlipID` int(11) NOT NULL,
  `OrderID` int(11) NOT NULL,
  `SlipURL` varchar(255) NOT NULL,
  `UploadDate` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `paymentslips`
--

INSERT INTO `paymentslips` (`SlipID`, `OrderID`, `SlipURL`, `UploadDate`) VALUES
(1, 27, 'uploads/slips/slip_1743694241_6.png', '2025-04-03 22:30:41'),
(2, 26, 'uploads/slips/slip_1743705195_6_26.jpg', '2025-04-04 01:33:15'),
(3, 20, 'uploads/slips/slip_1743707714_6_20.jpg', '2025-04-04 02:15:14'),
(4, 28, 'uploads/slips/slip_1743707858_6.jpg', '2025-04-04 02:17:38'),
(5, 29, 'uploads/slips/slip_1743759350_6.png', '2025-04-04 16:35:50'),
(6, 30, 'uploads/slips/slip_1743783187_7.png', '2025-04-04 23:13:07');

-- --------------------------------------------------------

--
-- Table structure for table `product`
--

CREATE TABLE `product` (
  `ProductID` int(11) NOT NULL,
  `ProductName` varchar(255) NOT NULL,
  `ImageURL` varchar(255) NOT NULL,
  `Description` text DEFAULT NULL,
  `Category` varchar(100) DEFAULT NULL,
  `Price` decimal(10,2) NOT NULL,
  `StockQuantity` int(11) NOT NULL,
  `SupplierID` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product`
--

INSERT INTO `product` (`ProductID`, `ProductName`, `ImageURL`, `Description`, `Category`, `Price`, `StockQuantity`, `SupplierID`) VALUES
(3, 'มาม่าหมูสับ', 'uploads/มาม่าหมูสับ.jpeg', '1 แพ็คใหญ่', 'อาหารแห้ง', 200.00, 22, NULL),
(5, 'ขนมปัง', 'uploads/ขนมปังฟามเฮาส์.png', 'ฟามเฮาส์ ธรรมดา', 'ขนม', 20.00, 12, NULL),
(6, 'เลย์', 'uploads/Lay1.jpg', 'มันสด', 'ขนม', 15.00, 21, NULL),
(8, 'ยาสีฟันคอเกต', 'uploads/ยาสีฟัน คอเกต.png', 'รสยอดนิยม', 'ของใช้ในบ้าน', 15.00, 8, NULL),
(9, 'แปปซี่', 'uploads/แปปซี่กระป๋อง.jpg', 'กระป๋อง   รสโคล่า', 'เครื่องดื่ม', 12.00, 5, NULL),
(10, 'ยาสระผมซัลซิล', 'uploads/S9ad90e58a0584618aa2c3a1c530aa48bE.jpg_720x720q80.jpg', '5 สูตร', 'ของใช้ในบ้าน', 20.00, 20, NULL),
(11, 'ปลากระป๋อง', 'uploads/ปลากระป๋อง.jpg', 'โรซ่า', 'อาหารแห้ง', 12.00, 20, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `purchaseorder`
--

CREATE TABLE `purchaseorder` (
  `PurchaseOrderID` int(11) NOT NULL,
  `SupplierID` int(11) DEFAULT NULL,
  `OrderDate` date NOT NULL,
  `OrderStatus` enum('Pending','Completed','Cancelled') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `purchaseorderdetail`
--

CREATE TABLE `purchaseorderdetail` (
  `PurchaseOrderID` int(11) NOT NULL,
  `ProductID` int(11) NOT NULL,
  `Quantity` int(11) NOT NULL,
  `UnitPrice` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `salesreport`
--

CREATE TABLE `salesreport` (
  `ReportDate` date NOT NULL,
  `TotalSales` decimal(10,2) NOT NULL,
  `TotalOrders` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `stock`
--

CREATE TABLE `stock` (
  `ProductID` int(11) NOT NULL,
  `StockQuantity` int(11) NOT NULL,
  `LastUpdated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `supplier`
--

CREATE TABLE `supplier` (
  `SupplierID` int(11) NOT NULL,
  `SupplierName` varchar(255) NOT NULL,
  `Address` text DEFAULT NULL,
  `Phone` varchar(20) DEFAULT NULL,
  `Email` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `UserID` int(11) NOT NULL,
  `Username` varchar(50) NOT NULL,
  `Password` varchar(255) NOT NULL,
  `FullName` varchar(255) NOT NULL,
  `Email` varchar(255) NOT NULL,
  `Role` enum('Admin','Customer') NOT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`UserID`, `Username`, `Password`, `FullName`, `Email`, `Role`, `CreatedAt`) VALUES
(3, 'admin', '1535', 'phamorn', '66310032@go.buu.ac.th', 'Admin', '2025-02-12 10:18:55'),
(6, 'JKL', '1234', 'ภมรมนตรี สิงห์ชาติ', 'phamornmontris@gmail.com', 'Customer', '2025-02-12 10:25:07'),
(7, 'leo', '1150', 'ลีโอเนล  เมสซี่', 'leo@gmail.com', 'Customer', '2025-04-04 16:12:42');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `orderdetail`
--
ALTER TABLE `orderdetail`
  ADD PRIMARY KEY (`OrderID`,`ProductID`),
  ADD KEY `ProductID` (`ProductID`),
  ADD KEY `fk_user_id` (`UserID`);

--
-- Indexes for table `orderreport`
--
ALTER TABLE `orderreport`
  ADD PRIMARY KEY (`OrderID`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`OrderID`),
  ADD KEY `fk_user` (`UserID`);

--
-- Indexes for table `orderstatuschange`
--
ALTER TABLE `orderstatuschange`
  ADD PRIMARY KEY (`OrderID`);

--
-- Indexes for table `paymentslips`
--
ALTER TABLE `paymentslips`
  ADD PRIMARY KEY (`SlipID`),
  ADD KEY `OrderID` (`OrderID`);

--
-- Indexes for table `product`
--
ALTER TABLE `product`
  ADD PRIMARY KEY (`ProductID`),
  ADD KEY `SupplierID` (`SupplierID`);

--
-- Indexes for table `purchaseorder`
--
ALTER TABLE `purchaseorder`
  ADD PRIMARY KEY (`PurchaseOrderID`),
  ADD KEY `SupplierID` (`SupplierID`);

--
-- Indexes for table `purchaseorderdetail`
--
ALTER TABLE `purchaseorderdetail`
  ADD PRIMARY KEY (`PurchaseOrderID`,`ProductID`),
  ADD KEY `ProductID` (`ProductID`);

--
-- Indexes for table `salesreport`
--
ALTER TABLE `salesreport`
  ADD PRIMARY KEY (`ReportDate`);

--
-- Indexes for table `stock`
--
ALTER TABLE `stock`
  ADD PRIMARY KEY (`ProductID`);

--
-- Indexes for table `supplier`
--
ALTER TABLE `supplier`
  ADD PRIMARY KEY (`SupplierID`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`UserID`),
  ADD UNIQUE KEY `Username` (`Username`),
  ADD UNIQUE KEY `Email` (`Email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `OrderID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `paymentslips`
--
ALTER TABLE `paymentslips`
  MODIFY `SlipID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `product`
--
ALTER TABLE `product`
  MODIFY `ProductID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `purchaseorder`
--
ALTER TABLE `purchaseorder`
  MODIFY `PurchaseOrderID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `supplier`
--
ALTER TABLE `supplier`
  MODIFY `SupplierID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `UserID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `orderdetail`
--
ALTER TABLE `orderdetail`
  ADD CONSTRAINT `fk_user_id` FOREIGN KEY (`UserID`) REFERENCES `user` (`UserID`),
  ADD CONSTRAINT `orderdetail_ibfk_1` FOREIGN KEY (`OrderID`) REFERENCES `orders` (`OrderID`),
  ADD CONSTRAINT `orderdetail_ibfk_2` FOREIGN KEY (`ProductID`) REFERENCES `product` (`ProductID`);

--
-- Constraints for table `orderreport`
--
ALTER TABLE `orderreport`
  ADD CONSTRAINT `orderreport_ibfk_1` FOREIGN KEY (`OrderID`) REFERENCES `orders` (`OrderID`);

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_user` FOREIGN KEY (`UserID`) REFERENCES `user` (`UserID`);

--
-- Constraints for table `orderstatuschange`
--
ALTER TABLE `orderstatuschange`
  ADD CONSTRAINT `orderstatuschange_ibfk_1` FOREIGN KEY (`OrderID`) REFERENCES `orders` (`OrderID`);

--
-- Constraints for table `paymentslips`
--
ALTER TABLE `paymentslips`
  ADD CONSTRAINT `paymentslips_ibfk_1` FOREIGN KEY (`OrderID`) REFERENCES `orders` (`OrderID`);

--
-- Constraints for table `product`
--
ALTER TABLE `product`
  ADD CONSTRAINT `product_ibfk_1` FOREIGN KEY (`SupplierID`) REFERENCES `supplier` (`SupplierID`);

--
-- Constraints for table `purchaseorder`
--
ALTER TABLE `purchaseorder`
  ADD CONSTRAINT `purchaseorder_ibfk_1` FOREIGN KEY (`SupplierID`) REFERENCES `supplier` (`SupplierID`);

--
-- Constraints for table `purchaseorderdetail`
--
ALTER TABLE `purchaseorderdetail`
  ADD CONSTRAINT `purchaseorderdetail_ibfk_1` FOREIGN KEY (`PurchaseOrderID`) REFERENCES `purchaseorder` (`PurchaseOrderID`),
  ADD CONSTRAINT `purchaseorderdetail_ibfk_2` FOREIGN KEY (`ProductID`) REFERENCES `product` (`ProductID`);

--
-- Constraints for table `stock`
--
ALTER TABLE `stock`
  ADD CONSTRAINT `stock_ibfk_1` FOREIGN KEY (`ProductID`) REFERENCES `product` (`ProductID`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
