<?php
// student/process_exam.php
include('../db_connect.php');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 3) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$subject_id = isset($_POST['subject_id']) ? intval($_POST['subject_id']) : 0;
$user_answers = isset($_POST['answer']) ? $_POST['answer'] : []; // array [question_id => option_id]

if ($subject_id == 0) {
    header("Location: available_exams.php");
    exit();
}

// --- [LOGIC] เริ่มการตรวจข้อสอบ ---
$score = 0;
$total_questions = count($user_answers);

if ($total_questions > 0) {
    foreach ($user_answers as $question_id => $selected_option_id) {
        $question_id = intval($question_id);
        $selected_option_id = intval($selected_option_id);

        // ตรวจสอบว่า option ที่เลือกมานั้น is_correct == 1 หรือไม่
        $check_sql = "SELECT is_correct FROM Question_Options 
                      WHERE option_id = $selected_option_id AND question_id = $question_id";
        $check_res = mysqli_query($conn, $check_sql);
        $result_data = mysqli_fetch_assoc($check_res);

        if ($result_data && $result_data['is_correct'] == 1) {
            $score++;
        }
    }

    // บันทึกผลการสอบลง Database
    $insert_result = "INSERT INTO Exam_Results (user_id, subject_id, score, total_score, exam_date) 
                      VALUES ($user_id, $subject_id, $score, $total_questions, NOW())";
    mysqli_query($conn, $insert_result);
    
    // อัปเดตสถานะใน Exam_Requests เป็น 'completed' (ถ้าคุณมีฟิลด์นี้) หรือลบออกเพื่อให้สอบใหม่ไม่ได้
    // mysqli_query($conn, "UPDATE Exam_Requests SET status = 'completed' WHERE user_id = $user_id AND subject_id = $subject_id");
}

// ดึงชื่อวิชามาแสดงในหน้าสรุป
$sub_info = mysqli_fetch_assoc(mysqli_query($conn, "SELECT subject_name FROM Subjects WHERE subject_id = $subject_id"));
$percent = ($total_questions > 0) ? round(($score / $total_questions) * 100, 2) : 0;
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Exam Result | HAYES</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@200;300;400;500&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #050505; color: #e5e7eb; }
        .result-circle {
            background: conic-gradient(#3b82f6 <?php echo $percent; ?>%, rgba(255,255,255,0.05) 0);
            border-radius: 50%;
            width: 240px;
            height: 240px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }
        .result-circle::before {
            content: "";
            position: absolute;
            width: 220px;
            height: 220px;
            background: #050505;
            border-radius: 50%;
        }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen p-6">

    <div class="max-w-md w-full text-center">
        <header class="mb-12">
            <h2 class="text-xs uppercase tracking-[0.5em] text-blue-500 font-bold mb-4">Examination Completed</h2>
            <h1 class="text-3xl font-thin text-white italic uppercase tracking-tighter">
                <?php echo $sub_info['subject_name']; ?>
            </h1>
        </header>

        <div class="flex justify-center mb-12">
            <div class="result-circle">
                <div class="relative text-center">
                    <span class="block text-6xl font-light text-white italic"><?php echo $score; ?><span class="text-xl text-gray-600">/<?php echo $total_questions; ?></span></span>
                    <span class="text-[10px] uppercase tracking-widest text-gray-500 font-bold">Total Score</span>
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <div class="bg-white/5 p-6 rounded-sm border border-white/5">
                <p class="text-[10px] uppercase tracking-widest text-gray-500 mb-1">Percentage Rate</p>
                <p class="text-2xl font-light text-white italic"><?php echo $percent; ?>%</p>
            </div>

            <div class="flex gap-4">
                <a href="student_dashboard.php" class="flex-1 bg-white text-black text-[10px] font-bold py-4 uppercase tracking-[0.2em] hover:bg-gray-200 transition">
                    Back to Dashboard
                </a>
                <a href="my_results.php" class="flex-1 border border-white/10 text-white text-[10px] font-bold py-4 uppercase tracking-[0.2em] hover:bg-white/5 transition">
                    View History
                </a>
            </div>
        </div>

        <footer class="mt-16 pt-8 border-t border-white/5">
            <p class="text-[9px] text-gray-700 uppercase tracking-[0.3em]">© HAYES Automated Scoring System</p>
        </footer>
    </div>

</body>
</html>