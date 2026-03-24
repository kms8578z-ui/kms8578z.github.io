<?php
include('../db_connect.php');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    header("Location: ../login.php"); exit();
}

$conn->set_charset("utf8");
$q_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$success = ""; $error = "";

// --- ส่วนการบันทึกข้อมูลที่แก้ไข ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_question'])) {
    $q_text = trim($_POST['question_text']);
    $ans_num = intval($_POST['correct_answer']);
    
    // 1. อัปเดตโจทย์
    $stmt = $conn->prepare("UPDATE questions SET question_text = ? WHERE question_id = ?");
    $stmt->bind_param("si", $q_text, $q_id);
    
    if ($stmt->execute()) {
        // 2. อัปเดตตัวเลือก (ลบของเก่าแล้วเพิ่มใหม่เพื่อให้ชัวร์ว่าข้อมูลสะอาด)
        mysqli_query($conn, "DELETE FROM question_options WHERE question_id = $q_id");
        
        $stmt_opt = $conn->prepare("INSERT INTO question_options (question_id, option_text, is_correct) VALUES (?, ?, ?)");
        for ($i = 1; $i <= 4; $i++) {
            $opt_text = trim($_POST["opt$i"]);
            $is_correct = ($i == $ans_num) ? 1 : 0;
            $stmt_opt->bind_param("isi", $q_id, $opt_text, $is_correct);
            $stmt_opt->execute();
        }
        $success = "แก้ไขข้อสอบเรียบร้อยแล้ว!";
    } else {
        $error = "เกิดข้อผิดพลาดในการบันทึก";
    }
}

// --- ดึงข้อมูลเดิมมาแสดงในฟอร์ม ---
$q_data = mysqli_query($conn, "SELECT * FROM questions WHERE question_id = $q_id");
$question = mysqli_fetch_assoc($q_data);

if (!$question) { die("ไม่พบข้อสอบที่ต้องการแก้ไข"); }

$opt_data = mysqli_query($conn, "SELECT * FROM question_options WHERE question_id = $q_id");
$options = [];
while($row = mysqli_fetch_assoc($opt_data)) {
    $options[] = $row;
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Edit Question | HAYES</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;600&display=swap" rel="stylesheet">
    <style> body { font-family: 'Kanit'; background: #050505; color: #eee; } </style>
</head>
<body class="flex min-h-screen">
    <?php include('teacher_sidebar.php'); ?>
    <main class="flex-1 p-10">
        <div class="max-w-3xl mx-auto">
            <header class="mb-10 flex justify-between items-center">
                <h2 class="text-3xl font-bold text-white italic uppercase">Edit <span class="text-teal-500">Question</span></h2>
                <a href="teacher_edit_questions.php?subject_id=<?php echo $question['subject_id']; ?>" class="text-xs text-gray-500 hover:text-white transition">← ยกเลิกและกลับ</a>
            </header>

            <?php if($success) echo "<div class='bg-teal-500/20 text-teal-400 p-4 mb-6 border border-teal-500 rounded font-bold text-center'>$success</div>"; ?>

            <form method="POST" class="bg-white/5 p-8 rounded-2xl border border-white/10 shadow-2xl">
                <div class="mb-8">
                    <label class="block text-gray-500 text-[10px] font-bold mb-3 uppercase tracking-widest">โจทย์คำถาม</label>
                    <textarea name="question_text" rows="4" class="w-full p-4 bg-black border border-white/10 rounded-xl text-white outline-none focus:border-teal-500 transition" required><?php echo htmlspecialchars($question['question_text']); ?></textarea>
                </div>

                <div class="grid md:grid-cols-2 gap-6 mb-8">
                    <?php for($i=0; $i<4; $i++): ?>
                    <div>
                        <label class="block text-gray-600 text-[9px] font-bold mb-2 uppercase">ตัวเลือกที่ <?php echo $i+1; ?></label>
                        <input type="text" name="opt<?php echo $i+1; ?>" 
                               value="<?php echo isset($options[$i]) ? htmlspecialchars($options[$i]['option_text']) : ''; ?>"
                               class="w-full p-3 bg-black border border-white/10 rounded-lg text-sm text-white outline-none focus:border-teal-400" required>
                    </div>
                    <?php endfor; ?>
                </div>

                <div class="mb-10">
                    <label class="block text-teal-500 text-[10px] font-bold mb-3 uppercase tracking-widest text-center">ระบุข้อที่ถูกต้อง (เฉลย)</label>
                    <div class="flex justify-center gap-4">
                        <?php for($i=1; $i<=4; $i++): 
                            $checked = (isset($options[$i-1]) && $options[$i-1]['is_correct'] == 1) ? "checked" : "";
                        ?>
                        <label class="cursor-pointer group">
                            <input type="radio" name="correct_answer" value="<?php echo $i; ?>" <?php echo $checked; ?> class="hidden peer" required>
                            <div class="w-12 h-12 flex items-center justify-center border border-white/10 rounded-full peer-checked:bg-teal-500 peer-checked:border-teal-500 group-hover:border-teal-500 transition-all font-bold">
                                <?php echo $i; ?>
                            </div>
                        </label>
                        <?php endfor; ?>
                    </div>
                </div>

                <button type="submit" name="update_question" class="w-full bg-teal-600 hover:bg-teal-500 py-4 rounded-xl font-bold uppercase text-sm tracking-widest transition-all shadow-lg shadow-teal-500/20">
                    บันทึกการแก้ไข
                </button>
            </form>
        </div>
    </main>
</body>
</html>