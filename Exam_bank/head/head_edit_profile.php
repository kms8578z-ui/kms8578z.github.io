<?php
// head/head_edit_profile.php
include('../db_connect.php');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 4) {
    header("Location: ../login.php"); exit();
}

$user_id = $_SESSION['user_id'];
$success = "";
$error = "";

// ดึงข้อมูลปัจจุบัน
$user_query = mysqli_query($conn, "SELECT * FROM users WHERE user_id = $user_id");
$user = mysqli_fetch_assoc($user_query);

if (isset($_POST['update_profile'])) {
    $first_name = mysqli_real_escape_string($conn, $_POST['first_name']);
    $last_name = mysqli_real_escape_string($conn, $_POST['last_name']);
    $new_password = $_POST['new_password'];

    // อัปเดตชื่อ-นามสกุล
    $update_sql = "UPDATE users SET first_name = '$first_name', last_name = '$last_name' WHERE user_id = $user_id";
    
    if (mysqli_query($conn, $update_sql)) {
        $_SESSION['full_name'] = $first_name . " " . $last_name; // อัปเดตชื่อใน Session ทันที
        $success = "อัปเดตข้อมูลส่วนตัวเรียบร้อยแล้ว";
        
        // ถ้ามีการกรอกรหัสผ่านใหม่
        if (!empty($new_password)) {
            $hashed_pass = password_hash($new_password, PASSWORD_DEFAULT);
            mysqli_query($conn, "UPDATE users SET password_hash = '$hashed_pass' WHERE user_id = $user_id");
            $success .= " และเปลี่ยนรหัสผ่านใหม่สำเร็จ";
        }
    } else {
        $error = "เกิดข้อผิดพลาดในการบันทึกข้อมูล";
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Edit Profile | HAYES</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@200;300;400&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #050505; color: #e5e7eb; }
        .glass-card { background: rgba(255, 255, 255, 0.02); border: 1px solid rgba(255, 255, 255, 0.05); }
        input { background: rgba(0,0,0,0.5) !important; border: 1px solid rgba(255,255,255,0.1) !important; color: white !important; }
        input:focus { border-color: #3b82f6 !important; outline: none; }
    </style>
</head>
<body class="flex min-h-screen">
    <?php include('head_sidebar.php'); ?>

    <main class="flex-1 p-8 md:p-16">
        <header class="mb-12">
            <h2 class="text-3xl font-bold text-white uppercase tracking-tighter italic">Edit <span class="text-blue-500">Profile</span></h2>
            <p class="text-gray-500 uppercase tracking-widest text-[9px] mt-2">จัดการข้อมูลบัญชีของคุณ</p>
        </header>

        <?php if($success): ?>
            <div class="mb-6 p-4 bg-blue-500/10 border border-blue-500/50 text-blue-500 text-xs uppercase tracking-widest text-center italic"><?php echo $success; ?></div>
        <?php endif; ?>

        <div class="max-w-2xl">
            <form method="POST" class="glass-card p-10 rounded-sm space-y-8">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div>
                        <label class="text-[10px] uppercase tracking-[0.2em] text-gray-500 block mb-2 font-bold">First Name</label>
                        <input type="text" name="first_name" value="<?php echo $user['first_name']; ?>" class="w-full p-4 rounded-sm text-sm" required>
                    </div>
                    <div>
                        <label class="text-[10px] uppercase tracking-[0.2em] text-gray-500 block mb-2 font-bold">Last Name</label>
                        <input type="text" name="last_name" value="<?php echo $user['last_name']; ?>" class="w-full p-4 rounded-sm text-sm" required>
                    </div>
                </div>

                <div>
                    <label class="text-[10px] uppercase tracking-[0.2em] text-gray-500 block mb-2 font-bold">Username (Read Only)</label>
                    <input type="text" value="<?php echo $user['username']; ?>" class="w-full p-4 rounded-sm text-sm opacity-50 cursor-not-allowed" readonly>
                </div>

                <div class="pt-4 border-t border-white/5">
                    <label class="text-[10px] uppercase tracking-[0.2em] text-blue-500 block mb-2 font-bold">New Password (ปล่อยว่างหากไม่ต้องการเปลี่ยน)</label>
                    <input type="password" name="new_password" placeholder="••••••••" class="w-full p-4 rounded-sm text-sm">
                </div>

                <button type="submit" name="update_profile" class="bg-blue-600 hover:bg-blue-500 text-white font-bold py-4 px-8 text-[10px] uppercase tracking-widest transition shadow-lg">
                    Save Changes
                </button>
            </form>
        </div>
    </main>
</body>
</html>