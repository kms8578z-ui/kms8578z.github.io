<?php
include('../db_connect.php');
session_start();
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 1) { header("Location: ../login.php"); exit(); }

$admin_id = $_SESSION['user_id'];
$message = "";

if (isset($_POST['update_password'])) {
    $new_pass = mysqli_real_escape_string($conn, $_POST['new_password']);
    $confirm_pass = mysqli_real_escape_string($conn, $_POST['confirm_password']);
    if ($new_pass === $confirm_pass) {
        mysqli_query($conn, "UPDATE Users SET password_hash = '$new_pass' WHERE user_id = $admin_id");
        $message = "เปลี่ยนรหัสผ่านสำเร็จแล้ว";
    } else {
        $message = "รหัสผ่านไม่ตรงกัน กรุณาลองใหม่";
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Settings | HAYES ADMIN</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@200;300;400&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #050505; color: #e5e7eb; }
        .glass-card { background: rgba(255, 255, 255, 0.02); border: 1px solid rgba(255, 255, 255, 0.05); }
    </style>
</head>
<body class="flex min-h-screen flex-col md:flex-row">
    <?php include('admin_sidebar.php'); ?>
    <main class="flex-1 p-8 md:p-16">
        <header class="mb-12 border-b border-white/5 pb-8">
            <h2 class="text-5xl font-thin italic text-white uppercase tracking-tighter">Settings</h2>
        </header>
        <?php if($message): ?>
            <div class="mb-8 p-4 bg-red-600/10 border border-red-600 text-red-500 text-xs uppercase tracking-widest"><?php echo $message; ?></div>
        <?php endif; ?>
        <div class="max-w-md glass-card p-12">
            <form method="POST" class="space-y-6">
                <div class="space-y-2">
                    <label class="text-gray-600 text-[9px] uppercase tracking-widest">New Password</label>
                    <input type="password" name="new_password" class="w-full bg-black border border-white/10 p-4 text-white outline-none focus:border-red-600 transition" required>
                </div>
                <div class="space-y-2">
                    <label class="text-gray-600 text-[9px] uppercase tracking-widest">Confirm Password</label>
                    <input type="password" name="confirm_password" class="w-full bg-black border border-white/10 p-4 text-white outline-none focus:border-red-600 transition" required>
                </div>
                <button type="submit" name="update_password" class="bg-red-600 hover:bg-red-500 text-white px-10 py-4 text-[10px] uppercase font-bold tracking-widest transition shadow-lg">Update Credentials</button>
            </form>
        </div>
    </main>
</body>
</html>