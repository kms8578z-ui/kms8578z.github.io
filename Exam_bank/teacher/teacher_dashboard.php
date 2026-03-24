<?php
include('../db_connect.php');
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) { header("Location: ../login.php"); exit(); }

$dept_id = $_SESSION['dept_id'];
$teacher_id = $_SESSION['user_id'];

// 1. สถิติ: รายวิชาทั้งหมดในแผนก (เพื่อข้อมูลส่วนกลาง)
$all_dept_subjects = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM subjects WHERE dept_id = $dept_id"))['total'];

// 2. สถิติ: รายวิชาที่คุณรับผิดชอบอยู่ (สำคัญ)
$my_subjects_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM subjects WHERE teacher_id = $teacher_id"))['total'];

// 3. สถิติ: จำนวนข้อสอบรวมในรายวิชาที่คุณดูแล
$q_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(q.question_id) as total 
    FROM questions q 
    JOIN subjects s ON q.subject_id = s.subject_id 
    WHERE s.teacher_id = $teacher_id"))['total'];
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Dashboard | Teacher</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@200;300;400&display=swap" rel="stylesheet">
    <style>body { font-family: 'Kanit', sans-serif; background-color: #050505; color: #e5e7eb; }</style>
</head>
<body class="flex min-h-screen text-sm">
    <?php include('teacher_sidebar.php'); ?>
    <main class="flex-1 p-8 md:p-16">
        <header class="mb-12">
            <h2 class="text-4xl font-bold text-white uppercase tracking-tighter italic">Teacher <span class="text-teal-500">Overview</span></h2>
            <p class="text-gray-500 uppercase tracking-widest text-[10px] mt-2">สวัสดีครับอาจารย์ <?php echo $_SESSION['full_name']; ?></p>
        </header>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-12">
            <div class="bg-white/5 border border-white/10 p-8 rounded-sm">
                <p class="text-[10px] uppercase tracking-widest text-gray-500 mb-2">รายวิชาที่คุณรับผิดชอบ</p>
                <h3 class="text-4xl font-light text-teal-500"><?php echo $my_subjects_count; ?> <span class="text-xs text-gray-600 uppercase">Subjects</span></h3>
            </div>
            <div class="bg-white/5 border border-white/10 p-8 rounded-sm">
                <p class="text-[10px] uppercase tracking-widest text-gray-500 mb-2">คลังข้อสอบของคุณ</p>
                <h3 class="text-4xl font-light text-white"><?php echo $q_count; ?> <span class="text-xs text-gray-600 uppercase">Questions</span></h3>
            </div>
            <div class="bg-white/5 border border-white/10 p-8 rounded-sm">
                <p class="text-[10px] uppercase tracking-widest text-gray-500 mb-2">วิชาทั้งหมดในแผนก</p>
                <h3 class="text-4xl font-light text-gray-400"><?php echo $all_dept_subjects; ?></h3>
            </div>
        </div>

        <section>
            <h3 class="text-[11px] uppercase tracking-[0.3em] text-gray-500 mb-6 font-bold italic">My Responsibilities (รายวิชาที่รับผิดชอบ)</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <?php
                $my_list = mysqli_query($conn, "SELECT * FROM subjects WHERE teacher_id = $teacher_id ORDER BY subject_code ASC");
                if(mysqli_num_rows($my_list) > 0) {
                    while($row = mysqli_fetch_assoc($my_list)) {
                        echo "
                        <div class='flex items-center justify-between p-5 bg-white/[0.02] border border-white/5 rounded-sm hover:border-teal-500/50 transition-colors'>
                            <div>
                                <span class='text-[10px] font-mono text-teal-500'>{$row['subject_code']}</span>
                                <h4 class='text-sm text-white mt-1'>{$row['subject_name']}</h4>
                            </div>
                            <a href='teacher_edit_questions.php' class='text-[9px] uppercase font-bold text-gray-600 hover:text-white transition'>Manage Exam</a>
                        </div>";
                    }
                } else {
                    echo "<p class='text-gray-600 italic text-xs'>ยังไม่มีรายวิชาที่คุณรับผิดชอบ</p>";
                }
                ?>
            </div>
        </section>

    </main>
</body>
</html>