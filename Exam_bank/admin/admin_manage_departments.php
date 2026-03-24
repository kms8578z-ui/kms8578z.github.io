<?php
// admin/admin_manage_departments.php
include('../db_connect.php');
session_start();

// ตรวจสอบสิทธิ์ Admin
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 1) {
    header("Location: ../login.php");
    exit();
}

// --- 1. ฟังก์ชัน: เพิ่มแผนกใหม่ ---
if (isset($_POST['add_dept'])) {
    $dept_name = mysqli_real_escape_string($conn, $_POST['dept_name']);
    if (!empty($dept_name)) {
        mysqli_query($conn, "INSERT INTO Departments (dept_name) VALUES ('$dept_name')");
    }
    header("Location: admin_manage_departments.php");
    exit();
}

// --- 2. ฟังก์ชัน: แก้ไขชื่อแผนก ---
if (isset($_POST['update_dept'])) {
    $dept_id = intval($_POST['dept_id']);
    $dept_name = mysqli_real_escape_string($conn, $_POST['dept_name']);
    mysqli_query($conn, "UPDATE Departments SET dept_name = '$dept_name' WHERE dept_id = $dept_id");
    header("Location: admin_manage_departments.php");
    exit();
}

// --- 3. ฟังก์ชัน: ลบแผนก ---
if (isset($_GET['delete_id'])) {
    $dept_id = intval($_GET['delete_id']);
    mysqli_query($conn, "DELETE FROM Departments WHERE dept_id = $dept_id");
    header("Location: admin_manage_departments.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Departments | HAYES ADMIN</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@200;300;400&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #050505; color: #e5e7eb; }
        .glass-card { background: rgba(255, 255, 255, 0.02); border: 1px solid rgba(255, 255, 255, 0.05); }
        input { background: #000 !important; border: 1px solid rgba(255,255,255,0.1) !important; }
        input:focus { border-color: #ef4444 !important; }
    </style>
</head>
<body class="min-h-screen flex flex-col md:flex-row">

    <?php include('admin_sidebar.php'); ?>

    <main class="flex-1 p-8 md:p-16 overflow-y-auto">
        <div class="max-w-4xl mx-auto">
            
            <header class="flex justify-between items-end mb-12 border-b border-white/5 pb-8">
                <div>
                    <h2 class="text-5xl font-thin italic text-white uppercase tracking-tighter">Depts</h2>
                    <p class="text-gray-600 text-[10px] uppercase tracking-[0.2em] mt-4">Department Management System</p>
                </div>
            </header>

            <form method="POST" class="glass-card p-8 mb-12 border-l-4 border-red-600 shadow-2xl">
                <p class="text-[9px] uppercase tracking-[0.3em] text-gray-500 mb-4 font-bold">Create New Entry</p>
                <div class="flex flex-col md:flex-row gap-4">
                    <input type="text" name="dept_name" placeholder="ชื่อแผนกวิชา" 
                           class="flex-1 p-4 text-white text-sm outline-none transition" required>
                    <button type="submit" name="add_dept" 
                            class="bg-red-600 hover:bg-red-500 text-white px-10 py-4 text-[10px] font-bold uppercase tracking-widest transition shadow-lg">
                        Add Department
                    </button>
                </div>
            </form>

            <div class="glass-card overflow-hidden">
                <div class="bg-white/5 px-8 py-4 border-b border-white/5">
                    <p class="text-[9px] uppercase tracking-[0.3em] text-gray-500 font-bold">Database Records</p>
                </div>
                <div class="divide-y divide-white/5">
                    <?php
                    $res = mysqli_query($conn, "SELECT * FROM Departments ORDER BY dept_id DESC");
                    while($row = mysqli_fetch_assoc($res)): 
                    ?>
                    <div class="p-8 flex justify-between items-center hover:bg-red-600/[0.03] transition group">
                        <div class="flex-1">
                            <div id="view-<?php echo $row['dept_id']; ?>" class="flex items-center gap-6">
                                <span class="text-gray-800 font-mono text-xs italic">#<?php echo $row['dept_id']; ?></span>
                                <span class="text-white font-light text-lg uppercase tracking-widest"><?php echo $row['dept_name']; ?></span>
                            </div>

                            <form id="edit-form-<?php echo $row['dept_id']; ?>" method="POST" class="hidden flex gap-4 pr-8">
                                <input type="hidden" name="dept_id" value="<?php echo $row['dept_id']; ?>">
                                <input type="text" name="dept_name" value="<?php echo $row['dept_name']; ?>" 
                                       class="flex-1 p-2 text-white text-sm outline-none border-b border-red-500 bg-transparent">
                                <button type="submit" name="update_dept" class="text-red-500 text-[10px] uppercase font-bold tracking-widest">Save</button>
                                <button type="button" onclick="toggleEdit(<?php echo $row['dept_id']; ?>)" class="text-gray-500 text-[10px] uppercase font-bold tracking-widest">Cancel</button>
                            </form>
                        </div>

                        <div id="actions-<?php echo $row['dept_id']; ?>" class="flex items-center gap-8">
                            <button onclick="toggleEdit(<?php echo $row['dept_id']; ?>)" 
                                    class="text-gray-500 hover:text-white text-[10px] uppercase font-bold tracking-widest transition">
                                Edit
                            </button>
                            <a href="?delete_id=<?php echo $row['dept_id']; ?>" 
                               onclick="return confirm('ยืนยันการลบแผนกวิชานี้?')" 
                               class="text-red-900 hover:text-red-500 text-[10px] uppercase font-bold tracking-widest transition">
                                Delete
                            </a>
                        </div>
                    </div>
                    <?php endwhile; ?> 
                </div>
            </div>
        </div>
    </main>

    <script>
        function toggleEdit(id) {
            const viewDiv = document.getElementById('view-' + id);
            const actionDiv = document.getElementById('actions-' + id);
            const editForm = document.getElementById('edit-form-' + id);
            
            viewDiv.classList.toggle('hidden');
            actionDiv.classList.toggle('hidden');
            editForm.classList.toggle('hidden');
        }
    </script>
</body>
</html>