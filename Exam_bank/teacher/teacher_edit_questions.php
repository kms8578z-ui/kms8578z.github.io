<?php
include('../db_connect.php');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    header("Location: ../login.php"); exit();
}

$conn->set_charset("utf8");
$user_id = $_SESSION['user_id'];
$success = "";

// --- ระบบลบแบบกลุ่ม ---
if (isset($_POST['bulk_delete']) && !empty($_POST['question_ids'])) {
    foreach ($_POST['question_ids'] as $q_id) {
        $q_id = intval($q_id);
        mysqli_query($conn, "DELETE FROM question_options WHERE question_id = $q_id");
        mysqli_query($conn, "DELETE FROM questions WHERE question_id = $q_id");
    }
    $success = "ลบข้อสอบที่เลือกสำเร็จแล้ว";
}

// --- การตั้งค่าแบ่งหน้า (รับค่าจำนวนแถวจาก GET) ---
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10; 
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$start = ($page - 1) * $limit;

$selected_subject = isset($_GET['subject_id']) ? intval($_GET['subject_id']) : 0;
$search_query = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : "";

// เงื่อนไขการดึงข้อมูล
$where = " WHERE q.subject_id IN (SELECT subject_id FROM subjects WHERE teacher_id = $user_id)";
if ($selected_subject > 0) $where .= " AND q.subject_id = $selected_subject";
if (!empty($search_query)) $where .= " AND q.question_text LIKE '%$search_query%'";

// คำนวณจำนวนหน้า
$total_res = mysqli_query($conn, "SELECT COUNT(*) as total FROM questions q $where");
$total_row = mysqli_fetch_assoc($total_res)['total'];
$total_pages = ceil($total_row / $limit);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Manage Questions | HAYES</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit'; background: #050505; color: #eee; }
        .glass { background: rgba(255, 255, 255, 0.03); border: 1px solid rgba(255, 255, 255, 0.1); }
    </style>
</head>
<body class="flex min-h-screen">
    <?php include('teacher_sidebar.php'); ?>
    
    <main class="flex-1 p-8 md:p-12">
        <header class="text-center mb-10">
            <h2 class="text-4xl font-black text-white italic uppercase tracking-tighter">Manage <span class="text-teal-500">Questions</span></h2>
            <p class="text-gray-500 text-[10px] uppercase tracking-[0.3em] mt-2">Total: <?php echo $total_row; ?> Questions</p>
        </header>

        <div class="glass p-6 rounded-3xl mb-8 max-w-5xl mx-auto shadow-2xl">
            <form method="GET" class="grid md:grid-cols-4 gap-4 items-end">
                <div class="md:col-span-2">
                    <label class="block text-gray-500 text-[9px] font-bold mb-2 uppercase">Subject Filter</label>
                    <select name="subject_id" class="w-full bg-black border border-white/10 text-white p-3 rounded-xl outline-none focus:border-teal-500 text-sm">
                        <option value="0">-- All Subjects --</option>
                        <?php 
                        $res_sub = mysqli_query($conn, "SELECT * FROM subjects WHERE teacher_id = $user_id");
                        while($row = mysqli_fetch_assoc($res_sub)) {
                            $sel = ($selected_subject == $row['subject_id']) ? "selected" : "";
                            echo "<option value='{$row['subject_id']}' $sel>{$row['subject_name']}</option>";
                        }
                        ?>
                    </select>
                </div>
                <div>
                    <label class="block text-gray-500 text-[9px] font-bold mb-2 uppercase">Rows per page</label>
                    <select name="limit" class="w-full bg-black border border-white/10 text-white p-3 rounded-xl outline-none focus:border-teal-500 text-sm">
                        <?php 
                        $limits = [10, 20, 50, 100];
                        foreach($limits as $l) {
                            $sel = ($limit == $l) ? "selected" : "";
                            echo "<option value='$l' $sel>$l rows</option>";
                        }
                        ?>
                    </select>
                </div>
                <button type="submit" class="bg-white text-black font-bold p-3 rounded-xl hover:bg-teal-500 hover:text-white transition-all text-xs uppercase italic">Apply</button>
            </form>
        </div>

        <div class="max-w-6xl mx-auto">
            <div class="flex flex-col md:flex-row justify-between items-center mb-6 gap-4">
                <form method="GET" class="flex w-full md:w-auto gap-2">
                    <input type="hidden" name="subject_id" value="<?php echo $selected_subject; ?>">
                    <input type="hidden" name="limit" value="<?php echo $limit; ?>">
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search_query); ?>" placeholder="Search questions..." class="bg-white/5 border border-white/10 rounded-full px-5 py-2 text-sm focus:border-teal-500 outline-none w-full md:w-64">
                    <button type="submit" class="bg-teal-500/20 text-teal-400 px-4 py-2 rounded-full text-xs font-bold uppercase hover:bg-teal-500 hover:text-white transition">Find</button>
                </form>

                <button form="mainDeleteForm" type="submit" name="bulk_delete" class="bg-red-500/10 text-red-500 border border-red-500/20 px-6 py-2 rounded-full text-[10px] font-bold uppercase hover:bg-red-500 hover:text-white transition">Delete Selected</button>
            </div>

            <form id="mainDeleteForm" method="POST">
                <div class="glass rounded-2xl overflow-hidden shadow-2xl">
                    <table class="w-full text-left">
                        <thead>
                            <tr class="bg-white/5 text-[9px] uppercase tracking-widest text-gray-500 border-b border-white/5">
                                <th class="p-5 text-center w-16"><input type="checkbox" id="selectAll" class="w-4 h-4 cursor-pointer"></th>
                                <th class="p-5">Question Detail</th>
                                <th class="p-5 text-right w-24">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/5">
                            <?php
                            $qs = mysqli_query($conn, "SELECT q.* FROM questions q $where ORDER BY q.question_id DESC LIMIT $start, $limit");
                            if(mysqli_num_rows($qs) > 0) {
                                while($q = mysqli_fetch_assoc($qs)) {
                            ?>
                            <tr class="hover:bg-white/[0.02] transition-colors group">
                                <td class="p-5 text-center"><input type="checkbox" name="question_ids[]" value="<?php echo $q['question_id']; ?>" class="q-check w-4 h-4 cursor-pointer"></td>
                                <td class="p-5">
                                    <p class="text-white font-light text-sm italic"><?php echo htmlspecialchars($q['question_text']); ?></p>
                                </td>
                                <td class="p-5 text-right">
                                    <a href="teacher_update_question.php?id=<?php echo $q['question_id']; ?>" class="text-[9px] border border-white/10 px-3 py-1.5 font-bold uppercase group-hover:bg-teal-500 group-hover:text-black transition-all">Edit</a>
                                </td>
                            </tr>
                            <?php } } else { echo "<tr><td colspan='3' class='p-10 text-center text-gray-600 italic'>No data found.</td></tr>"; } ?>
                        </tbody>
                    </table>
                </div>
            </form>

            <?php if ($total_pages > 1): ?>
            <div class="flex flex-col items-center mt-12 gap-4">
                <div class="flex items-center gap-1">
                    <?php if ($page > 1): ?>
                        <a href="?subject_id=<?php echo $selected_subject; ?>&search=<?php echo $search_query; ?>&limit=<?php echo $limit; ?>&page=<?php echo $page-1; ?>" class="px-4 py-2 glass rounded-lg text-[10px] hover:bg-white hover:text-black transition font-bold uppercase tracking-tighter">Prev</a>
                    <?php endif; ?>

                    <?php 
                    for($i = max(1, $page-2); $i <= min($total_pages, $page+2); $i++): 
                        $active = ($i == $page) ? "bg-teal-500 text-black border-teal-500" : "glass text-gray-500 hover:text-white";
                    ?>
                        <a href="?subject_id=<?php echo $selected_subject; ?>&search=<?php echo $search_query; ?>&limit=<?php echo $limit; ?>&page=<?php echo $i; ?>" class="w-10 h-10 flex items-center justify-center rounded-lg text-xs font-bold transition-all border <?php echo $active; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($page < $total_pages): ?>
                        <a href="?subject_id=<?php echo $selected_subject; ?>&search=<?php echo $search_query; ?>&limit=<?php echo $limit; ?>&page=<?php echo $page+1; ?>" class="px-4 py-2 glass rounded-lg text-[10px] hover:bg-white hover:text-black transition font-bold uppercase tracking-tighter">Next</a>
                    <?php endif; ?>
                </div>
                <p class="text-gray-600 text-[10px] uppercase tracking-widest">Page <?php echo $page; ?> of <?php echo $total_pages; ?></p>
            </div>
            <?php endif; ?>
        </div>
    </main>

    <script>
        document.getElementById('selectAll').addEventListener('change', function(){
            document.querySelectorAll('.q-check').forEach(cb => cb.checked = this.checked);
        });
    </script>
</body>
</html>