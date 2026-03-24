<?php
// process_register.php
include('db_connect.php');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // รับค่าและป้องกัน SQL Injection
    $first_name = mysqli_real_escape_string($conn, $_POST['first_name']);
    $last_name  = mysqli_real_escape_string($conn, $_POST['last_name']);
    $username   = mysqli_real_escape_string($conn, $_POST['username']);
    $password   = mysqli_real_escape_string($conn, $_POST['password']); // ในอนาคตควรใช้ password_hash
    $dept_id    = $_POST['dept_id'];
    $program_id = $_POST['program_id'];
    $current_year = $_POST['current_year'];
    
    // กำหนด Role (ในที่นี้ตัวอย่างเป็นนักเรียน = 3) 
    // หากคุณมีฟิลด์เลือกสิทธิ์ในหน้า register ให้ใช้: $role_id = $_POST['role_id'];
    $role_id = 3; 

    // เงื่อนไขสิทธิ์: ถ้าเป็นอาจารย์ (Role 2) ให้ is_approved_by_head = 0 (รออนุมัติ)
    // ถ้าเป็นนักเรียน (Role 3) ให้ is_approved_by_head = 1 (เข้าได้เลย หรือตามนโยบายคุณ)
    $is_approved = ($role_id == 2) ? 0 : 1;
    $is_active = 1; // เปิดใช้งานบัญชีทันที

    $sql = "INSERT INTO Users (username, password_hash, first_name, last_name, role_id, dept_id, program_id, current_year, is_active, is_approved_by_head) 
            VALUES ('$username', '$password', '$first_name', '$last_name', $role_id, $dept_id, $program_id, $current_year, $is_active, $is_approved)";

    if (mysqli_query($conn, $sql)) {
        if ($is_approved == 0) {
            echo "<script>alert('ลงทะเบียนอาจารย์สำเร็จ กรุณารอหัวหน้าสาขาอนุมัติใช้งาน'); window.location='login.php';</script>";
        } else {
            echo "<script>alert('ลงทะเบียนสำเร็จ เข้าสู่ระบบได้ทันที'); window.location='login.php';</script>";
        }
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}
?>