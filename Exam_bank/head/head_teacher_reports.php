<?php
// head/head_teacher_reports.php
include('../db_connect.php');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 4) {
    header("Location: ../login.php");
    exit();
}

$dept_id = $_SESSION['dept_id'];
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

// Query ดึงรายชื่ออาจารย์พร้อมรูปโปรไฟล์
$sql = "SELECT 
            u.user_id, 
            u.first_name, 
            u.last_name, 
            u.username,
            u.profile_image,
            (SELECT COUNT(*) FROM Subjects s WHERE s.teacher_id = u.user_id) as total_subjects,
            (SELECT COUNT(*) FROM Questions q 
             JOIN Subjects s ON q.subject_id = s.subject_id 
             WHERE s.teacher_id = u.user_id) as total_questions,
            (SELECT AVG((er.score/er.total_score)*100) FROM Exam_Results er 
             JOIN Subjects s ON er.subject_id = s.subject_id 
             WHERE s.teacher_id = u.user_id) as avg_performance
        FROM Users u
        WHERE u.role_id = 2 
        AND u.dept_id = $dept_id ";

if ($search != '') {
    $sql .= " AND (u.first_name LIKE '%$search%' OR u.last_name LIKE '%$search%' OR u.username LIKE '%$search%') ";
}

$sql .= " ORDER BY u.first_name ASC";
$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Teacher Performance | HAYES</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@200;300;400&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #050505; color: #e5e7eb; }
        .glass-card { background: rgba(255, 255, 255, 0.02); border: 1px solid rgba(255, 255, 255, 0.05); }
        .profile-img { width: 40px; height: 40px; object-fit: cover; border: 1px solid rgba(255,255,255,0.1); }
        .initial-avatar { width: 40px; height: 40px; background: rgba(59, 130, 246, 0.2); border: 1px solid rgba(59, 130, 246, 0.3); display: flex; align-items: center; justify-content: center; font-weight: bold; color: #3b82f6; font-size: 14px; }
    </style>
</head>
<body class="flex min-h-screen">
    <?php include('head_sidebar.php'); ?>

    <main class="flex-1 p-8 md:p-16">
        <header class="mb-12 flex flex-col md:flex-row md:items-end justify-between gap-6">
            <div>
                <h2 class="text-4xl font-thin text-white mb-2 italic uppercase tracking-tighter">Teacher <span class="text-blue-500">Activity</span></h2>
                <p class="text-gray-500 uppercase tracking-widest text-[10px]">รายงานสรุปภาระงานและประสิทธิภาพอาจารย์ในแผนก</p>
            </div>

            <form method="GET" class="flex gap-2">
                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                       placeholder="ค้นหาชื่ออาจารย์..." 
                       class="bg-white/5 border border-white/10 px-4 py-2 w-64 text-xs outline-none transition text-white focus:border-blue-500">
                <button type="submit" class="bg-blue-600 hover:bg-blue-500 text-white px-6 py-2 text-[10px] uppercase tracking-widest font-bold transition">Search</button>
            </form>
        </header>

        <div class="glass-card rounded-sm overflow-hidden">
            <table class="w-full text-left">
                <thead class="bg-white/5 text-[10px] text-gray-400 uppercase tracking-[0.2em]">
                    <tr>
                        <th class="p-5 font-bold">อาจารย์ผู้สอน</th>
                        <th class="p-5 font-bold">Username</th>
                        <th class="p-5 font-bold text-center">วิชาที่ดูแล</th>
                        <th class="p-5 font-bold text-center">ข้อสอบทั้งหมด</th>
                        <th class="p-5 font-bold text-center">คะแนนเฉลี่ย นศ.</th>
                        <th class="p-5 font-bold text-right">สถานะ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    <?php if(mysqli_num_rows($result) > 0): ?>
                        <?php while($row = mysqli_fetch_assoc($result)): 
                            $perf = $row['avg_performance'] ?? 0;
                            $img_path = "../uploads/profile/" . $row['profile_image'];
                        ?>
                        <tr class="hover:bg-white/[0.02] transition group">
                            <td class="p-5 flex items-center gap-4">
                                <?php if(!empty($row['profile_image']) && file_exists($img_path)): ?>
                                    <img src="<?php echo $img_path; ?>" class="profile-img rounded-full shadow-lg" alt="Profile">
                                <?php else: ?>
                                    <div class="initial-avatar rounded-full uppercase">
                                        <?php echo mb_substr($row['first_name'], 0, 1, "UTF-8"); ?>
                                    </div>
                                <?php endif; ?>
                                
                                <div>
                                    <p class="text-white font-medium"><?php echo $row['first_name'] . " " . $row['last_name']; ?></p>
                                    <p class="text-[9px] text-gray-600 uppercase tracking-tighter italic">Instructor ID: #<?php echo $row['user_id']; ?></p>
                                </div>
                            </td>
                            <td class="p-5 text-gray-500 font-mono text-xs italic">
                                @<?php echo $row['username']; ?>
                            </td>
                            <td class="p-5 text-center">
                                <span class="text-xl font-light"><?php echo $row['total_subjects']; ?></span>
                            </td>
                            <td class="p-5 text-center">
                                <span class="text-xl font-light text-blue-400"><?php echo $row['total_questions']; ?></span>
                            </td>
                            <td class="p-5 text-center">
                                <div class="inline-block px-3 py-1 rounded-sm <?php echo $perf >= 50 ? 'bg-teal-500/10 text-teal-500' : 'bg-red-500/10 text-red-500'; ?> font-mono text-xs">
                                    <?php echo number_format($perf, 1); ?>%
                                </div>
                            </td>
                            <td class="p-5 text-right">
                                <span class="text-[9px] border border-teal-500/30 text-teal-500 px-2 py-0.5 uppercase tracking-widest">Active</span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="p-20 text-center text-gray-600 italic uppercase tracking-widest text-xs">
                                ไม่พบรายชื่ออาจารย์ในแผนกวิชานี้
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <footer class="mt-12 flex justify-between items-center border-t border-white/5 pt-8">
            <p class="text-[9px] text-gray-600 uppercase tracking-widest">© HAYES MANAGEMENT SYSTEM - ACADEMIC AUDIT</p>
            <button onclick="window.print()" class="text-[10px] text-blue-500 hover:text-white uppercase tracking-widest transition">Print Report</button>
        </footer>
    </main>
</body>
</html>