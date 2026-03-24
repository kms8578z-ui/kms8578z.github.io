<?php
include('../db_connect.php');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) { 
    header("Location: ../login.php"); exit(); 
}

$user_id = $_SESSION['user_id'];
$success = ""; $error = "";

// ดึงข้อมูลผู้ใช้ (ใช้ profile_image ให้ตรงกับระบบหัวหน้า)
$query = "SELECT u.*, d.dept_name FROM Users u LEFT JOIN Departments d ON u.dept_id = d.dept_id WHERE u.user_id = $user_id";
$res_user = mysqli_query($conn, $query);
$user = mysqli_fetch_assoc($res_user);

$current_pic = isset($user['profile_image']) ? $user['profile_image'] : "";

if (isset($_POST['update_profile'])) {
    $fname = mysqli_real_escape_string($conn, $_POST['first_name']);
    $lname = mysqli_real_escape_string($conn, $_POST['last_name']);
    $pass  = $_POST['new_password'];
    $new_pic_name = $current_pic;

    if (!empty($_FILES['profile_img']['name'])) {
        $target_dir = "../uploads/profile/";
        if (!is_dir($target_dir)) { mkdir($target_dir, 0777, true); }
        $ext = pathinfo($_FILES["profile_img"]["name"], PATHINFO_EXTENSION);
        $new_pic_name = "teacher_" . $user_id . "_" . time() . "." . $ext;
        if (move_uploaded_file($_FILES["profile_img"]["tmp_name"], $target_dir . $new_pic_name)) {
            if (!empty($current_pic) && file_exists($target_dir . $current_pic)) { @unlink($target_dir . $current_pic); }
        }
    }

    $update_sql = "UPDATE Users SET first_name='$fname', last_name='$lname', profile_image='$new_pic_name' WHERE user_id=$user_id";
    if (mysqli_query($conn, $update_sql)) {
        $_SESSION['full_name'] = $fname . " " . $lname;
        if (!empty($pass)) {
            $hashed = password_hash($pass, PASSWORD_DEFAULT);
            mysqli_query($conn, "UPDATE Users SET password_hash='$hashed' WHERE user_id=$user_id");
        }
        $success = "บันทึกการเปลี่ยนแปลงสำเร็จ!";
        header("Refresh:1"); 
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>โปรไฟล์อาจารย์ | HAYES</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@200;300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #050505; color: #eee; }
        .glass-card { background: rgba(255, 255, 255, 0.02); border: 1px solid rgba(255, 255, 255, 0.08); }
        .input-dark { background: rgba(0,0,0,0.5); border: 1px solid rgba(255,255,255,0.1); outline: none; transition: 0.3s; }
        .input-dark:focus { border-color: #14b8a6; }
        .profile-header-img { width: 100px; height: 100px; object-fit: cover; border: 3px solid #14b8a6; }
    </style>
</head>
<body class="flex min-h-screen">
    <?php include('teacher_sidebar.php'); ?>

    <main class="flex-1 p-8 md:p-16">
        <div class="max-w-4xl mx-auto">
            <div class="flex items-center gap-6 mb-12">
                <img src="<?php echo !empty($current_pic) ? '../uploads/profile/'.$current_pic : '../assets/images/default-avatar.png'; ?>" class="profile-header-img rounded-full">
                <div>
                    <h2 class="text-3xl font-bold text-white"><?php echo $user['first_name'] . " " . $user['last_name']; ?></h2>
                    <p class="text-teal-500 text-xs font-bold tracking-widest uppercase flex items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                        ตั้งค่าข้อมูลส่วนตัวอาจารย์
                    </p>
                </div>
            </div>

            <?php if($success): ?>
                <div class="mb-8 p-4 bg-teal-500/10 border border-teal-500/50 text-teal-400 text-xs font-bold text-center rounded-xl animate-pulse">
                   <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" class="glass-card p-10 rounded-3xl space-y-8">
                <div class="grid md:grid-cols-2 gap-8">
                    <div>
                        <label class="text-[10px] text-gray-500 uppercase font-bold tracking-widest mb-3 block">ชื่อ (First Name)</label>
                        <input type="text" name="first_name" value="<?php echo $user['first_name']; ?>" class="w-full input-dark p-4 rounded-xl text-white" required>
                    </div>
                    <div>
                        <label class="text-[10px] text-gray-500 uppercase font-bold tracking-widest mb-3 block">นามสกุล (Last Name)</label>
                        <input type="text" name="last_name" value="<?php echo $user['last_name']; ?>" class="w-full input-dark p-4 rounded-xl text-white" required>
                    </div>
                </div>

                <div class="grid md:grid-cols-2 gap-8">
                    <div>
                        <label class="text-[10px] text-teal-500 uppercase font-bold tracking-widest mb-3 block">แผนกวิชา (Department)</label>
                        <input type="text" value="<?php echo $user['dept_name'] ?? 'ไม่มีข้อมูลแผนก'; ?>" class="w-full input-dark p-4 rounded-xl text-gray-500" readonly>
                    </div>
                    <div>
                        <label class="text-[10px] text-gray-500 uppercase font-bold tracking-widest mb-3 block">อัปโหลดรูปภาพใหม่</label>
                        <input type="file" name="profile_img" class="w-full input-dark p-3 rounded-xl text-xs" accept="image/*">
                    </div>
                </div>

                <hr class="border-white/5">

                <div>
                    <label class="text-[10px] text-gray-500 uppercase font-bold tracking-widest mb-3 block">รหัสผ่านใหม่ (ระบุเมื่อต้องการเปลี่ยนเท่านั้น)</label>
                    <input type="password" name="new_password" placeholder="••••••••" class="w-full input-dark p-4 rounded-xl text-white">
                </div>

                <button type="submit" name="update_profile" class="w-full bg-teal-500 hover:bg-teal-400 text-black font-black py-5 rounded-2xl text-[11px] uppercase tracking-[0.3em] transition-all shadow-xl shadow-teal-500/10">
                    บันทึกข้อมูลทั้งหมด
                </button>
            </form>
        </div>
    </main>
</body>
</html>