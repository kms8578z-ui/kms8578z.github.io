<?php
// exec/exec_sidebar.php
include_once('../db_connect.php'); 

$exec_id = $_SESSION['user_id'];
$current_page = basename($_SERVER['PHP_SELF']);

// ดึงข้อมูลผู้บริหารมาแสดง
$side_sql = "SELECT first_name, last_name, profile_image FROM Users WHERE user_id = $exec_id";
$side_res = mysqli_query($conn, $side_sql);
$side_user = mysqli_fetch_assoc($side_res);

// เช็คว่ามีรูปโปรไฟล์หรือไม่
$side_img = !empty($side_user['profile_image']) ? "../uploads/profile/".$side_user['profile_image'] : "../assets/images/default-avatar.png";
?>

<aside class="w-full md:w-64 bg-[#0a0a0a] border-r border-white/5 p-8 flex flex-col gap-10 shrink-0 min-h-screen">
    <div class="text-xl font-bold text-blue-500 italic tracking-tighter">
        Question <span class="text-white">Bank System</span>
    </div>

    <div class="flex items-center gap-3 p-4 bg-white/5 rounded-2xl border border-white/5">
        <img src="<?php echo $side_img; ?>" class="w-10 h-10 rounded-xl object-cover grayscale">
        <div class="overflow-hidden">
            <p class="text-[11px] text-white font-bold truncate"><?php echo $side_user['first_name']; ?></p>
            <p class="text-[9px] text-blue-500 uppercase tracking-widest font-medium">ผู้บริหารระบบ</p>
        </div>
    </div>

    <nav class="flex flex-col gap-2 text-[11px] tracking-wide">
        <p class="text-gray-700 mb-2 text-[9px] uppercase tracking-[0.3em]">เมนูหลัก</p>
        
        <a href="exec_dashboard.php" 
           class="flex items-center gap-3 p-3 rounded-lg transition-all <?php echo ($current_page == 'exec_dashboard.php') ? 'bg-blue-600/10 text-blue-500' : 'text-gray-500 hover:text-white hover:bg-white/5'; ?>">
           <span class="font-medium">📊 ภาพรวมระบบ</span>
        </a>

        <a href="exec_full_report.php" 
           class="flex items-center gap-3 p-3 rounded-lg transition-all <?php echo ($current_page == 'exec_full_report.php') ? 'bg-blue-600/10 text-blue-500' : 'text-gray-500 hover:text-white hover:bg-white/5'; ?>">
           <span class="font-medium">📄 รายงานผลสอบละเอียด</span>
        </a>

        <div class="my-4 border-t border-white/5"></div>
        <p class="text-gray-700 mb-2 text-[9px] uppercase tracking-[0.3em]">บัญชีผู้ใช้</p>

        <a href="exec_profile.php" 
           class="flex items-center gap-3 p-3 rounded-lg transition-all <?php echo ($current_page == 'exec_profile.php') ? 'bg-blue-600/10 text-blue-500' : 'text-gray-500 hover:text-white hover:bg-white/5'; ?>">
           <span class="font-medium">👤 โปรไฟล์ของฉัน</span>
        </a>

        <a href="../logout.php" onclick="return confirm('คุณต้องการออกจากระบบใช่หรือไม่?')"
           class="flex items-center gap-3 p-3 text-red-900 hover:text-red-500 transition-all mt-auto font-medium">
           <span>🚪 Sign Out</span>
        </a>
    </nav>
</aside>