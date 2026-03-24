<?php
// student/student_results_view.php
include('../db_connect.php');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 3) {
    header("Location: ../login.php");
    exit();
}

$score = isset($_GET['score']) ? intval($_GET['score']) : 0;
$total = isset($_GET['total']) ? intval($_GET['total']) : 0;
$subject_name = isset($_GET['subject']) ? htmlspecialchars($_GET['subject']) : 'Examination';
$percent = ($total > 0) ? round(($score / $total) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Results | HAYES</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@200;300;400&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #0a0a0a; color: #e5e7eb; }
        .glass-card { background: rgba(255, 255, 255, 0.02); border: 1px solid rgba(255, 255, 255, 0.05); }
        .score-circle { background: conic-gradient(#4a7c8c <?php echo $percent; ?>%, #1a1a1a 0); border-radius: 50%; width: 220px; height: 220px; display: flex; align-items: center; justify-content: center; }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-6 text-center">
    <div class="glass-card w-full max-w-md p-10 rounded-sm border-t-4 border-[#4a7c8c]">
        <h1 class="text-2xl font-light text-white mb-8 uppercase"><?php echo $subject_name; ?></h1>
        <div class="flex justify-center mb-10">
            <div class="score-circle shadow-xl">
                <div class="bg-[#0a0a0a] w-[200px] h-[200px] rounded-full flex flex-col justify-center items-center">
                    <span class="text-6xl font-thin text-white"><?php echo $percent; ?>%</span>
                </div>
            </div>
        </div>
        <div class="grid grid-cols-2 gap-4 mb-10">
            <div class="p-6 bg-white/5"><p class="text-[9px] text-gray-500 uppercase">Correct</p><p class="text-3xl text-teal-400"><?php echo $score; ?></p></div>
            <div class="p-6 bg-white/5"><p class="text-[9px] text-gray-500 uppercase">Total</p><p class="text-3xl text-gray-400"><?php echo $total; ?></p></div>
        </div>
        <a href="student_dashboard.php" class="w-full block py-4 bg-[#3a5a65] hover:bg-[#4a7c8c] text-white text-[10px] font-bold uppercase tracking-widest transition shadow-lg">Back to Dashboard</a>
    </div>
</body>
</html>