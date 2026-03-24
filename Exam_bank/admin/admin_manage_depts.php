<?php
// admin/admin_manage_depts.php
include('../db_connect.php');
session_start();

// ตรวจสอบสิทธิ์ Admin
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 1) {
    header("Location: ../login.php");
    exit();
}

// --- ฟังก์ชัน: เพิ่มหรือแก้ไขแผนก (Save/Update) ---
if (isset($_POST['save_dept'])) {
    $name = mysqli_real_escape_string($conn, $_POST['dept_name']);
    if (!empty($_POST['dept_id'])) {
        // อัปเดตข้อมูลเดิม
        $id = intval($_POST['dept_id']);
        mysqli_query($conn, "UPDATE Departments SET dept_name = '$name' WHERE dept_id = $id");
    } else {
        // เพิ่มข้อมูลใหม่
        mysqli_query($conn, "INSERT INTO Departments (dept_name) VALUES ('$name')");
    }
    header("Location: admin_manage_depts.php");
    exit();
}

// --- ฟังก์ชัน: ลบแผนก (Delete) ---
if (isset($_GET['delete_id'])) {
    $id = intval($_GET['delete_id']);
    mysqli_query($conn, "DELETE FROM Departments WHERE dept_id = $id");
    header("Location: admin_manage_depts.php");
    exit();
}

// --- ดึงข้อมูลกรณีจะแก้ไข (Fetch for Edit) ---
$edit_data = ['dept_id' => '', 'dept_name' => ''];
if (isset($_GET['edit_id'])) {
    $id = intval($_GET['edit_id']);
    $res = mysqli_query($conn, "SELECT * FROM Departments WHERE dept_id = $id");
    if ($row = mysqli_fetch_assoc($res)) {
        $edit_data = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Manage Depts | HAYES ADMIN</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@200;300;400&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #050505; color: #e5e7eb; }
        .glass-card { background: rgba(255, 255, 255, 0.02); border: 1px solid rgba(255, 255, 255, 0.05); }
        input { background: #000 !important; border: 1px solid rgba(255,255,255,0.1) !important; }
        input:focus { border-color: #ef4444 !important; }
    </style>
</head>
<body class="flex min-h-screen flex-col md:flex-row">

    <?php include('admin_sidebar.php'); ?>

    <main class="flex-1 p-8 md:p-16 overflow-y-auto">
        <div class="max-w-4xl mx-auto">
            
            <header class="flex justify-between items-end mb-12 border-b border-white/5 pb-8">
                <div>
                    <h2 class="text-5xl font-thin italic text-white uppercase tracking-tighter">Depts</h2>
                    <p class="text-gray-600 text-[10px] uppercase tracking-[0.2em] mt-4">จัดการแผนกวิชาและโครงสร้างองค์กร</p>
                </div>
                <?php if ($edit_data['dept_id']): ?>
                    <a href="admin_manage_depts.php" class="text-xs text-red-500 uppercase tracking-widest font-bold border-b border-red-500 pb-1 hover:text-white transition">ยกเลิกการแก้ไข</a>
                <?php endif; ?>
            </header>

            <form method="POST" class="glass-card p-8 mb-12 border-l-4 border-red-600 shadow-2xl">
                <div class="flex flex-col md:flex-row gap-4">
                    <input type="hidden" name="dept_id" value="<?php echo $edit_data['dept_id']; ?>">
                    <input type="text" name="dept_name" 
                           value="<?php echo $edit_data['dept_name']; ?>" 
                           placeholder="ระบุชื่อแผนกวิชา..." 
                           class="flex-1 p-4 text-white text-sm outline-none transition" required>
                    
                    <button type="submit" name="save_dept" 
                            class="bg-red-600 hover:bg-red-500 text-white px-10 py-4 text-[10px] font-bold uppercase tracking-widest transition">
                        <?php echo $edit_data['dept_id'] ? 'Update Dept' : 'Add New Dept'; ?>
                    </button>
                </div>
            </form>

            <div class="glass-card overflow-hidden">
                <div class="bg-white/5 px-8 py-4 border-b border-white/5">
                    <p class="text-[9px] uppercase tracking-[0.3em] text-gray-500 font-bold">Department List</p>
                </div>
                <div class="divide-y divide-white/5">
                    <?php
                    $res = mysqli_query($conn, "SELECT * FROM Departments ORDER BY dept_id DESC");
                    if (mysqli_num_rows($res) > 0):
                        while($row = mysqli_fetch_assoc($res)):
                    ?>
                    <div class="p-8 flex justify-between items-center hover:bg-red-600/[0.03] transition group">
                        <div class="flex items-center gap-6">
                            <span class="text-gray-800 font-mono text-xs italic">#<?php echo $row['dept_id']; ?></span>
                            <span class="text-white font-light text-lg uppercase tracking-widest"><?php echo $row