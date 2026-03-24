<?php
include('../db_connect.php');
session_start();

// 1. ตรวจสอบสิทธิ์ Executive
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 5) {
    header("Location: ../login.php"); exit();
}

// ฟังก์ชันแปลงวันที่เป็นภาษาไทย (พ.ศ.)
function thai_date($strDate) {
    if (!$strDate || $strDate == '0000-00-00 00:00:00') return "ไม่ระบุ";
    $thai_month_arr = ["0"=>"","1"=>"ม.ค.","2"=>"ก.พ.","3"=>"มี.ค.","4"=>"เม.ย.","5"=>"พ.ค.","6"=>"มิ.ย.","7"=>"ก.ค.","8"=>"ส.ค.","9"=>"ก.ย.","10"=>"ต.ค.","11"=>"พ.ย.","12"=>"ธ.ค."];
    $time = strtotime($strDate);
    $d = date("j", $time);
    $m = date("n", $time);
    $y = date("Y", $time) + 543; 
    $t = date("H:i", $time);
    return "$d " . $thai_month_arr[$m] . " $y | $t น.";
}

// 2. รับค่าพารามิเตอร์
$dept_id = isset($_GET['dept_id']) ? intval($_GET['dept_id']) : null;
$sub_id = isset($_GET['sub_id']) ? intval($_GET['sub_id']) : null;
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$filter_status = isset($_GET['filter_status']) ? $_GET['filter_status'] : 'all';
$row_limit = isset($_GET['row_limit']) ? intval($_GET['row_limit']) : 50;
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>ระบบรายงานสำหรับผู้บริหาร | HAYES</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #000; color: #e5e7eb; letter-spacing: 0.025em; }
        .solid-card { background-color: #0c0c0c; border: 1px solid #1a1a1a; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
        .solid-card:hover { border-color: #3b82f6; background-color: #111; transform: translateY(-2px); }
        
        input, select { background-color: #111 !important; border: 1px solid #222 !important; color: white !important; font-size: 13px !important; }
        input:focus, select:focus { border-color: #3b82f6 !important; outline: none; ring: 1px solid #3b82f6; }
        
        @media print {
            .no-print { display: none !important; }
            body { background-color: #fff !important; color: #000 !important; }
            main { padding: 0 !important; margin: 0 !important; width: 100% !important; }
            .solid-card { border: 1px solid #ddd !important; background: #fff !important; color: #000 !important; box-shadow: none !important; }
            table { width: 100% !important; border-collapse: collapse !important; border: 1px solid #000 !important; }
            th { background-color: #f5f5f5 !important; color: #000 !important; border: 1px solid #ddd !important; }
            td { border: 1px solid #eee !important; color: #000 !important; }
        }
    </style>
</head>
<body class="min-h-screen flex flex-col md:flex-row">
    <div class="no-print"><?php include('exec_sidebar.php'); ?></div>

    <main class="flex-1 p-6 md:p-10 lg:p-14 overflow-y-auto h-screen">
        <header class="mb-10 flex flex-col md:flex-row md:items-end justify-between border-b border-white/5 pb-8 gap-6">
            <div>
                <nav class="flex gap-2 text-[10px] uppercase tracking-widest text-gray-600 mb-2 no-print font-bold">
                    <a href="exec_full_report.php" class="hover:text-blue-500">แผนก</a>
                    <?php if($dept_id): ?> <span>/</span> <span class="text-gray-400">รายวิชา</span> <?php endif; ?>
                    <?php if($sub_id): ?> <span>/</span> <span class="text-gray-400">ผลการสอบ</span> <?php endif; ?>
                </nav>
                <h2 class="text-3xl font-bold text-white italic tracking-tighter">
                    <?php 
                    if (!$dept_id) echo "รายงานแยกตาม <span class='text-blue-600'>แผนก</span>";
                    elseif ($dept_id && !$sub_id) echo "วิเคราะห์ <span class='text-blue-600'>รายวิชา</span>";
                    else echo "ผลการเรียน <span class='text-blue-600'>รายบุคคล</span>";
                    ?>
                </h2>
            </div>
            <button onclick="window.print()" class="no-print bg-white text-black hover:bg-blue-500 hover:text-white px-8 py-2.5 rounded-full text-xs font-black transition-all shadow-xl">
                พิมพ์รายงาน
            </button>
        </header>

        <?php if (!$dept_id): ?>
            <div class="mb-6 no-print">
                <form method="GET" class="relative max-w-sm">
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="ค้นหาชื่อแผนก..." class="pl-10 pr-4 py-2.5 rounded-xl w-full">
                    <span class="absolute left-3 top-3 opacity-30 text-xs">🔍</span>
                </form>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php
                $q = "SELECT d.*, COUNT(s.subject_id) as total_subs FROM Departments d LEFT JOIN Subjects s ON d.dept_id = s.dept_id WHERE d.dept_name LIKE '%$search%' GROUP BY d.dept_id";
                $depts = mysqli_query($conn, $q);
                while($d = mysqli_fetch_assoc($depts)):
                ?>
                <a href="?dept_id=<?php echo $d['dept_id']; ?>" class="solid-card p-8 rounded-[2rem] block group relative">
                    <div class="absolute top-6 right-8 text-right">
                        <span class="text-3xl font-black text-white/10 group-hover:text-blue-500/20 transition-colors"><?php echo str_pad($d['total_subs'], 2, "0", STR_PAD_LEFT); ?></span>
                        <span class="text-[8px] text-gray-600 block uppercase font-bold tracking-tighter">รายวิชา</span>
                    </div>
                    <h3 class="text-xl font-bold text-white group-hover:text-blue-500 mb-1 transition-colors"><?php echo $d['dept_name']; ?></h3>
                    <div class="w-8 h-1 bg-blue-600 rounded-full mb-4"></div>
                    <p class="text-gray-600 text-[10px] uppercase font-bold tracking-[0.2em]">เลือกเพื่อดูรายละเอียด</p>
                </a>
                <?php endwhile; ?>
            </div>

        <?php elseif ($dept_id && !$sub_id): ?>
            <div class="mb-8 flex items-center justify-between no-print">
                <a href="exec_full_report.php" class="bg-white/5 hover:bg-white/10 text-white px-5 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-2">
                    <span>←</span> ย้อนกลับไปหน้าแผนก
                </a>
                <form method="GET" class="relative max-w-xs w-full">
                    <input type="hidden" name="dept_id" value="<?php echo $dept_id; ?>">
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="ค้นหาชื่อ หรือ รหัสวิชา..." class="pl-10 pr-4 py-2 rounded-xl w-full">
                    <span class="absolute left-3 top-2.5 opacity-30 text-xs">🔍</span>
                </form>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <?php
                $q = "SELECT * FROM Subjects WHERE dept_id = $dept_id AND (subject_name LIKE '%$search%' OR subject_code LIKE '%$search%')";
                $subs = mysqli_query($conn, $q);
                while($s = mysqli_fetch_assoc($subs)):
                ?>
                <a href="?dept_id=<?php echo $dept_id; ?>&sub_id=<?php echo $s['subject_id']; ?>" class="solid-card p-6 rounded-2xl flex justify-between items-center group">
                    <div class="flex items-center gap-5">
                        <div class="bg-blue-600/10 text-blue-500 p-4 rounded-xl font-mono font-black text-sm group-hover:bg-blue-600 group-hover:text-white transition-all">
                            <?php echo $s['subject_code']; ?>
                        </div>
                        <div>
                            <h4 class="text-white text-base font-medium"><?php echo $s['subject_name']; ?></h4>
                            <p class="text-[9px] text-gray-600 uppercase font-bold tracking-widest mt-1">คลิกเพื่อดูผลการสอบ</p>
                        </div>
                    </div>
                    <span class="text-xl opacity-0 group-hover:opacity-100 transition-all text-blue-500 pr-4">→</span>
                </a>
                <?php endwhile; ?>
            </div>

        <?php else: ?>
            <div class="no-print mb-8 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div class="flex items-center gap-4">
                    <a href="?dept_id=<?php echo $dept_id; ?>" class="bg-white/5 hover:bg-white/10 text-white px-5 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-2">
                        <span>←</span> กลับไปหน้ารายวิชา
                    </a>
                </div>
                
                <form method="GET" class="flex flex-wrap items-center gap-4 bg-[#0a0a0a] p-4 rounded-[1.5rem] border border-white/5">
                    <input type="hidden" name="dept_id" value="<?php echo $dept_id; ?>">
                    <input type="hidden" name="sub_id" value="<?php echo $sub_id; ?>">
                    
                    <div class="space-y-1">
                        <p class="text-[9px] text-gray-600 uppercase font-black ml-1">คำค้นหา</p>
                        <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="ชื่อ หรือ แผนก..." class="px-4 py-1.5 rounded-lg w-48">
                    </div>

                    <div class="space-y-1">
                        <p class="text-[9px] text-gray-600 uppercase font-black ml-1">สถานะ</p>
                        <select name="filter_status" class="px-4 py-1.5 rounded-lg cursor-pointer" onchange="this.form.submit()">
                            <option value="all" <?php if($filter_status == 'all') echo 'selected'; ?>>ทั้งหมด</option>
                            <option value="pass" <?php if($filter_status == 'pass') echo 'selected'; ?>>สอบผ่าน</option>
                            <option value="fail" <?php if($filter_status == 'fail') echo 'selected'; ?>>สอบไม่ผ่าน</option>
                        </select>
                    </div>

                    <div class="space-y-1">
                        <p class="text-[9px] text-gray-600 uppercase font-black ml-1">จำนวนที่แสดง</p>
                        <select name="row_limit" class="px-4 py-1.5 rounded-lg cursor-pointer" onchange="this.form.submit()">
                            <option value="50" <?php if($row_limit == 50) echo 'selected'; ?>>50 แถว</option>
                            <option value="100" <?php if($row_limit == 100) echo 'selected'; ?>>100 แถว</option>
                            <option value="9999" <?php if($row_limit == 9999) echo 'selected'; ?>>ทั้งหมด</option>
                        </select>
                    </div>
                </form>
            </div>

            <div class="solid-card rounded-[2rem] overflow-hidden shadow-2xl">
                <table class="w-full text-left text-sm">
                    <thead class="bg-white/[0.02] text-[11px] text-gray-400 border-b border-white/5">
                        <tr>
                            <th class="p-6">ข้อมูลนักเรียน</th>
                            <th class="p-6">แผนกของนักเรียน</th>
                            <th class="p-6 text-center">วันที่สอบ</th>
                            <th class="p-6 text-center">ผลการสอบ</th>
                            <th class="p-6 text-right">เปอร์เซ็นต์</th>
                            <th class="p-6 text-right">คะแนนดิบ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5">
                        <?php
                        $filter_sql = "";
                        if($filter_status == 'pass') $filter_sql = " AND (er.score / er.total_score * 100) >= 50 ";
                        if($filter_status == 'fail') $filter_sql = " AND (er.score / er.total_score * 100) < 50 ";

                        $q = "SELECT er.*, u.first_name, u.last_name, d2.dept_name as student_dept 
                              FROM Exam_Results er 
                              JOIN Users u ON er.user_id = u.user_id 
                              LEFT JOIN Departments d2 ON u.dept_id = d2.dept_id
                              WHERE er.subject_id = $sub_id 
                              AND (u.first_name LIKE '%$search%' OR u.last_name LIKE '%$search%' OR d2.dept_name LIKE '%$search%')
                              $filter_sql ORDER BY er.score DESC LIMIT $row_limit";
                        
                        $results = mysqli_query($conn, $q);
                        if(mysqli_num_rows($results) > 0):
                            while($r = mysqli_fetch_assoc($results)):
                                $p = ($r['score'] / $r['total_score']) * 100;
                                $is_passed = ($p >= 50);
                        ?>
                        <tr class="hover:bg-white/[0.02] transition-colors group">
                            <td class="p-6">
                                <div class="text-white font-bold text-base"><?php echo $r['first_name'].' '.$r['last_name']; ?></div>
                                <div class="text-[9px] text-gray-600 uppercase font-black">รหัสประจำตัว #<?php echo $r['user_id']; ?></div>
                            </td>
                            <td class="p-6">
                                <span class="text-[10px] text-blue-400 font-bold border border-blue-400/20 bg-blue-400/5 px-2 py-1 rounded-md uppercase"><?php echo $r['student_dept'] ?? 'ไม่ระบุ'; ?></span>
                            </td>
                            <td class="p-6 text-center text-[11px] text-gray-500 font-mono"><?php echo thai_date($r['created_at'] ?? $r['date_test'] ?? null); ?></td>
                            <td class="p-6 text-center">
                                <span class="text-[10px] font-black px-3 py-1 rounded-full <?php echo $is_passed ? 'bg-green-500/10 text-green-500' : 'bg-red-500/10 text-red-500'; ?>">
                                    <?php echo $is_passed ? 'ผ่าน' : 'ไม่ผ่าน'; ?>
                                </span>
                            </td>
                            <td class="p-6">
                                <div class="flex items-center justify-end gap-3">
                                    <div class="w-16 h-1 bg-white/5 rounded-full overflow-hidden hidden xl:block">
                                        <div class="h-full <?php echo $is_passed ? 'bg-blue-600' : 'bg-red-900'; ?>" style="width: <?php echo $p; ?>%"></div>
                                    </div>
                                    <span class="font-black <?php echo $is_passed ? 'text-blue-400' : 'text-red-500'; ?> text-xs"><?php echo round($p, 1); ?>%</span>
                                </div>
                            </td>
                            <td class="p-6 text-right font-mono font-black text-white text-base tracking-tighter">
                                <?php echo $r['score']; ?> <span class="text-[10px] text-gray-700">/ <?php echo $r['total_score']; ?></span>
                            </td>
                        </tr>
                        <?php endwhile; else: ?>
                        <tr><td colspan="6" class="p-32 text-center text-gray-700 font-black tracking-widest text-xs italic">ไม่พบข้อมูลที่ค้นหา</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        
        <footer class="mt-20 text-[9px] text-gray-700 uppercase tracking-[0.5em] flex justify-between border-t border-white/5 pt-10 no-print">
            <p>© Hayes Examination Systems</p>
            <p>อัปเดตล่าสุด: <?php echo thai_date(date('Y-m-d H:i:s')); ?></p>
        </footer>
    </main>
</body>
</html>