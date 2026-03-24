<?php
include('../db_connect.php');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 3) {
    header("Location: ../login.php");
    exit();
}

$subject_id = intval($_GET['subject_id']);
$user_id = $_SESSION['user_id'];

// ดึงข้อมูลวิชา (รวมถึงจำนวนข้อและเวลาสอบที่อาจารย์กำหนด)
$subject_query = mysqli_query($conn, "SELECT * FROM Subjects WHERE subject_id = $subject_id");
$subject = mysqli_fetch_assoc($subject_query);

if (!$subject) { echo "วิชาไม่ถูกต้อง"; exit(); }

// ดึงข้อสอบและตัวเลือก (สุ่มโจทย์ตามจำนวน LIMIT ที่ตั้งไว้ในฐานข้อมูล)
$limit = $subject['exam_limit'];
$questions_query = mysqli_query($conn, "SELECT * FROM Questions WHERE subject_id = $subject_id ORDER BY RAND() LIMIT $limit");
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Exam: <?php echo $subject['subject_name']; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@200;300;400&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #0a0a0a; color: #e5e7eb; }
        .option-box:hover { background: rgba(255,255,255,0.05); border-color: #4a7c8c; }
        .sticky-timer { position: sticky; top: 0; z-index: 100; background: rgba(10,10,10,0.8); backdrop-filter: blur(10px); }
    </style>
</head>
<body>
    <div class="sticky-timer border-b border-white/5 p-6 flex justify-between items-center">
        <div>
            <h1 class="text-lg font-bold text-white"><?php echo $subject['subject_code']; ?>: <?php echo $subject['subject_name']; ?></h1>
            <p class="text-[10px] text-gray-500 uppercase tracking-widest">จำนวน <?php echo mysqli_num_rows($questions_query); ?> ข้อสอบ</p>
        </div>
        <div id="timer" class="text-2xl font-mono text-[#4a7c8c] font-light">--:--</div>
    </div>

    <div class="max-w-3xl mx-auto p-8 md:p-12">
        <form id="examForm" action="process_exam.php" method="POST">
            <input type="hidden" name="subject_id" value="<?php echo $subject_id; ?>">
            
            <?php 
            $num = 1;
            while($q = mysqli_fetch_assoc($questions_query)) { 
                $q_id = $q['question_id'];
            ?>
            <div class="mb-16 animate-in fade-in slide-in-from-bottom-4 duration-700">
                <div class="flex gap-4 mb-6">
                    <span class="text-gray-700 font-mono text-xl"><?php echo sprintf("%02d", $num++); ?></span>
                    <h3 class="text-lg text-gray-200 leading-relaxed"><?php echo $q['question_text']; ?></h3>
                </div>

                <?php if(!empty($q['image_url'])): ?>
                    <img src="../uploads/questions/<?php echo $q['image_url']; ?>" class="max-w-full rounded-lg mb-6 border border-white/10">
                <?php endif; ?>

                <div class="grid grid-cols-1 gap-3 ml-10">
                    <?php 
                    $options_query = mysqli_query($conn, "SELECT * FROM Question_Options WHERE question_id = $q_id");
                    while($opt = mysqli_fetch_assoc($options_query)) {
                    ?>
                    <label class="option-box border border-white/5 p-4 flex items-center gap-3 cursor-pointer transition-all rounded-sm">
                        <input type="radio" name="answer[<?php echo $q_id; ?>]" value="<?php echo $opt['option_id']; ?>" class="w-4 h-4 accent-[#4a7c8c]" required>
                        <span class="text-sm font-light text-gray-300"><?php echo $opt['option_text']; ?></span>
                    </label>
                    <?php } ?>
                </div>
            </div>
            <?php } ?>

            <button type="submit" onclick="return confirm('ยืนยันการส่งข้อสอบ?')" class="w-full bg-[#3a5a65] hover:bg-[#4a7c8c] text-white py-5 text-xs font-bold uppercase tracking-[0.5em] transition shadow-2xl">Submit Examination</button>
        </form>
    </div>

    <script>
        // ระบบนับเวลาถอยหลัง (ใช้ค่าจากฐานข้อมูล)
        let durationMinutes = <?php echo $subject['exam_duration']; ?>;
        let timeLeft = durationMinutes * 60;
        
        const timerElement = document.getElementById('timer');
        const interval = setInterval(() => {
            if(timeLeft <= 0) {
                clearInterval(interval);
                alert('หมดเวลาสอบแล้ว ระบบจะทำการส่งข้อสอบอัตโนมัติ');
                document.getElementById('examForm').submit();
            }
            let mins = Math.floor(timeLeft / 60);
            let secs = timeLeft % 60;
            timerElement.innerText = `${mins.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
            
            if(timeLeft < 300) timerElement.classList.add('text-red-500', 'animate-pulse');
            timeLeft--;
        }, 1000);
    </script>
</body>
</html>