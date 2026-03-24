<?php
include('../db_connect.php');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) { header("Location: ../login.php"); exit(); }

$user_id = $_SESSION['user_id'];
$subject_id = isset($_GET['subject_id']) ? intval($_GET['subject_id']) : 0;

// ระบบลบข้อสอบ
if (isset($_GET['delete_id'])) {
    $del_id = intval($_GET['delete_id']);
    // ตรวจสอบว่าเป็นเจ้าของข้อสอบก่อนลบ
    $check = mysqli_query($conn, "SELECT image_url FROM Questions WHERE question_id = $del_id AND created_by = $user_id");
    if($data = mysqli_fetch_assoc($check)) {
        if($data['image_url']) { unlink("../uploads/".$data['image_url']); }
        mysqli_query($conn, "DELETE FROM Question_Options WHERE question_id = $del_id");
        mysqli_query($conn, "DELETE FROM Questions WHERE question_id = $del_id");
        header("Location: teacher_view_subject_questions.php?subject_id=$subject_id&msg=deleted");
        exit();
    }
}

// ดึงข้อมูลวิชา
$subject = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM Subjects WHERE subject_id = $subject_id"));
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Manage Questions | HAYES</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@200;300;400&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #050505; color: #e5e7eb; }
        .q-card { background: rgba(255, 255, 255, 0.01); border: 1px solid rgba(255, 255, 255, 0.05); }
        .q-card:hover { border-color: rgba(255, 255, 255, 0.1); }
    </style>
</head>
<body class="flex min-h-screen">
    <?php include('teacher_sidebar.php'); ?>

    <main class="flex-1 p-8 md:p-16">
        <nav class="mb-8">
            <a href="teacher_edit_questions.php" class="text-[10px] text-gray-500 hover:text-teal-500 uppercase tracking-[0.2em] font-bold transition">← Back to Subjects</a>
        </nav>

        <header class="mb-12 flex justify-between items-end">
            <div>
                <span class="text-teal-500 font-mono text-sm"><?php echo $subject['subject_code']; ?></span>
                <h2 class="text-4xl font-bold text-white uppercase italic tracking-tighter"><?php echo $subject['subject_name']; ?></h2>
                <p class="text-[10px] text-gray-500 uppercase mt-2 tracking-widest font-bold italic">Showing your questions only</p>
            </div>
            <a href="teacher_add_question.php" class="bg-teal-600 text-white px-8 py-3 text-[10px] uppercase font-bold tracking-widest hover:bg-teal-500 transition">Add New Question</a>
        </header>

        <div class="space-y-4">
            <?php
            $sql = "SELECT * FROM Questions WHERE subject_id = $subject_id AND created_by = $user_id ORDER BY question_id DESC";
            $res = mysqli_query($conn, $sql);

            if(mysqli_num_rows($res) > 0) {
                while($q = mysqli_fetch_assoc($res)) {
            ?>
                <div class="q-card p-8 rounded-sm group">
                    <div class="flex justify-between items-start gap-10">
                        <div class="flex-1">
                            <p class="text-lg text-gray-200 font-light mb-6"><?php echo htmlspecialchars($q['question_text']); ?></p>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <?php
                                $qid = $q['question_id'];
                                $opts = mysqli_query($conn, "SELECT * FROM Question_Options WHERE question_id = $qid");
                                while($o = mysqli_fetch_assoc($opts)) {
                                    $style = $o['is_correct'] ? 'border-teal-500/50 bg-teal-500/5 text-teal-400' : 'border-white/5 text-gray-500';
                                    echo "<div class='p-3 border text-xs $style'>".htmlspecialchars($o['option_text'])."</div>";
                                }
                                ?>
                            </div>
                        </div>
                        <div class="flex flex-col gap-4 opacity-30 group-hover:opacity-100 transition">
                            <a href="teacher_edit_form.php?id=<?php echo $q['question_id']; ?>" class="text-[10px] uppercase font-bold text-white hover:text-teal-500">Edit</a>
                            <a href="?subject_id=<?php echo $subject_id; ?>&delete_id=<?php echo $q['question_id']; ?>" 
                               onclick="return confirm('Confirm Delete?')"
                               class="text-[10px] uppercase font-bold text-red-900 hover:text-red-500">Delete</a>
                        </div>
                    </div>
                </div>
            <?php 
                }
            } else {
                echo "<div class='py-20 text-center border border-dashed border-white/5 text-gray-600 uppercase tracking-widest text-xs'>No questions found in this subject.</div>";
            }
            ?>
        </div>
    </main>
</body>
</html>