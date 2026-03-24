<?php
include('../db_connect.php');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) { 
    header("Location: ../login.php"); exit(); 
}

$teacher_id = $_SESSION['user_id'];
$dept_id = $_SESSION['dept_id'];

// --- [เพิ่มใหม่] Logic สำหรับการเพิ่มรายวิชาใหม่ ---
if (isset($_POST['add_new_subject'])) {
    $subject_code = mysqli_real_escape_string($conn, $_POST['new_subject_code']);
    $subject_name = mysqli_real_escape_string($conn, $_POST['new_subject_name']);
    
    $check_dup = mysqli_query($conn, "SELECT subject_id FROM subjects WHERE subject_code = '$subject_code'");
    if (mysqli_num_rows($check_dup) == 0) {
        $insert_sub = "INSERT INTO subjects (subject_code, subject_name, dept_id, teacher_id, exam_limit, exam_duration) 
                       VALUES ('$subject_code', '$subject_name', $dept_id, $teacher_id, 20, 60)";
        mysqli_query($conn, $insert_sub);
        header("Location: teacher_manage_subjects.php"); exit();
    }
}

// --- [LOGIC เดิม] อัปเดตการตั้งค่าวิชา ---
if (isset($_POST['update_config'])) {
    $subject_id = intval($_POST['subject_id']);
    $limit = intval($_POST['exam_limit']);
    $duration = intval($_POST['exam_duration']);
    
    // ตรวจสอบให้แน่ใจว่าเราอัปเดตวิชาที่อยู่ในแผนกเรา และดึงมาเป็นของเรา (teacher_id)
    $update_sql = "UPDATE subjects SET 
                   exam_limit = $limit, 
                   exam_duration = $duration,
                   teacher_id = $teacher_id 
                   WHERE subject_id = $subject_id AND dept_id = $dept_id";
    mysqli_query($conn, $update_sql);
}

// --- [LOGIC เดิม] ลบการรับผิดชอบ (Reset) ---
if (isset($_GET['del'])) {
    $del_id = intval($_GET['del']);
    // Reset กลับไปเป็น NULL เพื่อให้คนอื่นในแผนกเลือกไปใช้ต่อได้
    mysqli_query($conn, "UPDATE subjects SET teacher_id = NULL WHERE subject_id = $del_id AND teacher_id = $teacher_id");
    header("Location: teacher_manage_subjects.php"); exit();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Manage Subjects | Teacher</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500&display=swap" rel="stylesheet">
    <style>body { font-family: 'Kanit', sans-serif; background-color: #050505; color: #e5e7eb; }</style>
</head>
<body class="flex">
    <?php include('teacher_sidebar.php'); ?>
    <main class="flex-1 p-12">
        <header class="mb-12">
            <h2 class="text-3xl font-bold text-white uppercase italic">Subject <span class="text-teal-500">Management</span></h2>
            <p class="text-gray-500 text-[10px] tracking-widest uppercase">จัดการและเพิ่มรายวิชาในระบบ</p>
        </header>

        <div class="bg-white/[0.02] border border-white/5 p-8 rounded-2xl mb-8">
            <h3 class="text-teal-500 text-xs font-bold uppercase mb-4 tracking-wider">Step 1: Add New Subject (เพิ่มวิชาใหม่)</h3>
            <form method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-6 items-end">
                <div>
                    <label class="text-[10px] text-gray-500 uppercase font-bold mb-2 block">รหัสวิชา</label>
                    <input type="text" name="new_subject_code" class="w-full bg-black border border-white/10 p-3 rounded-lg text-sm text-white outline-none focus:border-teal-500" required>
                </div>
                <div>
                    <label class="text-[10px] text-gray-500 uppercase font-bold mb-2 block">ชื่อวิชา</label>
                    <input type="text" name="new_subject_name" class="w-full bg-black border border-white/10 p-3 rounded-lg text-sm text-white outline-none focus:border-teal-500" required>
                </div>
                <button type="submit" name="add_new_subject" class="bg-white/10 hover:bg-white/20 text-white font-bold py-3 rounded-lg text-xs uppercase transition-all border border-white/10">Add Subject</button>
            </form>
        </div>

        <div class="bg-white/[0.02] border border-white/5 p-8 rounded-2xl mb-12">
            <h3 class="text-teal-500 text-xs font-bold uppercase mb-4 tracking-wider">Step 2: Config Subject (เลือกวิชามาดูแล)</h3>
            <form method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-6 items-end">
                <div class="md:col-span-1">
                    <label class="text-[10px] text-gray-500 uppercase font-bold mb-2 block">เลือกวิชา</label>
                    <select name="subject_id" class="w-full bg-black border border-white/10 p-3 rounded-lg text-sm text-white outline-none focus:border-teal-500" required>
                        <option value="">-- เลือกวิชาในแผนก --</option>
                        <?php 
                        // ดึงวิชาที่ "ยังไม่มีครูดูแล" หรือ "เราดูแลอยู่แล้ว" มาให้เลือก
                        $sub_list = mysqli_query($conn, "SELECT * FROM subjects WHERE dept_id = $dept_id AND (teacher_id IS NULL OR teacher_id = $teacher_id) ORDER BY subject_code ASC");
                        while($s = mysqli_fetch_assoc($sub_list)) {
                            echo "<option value='{$s['subject_id']}'>{$s['subject_code']} - {$s['subject_name']}</option>";
                        }
                        ?>
                    </select>
                </div>
                <div>
                    <label class="text-[10px] text-teal-500 uppercase font-bold mb-2 block">จำนวนข้อสอบ</label>
                    <input type="number" name="exam_limit" value="20" class="w-full bg-black border border-white/10 p-3 rounded-lg text-sm outline-none focus:border-teal-500" required>
                </div>
                <div>
                    <label class="text-[10px] text-teal-500 uppercase font-bold mb-2 block">เวลาสอบ (นาที)</label>
                    <input type="number" name="exam_duration" value="60" class="w-full bg-black border border-white/10 p-3 rounded-lg text-sm outline-none focus:border-teal-500" required>
                </div>
                <button type="submit" name="update_config" class="bg-teal-500 hover:bg-teal-400 text-black font-bold py-3 rounded-lg text-xs uppercase">Save Config</button>
            </form>
        </div>

        <div class="border border-white/5 rounded-xl bg-white/[0.01] overflow-hidden">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-white/5 text-[10px] uppercase text-gray-500">
                        <th class="p-5">Subject (วิชาที่คุณดูแล)</th>
                        <th class="p-5 text-center">Limit</th>
                        <th class="p-5 text-center">Duration</th>
                        <th class="p-5 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    <?php
                    $res = mysqli_query($conn, "SELECT * FROM subjects WHERE teacher_id = $teacher_id");
                    if (mysqli_num_rows($res) == 0) {
                        echo "<tr><td colspan='4' class='p-10 text-center text-gray-600 text-xs italic uppercase'>No subjects assigned. Please config a subject above.</td></tr>";
                    }
                    while($row = mysqli_fetch_assoc($res)): ?>
                    <tr class="hover:bg-white/5 transition">
                        <td class="p-5">
                            <span class="text-teal-500 font-mono text-sm block"><?php echo $row['subject_code']; ?></span>
                            <span class="text-xs text-gray-400"><?php echo $row['subject_name']; ?></span>
                        </td>
                        <td class="p-5 text-center text-sm"><?php echo $row['exam_limit']; ?> ข้อ</td>
                        <td class="p-5 text-center text-sm"><?php echo $row['exam_duration']; ?> นาที</td>
                        <td class="p-5 text-right">
                            <a href="?del=<?php echo $row['subject_id']; ?>" onclick="return confirm('ยืนยันการปล่อยการดูแลวิชานี้? (วิชาจะไม่ถูกลบแต่จะไม่มีผู้ดูแล)')" class="text-red-500 text-[10px] font-bold uppercase">Reset</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>