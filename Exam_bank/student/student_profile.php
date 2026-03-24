<?php
// student/student_profile.php
include('../db_connect.php');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 3) {
    header("Location: ../login.php"); exit();
}

$user_id = $_SESSION['user_id'];

// ดึงข้อมูลนักเรียนพร้อมรายละเอียดแผนก
$sql = "SELECT u.*, d.dept_name 
        FROM Users u 
        LEFT JOIN Departments d ON u.dept_id = d.dept_id 
        WHERE u.user_id = $user_id";
$res = mysqli_query($conn, $sql);
$user = mysqli_fetch_assoc($res);

// ดึงสถิติจำนวนครั้งที่สอบ
$stats = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM Exam_Results WHERE user_id = $user_id"));
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Profile | HAYES</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@200;300;400&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #050505; color: #e5e7eb; }
        .glass-card { background: rgba(255, 255, 255, 0.02); border: 1px solid rgba(255, 255, 255, 0.05); }
    </style>
</head>
<body class="flex min-h-screen">
    <?php include('student_sidebar.php'); ?>

    <main class="flex-1 p-8 md:p-16 flex flex-col items-center">
        <div class="max-w-xl w-full">
            <header class="mb-12 text-center">
                <h2 class="text-5xl font-thin text-white mb-2 italic uppercase tracking-tighter">Student <span class="text-teal-500 font-normal">Profile</span></h2>
                <p class="text-gray-600 uppercase tracking-[0.4em] text-[10px]">Academic Identity & Record</p>
            </header>

            <div class="glass-card p-12 rounded-sm border-t-2 border-teal-500 shadow-2xl">
                <div class="flex flex-col items-center mb-10">
                    <div class="w-28 h-28 bg-teal-500/10 border border-teal-500/20 rounded-full flex items-center justify-center mb-6 overflow-hidden">
                        <?php if(!empty($user['profile_image'])): ?>
                            <img src="../uploads/profile/<?php echo $user['profile_image']; ?>" class="w-full h-full object-cover">
                        <?php else: ?>
                            <span class="text-5xl text-teal-500 font-light"><?php echo strtoupper(substr($user['first_name'], 0, 1)); ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <h3 class="text-3xl font-light text-white italic uppercase tracking-tight"><?php echo $user['first_name']." ".$user['last_name']; ?></h3>
                    <p class="text-teal-500 text-[10px] uppercase tracking-[0.4em] font-bold mt-3"><?php echo htmlspecialchars($user['dept_name'] ?? 'General Student'); ?></p>
                </div>

                <div class="grid grid-cols-2 gap-y-8 gap-x-4 border-t border-white/5 pt-10">
                    <div>
                        <p class="text-[9px] text-gray-600 uppercase tracking-widest mb-1">Student ID</p>
                        <p class="text-sm font-mono text-gray-300">@<?php echo $user['username']; ?></p>
                    </div>
                    <div>
                        <p class="text-[9px] text-gray-600 uppercase tracking-widest mb-1">Department</p>
                        <p class="text-sm text-gray-300"><?php echo $user['dept_name'] ?? '-'; ?></p>
                    </div>
                    <div>
                        <p class="text-[9px] text-gray-600 uppercase tracking-widest mb-1">Level / Year</p>
                        <p class="text-sm text-gray-300">Year <?php echo $user['year'] ?? '-'; ?> (<?php echo $user['level'] ?? '-'; ?>)</p>
                    </div>
                    <div>
                        <p class="text-[9px] text-gray-600 uppercase tracking-widest mb-1">Exams Taken</p>
                        <p class="text-sm text-teal-500 font-bold"><?php echo $stats['total']; ?> Session(s)</p>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>
</html>