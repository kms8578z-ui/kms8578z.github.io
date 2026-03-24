<?php
// student/edit_profile.php
include('../db_connect.php');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 3) { header("Location: ../login.php"); exit(); }

$user_id = $_SESSION['user_id'];
$msg = "";

// 1. จัดการการอัปเดตข้อมูลเมื่อกดปุ่ม Save
if (isset($_POST['save_changes'])) {
    $fname = mysqli_real_escape_string($conn, $_POST['first_name']);
    $lname = mysqli_real_escape_string($conn, $_POST['last_name']);
    $dept_id = intval($_POST['dept_id']);
    $level = mysqli_real_escape_string($conn, $_POST['level']);
    $year = mysqli_real_escape_string($conn, $_POST['year']);
    
    // อัปเดตข้อมูลพื้นฐาน
    $update_sql = "UPDATE Users SET first_name='$fname', last_name='$lname', dept_id=$dept_id, level='$level', year='$year' WHERE user_id=$user_id";
    mysqli_query($conn, $update_sql);

    // เปลี่ยนรหัสผ่าน (ถ้ามีการกรอก)
    if (!empty($_POST['new_password'])) {
        $hashed_pass = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
        mysqli_query($conn, "UPDATE Users SET password='$hashed_pass' WHERE user_id=$user_id");
    }

    // จัดการอัปโหลดรูปภาพ
    if (!empty($_FILES['p_img']['name'])) {
        $ext = pathinfo($_FILES['p_img']['name'], PATHINFO_EXTENSION);
        $new_name = "profile_" . $user_id . "_" . time() . "." . $ext;
        if (!is_dir('../uploads/profile/')) { mkdir('../uploads/profile/', 0777, true); }
        if (move_uploaded_file($_FILES['p_img']['tmp_name'], "../uploads/profile/".$new_name)) {
            mysqli_query($conn, "UPDATE Users SET profile_image='$new_name' WHERE user_id=$user_id");
        }
    }
    header("Location: student_profile.php?status=success");
    exit();
}

// 2. ดึงข้อมูลปัจจุบันมาแสดงในฟอร์ม
$user_res = mysqli_query($conn, "SELECT * FROM Users WHERE user_id=$user_id");
$user = mysqli_fetch_assoc($user_res);
$depts = mysqli_query($conn, "SELECT * FROM Departments");
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Account Settings | HAYES</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@200;300;400&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #050505; color: #e5e7eb; }
        .input-field { background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.1); color: white; width: 100%; padding: 12px; font-size: 14px; margin-top: 6px; transition: all 0.3s; }
        .input-field:focus { border-color: #14b8a6; background: rgba(20, 184, 166, 0.05); outline: none; }
    </style>
</head>
<body class="flex min-h-screen">
    <?php include('student_sidebar.php'); ?>

    <main class="flex-1 p-8 md:p-16 flex justify-center items-start">
        <form method="POST" enctype="multipart/form-data" class="max-w-3xl w-full bg-[#0a0a0a] border border-white/5 p-12 shadow-2xl">
            <header class="mb-10">
                <h2 class="text-3xl font-thin italic uppercase tracking-tighter">Edit <span class="text-teal-500">Account</span></h2>
                <p class="text-[9px] text-gray-600 uppercase tracking-[0.3em] mt-2 font-bold">จัดการข้อมูลส่วนตัวและรหัสผ่านของคุณ</p>
            </header>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-10">
                <div class="space-y-6">
                    <h3 class="text-[10px] text-teal-500/50 uppercase tracking-widest font-bold border-b border-white/5 pb-2">Personal Data</h3>
                    <div>
                        <label class="text-[9px] uppercase tracking-widest text-gray-500">First Name</label>
                        <input type="text" name="first_name" value="<?php echo htmlspecialchars($user['first_name'] ?? ''); ?>" class="input-field" required>
                    </div>
                    <div>
                        <label class="text-[9px] uppercase tracking-widest text-gray-500">Last Name</label>
                        <input type="text" name="last_name" value="<?php echo htmlspecialchars($user['last_name'] ?? ''); ?>" class="input-field" required>
                    </div>
                    <div>
                        <label class="text-[9px] uppercase tracking-widest text-gray-500">Profile Image</label>
                        <input type="file" name="p_img" class="text-[10px] text-gray-500 mt-2 block w-full file:mr-4 file:py-2 file:px-4 file:border-0 file:bg-teal-500/10 file:text-teal-500">
                    </div>
                </div>

                <div class="space-y-6">
                    <h3 class="text-[10px] text-teal-500/50 uppercase tracking-widest font-bold border-b border-white/5 pb-2">Academic & Security</h3>
                    <div>
                        <label class="text-[9px] uppercase tracking-widest text-gray-500">Department</label>
                        <select name="dept_id" class="input-field">
                            <?php while($d = mysqli_fetch_assoc($depts)): ?>
                                <option value="<?php echo $d['dept_id']; ?>" <?php echo (($user['dept_id'] ?? 0) == $d['dept_id']) ? 'selected' : ''; ?> class="bg-[#050505]">
                                    <?php echo $d['dept_name']; ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="text-[9px] uppercase tracking-widest text-gray-500">Level (ปวช./ปวส.)</label>
                            <input type="text" name="level" value="<?php echo htmlspecialchars($user['level'] ?? ''); ?>" class="input-field">
                        </div>
                        <div>
                            <label class="text-[9px] uppercase tracking-widest text-gray-500">Year (ชั้นปี)</label>
                            <input type="text" name="year" value="<?php echo htmlspecialchars($user['year'] ?? ''); ?>" class="input-field">
                        </div>
                    </div>
                    <div>
                        <label class="text-[9px] uppercase tracking-widest text-teal-600 font-bold">New Password (Keep blank if no change)</label>
                        <input type="password" name="new_password" class="input-field border-teal-500/20" placeholder="••••••••">
                    </div>
                </div>
            </div>

            <div class="mt-12 flex items-center gap-6 border-t border-white/5 pt-10">
                <button type="submit" name="save_changes" class="bg-teal-600 px-12 py-4 text-[10px] font-bold uppercase tracking-widest hover:bg-teal-500 transition shadow-xl shadow-teal-500/10">
                    Commit Changes
                </button>
                <a href="student_profile.php" class="text-[10px] text-gray-500 hover:text-white uppercase tracking-widest transition">
                    Discard
                </a>
            </div>
        </form>
    </main>
</body>
</html>