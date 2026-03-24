<?php
// head/approve_teachers.php
include('../db_connect.php');
session_start();

// ตรวจสอบสิทธิ์ (ต้องเป็น Role 4: Head of Department)
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 4) {
    header("Location: ../login.php");
    exit();
}

$my_dept = $_SESSION['dept_id'];

// รับค่าการกดอนุมัติ
if (isset($_GET['approve_id'])) {
    $target_id = $_GET['approve_id'];
    mysqli_query($conn, "UPDATE Users SET is_approved_by_head = 1 WHERE user_id = $target_id AND dept_id = $my_dept");
    echo "<script>alert('อนุมัติอาจารย์เรียบร้อยแล้ว'); window.location='approve_teachers.php';</script>";
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Approve Teachers | Head Office</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@200;300;400&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #0a0a0a; color: #e5e7eb; }
        .glass-card { background: rgba(255, 255, 255, 0.02); border: 1px solid rgba(255, 255, 255, 0.05); }
    </style>
</head>
<body class="p-8">
    <div class="max-w-5xl mx-auto">
        <h2 class="text-3xl font-light mb-8 text-white uppercase tracking-widest">อนุมัติบัญชีอาจารย์ใหม่</h2>
        
        <div class="glass-card rounded-sm overflow-hidden">
            <table class="w-full text-left">
                <thead class="bg-[#121212] text-[#4a7c8c] text-xs uppercase tracking-widest">
                    <tr>
                        <th class="p-4">ชื่อ-นามสกุล</th>
                        <th class="p-4">ชื่อผู้ใช้</th>
                        <th class="p-4">สถานะ</th>
                        <th class="p-4">จัดการ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5 text-sm">
                    <?php
                    $sql = "SELECT * FROM Users WHERE role_id = 2 AND dept_id = $my_dept AND is_approved_by_head = 0";
                    $res = mysqli_query($conn, $sql);
                    if(mysqli_num_rows($res) > 0) {
                        while($row = mysqli_fetch_assoc($res)) {
                    ?>
                    <tr class="hover:bg-white/5 transition">
                        <td class="p-4"><?php echo $row['first_name']." ".$row['last_name']; ?></td>
                        <td class="p-4 text-gray-500"><?php echo $row['username']; ?></td>
                        <td class="p-4"><span class="text-yellow-500">รออนุมัติ</span></td>
                        <td class="p-4">
                            <a href="?approve_id=<?php echo $row['user_id']; ?>" 
                               class="bg-[#3a5a65] hover:bg-teal-600 text-white px-4 py-1 rounded text-xs transition shadow-lg">
                               อนุมัติ
                            </a>
                        </td>
                    </tr>
                    <?php 
                        }
                    } else {
                        echo "<tr><td colspan='4' class='p-8 text-center text-gray-600'>ไม่มีรายชื่ออาจารย์ที่รอการอนุมัติ</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
        <div class="mt-8">
            <a href="dashboard.php" class="text-xs text-gray-500 hover:text-white transition">กลับไปหน้าหลัก</a>
        </div>
    </div>
</body>
</html>