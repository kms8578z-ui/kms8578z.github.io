<?php
// process_login.php
session_start();
include('db_connect.php');

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);

    // ค้นหาผู้ใช้และความหมายของ Role
    $sql = "SELECT u.*, r.role_name 
            FROM Users u 
            LEFT JOIN Roles r ON u.role_id = r.role_id 
            WHERE u.username = '$username'";
    
    $result = mysqli_query($conn, $sql);

    if ($row = mysqli_fetch_assoc($result)) {
        // ตรวจสอบรหัสผ่าน (แบบ Plain Text)
        if ($password === $row['password_hash']) {
            
            // 1. ตรวจสอบสถานะบัญชี (ต้องเปิดใช้งานอยู่)
            if ($row['is_active'] == 0) {
                echo "<script>alert('บัญชีนี้ถูกระงับการใช้งาน'); window.location='login.php';</script>";
                exit();
            }

            // 2. ตรวจสอบการอนุมัติ (เฉพาะอาจารย์ Role 2 และหัวหน้า Role 4 ที่ต้องรอการอนุมัติ)
            if (($row['role_id'] == 2 || $row['role_id'] == 4) && $row['is_approved_by_head'] == 0) {
                echo "<script>alert('บัญชีของคุณอยู่ระหว่างรอการอนุมัติ'); window.location='login.php';</script>";
                exit();
            }

            // 3. ตั้งค่า Session
            $_SESSION['user_id']   = $row['user_id'];
            $_SESSION['username']  = $row['username'];
            $_SESSION['role_id']   = (int)$row['role_id'];
            $_SESSION['full_name'] = $row['first_name'] . " " . $row['last_name'];
            $_SESSION['dept_id']   = $row['dept_id'];

            // 4. ส่งตัวไปตามหน้า Dashboard ที่มีไฟล์อยู่จริง
            // ตรวจสอบชื่อไฟล์ในเครื่องให้ตรงกับ Case เหล่านี้
            switch ($_SESSION['role_id']) {
                case 1: header("Location: admin/admin_dashboard.php"); break;
                case 2: header("Location: teacher/teacher_dashboard.php"); break;
                case 3: header("Location: student/student_dashboard.php"); break;
                case 4: header("Location: head/head_dashboard.php"); break;
                case 5: header("Location: exec/exec_dashboard.php"); break;
                default:
                    echo "<script>alert('ไม่พบระดับสิทธิ์ที่ถูกต้อง'); window.location='login.php';</script>";
                    break;
            }
            exit();

        } else {
            echo "<script>alert('รหัสผ่านไม่ถูกต้อง'); window.location='login.php';</script>";
        }
    } else {
        echo "<script>alert('ไม่พบชื่อผู้ใช้งานนี้'); window.location='login.php';</script>";
    }
} else {
    header("Location: login.php");
}
?>