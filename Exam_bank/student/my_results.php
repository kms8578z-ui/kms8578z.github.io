<?php
// student/my_results.php
include('../db_connect.php');
session_start();

// ตรวจสอบสิทธิ์นักเรียน
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 3) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// ดึงประวัติการสอบทั้งหมดของนักเรียนคนนี้
$sql = "SELECT r.*, s.subject_name, s.subject_code 
        FROM Exam_Results r
        JOIN Subjects s ON r.subject_id = s.subject_id
        WHERE r.user_id = $user_id
        ORDER BY r.exam_date DESC";
$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Exam History | HAYES</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@200;300;400;500&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #050505; color: #e5e7eb; }
        .glass-card { 
            background: rgba(255, 255, 255, 0.02); 
            border: 1px solid rgba(255, 255, 255, 0.05); 
        }
        .progress-bar { transition: width 1s ease-in-out; }
    </style>
</head>
<body class="flex min-h-screen">

    <?php include('student_sidebar.php'); ?>

    <main class="flex-1 p-8 md:p-16">
        <header class="mb-16">
            <h2 class="text-5xl font-thin text-white mb-4 italic uppercase tracking-tighter">
                Exam <span class="text-teal-500 font-normal">History</span>
            </h2>
            <p class="text-gray-500 text-[10px] uppercase tracking-[0.3em]">บันทึกผลคะแนนและประวัติการทำแบบทดสอบทั้งหมดของคุณ</p>
        </header>

        <div class="space-y-6">
            <?php if (mysqli_num_rows($result) > 0): ?>
                <?php while($row = mysqli_fetch_assoc($result)): 
                    $percent = ($row['total_score'] > 0) ? round(($row['score'] / $row['total_score']) * 100, 1) : 0;
                    $status_color = ($percent >= 50) ? 'text-teal-500' : 'text-red-500';
                    $bg_bar = ($percent >= 50) ? 'bg-teal-500' : 'bg-red-500';
                ?>
                <div class="glass-card p-8 rounded-sm group hover:border-white/20 transition-all">
                    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
                        
                        <div class="flex-1">
                            <span class="text-[10px] font-mono text-gray-500 uppercase tracking-widest mb-2 block">
                                <?php echo $row['subject_code']; ?> • Completed on <?php echo date('d M Y', strtotime($row['exam_date'])); ?>
                            </span>
                            <h3 class="text-2xl text-white font-light italic"><?php echo $row['subject_name']; ?></h3>
                        </div>

                        <div class="text-right flex items-center gap-8">
                            <div class="hidden md:block w-48">
                                <div class="flex justify-between text-[9px] uppercase tracking-widest mb-2 text-gray-600">
                                    <span>Performance</span>
                                    <span><?php echo $percent; ?>%</span>
                                </div>
                                <div class="w-full h-[2px] bg-white/5">
                                    <div class="h-full <?php echo $bg_bar; ?> progress-bar" style="width: <?php echo $percent; ?>%"></div>
                                </div>
                            </div>
                            
                            <div class="min-w-[80px]">
                                <p class="text-[9px] text-gray-600 uppercase tracking-widest mb-1">Score</p>
                                <p class="text-3xl font-light <?php echo $status_color; ?> italic">
                                    <?php echo $row['score']; ?><span class="text-sm text-gray-700">/<?php echo $row['total_score']; ?></span>
                                </p>
                            </div>
                        </div>

                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="py-32 text-center border border-dashed border-white/5">
                    <p class="text-gray-700 uppercase tracking-[0.4em] text-xs italic">ยังไม่มีประวัติการเข้าสอบในระบบ</p>
                    <a href="available_exams.php" class="mt-6 inline-block text-teal-500 text-[10px] uppercase tracking-widest border-b border-teal-500 pb-1">เริ่มทำข้อสอบตอนนี้</a>
                </div>
            <?php endif; ?>
        </div>

        <footer class="mt-20 pt-8 border-t border-white/5 text-[9px] text-gray-700 uppercase tracking-[0.3em] flex justify-between">
            <p>© HAYES STUDENT ASSESSMENT RECORD</p>
            <p>Official Academic Result</p>
        </footer>
    </main>

</body>
</html>