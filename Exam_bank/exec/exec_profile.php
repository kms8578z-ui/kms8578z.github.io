<?php
// exec/exec_profile.php
include('../db_connect.php');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 5) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = "";
$status = "";

// 1. ดึงข้อมูลปัจจุบัน (ใช้ profile_image ให้ตรงกับระบบที่อาจารย์ส่งมา)
$user_res = mysqli_query($conn, "SELECT * FROM Users WHERE user_id = $user_id");
$u_data = mysqli_fetch_assoc($user_res);

// ป้องกัน Error หากยังไม่มีคีย์นี้ในฐานข้อมูล
$current_pic = isset($u_data['profile_image']) ? $u_data['profile_image'] : "";

if (isset($_POST['update_profile'])) {
    $fname = mysqli_real_escape_string($conn, $_POST['first_name']);
    $lname = mysqli_real_escape_string($conn, $_POST['last_name']);
    $new_pass = $_POST['new_password'];
    $new_pic_name = $current_pic;

    // --- จัดการการอัปโหลดรูปภาพ (อิงตาม logic ไฟล์อาจารย์) ---
    if (!empty($_FILES['profile_img']['name'])) {
        $target_dir = "../uploads/profile/";
        if (!is_dir($target_dir)) { mkdir($target_dir, 0777, true); }
        
        $ext = pathinfo($_FILES["profile_img"]["name"], PATHINFO_EXTENSION);
        $new_pic_name = "exec_" . $user_id . "_" . time() . "." . $ext;
        
        if (move_uploaded_file($_FILES["profile_img"]["tmp_name"], $target_dir . $new_pic_name)) {
            // ลบรูปเก่าถ้ามี (เพื่อประหยัดพื้นที่ server)
            if (!empty($current_pic) && file_exists($target_dir . $current_pic)) { 
                @unlink($target_dir . $current_pic); 
            }
        }
    }

    // 2. อัปเดตข้อมูลพื้นฐานและชื่อไฟล์รูป
    $update_sql = "UPDATE Users SET first_name='$fname', last_name='$lname', profile_image='$new_pic_name' WHERE user_id=$user_id";
    
    if (mysqli_query($conn, $update_sql)) {
        $_SESSION['full_name'] = $fname . " " . $lname;
        
        // 3. อัปเดตรหัสผ่าน (ถ้ามีการกรอกมา)
        if (!empty($new_pass)) {
            $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
            mysqli_query($conn, "UPDATE Users SET password_hash='$hashed' WHERE user_id=$user_id");
        }
        
        $message = "บันทึกการเปลี่ยนแปลงสำเร็จ!";
        $status = "success";
        header("Refresh:1"); 
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>โปรไฟล์ผู้บริหาร | HAYES</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #000; color: #eee; }
        .solid-card { background-color: #0c0c0c; border: 1px solid #1a1a1a; }
        .input-dark { background: #000; border: 1px solid #222; outline: none; transition: 0.3s; }
        .input-dark:focus { border-color: #3b82f6; }
        .profile-img-preview { width: 120px; height: 120px; object-fit: cover; border: 3px solid #3b82f6; }
    </style>
</head>
<body class="flex min-h-screen">
    <div class="no-print"><?php include('exec_sidebar.php'); ?></div>

    <main class="flex-1 p-8 md:p-16 lg:p-24 overflow-y-auto h-screen">
        <div class="max-w-3xl mx-auto">
            <div class="flex items-center gap-8 mb-12 border-b border-white/5 pb-10">
                <img src="<?php echo !empty($current_pic) ? '../uploads/profile/'.$current_pic : '../assets/images/default-avatar.png'; ?>" class="profile-img-preview rounded-[2rem] shadow-2xl shadow-blue-900/20">
                <div>
                    <h2 class="text-4xl font-black text-white italic uppercase tracking-tighter">ข้อมูล <span class="text-blue-600">ส่วนตัว</span></h2>
                    <p class="text-gray-500 text-xs mt-1 uppercase tracking-widest font-bold italic">Executive Administrator</p>
                </div>
            </div>

            <?php if($message): ?>
                <div class="mb-8 p-4 bg-blue-600/10 border border-blue-600/50 text-blue-400 text-xs font-bold text-center rounded-2xl">
                   <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" class="solid-card p-10 rounded-[2.5rem] space-y-8 shadow-2xl">
                <div class="grid md:grid-cols-2 gap-8">
                    <div class="space-y-2">
                        <label class="text-[10px] text-gray-500 uppercase font-black tracking-widest ml-1">ชื่อจริง</label>
                        <input type="text" name="first_name" value="<?php echo $u_data['first_name']; ?>" class="w-full input-dark p-4 rounded-2xl text-white text-sm" required>
                    </div>
                    <div class="space-y-2">
                        <label class="text-[10px] text-gray-500 uppercase font-black tracking-widest ml-1">นามสกุล</label>
                        <input type="text" name="last_name" value="<?php echo $u_data['last_name']; ?>" class="w-full input-dark p-4 rounded-2xl text-white text-sm" required>
                    </div>
                </div>

                <div class="grid md:grid-cols-2 gap-8">
                    <div class="space-y-2">
                        <label class="text-[10px] text-gray-500 uppercase font-black tracking-widest ml-1">ชื่อผู้ใช้ (อ่านอย่างเดียว)</label>
                        <input type="text" value="<?php echo $u_data['username']; ?>" class="w-full input-dark p-4 rounded-2xl text-gray-600 text-sm" readonly>
                    </div>
                    <div class="space-y-2">
                        <label class="text-[10px] text-gray-500 uppercase font-black tracking-widest ml-1">อัปโหลดรูปภาพใหม่</label>
                        <input type="file" name="profile_img" class="w-full input-dark p-3 rounded-2xl text-xs text-gray-400 file:mr-4 file:py-1 file:px-4 file:rounded-full file:border-0 file:text-[10px] file:font-bold file:bg-blue-600 file:text-white hover:file:bg-blue-500" accept="image/*">
                    </div>
                </div>

                <div class="pt-6 border-t border-white/5 space-y-2">
                    <label class="text-[10px] text-blue-500 uppercase font-black tracking-widest ml-1">รหัสผ่านใหม่ (ระบุเมื่อต้องการเปลี่ยนเท่านั้น)</label>
                    <input type="password" name="new_password" placeholder="••••••••" class="w-full input-dark p-4 rounded-2xl text-white text-sm">
                </div>

                <button type="submit" name="update_profile" class="w-full bg-blue-600 hover:bg-blue-500 text-white font-black py-5 rounded-2xl text-[11px] uppercase tracking-[0.3em] transition-all shadow-xl shadow-blue-600/10">
                    บันทึกข้อมูลและอัปโหลดรูปภาพ
                </button>
            </form>
        </div>
    </main>
</body>
</html>