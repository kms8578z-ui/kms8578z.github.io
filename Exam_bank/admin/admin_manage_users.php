<?php
include('../db_connect.php');
session_start();

// ตรวจสอบสิทธิ์ Admin (Role 1)
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 1) { 
    header("Location: ../login.php"); 
    exit(); 
}

// ระบบเพิ่มผู้ใช้ใหม่
if (isset($_POST['add_user'])) {
    $fname = mysqli_real_escape_string($conn, $_POST['first_name']);
    $lname = mysqli_real_escape_string($conn, $_POST['last_name']);
    $uname = mysqli_real_escape_string($conn, $_POST['username']);
    $pass  = $_POST['password']; // รับรหัสผ่าน
    $role  = $_POST['role_id'];
    $dept  = $_POST['dept_id'];

    // เข้ารหัสผ่านก่อนบันทึกเพื่อความปลอดภัย (สอดคล้องกับ login.php ตัวใหม่)
    $hashed_pass = password_hash($pass, PASSWORD_DEFAULT);

    $sql = "INSERT INTO Users (username, password_hash, first_name, last_name, role_id, dept_id, is_active, is_approved_by_head) 
            VALUES ('$uname', '$hashed_pass', '$fname', '$lname', $role, $dept, 1, 1)";
    
    if(mysqli_query($conn, $sql)) {
        header("Location: admin_manage_users.php?msg=success");
    } else {
        $error = "เกิดข้อผิดพลาด: " . mysqli_error($conn);
    }
}

// ระบบลบผู้ใช้
if (isset($_GET['delete_id'])) {
    $uid = intval($_GET['delete_id']);
    // ห้ามลบตัวเอง
    if ($uid != $_SESSION['user_id']) {
        mysqli_query($conn, "DELETE FROM Users WHERE user_id = $uid");
    }
    header("Location: admin_manage_users.php");
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Users Management | HAYES ADMIN</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@200;300;400&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #050505; color: #e5e7eb; }
        .glass-card { background: rgba(255, 255, 255, 0.02); border: 1px solid rgba(255, 255, 255, 0.05); }
        select option { background: #111; color: white; }
    </style>
</head>
<body class="flex min-h-screen flex-col md:flex-row">
    <?php include('admin_sidebar.php'); ?>
    
    <main class="flex-1 p-8 md:p-16 overflow-y-auto">
        <header class="flex justify-between items-end mb-12 border-b border-white/5 pb-8">
            <div>
                <h2 class="text-5xl font-thin italic text-white uppercase tracking-tighter">Users</h2>
                <p class="text-gray-500 text-[10px] uppercase tracking-[0.3em] mt-2">จัดการบัญชีผู้ใช้งานและสิทธิ์การเข้าถึง</p>
            </div>
            <button onclick="document.getElementById('addModal').classList.remove('hidden')" class="bg-teal-600 hover:bg-teal-500 text-white px-8 py-4 text-[10px] font-bold uppercase tracking-widest transition shadow-lg">Add New Account</button>
        </header>

        <div class="glass-card overflow-hidden">
            <table class="w-full text-left border-collapse">
                <thead class="bg-white/5 text-[9px] uppercase tracking-[0.2em] text-gray-500">
                    <tr>
                        <th class="p-6">User Details</th>
                        <th class="p-6">Department</th>
                        <th class="p-6">Role</th>
                        <th class="p-6 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5 text-xs">
                    <?php
                    $sql = "SELECT u.*, r.role_name, d.dept_name 
                            FROM Users u 
                            LEFT JOIN Roles r ON u.role_id = r.role_id 
                            LEFT JOIN Departments d ON u.dept_id = d.dept_id
                            ORDER BY u.user_id DESC";
                    $res = mysqli_query($conn, $sql);
                    while($row = mysqli_fetch_assoc($res)): ?>
                    <tr class="hover:bg-white/[0.02] transition">
                        <td class="p-6">
                            <span class="text-white font-light text-base"><?php echo $row['first_name']." ".$row['last_name']; ?></span>
                            <br><span class="text-gray-600 text-[10px] font-mono tracking-widest uppercase">ID: <?php echo $row['username']; ?></span>
                        </td>
                        <td class="p-6">
                            <span class="text-gray-400"><?php echo $row['dept_name'] ?? 'ไม่ระบุ'; ?></span>
                        </td>
                        <td class="p-6">
                            <span class="bg-white/5 border border-white/10 px-3 py-1 text-[9px] uppercase tracking-tighter text-teal-500">
                                <?php echo $row['role_name']; ?>
                            </span>
                        </td>
                        <td class="p-6 text-right space-x-6">
                            <a href="admin_edit_user.php?id=<?php echo $row['user_id']; ?>" class="text-gray-500 hover:text-white uppercase text-[9px] tracking-widest transition border-b border-transparent hover:border-white pb-1">Edit</a>
                            <?php if($row['user_id'] != $_SESSION['user_id']): ?>
                                <a href="?delete_id=<?php echo $row['user_id']; ?>" onclick="return confirm('คุณแน่ใจหรือไม่ที่จะลบบัญชีนี้?')" class="text-red-900 hover:text-red-500 uppercase text-[9px] tracking-widest transition">Delete</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </main>

    <div id="addModal" class="fixed inset-0 bg-black/95 backdrop-blur-md flex items-center justify-center hidden p-4 z-50">
        <div class="glass-card w-full max-w-md p-10 border-t-4 border-teal-500">
            <h3 class="text-white text-xl font-extralight uppercase tracking-widest mb-8 border-b border-white/10 pb-4">Create New Account</h3>
            <form method="POST" class="space-y-5 text-sm">
                <div class="flex gap-4">
                    <div class="w-1/2">
                        <label class="text-[9px] text-gray-500 uppercase mb-1 block">First Name</label>
                        <input type="text" name="first_name" class="w-full bg-black border border-white/10 p-3 text-white outline-none focus:border-teal-500" required>
                    </div>
                    <div class="w-1/2">
                        <label class="text-[9px] text-gray-500 uppercase mb-1 block">Last Name</label>
                        <input type="text" name="last_name" class="w-full bg-black border border-white/10 p-3 text-white outline-none focus:border-teal-500" required>
                    </div>
                </div>
                <div>
                    <label class="text-[9px] text-gray-500 uppercase mb-1 block">Username</label>
                    <input type="text" name="username" class="w-full bg-black border border-white/10 p-3 text-white outline-none focus:border-teal-500" required>
                </div>
                <div>
                    <label class="text-[9px] text-gray-500 uppercase mb-1 block">Password</label>
                    <input type="password" name="password" class="w-full bg-black border border-white/10 p-3 text-white outline-none focus:border-teal-500" required>
                </div>
                <div class="flex gap-4">
                    <div class="w-1/2">
                        <label class="text-[9px] text-gray-500 uppercase mb-1 block">Role</label>
                        <select name="role_id" class="w-full bg-black border border-white/10 p-3 text-white outline-none focus:border-teal-500" required>
                            <?php
                            $roles = mysqli_query($conn, "SELECT * FROM Roles");
                            while($r = mysqli_fetch_assoc($roles)) echo "<option value='{$r['role_id']}'>{$r['role_name']}</option>";
                            ?>
                        </select>
                    </div>
                    <div class="w-1/2">
                        <label class="text-[9px] text-gray-500 uppercase mb-1 block">Department</label>
                        <select name="dept_id" class="w-full bg-black border border-white/10 p-3 text-white outline-none focus:border-teal-500" required>
                            <?php
                            $depts = mysqli_query($conn, "SELECT * FROM Departments");
                            while($d = mysqli_fetch_assoc($depts)) echo "<option value='{$d['dept_id']}'>{$d['dept_name']}</option>";
                            ?>
                        </select>
                    </div>
                </div>
                <div class="flex gap-4 pt-6">
                    <button type="submit" name="add_user" class="flex-1 bg-teal-600 py-3 text-white uppercase text-[10px] tracking-widest font-bold hover:bg-teal-500 transition">Save Account</button>
                    <button type="button" onclick="document.getElementById('addModal').classList.add('hidden')" class="flex-1 border border-white/10 py-3 text-gray-500 uppercase text-[10px] tracking-widest hover:text-white transition">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>