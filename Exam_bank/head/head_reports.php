<?php
// head/head_reports.php
include('../db_connect.php');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 4) {
    header("Location: ../login.php"); exit();
}

$dept_id = $_SESSION['dept_id'];
$selected_subject = isset($_GET['subject_id']) ? intval($_GET['subject_id']) : null;
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Department Reports | HAYES</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@200;300;400&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #050505; color: #e5e7eb; }
        .glass-card { background: rgba(255, 255, 255, 0.02); border: 1px solid rgba(255, 255, 255, 0.05); }
        input { background: rgba(255,255,255,0.05) !important; border: 1px solid rgba(255,255,255,0.1) !important; color: white !important; }
    </style>
</head>
<body class="flex min-h-screen">
    <?php include('head_sidebar.php'); ?>

    <main class="flex-1 p-8 md:p-16">
        <header class="mb-10 flex justify-between items-end">
            <div>
                <h2 class="text-3xl font-bold text-white uppercase tracking-tighter italic">
                    <?php echo $selected_subject ? "Student <span class='text-blue-500'>Results</span>" : "Department <span class='text-blue-500'>Subjects</span>"; ?>
                </h2>
                <p class="text-gray-500 uppercase tracking-widest text-[9px] mt-2">
                    <?php echo $selected_subject ? "รายละเอียดคะแนนรายวิชา" : "รายการวิชาและอาจารย์ผู้สอนในสังกัด"; ?>
                </p>
            </div>
            
            <form method="GET" class="flex gap-2">
                <?php if($selected_subject): ?>
                    <input type="hidden" name="subject_id" value="<?php echo $selected_subject; ?>">
                <?php endif; ?>
                <input type="text" name="search" value="<?php echo $search; ?>" 
                       placeholder="<?php echo $selected_subject ? 'ค้นหาชื่อนักเรียน / วันที่...' : 'ค้นหาวิชา / ชื่ออาจารย์...'; ?>" 
                       class="px-4 py-2 text-xs w-64 rounded-sm focus:outline-none">
                <button type="submit" class="bg-blue-600 px-4 py-2 text-[10px] uppercase font-bold tracking-widest">Search</button>
                <?php if($search || $selected_subject): ?>
                    <a href="head_reports.php" class="bg-white/10 px-4 py-2 text-[10px] uppercase font-bold tracking-widest flex items-center">Reset</a>
                <?php endif; ?>
            </form>
        </header>

        <?php if (!$selected_subject): ?>
            <div class="grid grid-cols-1 gap-4">
                <div class="glass-card overflow-hidden">
                    <table class="w-full text-left text-xs uppercase tracking-widest">
                        <thead>
                            <tr class="border-b border-white/10 text-gray-500">
                                <th class="p-5">รหัสวิชา</th>
                                <th class="p-5">ชื่อวิชา</th>
                                <th class="p-5">อาจารย์ผู้สอน</th>
                                <th class="p-5 text-center">จำนวนผู้เข้าสอบ</th>
                                <th class="p-5 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $where_clause = "WHERE s.dept_id = $dept_id";
                            if ($search) {
                                $where_clause .= " AND (s.subject_name LIKE '%$search%' OR s.subject_code LIKE '%$search%' OR u.first_name LIKE '%$search%')";
                            }

                            // สมมติว่ามีตาราง Subjects เชื่อมกับ Users (Teacher)
                            $sql = "SELECT s.*, u.first_name, u.last_name, 
                                    (SELECT COUNT(*) FROM Exam_Results er WHERE er.subject_id = s.subject_id) as student_count
                                    FROM Subjects s
                                    LEFT JOIN Users u ON s.teacher_id = u.user_id 
                                    $where_clause";
                            $res = mysqli_query($conn, $sql);
                            while($row = mysqli_fetch_assoc($res)): ?>
                            <tr class="border-b border-white/5 hover:bg-white/5 transition">
                                <td class="p-5 font-mono text-blue-400"><?php echo $row['subject_code']; ?></td>
                                <td class="p-5 text-white"><?php echo $row['subject_name']; ?></td>
                                <td class="p-5 text-gray-400">อ.<?php echo $row['first_name'] . " " . $row['last_name']; ?></td>
                                <td class="p-5 text-center font-bold"><?php echo $row['student_count']; ?></td>
                                <td class="p-5 text-right">
                                    <a href="?subject_id=<?php echo $row['subject_id']; ?>" 
                                       class="text-blue-500 hover:underline text-[10px] font-bold">ดูรายละเอียด →</a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php else: ?>
            <div class="mb-6">
                <a href="head_reports.php" class="text-gray-500 hover:text-white text-[10px] uppercase tracking-widest">← ย้อนกลับไปรายการวิชา</a>
            </div>
            
            <div class="glass-card overflow-hidden">
                <table class="w-full text-left text-xs uppercase tracking-widest">
                    <thead>
                        <tr class="border-b border-white/10 text-gray-500">
                            <th class="p-5">วันที่สอบ</th>
                            <th class="p-5">ชื่อ-นามสกุลนักเรียน</th>
                            <th class="p-5">คะแนนที่ได้</th>
                            <th class="p-5">เปอร์เซ็นต์</th>
                            <th class="p-5 text-center">สถานะ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $where_detail = "WHERE er.subject_id = $selected_subject";
                        if ($search) {
                            $where_detail .= " AND (u.first_name LIKE '%$search%' OR u.last_name LIKE '%$search%' OR er.exam_date LIKE '%$search%')";
                        }

                        $sql_detail = "SELECT er.*, u.first_name, u.last_name 
                                       FROM Exam_Results er
                                       JOIN Users u ON er.user_id = u.user_id
                                       $where_detail
                                       ORDER BY er.exam_date DESC";
                        $res_detail = mysqli_query($conn, $sql_detail);
                        
                        if(mysqli_num_rows($res_detail) > 0):
                            while($row = mysqli_fetch_assoc($res_detail)): 
                                $percent = ($row['score'] / $row['total_score']) * 100;
                        ?>
                        <tr class="border-b border-white/5 hover:bg-white/5 transition text-white">
                            <td class="p-5 text-gray-500 font-mono"><?php echo date('d/m/Y', strtotime($row['exam_date'])); ?></td>
                            <td class="p-5"><?php echo $row['first_name'] . " " . $row['last_name']; ?></td>
                            <td class="p-5 font-bold text-blue-400"><?php echo $row['score']; ?> <span class="text-gray-600">/ <?php echo $row['total_score']; ?></span></td>
                            <td class="p-5"><?php echo number_format($percent, 2); ?>%</td>
                            <td class="p-5 text-center">
                                <?php if($percent >= 50): ?>
                                    <span class="bg-teal-500/10 text-teal-500 px-3 py-1 rounded-full text-[9px] border border-teal-500/20">PASSED</span>
                                <?php else: ?>
                                    <span class="bg-red-500/10 text-red-500 px-3 py-1 rounded-full text-[9px] border border-red-500/20">FAILED</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; 
                        else: ?>
                            <tr><td colspan="5" class="p-10 text-center text-gray-600 italic">ไม่พบข้อมูลผู้เข้าสอบตามเงื่อนไขที่ระบุ</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>