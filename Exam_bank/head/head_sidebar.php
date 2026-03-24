<?php
// head/head_sidebar.php
$dept_id = $_SESSION['dept_id'];
// นับจำนวนอาจารย์ที่รออนุมัติ
$pending_sql = "SELECT COUNT(*) as total FROM users WHERE role_id = 2 AND dept_id = $dept_id AND is_approved_by_head = 0";
$pending_count = mysqli_fetch_assoc(mysqli_query($conn, $pending_sql))['total'];
?>
<aside class="w-64 border-r border-white/10 flex flex-col p-8 hidden md:flex min-h-screen">
    <div class="mb-12">
        <h1 class="text-2xl font-bold tracking-tighter italic text-white uppercase">Question <span class="text-blue-500">Bank System</span></h1>
    </div>
    <nav class="flex flex-col gap-6 text-[11px] uppercase tracking-[0.2em] text-gray-500 font-bold">
        <a href="head_dashboard.php" class="hover:text-white transition <?php echo basename($_SERVER['PHP_SELF']) == 'head_dashboard.php' ? 'text-white' : ''; ?>">Dashboard</a>
        
        <a href="head_approve_teachers.php" class="flex justify-between items-center hover:text-white transition <?php echo basename($_SERVER['PHP_SELF']) == 'head_approve_teachers.php' ? 'text-white' : ''; ?>">
            อนุมัติอาจารย์ 
            <?php if($pending_count > 0): ?>
                <span class="bg-blue-600 text-white text-[9px] px-2 py-0.5 rounded-full"><?php echo $pending_count; ?></span>
            <?php endif; ?>
        </a>
        <a href="head_teacher_reports.php" class="hover:text-white transition <?php echo basename($_SERVER['PHP_SELF']) == 'head_teacher_reports.php' ? 'text-white' : ''; ?>">
    สรุปภาระงานอาจารย์
        </a>
        <a href="head_reports.php" class="hover:text-white transition <?php echo basename($_SERVER['PHP_SELF']) == 'head_reports.php' ? 'text-white' : ''; ?>">รายงานผลสอบสาขา</a>
        
        <div class="my-4 border-t border-white/5"></div>
        
        <a href="head_edit_profile.php" class="hover:text-white transition <?php echo basename($_SERVER['PHP_SELF']) == 'head_edit_profile.php' ? 'text-white' : ''; ?>">แก้ไขข้อมูลส่วนตัว</a>
        
        <a href="../logout.php" class="mt-20 text-red-500 hover:text-red-400 transition">Sign Out</a>
    </nav>
</aside>