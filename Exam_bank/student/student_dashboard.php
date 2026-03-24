<?php
// student/student_dashboard.php
include('../db_connect.php');
session_start();

// ตรวจสอบสิทธิ์ (ต้องเป็น Role 3: Student)
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 3) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$dept_id = $_SESSION['dept_id'];

// 1. ดึงข้อมูลสถิติ: จำนวนวิชาที่เปิดสอบในแผนกของนักเรียน
$subject_sql = "SELECT COUNT(*) as total FROM Subjects WHERE dept_id = $dept_id";
$subject_count = mysqli_fetch_assoc(mysqli_query($conn, $subject_sql))['total'];

// 2. ดึงข้อมูลสถิติ: คะแนนเฉลี่ยของตัวเอง
$avg_sql = "SELECT AVG((score/total_score)*100) as avg_percent FROM Exam_Results WHERE user_id = $user_id";
$avg_res = mysqli_fetch_assoc(mysqli_query($conn, $avg_sql));
$avg_percent = $avg_res['avg_percent'] ? round($avg_res['avg_percent'], 1) : 0;

// 3. ปรับปรุง Query: ดึงรายการวิชาล่าสุด พร้อมตรวจสอบสถานะการขออนุมัติ (Request Status) จากตาราง exam_requests
$recent_subjects_sql = "SELECT s.*, er.status as request_status 
                        FROM Subjects s 
                        LEFT JOIN exam_requests er ON s.subject_id = er.subject_id AND er.user_id = $user_id 
                        WHERE s.dept_id = $dept_id 
                        ORDER BY s.subject_id DESC LIMIT 3";
$recent_subjects = mysqli_query($conn, $recent_subjects_sql);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard | HAYES</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@200;300;400;500&display=swap" rel="stylesheet">
    <style>
        body { 
            font-family: 'Kanit', sans-serif; 
            background-color: #050505; 
            color: #e5e7eb; 
        }
        .glass-card { 
            background: rgba(255, 255, 255, 0.02); 
            border: 1px solid rgba(255, 255, 255, 0.05); 
            transition: all 0.3s ease;
        }
        .glass-card:hover {
            border-color: rgba(59, 130, 246, 0.3);
            background: rgba(255, 255, 255, 0.03);
        }
    </style>
</head>
<body class="flex min-h-screen">

    <?php include('student_sidebar.php'); ?>

    <main class="flex-1 p-8 md:p-16 overflow-y-auto">
        <header class="mb-16">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                <div>
                    <h2 class="text-5xl font-thin text-white mb-2 italic uppercase tracking-tighter">
                        Student <span class="text-blue-500 font-normal">Overview</span>
                    </h2>
                    <p class="text-gray-500 uppercase tracking-[0.2em] text-[10px]">
                        Welcome back, <span class="text-white"><?php echo $_SESSION['full_name']; ?></span> 
                        | Student ID: #<?php echo $user_id; ?>
                    </p>
                </div>
                <div class="text-right">
                    <p class="text-[10px] text-gray-600 uppercase tracking-widest"><?php echo date('l, d F Y'); ?></p>
                </div>
            </div>
        </header>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-16">
            <div class="glass-card p-10 rounded-sm border-l-2 border-blue-500">
                <p class="text-[10px] uppercase tracking-widest text-gray-500 mb-4 font-bold">รายวิชาที่เปิดสอบ</p>
                <h3 class="text-5xl font-light text-white italic"><?php echo $subject_count; ?></h3>
            </div>
            
            <div class="glass-card p-10 rounded-sm border-l-2 border-teal-500">
                <p class="text-[10px] uppercase tracking-widest text-gray-500 mb-4 font-bold">คะแนนเฉลี่ยรวม</p>
                <h3 class="text-5xl font-light text-white italic"><?php echo $avg_percent; ?><span class="text-sm text-gray-600 ml-2">%</span></h3>
            </div>

            <div class="glass-card p-10 rounded-sm border-l-2 border-white/20">
                <p class="text-[10px] uppercase tracking-widest text-gray-500 mb-4 font-bold">สถานะการเรียน</p>
                <h3 class="text-xl font-light text-blue-400 uppercase tracking-widest mt-4 italic">Active Account</h3>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-12">
            <section>
                <div class="flex items-center justify-between mb-8">
                    <h4 class="text-[11px] uppercase tracking-[0.3em] text-white font-bold border-b border-blue-500 pb-2">รายวิชาที่เปิดสอบล่าสุด</h4>
                    <a href="available_exams.php" class="text-[9px] text-gray-500 hover:text-white transition uppercase tracking-widest italic">ดูทั้งหมด →</a>
                </div>
                
                <div class="space-y-4">
                    <?php while($sub = mysqli_fetch_assoc($recent_subjects)): ?>
                    <div class="glass-card p-6 flex items-center justify-between group">
                        <div class="flex items-center gap-6">
                            <span class="text-[10px] font-mono text-blue-500 bg-blue-500/10 px-2 py-1"><?php echo $sub['subject_code']; ?></span>
                            <h5 class="text-sm text-gray-300 group-hover:text-white transition"><?php echo $sub['subject_name']; ?></h5>
                        </div>
                        
                        <?php if($sub['request_status'] == 'approved'): ?>
                            <a href="take_exam.php?id=<?php echo $sub['subject_id']; ?>" 
                               class="text-[10px] uppercase font-bold text-teal-500 hover:text-teal-400 transition">
                                เข้าสอบ
                            </a>
                        <?php elseif($sub['request_status'] == 'pending'): ?>
                            <span class="text-[10px] uppercase font-bold text-orange-500 italic">
                                รอการอนุมัติ
                            </span>
                        <?php else: ?>
                            <a href="available_exams.php" 
                               class="text-[10px] uppercase font-bold text-gray-600 group-hover:text-blue-500 transition">
                                ขออนุมัติเข้าสอบ
                            </a>
                        <?php endif; ?>
                    </div>
                    <?php endwhile; ?>
                </div>
            </section>

            <section>
                <div class="flex items-center justify-between mb-8">
                    <h4 class="text-[11px] uppercase tracking-[0.3em] text-white font-bold border-b border-white/10 pb-2">ผลการสอบล่าสุด</h4>
                    <a href="my_results.php" class="text-[9px] text-gray-500 hover:text-white transition uppercase tracking-widest italic">ประวัติทั้งหมด →</a>
                </div>

                <div class="glass-card overflow-hidden">
                    <table class="w-full text-left">
                        <tbody class="divide-y divide-white/5">
                            <?php
                            $res_sql = "SELECT er.*, s.subject_name FROM Exam_Results er 
                                       JOIN Subjects s ON er.subject_id = s.subject_id 
                                       WHERE er.user_id = $user_id ORDER BY er.exam_date DESC LIMIT 3";
                            $res_query = mysqli_query($conn, $res_sql);
                            if(mysqli_num_rows($res_query) > 0):
                                while($row = mysqli_fetch_assoc($res_query)):
                                    $p = ($row['score'] / $row['total_score']) * 100;
                            ?>
                            <tr class="hover:bg-white/[0.01] transition">
                                <td class="p-5">
                                    <p class="text-xs text-white mb-1"><?php echo $row['subject_name']; ?></p>
                                    <span class="text-[9px] text-gray-600 uppercase font-mono"><?php echo date('d M Y', strtotime($row['exam_date'])); ?></span>
                                </td>
                                <td class="p-5 text-right">
                                    <span class="text-sm font-bold <?php echo ($p >= 50) ? 'text-teal-500' : 'text-red-900'; ?>">
                                        <?php echo $row['score']; ?>/<?php echo $row['total_score']; ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr>
                                <td class="p-10 text-center text-gray-600 italic text-[10px] uppercase tracking-widest">
                                    ยังไม่มีประวัติการสอบ
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <footer class="mt-20 pt-8 border-t border-white/5 text-[9px] text-gray-700 uppercase tracking-[0.3em] flex justify-between">
            <p>© HAYES EXAMINATION SYSTEM</p>
            <p>Powered by Architecture Intelligence</p>
        </footer>
    </main>

</body>
</html>