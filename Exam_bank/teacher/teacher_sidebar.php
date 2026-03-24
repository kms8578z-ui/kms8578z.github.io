<?php
// teacher/teacher_sidebar.php
include_once('../db_connect.php');

// ไม่ใช้ session_start() ที่นี่ เพราะไฟล์หน้าหลักเรียกใช้ไปแล้ว
$teacher_id = $_SESSION['user_id'];
$current_page = basename($_SERVER['PHP_SELF']);

// ดึงข้อมูลอาจารย์มาแสดงใน Sidebar (ชื่อคอลัมน์ profile_image ตามระบบหัวหน้า)
$side_sql = "SELECT first_name, last_name, profile_image FROM Users WHERE user_id = $teacher_id";
$side_res = mysqli_query($conn, $side_sql);
$side_user = mysqli_fetch_assoc($side_res);

$side_img = !empty($side_user['profile_image']) ? "../uploads/profile/".$side_user['profile_image'] : "../assets/images/default-avatar.png";

// นับจำนวนคำขอที่ค้างอยู่
$count_sql = "SELECT COUNT(r.request_id) as total FROM Exam_Requests r JOIN Subjects s ON r.subject_id = s.subject_id WHERE s.teacher_id = $teacher_id AND r.status = 'pending'";
$count_res = mysqli_query($conn, $count_sql);
$pending_count = ($count_res) ? mysqli_fetch_assoc($count_res)['total'] : 0;
?>

<aside class="w-64 border-r border-white/10 flex flex-col p-8 hidden md:flex min-h-screen bg-[#050505] shrink-0">
    <div class="mb-10">
        <h1 class="text-2xl font-bold tracking-tighter italic text-white uppercase">
        Question <span class="text-teal-500 font-light">Bank System</span>
        </h1>
    </div>

    <div class="flex items-center gap-3 mb-10 p-3 bg-white/5 rounded-2xl border border-white/5">
        <img src="<?php echo $side_img; ?>" class="w-10 h-10 rounded-full object-cover border border-teal-500/50">
        <div class="overflow-hidden">
            <p class="text-[11px] text-white font-bold truncate"><?php echo $side_user['first_name']; ?></p>
            <p class="text-[9px] text-teal-500 uppercase tracking-widest font-black">Teacher</p>
        </div>
    </div>

    <nav class="flex flex-col gap-6 text-[12px] uppercase tracking-[0.2em] font-medium text-gray-500">
        <p class="text-[9px] text-gray-700 mb-[-10px] tracking-widest">เมนูหลัก</p>
        <a href="teacher_dashboard.php" class="hover:text-white transition <?php echo $current_page == 'teacher_dashboard.php' ? 'text-white' : ''; ?>">
            หน้าแรก (Dashboard)
        </a>
        <a href="approve_exam_requests.php" class="flex justify-between items-center hover:text-white transition <?php echo $current_page == 'approve_exam_requests.php' ? 'text-white' : ''; ?>">
            อนุมัติสิทธิ์เข้าสอบ
            <?php if($pending_count > 0): ?>
                <span class="bg-teal-500 text-black text-[9px] px-2 py-0.5 rounded-full font-black"><?php echo $pending_count; ?></span>
            <?php endif; ?>
        </a>
        <a href="teacher_manage_subjects.php" class="hover:text-white transition <?php echo $current_page == 'teacher_manage_subjects.php' ? 'text-white' : ''; ?>">
            จัดการรายวิชา
        </a>

        <div class="my-2 border-t border-white/5"></div>
        <p class="text-[9px] text-gray-700 mb-[-10px] tracking-widest">คลังข้อสอบ</p>

        <a href="teacher_add_question.php" class="hover:text-white transition <?php echo $current_page == 'teacher_add_question.php' ? 'text-white' : ''; ?>">
            เพิ่มข้อสอบใหม่
        </a>
        <a href="teacher_edit_questions.php" class="hover:text-white transition <?php echo $current_page == 'teacher_edit_questions.php' ? 'text-white' : ''; ?>">
            คลังข้อสอบทั้งหมด
        </a>

        <div class="my-2 border-t border-white/5"></div>
        <p class="text-[9px] text-gray-700 mb-[-10px] tracking-widest">รายงานและข้อมูล</p>

        <a href="teacher_view_results.php" class="hover:text-white transition <?php echo $current_page == 'teacher_view_results.php' ? 'text-white' : ''; ?>">
            ผลการสอบของนักเรียน
        </a>

        <div class="mt-auto pt-10 border-t border-white/5">
            <a href="teacher_edit_profile.php" class="hover:text-teal-400 transition flex items-center gap-2 <?php echo $current_page == 'teacher_edit_profile.php' ? 'text-teal-500 font-bold' : ''; ?>">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                จัดการโปรไฟล์
            </a>
            <a href="../logout.php" class="text-red-900 hover:text-red-500 transition mt-4 block">Sign Out</a>
        </div>
    </nav>
</aside>