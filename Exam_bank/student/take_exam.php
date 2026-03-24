<?php
// student/take_exam.php
include('../db_connect.php');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 3) { header("Location: ../login.php"); exit(); }

$user_id = $_SESSION['user_id'];
$subject_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// ดึงค่าการตั้งค่าจากวิชา (จำนวนข้อและเวลา)
$subject_res = mysqli_query($conn, "SELECT * FROM subjects WHERE subject_id = $subject_id");
$subject = mysqli_fetch_assoc($subject_res);

// ถ้าไม่มีการตั้งค่า ให้ใช้ค่า Default (20 ข้อ / 60 นาที)
$exam_limit = ($subject['exam_limit'] > 0) ? $subject['exam_limit'] : 20;
$exam_duration = ($subject['exam_duration'] > 0) ? $subject['exam_duration'] : 60;

// สุ่มข้อสอบตามจำนวนที่กำหนด
$questions = mysqli_query($conn, "SELECT * FROM questions WHERE subject_id = $subject_id ORDER BY RAND() LIMIT $exam_limit");
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Exam | <?php echo $subject['subject_code']; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>body { background:#050505; color:#e5e7eb; font-family:'Kanit',sans-serif; }</style>
</head>
<body class="pb-20">
    <header class="sticky top-0 z-50 bg-black/90 backdrop-blur-md border-b border-white/5 p-6 flex justify-between items-center">
        <div>
            <h2 class="text-xl font-bold text-white"><?php echo $subject['subject_code']; ?></h2>
            <p class="text-[10px] text-teal-500 uppercase tracking-widest"><?php echo $subject['subject_name']; ?></p>
        </div>
        <div id="timer" class="text-3xl font-mono text-teal-500 bg-teal-500/10 px-4 py-1 rounded-lg">00:00</div>
    </header>

    <div class="max-w-3xl mx-auto mt-12 px-6">
        <form id="examForm" action="student_submit_exam.php" method="POST">
            <input type="hidden" name="subject_id" value="<?php echo $subject_id; ?>">
            
            <?php $i=1; while($q = mysqli_fetch_assoc($questions)): $qid = $q['question_id']; ?>
            <div class="mb-12 bg-white/[0.02] border border-white/5 p-8 rounded-2xl">
                <h3 class="text-lg mb-6"><span class="text-teal-500 mr-2"><?php echo $i++; ?>.</span> <?php echo $q['question_text']; ?></h3>
                <div class="space-y-3">
                    <?php 
                    $opts = mysqli_query($conn, "SELECT * FROM question_options WHERE question_id = $qid");
                    while($o = mysqli_fetch_assoc($opts)): ?>
                    <label class="flex items-center gap-4 p-4 border border-white/10 rounded-xl cursor-pointer hover:bg-white/5 transition-all">
                        <input type="radio" name="answer[<?php echo $qid; ?>]" value="<?php echo $o['option_id']; ?>" class="w-4 h-4 accent-teal-500" required>
                        <span class="text-sm"><?php echo $o['option_text']; ?></span>
                    </label>
                    <?php endwhile; ?>
                </div>
            </div>
            <?php endwhile; ?>

            <button type="submit" id="submitBtn" class="w-full bg-teal-600 py-6 rounded-2xl font-bold uppercase tracking-[0.3em] hover:bg-teal-500 transition-all shadow-2xl shadow-teal-500/20">
                Finish & Submit Examination
            </button>
        </form>
    </div>

    <script>
        let timeLeft = <?php echo $exam_duration; ?> * 60;
        const timerDisplay = document.getElementById('timer');
        const examForm = document.getElementById('examForm');

        // ระบบนับเวลา
        const countdown = setInterval(() => {
            if (timeLeft <= 0) {
                clearInterval(countdown);
                window.onbeforeunload = null; // ปิดตัวเตือนก่อน Auto Submit
                examForm.submit();
            }
            const m = Math.floor(timeLeft / 60);
            const s = timeLeft % 60;
            timerDisplay.innerText = `${m.toString().padStart(2, '0')}:${s.toString().padStart(2, '0')}`;
            if (timeLeft < 300) timerDisplay.classList.add('text-red-500', 'animate-pulse');
            timeLeft--;
        }, 1000);

        // ป้องกันการกด Submit ซ้ำ และปิดตัวเตือนหน้าต่าง
        examForm.onsubmit = function() {
            if(!confirm('คุณแน่ใจว่าต้องการส่งคำตอบแล้วใช่หรือไม่?')) return false;
            window.onbeforeunload = null;
            document.getElementById('submitBtn').disabled = true;
            document.getElementById('submitBtn').innerText = 'PROCESSING...';
            return true;
        };

        window.onbeforeunload = function() { return "คุณยังทำข้อสอบไม่เสร็จ ต้องการออกจากหน้านี้ใช่หรือไม่?"; };
    </script>
</body>
</html>