<?php
include('../db_connect.php');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    header("Location: ../login.php"); exit();
}

$conn->set_charset("utf8");

// --- ส่วนใหม่: ระบบดาวน์โหลด CSV Template ---
if (isset($_GET['download_template'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=exam_template.csv');
    
    // ใส่ BOM เพื่อให้ Excel เปิดแล้วอ่านภาษาไทยได้ทันที
    echo "\xEF\xBB\xBF"; 
    
    $output = fopen('php://output', 'w');
    // หัวตาราง
    fputcsv($output, array('โจทย์คำถาม', 'ตัวเลือก 1', 'ตัวเลือก 2', 'ตัวเลือก 3', 'ตัวเลือก 4', 'เฉลย (ใส่เลข 1-4)'));
    // ตัวอย่างข้อมูล
    fputcsv($output, array('1+1 เท่ากับเท่าไหร่?', '1', '2', '3', '4', '2'));
    fputcsv($output, array('ตัวอย่าง: ท้องฟ้าสีอะไร?', 'สีแดง', 'สีเขียว', 'สีฟ้า', 'สีเหลือง', '3'));
    
    fclose($output);
    exit();
}

$user_id = $_SESSION['user_id']; 
$success = ""; $error = "";

// ... (โค้ดส่วนการ Save Manual และ Upload CSV เหมือนเดิมที่เคยใช้ได้) ...
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $subject_id = isset($_POST['subject_id']) ? intval($_POST['subject_id']) : 0;
    if ($subject_id <= 0) {
        $error = "กรุณาเลือกรายวิชาครับ";
    } else {
        if (isset($_POST['save_manual'])) {
            $q_text = trim($_POST['question_text']);
            $ans_num = intval($_POST['correct_answer']);
            if (!empty($q_text)) {
                $stmt = $conn->prepare("INSERT INTO questions (subject_id, question_text) VALUES (?, ?)");
                $stmt->bind_param("is", $subject_id, $q_text);
                if ($stmt->execute()) {
                    $qid = $conn->insert_id;
                    $stmt_opt = $conn->prepare("INSERT INTO question_options (question_id, option_text, is_correct) VALUES (?, ?, ?)");
                    for ($i = 1; $i <= 4; $i++) {
                        $opt_text = trim($_POST["opt$i"]);
                        $is_correct = ($i == $ans_num) ? 1 : 0; 
                        $stmt_opt->bind_param("isi", $qid, $opt_text, $is_correct);
                        $stmt_opt->execute();
                    }
                    $success = "บันทึกรายข้อสำเร็จ!";
                }
            }
        }
        if (isset($_POST['upload_csv'])) {
            if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] == 0) {
                $content = file_get_contents($_FILES['csv_file']['tmp_name']);
                if (!mb_check_encoding($content, 'UTF-8')) {
                    $content = iconv('Windows-874', 'UTF-8//IGNORE', $content);
                }
                $temp_file = tmpfile();
                fwrite($temp_file, $content);
                rewind($temp_file);
                fgetcsv($temp_file); // ข้ามหัวตาราง
                $count = 0;
                while (($data = fgetcsv($temp_file, 0, ",")) !== FALSE) {
                    if (count($data) < 6) continue;
                    $q_txt = trim($data[0]);
                    $ans_val = intval(preg_replace('/[^0-9]/', '', $data[5]));
                    if (!empty($q_txt)) {
                        $stmt = $conn->prepare("INSERT INTO questions (subject_id, question_text) VALUES (?, ?)");
                        $stmt->bind_param("is", $subject_id, $q_txt);
                        if ($stmt->execute()) {
                            $qid = $conn->insert_id;
                            $st_opt = $conn->prepare("INSERT INTO question_options (question_id, option_text, is_correct) VALUES (?, ?, ?)");
                            for ($i = 1; $i <= 4; $i++) {
                                $o_txt = isset($data[$i]) ? trim($data[$i]) : "";
                                $is_corr = ($i == $ans_val) ? 1 : 0;
                                $st_opt->bind_param("isi", $qid, $o_txt, $is_corr);
                                $st_opt->execute();
                            }
                            $count++;
                        }
                    }
                }
                fclose($temp_file);
                $success = "นำเข้าสำเร็จ $count ข้อ!";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>HAYES | Add Questions</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;600&display=swap" rel="stylesheet">
    <style> body { font-family: 'Kanit'; background: #050505; color: #eee; } </style>
</head>
<body class="flex min-h-screen">
    <?php include('teacher_sidebar.php'); ?>
    <main class="flex-1 p-10">
        <div class="flex justify-between items-center mb-8">
            <h2 class="text-3xl font-bold text-white italic uppercase">Manage <span class="text-teal-500">Questions</span></h2>
            
            <a href="?download_template=true" class="bg-white/5 border border-white/10 text-gray-400 hover:text-white px-4 py-2 rounded-lg text-xs font-bold transition-all flex items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="Wait 4M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                DOWNLOAD CSV TEMPLATE
            </a>
        </div>

        <?php if($success) echo "<div class='bg-teal-500/20 text-teal-400 p-4 mb-6 border border-teal-500 rounded font-bold text-center'>$success</div>"; ?>
        <?php if($error) echo "<div class='bg-red-500/20 text-red-400 p-4 mb-6 border border-red-500 rounded font-bold text-center'>$error</div>"; ?>

        <div class="grid lg:grid-cols-2 gap-10">
            <div class="bg-white/5 p-8 rounded-2xl border border-white/10">
                <form method="POST">
                    <h3 class="text-teal-500 font-bold mb-6 text-sm uppercase italic">1. เพิ่มรายข้อ (Manual)</h3>
                    <select name="subject_id" class="w-full p-3 bg-black border border-white/20 rounded-lg mb-4 text-white" required>
                        <option value="">-- เลือกวิชา --</option>
                        <?php 
                        $res_sub = mysqli_query($conn, "SELECT * FROM subjects WHERE teacher_id = $user_id");
                        while($row = mysqli_fetch_assoc($res_sub)) echo "<option value='{$row['subject_id']}'>{$row['subject_name']}</option>";
                        ?>
                    </select>
                    <textarea name="question_text" class="w-full p-4 bg-black border border-white/10 rounded-lg mb-4 text-sm" placeholder="โจทย์คำถาม..." required></textarea>
                    <div class="space-y-3 mb-4">
                        <input type="text" name="opt1" placeholder="ตัวเลือก 1" class="w-full p-3 bg-black border border-white/10 rounded-lg text-sm" required>
                        <input type="text" name="opt2" placeholder="ตัวเลือก 2" class="w-full p-3 bg-black border border-white/10 rounded-lg text-sm" required>
                        <input type="text" name="opt3" placeholder="ตัวเลือก 3" class="w-full p-3 bg-black border border-white/10 rounded-lg text-sm" required>
                        <input type="text" name="opt4" placeholder="ตัวเลือก 4" class="w-full p-3 bg-black border border-white/10 rounded-lg text-sm" required>
                    </div>
                    <select name="correct_answer" class="w-full p-3 bg-black border border-white/10 rounded-lg mb-6 text-sm">
                        <option value="1">ข้อ 1 เป็นคำตอบที่ถูก</option>
                        <option value="2">ข้อ 2 เป็นคำตอบที่ถูก</option>
                        <option value="3">ข้อ 3 เป็นคำตอบที่ถูก</option>
                        <option value="4">ข้อ 4 เป็นคำตอบที่ถูก</option>
                    </select>
                    <button type="submit" name="save_manual" class="w-full bg-teal-600 py-4 rounded-xl font-bold uppercase text-xs tracking-widest">บันทึกข้อสอบ</button>
                </form>
            </div>

            <div class="bg-white/5 p-8 rounded-2xl border border-white/10 flex flex-col">
                <form method="POST" enctype="multipart/form-data">
                    <h3 class="text-white font-bold mb-6 text-sm uppercase italic">2. นำเข้าไฟล์ CSV</h3>
                    <select name="subject_id" class="w-full p-3 bg-black border border-white/20 rounded-lg mb-10 text-white" required>
                        <option value="">-- เลือกวิชา --</option>
                        <?php 
                        mysqli_data_seek($res_sub, 0);
                        while($row = mysqli_fetch_assoc($res_sub)) echo "<option value='{$row['subject_id']}'>{$row['subject_name']}</option>";
                        ?>
                    </select>
                    <div class="flex-1 border-2 border-dashed border-white/10 rounded-xl p-10 mb-6 text-center">
                        <input type="file" name="csv_file" accept=".csv" class="text-xs text-gray-500 mb-4" required>
                        <p class="text-[10px] text-gray-500 italic">แนะนำให้ใช้ไฟล์ตัวอย่างจากปุ่มด้านบน</p>
                    </div>
                    <button type="submit" name="upload_csv" class="w-full bg-white text-black py-4 rounded-xl font-bold uppercase text-xs tracking-widest hover:bg-teal-500 hover:text-white transition">อัปโหลดไฟล์ CSV</button>
                </form>
            </div>
        </div>
    </main>
</body>
</html>