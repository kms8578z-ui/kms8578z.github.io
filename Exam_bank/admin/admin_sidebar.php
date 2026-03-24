<?php
// admin/admin_sidebar.php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<aside class="w-64 border-r border-white/10 flex flex-col py-8 shadow-2xl shrink-0">
    <div class="px-8 mb-12 text-center">
        <h1 class="text-white text-2xl font-extralight tracking-[0.3em] uppercase">Question Bank System</h1>
        <p class="text-[9px] text-gray-600 tracking-widest mt-1 uppercase">Admin Panel</p>
    </div>
    
    <nav class="flex-1 px-4 space-y-2">
        <a href="admin_dashboard.php" class="flex items-center px-6 py-4 text-[10px] uppercase tracking-[0.2em] transition <?php echo ($current_page == 'admin_dashboard.php') ? 'text-[#4a7c8c] border-right-2 border-[#4a7c8c] bg-white/5' : 'text-gray-400 hover:text-white hover:bg-white/5'; ?>">
            Dashboard
        </a>
        <a href="admin_manage_users.php" class="flex items-center px-6 py-4 text-[10px] uppercase tracking-[0.2em] transition <?php echo ($current_page == 'admin_manage_users.php') ? 'text-[#4a7c8c] border-right-2 border-[#4a7c8c] bg-white/5' : 'text-gray-400 hover:text-white hover:bg-white/5'; ?>">
            Manage Users
        </a>
        <a href="admin_manage_departments.php" class="flex items-center px-6 py-4 text-[10px] uppercase tracking-[0.2em] transition <?php echo ($current_page == 'admin_manage_departments.php') ? 'text-[#4a7c8c] border-right-2 border-[#4a7c8c] bg-white/5' : 'text-gray-400 hover:text-white hover:bg-white/5'; ?>">
            Departments
        </a>
        <a href="admin_settings.php" class="flex items-center px-6 py-4 text-[10px] uppercase tracking-[0.2em] transition <?php echo ($current_page == 'admin_settings.php') ? 'text-[#4a7c8c] border-right-2 border-[#4a7c8c] bg-white/5' : 'text-gray-400 hover:text-white hover:bg-white/5'; ?>">
            System Settings
        </a>
    </nav>

    <div class="px-8 mt-auto">
        <a href="../logout.php" class="text-red-900 hover:text-red-500 text-[10px] uppercase tracking-widest transition">Sign Out</a>
    </div>
</aside>