<?php
// teacher/teacher_view_results.php
include('../db_connect.php');
session_start();

// ตรวจสอบสิทธิ์ (ต้องเป็นอาจารย์เท่านั้น)
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    header("Location: ../login.php");
    exit();
}

$teacher_id = $_SESSION['user_id']; // ดึง ID อาจารย์จาก Session
$subject_id = isset($_GET['subject_id']) ? intval($_GET['subject_id']) : 0; // รับ ID วิชาที่เลือก
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Exam Results | Teacher</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@200;300;400&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #050505; color: #e5e7eb; }
        .glass-card { background: rgba(255, 255, 255, 0.02); border: 1px solid rgba(255, 255, 255, 0.05); }
    </style>
</head>
<body class="flex min-h-screen text-sm">
    <?php include('teacher_sidebar.php'); ?>

    <main class="flex-1 p-8 md:p-16 overflow-y-auto">
        <header class="mb-12">
            <h2 class="text-3xl font-bold text-white uppercase italic tracking-tighter">
                <?php echo ($subject_id > 0) ? "Subject <span class='text-teal-500'>Details</span>" : "My <span class='text-teal-500'>Subjects</span>"; ?>
            </h2>
            <p class="text-gray-500 uppercase tracking-widest text-[10px] mt-2">
                <?php echo ($subject_id > 0) ? "รายงานคะแนนสอบจำแนกตามรายวิชา" : "เลือกรายวิชาเพื่อดูข้อมูลการสอบ"; ?>
            </p>
            <?php if ($subject_id > 0): ?>
                <a href="teacher_view_results.php" class="inline-block mt-4 text-[9px] text-teal-500 uppercase border border-teal-500/30 px-3 py-1 hover:bg-teal-500/10 transition">← Back to Subjects</a>
            <?php endif; ?>
        </header>

        <?php if ($subject_id == 0): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php
                // ดึงเฉพาะวิชาที่อาจารย์ท่านนี้เป็นเจ้าของ (teacher_id)
                $sql_subj = "SELECT * FROM subjects WHERE teacher_id = $teacher_id ORDER BY subject_code ASC";
                $res_subj = mysqli_query($conn, $sql_subj);
                
                if (mysqli_num_rows($res_subj) > 0) {
                    while($s = mysqli_fetch_assoc($res_subj)) {
                        echo "
                        <a href='?subject_id={$s['subject_id']}' class='glass-card p-6 rounded-sm hover:border-teal-500/50 transition-all group'>
                            <div class='text-teal-500 font-mono text-xs mb-2'>[{$s['subject_code']}]</div>
                            <div class='text-white font-bold text-lg mb-4 group-hover:text-teal-400 transition-colors'>{$s['subject_name']}</div>
                            <div class='text-[9px] text-gray-500 uppercase tracking-widest'>View Results →</div>
                        </a>";
                    }
                } else {
                    echo "<div class='col-span-full glass-card p-20 text-center text-gray-600 uppercase italic text-[10px] tracking-widest'>ยังไม่มีรายวิชาที่คุณรับผิดชอบ</div>";
                }
                ?>
            </div>

        <?php else: ?>
            <div class="glass-card rounded-sm overflow-hidden border border-white/10">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-white/5 text-[10px] uppercase tracking-[0.2em] text-gray-500">
                        <tr>
                            <th class="p-5 font-bold">วันที่สอบ</th>
                            <th class="p-5 font-bold">ชื่อ-นามสกุล</th>
                            <th class="p-5 font-bold text-center">คะแนนที่ได้</th>
                            <th class="p-5 font-bold text-center">เปอร์เซ็นต์</th>
                            <th class="p-5 font-bold text-right">สถานะ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5">
                        <?php
                        // ดึงคะแนนสอบเฉพาะวิชาที่เลือก (Subject ID) และเป็นวิชาของอาจารย์ท่านนี้
                        $sql = "SELECT er.*, u.first_name, u.last_name 
                                FROM exam_results er
                                JOIN users u ON er.user_id = u.user_id
                                JOIN subjects s ON er.subject_id = s.subject_id
                                WHERE er.subject_id = $subject_id AND s.teacher_id = $teacher_id
                                ORDER BY er.exam_date DESC";
                        
                        $res = mysqli_query($conn, $sql);
                        
                        if(mysqli_num_rows($res) > 0) {
                            while($row = mysqli_fetch_assoc($res)) {
                                $percent = round(($row['score'] / $row['total_score']) * 100, 2);
                                $is_passed = $percent >= 50; 
                        ?>
                        <tr class="hover:bg-white/[0.02] transition-colors">
                            <td class="p-5 text-gray-500 font-mono text-[11px]">
                                <?php echo date('d/m/Y H:i', strtotime($row['exam_date'])); ?>
                            </td>
                            <td class="p-5 text-white font-medium">
                                <?php echo $row['first_name'] . " " . $row['last_name']; ?>
                            </td>
                            <td class="p-5 text-center font-bold">
                                <?php echo $row['score']; ?> <span class="text-gray-600 font-normal">/ <?php echo $row['total_score']; ?></span>
                            </td>
                            <td class="p-5 text-center">
                                <span class="<?php echo $is_passed ? 'text-teal-400' : 'text-red-400'; ?> font-mono">
                                    <?php echo $percent; ?>%
                                </span>
                            </td>
                            <td class="p-5 text-right">
                                <?php if($is_passed): ?>
                                    <span class="text-[9px] bg-teal-500/10 text-teal-500 border border-teal-500/20 px-2 py-1 uppercase tracking-widest font-bold">Passed</span>
                                <?php else: ?>
                                    <span class="text-[9px] bg-red-500/10 text-red-500 border border-red-500/20 px-2 py-1 uppercase tracking-widest font-bold">Failed</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php 
                            }
                        } else {
                            echo "<tr><td colspan='5' class='p-20 text-center text-gray-600 italic tracking-widest uppercase text-[10px]'>ยังไม่มีข้อมูลการเข้าสอบในวิชานี้</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <footer class="mt-8 flex justify-between items-center text-[10px] text-gray-600 uppercase tracking-[0.2em]">
            <p>© HAYES EXAM SYSTEM - ACADEMIC REPORT</p>
            <?php if ($subject_id > 0): ?>
                <button onclick="window.print()" class="hover:text-white transition">Print Report</button>
            <?php endif; ?>
        </footer>
    </main>
</body>
</html>