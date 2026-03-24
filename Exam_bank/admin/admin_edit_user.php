<?php
include('../db_connect.php');
session_start();

if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 1) { header("Location: ../login.php"); exit(); }

$uid = intval($_GET['id']);

// ดึงข้อมูลเดิม
$user_res = mysqli_query($conn, "SELECT * FROM Users WHERE user_id = $uid");
$user = mysqli_fetch_assoc($user_res);

if (!$user) { header("Location: admin_manage_users.php"); exit(); }

// ระบบอัปเดตข้อมูล
if (isset($_POST['update_user'])) {
    $fname = mysqli_real_escape_string($conn, $_POST['first_name']);
    $lname = mysqli_real_escape_string($conn, $_POST['last_name']);
    $role  = $_POST['role_id'];
    $dept  = $_POST['dept_id'];
    $pass  = $_POST['password'];

    // อัปเดตข้อมูลพื้นฐานก่อน
    $sql = "UPDATE Users SET first_name='$fname', last_name='$lname', role_id=$role, dept_id=$dept WHERE user_id=$uid";
    mysqli_query($conn, $sql);

    // ถ้ามีการกรอกรหัสผ่านใหม่เข้ามา ให้ทำการ Hash และอัปเดต
    if (!empty($pass)) {
        $hashed_pass = password_hash($pass, PASSWORD_DEFAULT);
        mysqli_query($conn, "UPDATE Users SET password_hash='$hashed_pass' WHERE user_id=$uid");
    }

    header("Location: admin_manage_users.php?msg=updated");
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Edit User | HAYES ADMIN</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@200;300;400&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #050505; color: #e5e7eb; }
        .glass-card { background: rgba(255, 255, 255, 0.02); border: 1px solid rgba(255, 255, 255, 0.05); }
    </style>
</head>
<body class="flex min-h-screen">
    <?php include('admin_sidebar.php'); ?>
    
    <main class="flex-1 p-8 md:p-16 flex items-center justify-center">
        <div class="glass-card w-full max-w-2xl p-12 relative">
            <a href="admin_manage_users.php" class="absolute top-8 left-8 text-gray-600 hover:text-white text-[10px] uppercase tracking-[0.2em] transition">← Back to list</a>
            
            <header class="mb-12 text-center">
                <h2 class="text-4xl font-thin italic text-white uppercase tracking-widest">Edit Account</h2>
                <p class="text-teal-500 text-[10px] mt-2 tracking-[0.4em] uppercase font-bold">User ID: <?php echo $user['username']; ?></p>
            </header>

            <form method="POST" class="grid grid-cols-2 gap-8">
                <div class="col-span-1">
                    <label class="text-[9px] text-gray-500 uppercase mb-2 block font-bold tracking-widest">First Name</label>
                    <input type="text" name="first_name" value="<?php echo $user['first_name']; ?>" class="w-full bg-black border border-white/10 p-4 text-white outline-none focus:border-teal-500" required>
                </div>
                <div class="col-span-1">
                    <label class="text-[9px] text-gray-500 uppercase mb-2 block font-bold tracking-widest">Last Name</label>
                    <input type="text" name="last_name" value="<?php echo $user['last_name']; ?>" class="w-full bg-black border border-white/10 p-4 text-white outline-none focus:border-teal-500" required>
                </div>
                
                <div class="col-span-1">
                    <label class="text-[9px] text-gray-500 uppercase mb-2 block font-bold tracking-widest">Role</label>
                    <select name="role_id" class="w-full bg-black border border-white/10 p-4 text-white outline-none focus:border-teal-500" required>
                        <?php
                        $roles = mysqli_query($conn, "SELECT * FROM Roles");
                        while($r = mysqli_fetch_assoc($roles)) {
                            $sel = ($r['role_id'] == $user['role_id']) ? "selected" : "";
                            echo "<option value='{$r['role_id']}' $sel>{$r['role_name']}</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="col-span-1">
                    <label class="text-[9px] text-gray-500 uppercase mb-2 block font-bold tracking-widest">Department</label>
                    <select name="dept_id" class="w-full bg-black border border-white/10 p-4 text-white outline-none focus:border-teal-500" required>
                        <?php
                        $depts = mysqli_query($conn, "SELECT * FROM Departments");
                        while($d = mysqli_fetch_assoc($depts)) {
                            $sel = ($d['dept_id'] == $user['dept_id']) ? "selected" : "";
                            echo "<option value='{$d['dept_id']}' $sel>{$d['dept_name']}</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="col-span-2 bg-white/[0.03] p-6 border border-white/5">
                    <label class="text-[9px] text-teal-500 uppercase mb-2 block font-bold tracking-widest">Change Password (Leave blank if no change)</label>
                    <input type="password" name="password" placeholder="NEW PASSWORD" class="w-full bg-black border border-white/10 p-4 text-white outline-none focus:border-teal-500">
                </div>

                <div class="col-span-2 pt-4">
                    <button type="submit" name="update_user" class="w-full bg-white text-black py-4 text-[11px] font-bold uppercase tracking-[0.3em] hover:bg-teal-500 hover:text-white transition">Update Profile</button>
                </div>
            </form>
        </div>
    </main>
</body>
</html>