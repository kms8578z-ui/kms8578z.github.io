<?php
// register.php
include('db_connect.php');
session_start();

$message = "";

if (isset($_POST['register'])) {
    $username   = mysqli_real_escape_string($conn, $_POST['username']);
    $password   = $_POST['password'];
    $first_name = mysqli_real_escape_string($conn, $_POST['first_name']);
    $last_name  = mysqli_real_escape_string($conn, $_POST['last_name']);
    $role_id    = intval($_POST['role_id']);
    $dept_id    = intval($_POST['dept_id']);

    $check_user = mysqli_query($conn, "SELECT user_id FROM users WHERE username = '$username'");
    
    if (mysqli_num_rows($check_user) > 0) {
        $message = "Username นี้ถูกใช้งานแล้ว กรุณาใช้ชื่ออื่น";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // จัดการอัปโหลดรูปภาพ
        $profile_image = ""; // ค่าเริ่มต้นถ้าไม่ได้อัปโหลด
        if (!empty($_FILES['profile_image']['name'])) {
            $target_dir = "uploads/profile/";
            if (!is_dir($target_dir)) { mkdir($target_dir, 0777, true); }
            
            $file_ext = pathinfo($_FILES["profile_image"]["name"], PATHINFO_EXTENSION);
            $new_file_name = "user_" . time() . "_" . rand(1000, 9999) . "." . $file_ext;
            $target_file = $target_dir . $new_file_name;

            if (move_uploaded_file($_FILES["profile_image"]["tmp_name"], $target_file)) {
                $profile_image = $new_file_name;
            }
        }

        $is_approved = ($role_id == 2) ? 0 : 1; // อาจารย์รออนุมัติ, นักเรียนผ่านเลย
        $is_active = 1;

        if ($role_id == 3) { // สำหรับนักเรียน
            $program_id = intval($_POST['program_id']);
            $level      = mysqli_real_escape_string($conn, $_POST['level']);
            $year       = mysqli_real_escape_string($conn, $_POST['year']);
            
            $sql = "INSERT INTO users (username, password_hash, first_name, last_name, role_id, dept_id, program_id, level, year, profile_image, is_active, is_approved_by_head) 
                    VALUES ('$username', '$hashed_password', '$first_name', '$last_name', 3, $dept_id, $program_id, '$level', '$year', '$profile_image', $is_active, $is_approved)";
        } else { // สำหรับอาจารย์
            $sql = "INSERT INTO users (username, password_hash, first_name, last_name, role_id, dept_id, profile_image, is_active, is_approved_by_head) 
                    VALUES ('$username', '$hashed_password', '$first_name', '$last_name', 2, $dept_id, '$profile_image', $is_active, $is_approved)";
        }

        if (mysqli_query($conn, $sql)) {
            $msg = ($role_id == 2) ? "ลงทะเบียนสำเร็จ! กรุณารอหัวหน้าสาขาอนุมัติ" : "ลงทะเบียนสำเร็จ! เข้าสู่ระบบได้ทันที";
            echo "<script>alert('$msg'); window.location='login.php';</script>";
            exit();
        } else {
            $message = "เกิดข้อผิดพลาด: " . mysqli_error($conn);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Register | HAYES Exam Bank</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@200;300;400&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #050505; color: #e5e7eb; }
        .input-box { background: #111 !important; border: 1px solid rgba(255,255,255,0.1) !important; color: white !important; }
        select option { background-color: #1a1a1a !important; color: white !important; }
        .tab-active { color: #14b8a6; border-bottom: 2px solid #14b8a6; }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-6">
    <div class="max-w-2xl w-full bg-[#0a0a0a] border border-white/5 p-10 shadow-2xl rounded-sm">
        
        <header class="text-center mb-8">
            <h1 class="text-3xl font-bold tracking-tighter uppercase italic"> <span class="text-teal-500">Register</span></h1>
            <div class="flex justify-center gap-10 mt-8 border-b border-white/5">
                <button onclick="switchTab('student')" id="tab-student" class="pb-4 text-[11px] uppercase tracking-widest font-bold tab-active">Student</button>
                <button onclick="switchTab('teacher')" id="tab-teacher" class="pb-4 text-[11px] uppercase tracking-widest font-bold text-gray-600">Teacher</button>
            </div>
        </header>

        <form method="POST" enctype="multipart/form-data" class="space-y-5">
            <input type="hidden" name="role_id" id="role_id" value="3">

            <div class="grid grid-cols-2 gap-4">
                <input type="text" name="first_name" placeholder="ชื่อจริง" class="input-box w-full p-4 text-sm rounded-sm" required>
                <input type="text" name="last_name" placeholder="นามสกุล" class="input-box w-full p-4 text-sm rounded-sm" required>
            </div>
            
            <div class="grid grid-cols-2 gap-4">
                <input type="text" name="username" placeholder="Username" class="input-box w-full p-4 text-sm rounded-sm" required>
                <input type="password" name="password" placeholder="Password" class="input-box w-full p-4 text-sm rounded-sm" required>
            </div>

            <div class="border border-dashed border-white/10 p-4 rounded-sm">
                <label class="text-[9px] text-gray-500 uppercase tracking-widest block mb-2 font-bold">Profile Image (รูปโปรไฟล์)</label>
                <input type="file" name="profile_image" accept="image/*" class="text-xs text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-sm file:border-0 file:text-xs file:font-semibold file:bg-teal-500/10 file:text-teal-500 hover:file:bg-teal-500/20">
            </div>

            <div>
                <label class="text-[9px] text-gray-500 uppercase tracking-widest ml-1 mb-2 block font-bold">แผนกวิชา / สังกัด</label>
                <select name="dept_id" class="input-box w-full p-4 text-sm rounded-sm" required>
                    <option value="">-- เลือกแผนกวิชา --</option>
                    <?php
                    $depts = mysqli_query($conn, "SELECT * FROM departments ORDER BY dept_name ASC");
                    while($d = mysqli_fetch_assoc($depts)) {
                        echo "<option value='{$d['dept_id']}'>{$d['dept_name']}</option>";
                    }
                    ?>
                </select>
            </div>

            <div id="student-only" class="space-y-5">
                <div class="grid grid-cols-2 gap-4">
                    <select name="program_id" id="program_id" class="input-box w-full p-4 text-sm rounded-sm">
                        <option value="">-- ระดับการศึกษา --</option>
                        <?php
                        $progs = mysqli_query($conn, "SELECT * FROM programs ORDER BY program_name ASC");
                        while($p = mysqli_fetch_assoc($progs)) {
                            echo "<option value='{$p['program_id']}'>{$p['program_name']}</option>";
                        }
                        ?>
                    </select>
                    <input type="text" name="year" id="year" placeholder="ชั้นปี (เช่น 1, 2)" class="input-box w-full p-4 text-sm rounded-sm">
                </div>
                <input type="text" name="level" id="level" placeholder="ระดับชั้น (เช่น ปวส.1/1)" class="input-box w-full p-4 text-sm rounded-sm">
            </div>

            <button type="submit" name="register" id="btn-submit" class="w-full bg-teal-600 hover:bg-teal-500 text-white font-bold py-5 text-[11px] uppercase tracking-widest transition shadow-xl shadow-teal-500/10 rounded-sm">
                Confirm Registration
            </button>
        </form>
    </div>

    <script>
        function switchTab(role) {
            const studentFields = document.getElementById('student-only');
            const roleIdInput = document.getElementById('role_id');
            const tabStudent = document.getElementById('tab-student');
            const tabTeacher = document.getElementById('tab-teacher');
            const btn = document.getElementById('btn-submit');
            
            if (role === 'student') {
                studentFields.style.display = 'block';
                roleIdInput.value = "3";
                tabStudent.className = "pb-4 text-[11px] uppercase tracking-widest font-bold tab-active";
                tabTeacher.className = "pb-4 text-[11px] uppercase tracking-widest font-bold text-gray-600";
                btn.className = btn.className.replace('bg-emerald-600', 'bg-teal-600');
            } else {
                studentFields.style.display = 'none';
                roleIdInput.value = "2";
                tabTeacher.className = "pb-4 text-[11px] uppercase tracking-widest font-bold tab-active";
                tabStudent.className = "pb-4 text-[11px] uppercase tracking-widest font-bold text-gray-600";
                btn.className = btn.className.replace('bg-teal-600', 'bg-emerald-600');
            }
        }
    </script>
</body>
</html>