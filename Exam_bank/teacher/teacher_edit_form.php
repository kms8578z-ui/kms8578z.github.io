<?php
// teacher/teacher_edit_form.php
include('../db_connect.php');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) { header("Location: ../login.php"); exit(); }

$user_id = $_SESSION['user_id'];
$question_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// 1. ดึงข้อมูลข้อสอบเดิม
$q_sql = "SELECT * FROM Questions WHERE question_id = $question_id AND created_by = $user_id";
$q_res = mysqli_query($conn, $q_sql);
$question = mysqli_fetch_assoc($q_res);

if (!$question) { echo "ไม่พบข้อมูลหรือคุณไม่มีสิทธิ์แก้ไข"; exit(); }

// 2. ดึงตัวเลือกเดิม
$options = [];
$opt_res = mysqli_query($conn, "SELECT * FROM Question_Options WHERE question_id = $question_id ORDER BY option_id ASC");
while ($row = mysqli_fetch_assoc($opt_res)) {
    $options[] = $row;
}

// 3. ระบบอัปเดตข้อมูลเมื่อกด Save
if (isset($_POST['update_question'])) {
    $text = mysqli_real_escape_string($conn, $_POST['question_text']);
    
    // อัปเดตโจทย์
    mysqli_query($conn, "UPDATE Questions SET question_text = '$text' WHERE question_id = $question_id");

    // อัปเดตตัวเลือก (วนลูปตาม ID ตัวเลือกเดิม)
    foreach ($_POST['options'] as $opt_id => $opt_text) {
        $opt_text = mysqli_real_escape_string($conn, $opt_text);
        $is_correct = ($_POST['correct_option'] == $opt_id) ? 1 : 0;
        
        mysqli_query($conn, "UPDATE Question_Options SET 
            option_text = '$opt_text', 
            is_correct = $is_correct 
            WHERE option_id = $opt_id AND question_id = $question_id");
    }

    header("Location: teacher_view_subject_questions.php?subject_id=" . $question['subject_id'] . "&msg=updated");
    exit();
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Edit Question | HAYES</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@200;300;400&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #050505; color: #e5e7eb; }
        .glass-input { background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.05); color: white; }
        .glass-input:focus { border-color: #14b8a6; outline: none; background: rgba(255,255,255,0.05); }
    </style>
</head>
<body class="flex min-h-screen">
    <?php include('teacher_sidebar.php'); ?>

    <main class="flex-1 p-8 md:p-16">
        <header class="mb-12">
            <h2 class="text-4xl font-bold text-white uppercase italic tracking-tighter">Edit <span class="text-teal-500">Question</span></h2>
            <p class="text-[10px] text-gray-500 uppercase mt-2 tracking-widest font-bold">แก้ไขเนื้อหาข้อสอบและเลือกคำตอบที่ถูกต้อง</p>
        </header>

        <form method="POST" class="max-w-3xl space-y-8">
            <div>
                <label class="block text-[10px] uppercase tracking-widest text-gray-500 mb-3 font-bold">Question Text</label>
                <textarea name="question_text" rows="4" class="w-full glass-input p-5 text-lg font-light italic" required><?php echo htmlspecialchars($question['question_text']); ?></textarea>
            </div>

            <div class="space-y-4">
                <label class="block text-[10px] uppercase tracking-widest text-gray-500 mb-3 font-bold">Options (Select the correct one)</label>
                
                <?php foreach ($options as $index => $opt): ?>
                <div class="flex items-center gap-4 group">
                    <input type="radio" name="correct_option" value="<?php echo $opt['option_id']; ?>" 
                           <?php echo $opt['is_correct'] ? 'checked' : ''; ?> 
                           class="w-5 h-5 accent-teal-500" required>
                    
                    <input type="text" name="options[<?php echo $opt['option_id']; ?>]" 
                           value="<?php echo htmlspecialchars($opt['option_text']); ?>"
                           class="flex-1 glass-input p-4 text-sm" placeholder="Option <?php echo $index+1; ?>" required>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="pt-8 border-t border-white/5 flex gap-4">
                <button type="submit" name="update_question" class="bg-teal-600 text-white px-10 py-4 text-[11px] uppercase font-bold tracking-[0.2em] hover:bg-teal-500 transition shadow-2xl">
                    Save Changes
                </button>
                <a href="teacher_view_subject_questions.php?subject_id=<?php echo $question['subject_id']; ?>" class="border border-white/10 text-gray-500 px-10 py-4 text-[11px] uppercase font-bold tracking-[0.2em] hover:text-white transition">
                    Cancel
                </a>
            </div>
        </form>
    </main>
</body>
</html>