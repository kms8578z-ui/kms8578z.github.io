<?php
// teacher/approve_exam_requests.php
include('../db_connect.php');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    header("Location: ../login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$status_msg = "";

// --- [LOGIC] เหมือนเดิมทุกประการ ---
if (isset($_GET['action']) && isset($_GET['request_id'])) {
    $request_id = intval($_GET['request_id']);
    $action = mysqli_real_escape_string($conn, $_GET['action']);
    
    if (in_array($action, ['approved', 'rejected'])) {
        $verify_sql = "SELECT r.request_id FROM exam_requests r 
                       JOIN Subjects s ON r.subject_id = s.subject_id 
                       WHERE r.request_id = $request_id AND s.teacher_id = $teacher_id";
        
        if (mysqli_num_rows(mysqli_query($conn, $verify_sql)) > 0) {
            mysqli_query($conn, "UPDATE exam_requests SET status = '$action' WHERE request_id = $request_id");
            $status_msg = ($action == 'approved') ? "อนุมัติสิทธิ์สำเร็จ" : "ปฏิเสธคำขอสำเร็จ";
        }
    }
}

$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

// --- [QUERY] ดึงข้อมูลมาทั้งหมดก่อน แล้วค่อยไปแยกแสดงด้วย IF ใน Loop ---
$sql = "SELECT r.*, u.first_name, u.last_name, u.username, u.profile_image, 
               s.subject_name, s.subject_code, d.dept_name 
        FROM exam_requests r
        JOIN Users u ON r.user_id = u.user_id
        JOIN Subjects s ON r.subject_id = s.subject_id
        LEFT JOIN Departments d ON u.dept_id = d.dept_id 
        WHERE s.teacher_id = $teacher_id";

if (!empty($search)) {
    $sql .= " AND (u.first_name LIKE '%$search%' OR u.last_name LIKE '%$search%' OR u.username LIKE '%$search%')";
}

$sql .= " ORDER BY r.request_date DESC";
$result = mysqli_query($conn, $sql);

// แยกข้อมูลเก็บลง Array เพื่อนำไปวน Loop 2 รอบ (Pending / History)
$pending_list = [];
$history_list = [];

while($row = mysqli_fetch_assoc($result)) {
    if($row['status'] == 'pending') {
        $pending_list[] = $row;
    } else {
        $history_list[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Student Requests | HAYES</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@200;300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #050505; color: #e5e7eb; }
        .glass-card { background: rgba(255, 255, 255, 0.02); border: 1px solid rgba(255, 255, 255, 0.05); }
        .status-approved { color: #10b981; background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16,185,129,0.2); }
        .status-rejected { color: #ef4444; background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239,68,68,0.2); }
        .status-pending { color: #f59e0b; background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245,158,11,0.2); }
    </style>
</head>
<body class="flex min-h-screen">
    <?php include('teacher_sidebar.php'); ?>

    <main class="flex-1 p-8 md:p-12">
        <header class="mb-10 flex flex-col xl:flex-row justify-between items-start xl:items-end gap-8">
            <div>
                <h2 class="text-5xl font-black text-white italic uppercase tracking-tighter">Exam <span class="text-teal-500 font-normal">Requests</span></h2>
                <p class="text-gray-500 uppercase tracking-widest text-[10px]">ระบบคัดกรองและแยกประวัติการอนุมัติสิทธิ์</p>
            </div>
            <form method="GET" class="w-full xl:w-96 relative">
                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="ค้นชื่อนักเรียน..." class="w-full bg-white/5 border border-white/10 py-4 px-6 rounded-2xl text-sm outline-none focus:border-teal-500 transition-all">
            </form>
        </header>

        <?php if($status_msg): ?>
            <div class="mb-8 p-4 bg-teal-500/10 border border-teal-500/50 text-teal-400 text-xs font-bold text-center rounded-xl"><?php echo $status_msg; ?></div>
        <?php endif; ?>

        <h3 class="text-teal-500 text-xs font-bold uppercase tracking-[0.3em] mb-4 flex items-center gap-3">
            <span class="w-2 h-2 bg-teal-500 rounded-full animate-ping"></span> ผู้รอการอนุมัติ (<?php echo count($pending_list); ?>)
        </h3>
        <div class="glass-card rounded-[2rem] overflow-hidden mb-12">
            <table class="w-full text-left">
                <tbody class="divide-y divide-white/5">
                    <?php if(count($pending_list) > 0): ?>
                        <?php foreach($pending_list as $row): 
                            $profile_img = !empty($row['profile_image']) ? "../uploads/profile/".$row['profile_image'] : "../assets/images/default-avatar.png";
                        ?>
                        <tr class="hover:bg-white/[0.01] transition-all">
                            <td class="p-8 flex items-center gap-5">
                                <img src="<?php echo $profile_img; ?>" class="w-14 h-14 rounded-2xl object-cover border border-white/10">
                                <div>
                                    <p class="text-white font-semibold"><?php echo $row['first_name']." ".$row['last_name']; ?></p>
                                    <p class="text-[9px] text-gray-600 font-mono italic">ID: <?php echo $row['username']; ?></p>
                                </div>
                            </td>
                            <td class="p-8">
                                <span class="text-[10px] text-teal-500 font-black block"><?php echo $row['subject_code']; ?></span>
                                <span class="text-sm text-gray-300"><?php echo $row['subject_name']; ?></span>
                            </td>
                            <td class="p-8 text-right">
                                <div class="flex justify-end gap-3">
                                    <a href="?action=approved&request_id=<?php echo $row['request_id']; ?>" class="bg-teal-500 hover:bg-teal-400 text-black text-[10px] font-black px-6 py-2.5 rounded-xl uppercase transition-all shadow-lg shadow-teal-500/20">อนุมัติ</a>
                                    <a href="?action=rejected&request_id=<?php echo $row['request_id']; ?>" onclick="return confirm('ปฏิเสธ?')" class="border border-white/10 text-gray-500 hover:text-red-500 text-[10px] font-black px-6 py-2.5 rounded-xl uppercase transition-all">ปฏิเสธ</a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td class="p-20 text-center text-gray-600 italic text-xs uppercase tracking-widest">ไม่มีคำขอที่ค้างอยู่</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <h3 class="text-gray-600 text-xs font-bold uppercase tracking-[0.3em] mb-4">ประวัติการดำเนินการ (History)</h3>
        <div class="glass-card rounded-[2rem] overflow-hidden opacity-60 hover:opacity-100 transition-opacity">
            <table class="w-full text-left">
                <tbody class="divide-y divide-white/5">
                    <?php if(count($history_list) > 0): ?>
                        <?php foreach($history_list as $row): 
                            $profile_img = !empty($row['profile_image']) ? "../uploads/profile/".$row['profile_image'] : "../assets/images/default-avatar.png";
                        ?>
                        <tr class="bg-black/20">
                            <td class="p-6 flex items-center gap-4">
                                <img src="<?php echo $profile_img; ?>" class="w-10 h-10 rounded-xl object-cover grayscale">
                                <div>
                                    <p class="text-gray-300 text-sm font-medium"><?php echo $row['first_name']." ".$row['last_name']; ?></p>
                                    <p class="text-[9px] text-gray-700 font-mono italic">ID: <?php echo $row['username']; ?></p>
                                </div>
                            </td>
                            <td class="p-6 text-xs text-gray-500">
                                <?php echo $row['subject_name']; ?>
                            </td>
                            <td class="p-6 text-right">
                                <span class="text-[8px] px-3 py-1 rounded-full uppercase font-black <?php echo 'status-'.$row['status']; ?>">
                                    <?php echo $row['status']; ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td class="p-10 text-center text-gray-700 italic text-xs uppercase tracking-widest">ยังไม่มีประวัติการทำรายการ</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>