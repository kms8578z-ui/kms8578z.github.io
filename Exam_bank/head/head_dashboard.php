<?php
include('../db_connect.php');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 4) {
    header("Location: ../login.php"); exit();
}

$dept_id = $_SESSION['dept_id'];
// ดึงข้อมูลสถิติ
$teacher_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM Users WHERE role_id = 2 AND dept_id = $dept_id"))['total'];
$student_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM Users WHERE role_id = 3 AND dept_id = $dept_id"))['total'];
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Head Dashboard | HAYES</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@200;300;400&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #050505; color: #e5e7eb; }
        .glass-card { background: rgba(255, 255, 255, 0.02); border: 1px solid rgba(255, 255, 255, 0.05); }
    </style>
</head>
<body class="flex min-h-screen">
    <?php include('head_sidebar.php'); ?>

    <main class="flex-1 p-8 md:p-16">
        <header class="mb-16">
            <h2 class="text-5xl font-thin text-white mb-4 italic uppercase tracking-tighter">Department Overview</h2>
            <p class="text-gray-500 uppercase tracking-widest text-[10px]">หัวหน้าสาขาวิชา: <span class="text-white"><?php echo $_SESSION['full_name']; ?></span></p>
        </header>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-16">
            <div class="glass-card p-10 rounded-sm border-l-4 border-blue-500">
                <p class="text-[10px] uppercase tracking-widest text-gray-500 mb-4">อาจารย์ในสาขา</p>
                <h3 class="text-5xl font-light text-white"><?php echo $teacher_count; ?></h3>
            </div>
            <div class="glass-card p-10 rounded-sm border-l-4 border-teal-500">
                <p class="text-[10px] uppercase tracking-widest text-gray-500 mb-4">นักเรียนในสาขา</p>
                <h3 class="text-5xl font-light text-white"><?php echo $student_count; ?></h3>
            </div>
            <div class="glass-card p-10 rounded-sm border-l-4 border-yellow-500">
                <p class="text-[10px] uppercase tracking-widest text-gray-500 mb-4">รออนุมัติ</p>
                <h3 class="text-5xl font-light text-white"><?php echo $pending_count; ?></h3>
            </div>
        </div>
    </main>
</body>
</html>