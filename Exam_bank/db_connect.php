<?php
// db_connect.php (เวอร์ชันป้องกัน Fatal Error)
$host = "localhost";
$user = "root";
$pass = ""; 
$db   = "exam_bank_db"; 

// ปิดการโยน Exception เพื่อไม่ให้หน้าเว็บตาย (Fatal Error)
mysqli_report(MYSQLI_REPORT_OFF);

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    // แสดงข้อความเตือนที่สุภาพและบอกสาเหตุ
    die("<div style='font-family:Kanit; padding:20px; background:#fee2e2; color:#991b1b; border:1px solid #f87171;'>
            <h3 style='margin-top:0;'>❌ ไม่สามารถเชื่อมต่อฐานข้อมูลได้</h3>
            <p>กรุณาตรวจสอบว่าคุณได้เปิด <b>MySQL</b> ใน XAMPP หรือยัง?</p>
            <small>Error: " . mysqli_connect_error() . "</small>
         </div>");
}

mysqli_set_charset($conn, "utf8mb4");
?>