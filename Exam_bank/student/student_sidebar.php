<?php
// student/student_sidebar.php
$current_page = basename($_SERVER['PHP_SELF']);

// ดึงข้อมูลรูปภาพและชื่อเพื่อแสดงผลที่แถบเมนูด้านล่าง
$u_id = $_SESSION['user_id'];
$side_res = mysqli_query($conn, "SELECT first_name, profile_image FROM Users WHERE user_id = $u_id");
$side_data = mysqli_fetch_assoc($side_res);
?>

<aside class="w-64 bg-[#0a0a0a] border-r border-white/5 flex flex-col sticky h-screen top-0 shrink-0 z-50">
    
    <div class="p-8 mb-4">
        <h1 class="text-xl font-bold text-white tracking-tighter">
        Question <span class="text-teal-500">Bank System</span>
        </h1>
        <p class="text-[10px] text-gray-500 uppercase tracking-widest mt-1">ระบบคลังข้อสอบออนไลน์</p>
    </div>

    <nav class="flex-1 px-4 space-y-1">
        
        <a href="student_dashboard.php" 
           class="flex items-center px-6 py-4 rounded-sm transition-all <?php echo ($current_page == 'student_dashboard.php') ? 'bg-teal-500/10 text-teal-500' : 'text-gray-400 hover:bg-white/5 hover:text-white'; ?>">
            <span class="text-sm font-light">หน้าแรก / ภาพรวม</span>
        </a>

        <a href="available_exams.php" 
           class="flex items-center px-6 py-4 rounded-sm transition-all <?php echo ($current_page == 'available_exams.php' || $current_page == 'take_exam.php') ? 'bg-teal-500/10 text-teal-500' : 'text-gray-400 hover:bg-white/5 hover:text-white'; ?>">
            <span class="text-sm font-light">รายชื่อวิชาที่เปิดสอบ</span>
        </a>

        <a href="my_results.php" 
           class="flex items-center px-6 py-4 rounded-sm transition-all <?php echo ($current_page == 'my_results.php') ? 'bg-teal-500/10 text-teal-500' : 'text-gray-400 hover:bg-white/5 hover:text-white'; ?>">
            <span class="text-sm font-light">ประวัติการสอบของฉัน</span>
        </a>

        <a href="student_profile.php" 
           class="flex items-center px-6 py-4 rounded-sm transition-all <?php echo ($current_page == 'student_profile.php') ? 'bg-teal-500/10 text-teal-500' : 'text-gray-400 hover:bg-white/5 hover:text-white'; ?>">
            <span class="text-sm font-light">ข้อมูลส่วนตัว</span>
        </a>

    </nav>

    <div class="p-6 border-t border-white/5 bg-black/40">
        <div class="flex items-center gap-3 mb-6">
            <div class="w-10 h-10 rounded-full bg-teal-500/10 border border-teal-500/20 overflow-hidden flex items-center justify-center">
                <?php if(!empty($side_data['profile_image'])): ?>
                    <img src="../uploads/profile/<?php echo $side_data['profile_image']; ?>" class="w-full h-full object-cover">
                <?php else: ?>
                    <span class="text-xs text-teal-500 font-bold"><?php echo mb_substr($side_data['first_name'], 0, 1, 'UTF-8'); ?></span>
                <?php endif; ?>
            </div>
            
            <div class="flex-1 overflow-hidden">
                <p class="text-[11px] text-white font-medium truncate"><?php echo $_SESSION['username']; ?></p>
                <a href="edit_profile.php" class="text-[9px] text-teal-600 hover:text-teal-400 transition block mt-0.5">
                    ⚙️ แก้ไขข้อมูลส่วนตัว
                </a>
            </div>
        </div>
        
        <a href="../logout.php" 
           class="block w-full border border-red-900/30 text-red-700 hover:bg-red-900/10 hover:text-red-500 text-[10px] font-bold py-2.5 text-center transition-all">
            ออกจากระบบ
        </a>
    </div>

</aside>