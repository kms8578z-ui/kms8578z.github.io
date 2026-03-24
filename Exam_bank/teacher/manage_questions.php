<?php
// teacher/manage_questions.php
include('../db_connect.php'); 
session_start();

// ตรวจสอบสิทธิ์อาจารย์
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    header("Location: ../login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_question'])) {
    $subject_id = $_POST['subject_id'];
    $question_text = mysqli_real_escape_string($conn, $_POST['question_text']);
    $image_name = null;

    // การจัดการอัปโหลดรูปภาพ
    if (isset($_FILES['q_image']) && $_FILES['q_image']['error'] == 0) {
        $target_dir = "../uploads/questions/"; // ถอยออกไป 1 ชั้นเพื่อเข้าโฟลเดอร์ uploads
        if (!file_exists($target_dir)) { mkdir($target_dir, 0777, true); }
        
        $ext = pathinfo($_FILES["q_image"]["name"], PATHINFO_EXTENSION);
        $image_name = "q_" . time() . "_" . uniqid() . "." . $ext;
        move_uploaded_file($_FILES["q_image"]["tmp_name"], $target_dir . $image_name);
    }

    $sql_q = "INSERT INTO Questions (subject_id, question_text, image_url) VALUES ($subject_id, '$question_text', '$image_name')";
    if (mysqli_query($conn, $sql_q)) {
        $q_id = mysqli_insert_id($conn);
        for ($i = 1; $i <= 4; $i++) {
            $opt_text = mysqli_real_escape_string($conn, $_POST["opt$i"]);
            $is_correct = ($_POST['correct_opt'] == $i) ? 1 : 0;
            mysqli_query($conn, "INSERT INTO Question_Options (question_id, option_text, is_correct) VALUES ($q_id, '$opt_text', $is_correct)");
        }
        echo "<script>alert('เพิ่มข้อสอบเรียบร้อยแล้ว');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Manage Questions | Teacher</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@200;300;400&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #0a0a0a; color: #e5e7eb; }
        .glass-card { background: rgba(255, 255, 255, 0.02); border: 1px solid rgba(255, 255, 255, 0.05); }
    </style>
</head>
<body class="p-8">
    <div class="max-w-4xl mx-auto">
        <header class="mb-10 flex justify-between items-center">
            <h2 class="text-3xl font-light uppercase text-white tracking-widest">เพิ่มข้อสอบใหม่</h2>
            <a href="dashboard.php" class="text-xs text-gray-500 hover:text-[#4a7c8c]">กลับหน้าหลัก</a>
        </header>

        <form method="POST" enctype="multipart/form-data" class="glass-card p-8 rounded-sm space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="flex flex-col gap-2">
                    <label class="text-[10px] uppercase text-[#4a7c8c] font-bold">เลือกรายวิชา</label>
                    <select name="subject_id" class="bg-black/50 border border-white/10 p-3 text-sm rounded focus:border-[#4a7c8c] outline-none" required>
                        <?php
                        $res = mysqli_query($conn, "SELECT * FROM Subjects");
                        while($s = mysqli_fetch_assoc($res)) { echo "<option value='".$s['subject_id']."'>".$s['subject_name']."</option>"; }
                        ?>
                    </select>
                </div>
                <div class="flex flex-col gap-2">
                    <label class="text-[10px] uppercase text-[#4a7c8c] font-bold">รูปภาพประกอบ (Optional)</label>
                    <input type="file" name="q_image" class="text-xs text-gray-400 mt-2">
                </div>
            </div>

            <div class="flex flex-col gap-2">
                <label class="text-[10px] uppercase text-[#4a7c8c] font-bold">โจทย์คำถาม</label>
                <textarea name="question_text" rows="4" class="bg-black/50 border border-white/10 p-4 text-sm rounded focus:border-[#4a7c8c] outline-none" placeholder="พิมพ์โจทย์ที่นี่..." required></textarea>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <?php for($i=1; $i<=4; $i++): ?>
                <div class="flex items-center gap-4 bg-white/5 p-4 border border-white/5 rounded">
                    <input type="radio" name="correct_opt" value="<?php echo $i; ?>" class="w-4 h-4 accent-[#4a7c8c]" required>
                    <input type="text" name="opt<?php echo $i; ?>" placeholder="ตัวเลือกที่ <?php echo $i; ?>" class="bg-transparent border-b border-white/10 w-full outline-none text-sm p-1" required>
                </div>
                <?php endfor; ?>
            </div>

            <button type="submit" name="add_question" class="w-full bg-[#3a5a65] hover:bg-[#4a7c8c] text-white py-4 text-xs font-bold uppercase tracking-[0.3em] transition shadow-lg">
                บันทึกเข้าคลังข้อสอบ
            </button>
        </form>
    </div>
</body>
</html>