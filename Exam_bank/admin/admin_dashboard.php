<?php
session_start();
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] !== 1) { header("Location: ../login.php"); exit(); }
include('../db_connect.php');

$user_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM Users"))['total'];
$dept_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM Departments"))['total'];
$subject_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM Subjects"))['total'] ?? 0;
$exam_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM Exam_Results"))['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Dashboard | HAYES ADMIN</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@200;300;400&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #050505; color: #e5e7eb; }
        .glass-card { background: rgba(255, 255, 255, 0.02); border: 1px solid rgba(255, 255, 255, 0.05); }
    </style>
</head>
<body class="min-h-screen flex flex-col md:flex-row">
    <?php include('admin_sidebar.php'); ?>
    <main class="flex-1 p-8 md:p-16">
        <header class="mb-16">
            <h2 class="text-5xl font-thin text-white mb-4 italic uppercase tracking-tighter">System Status</h2>
            <p class="text-gray-600 uppercase tracking-widest text-[10px]">ยินดีต้อนรับผู้ดูแลระบบ: <span class="text-white"><?php echo $_SESSION['full_name']; ?></span></p>
        </header>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-16">
            <div class="glass-card p-8 rounded-sm">
                <p class="text-[9px] uppercase tracking-widest text-gray-500 mb-3">Total Users</p>
                <h3 class="text-4xl font-light text-white"><?php echo $user_count; ?></h3>
            </div>
            <div class="glass-card p-8 rounded-sm">
                <p class="text-[9px] uppercase tracking-widest text-gray-500 mb-3">Departments</p>
                <h3 class="text-4xl font-light text-white"><?php echo $dept_count; ?></h3>
            </div>
            <div class="glass-card p-8 rounded-sm text-red-500">
                <p class="text-[9px] uppercase tracking-widest text-gray-500 mb-3">Total Subjects</p>
                <h3 class="text-4xl font-light"><?php echo $subject_count; ?></h3>
            </div>
            <div class="glass-card p-8 rounded-sm text-white/50">
                <p class="text-[9px] uppercase tracking-widest text-gray-500 mb-3">Exams Taken</p>
                <h3 class="text-4xl font-light"><?php echo $exam_count; ?></h3>
            </div>
        </div>
    </main>
</body>
</html>