<?php
// login.php
include('db_connect.php');
session_start();

// เปิด Error Reporting เพื่อตรวจสอบสาเหตุหากเข้าไม่ได้
ini_set('display_errors', 1);
error_reporting(E_ALL);

$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];

    // 1. ดึงข้อมูล User มาทั้งหมดเพื่อตรวจสอบชื่อคอลัมน์ที่แท้จริง
    $sql = "SELECT u.* FROM users u WHERE u.username = '$username' LIMIT 1";
    $result = mysqli_query($conn, $sql);

    if ($user = mysqli_fetch_assoc($result)) {
        
        // 2. ตรวจสอบว่าใน DB ของคุณใช้ชื่อคอลัมน์อะไรเก็บรหัสผ่าน
        // ลองเช็ค password_hash ก่อน ถ้าไม่มีให้เช็ค password
        $db_password = "";
        if (isset($user['password_hash'])) {
            $db_password = $user['password_hash'];
        } elseif (isset($user['password'])) {
            $db_password = $user['password'];
        }

        // 3. ตรวจสอบความถูกต้องของรหัสผ่าน (ทั้งแบบ Hash และ Plain Text)
        $is_valid = false;
        if (password_verify($password, $db_password)) {
            $is_valid = true; // รหัสผ่านถูกต้อง (แบบ Hash)
        } elseif ($password === $db_password) {
            $is_valid = true; // รหัสผ่านถูกต้อง (แบบ Plain Text)
        }

        if ($is_valid) {
            // 4. ตรวจสอบเงื่อนไขการอนุมัติ (เฉพาะอาจารย์ Role 2 และหัวหน้า Role 4)
            if (in_array($user['role_id'], [2, 4]) && isset($user['is_approved_by_head']) && $user['is_approved_by_head'] == 0) {
                $error = "บัญชีของคุณกำลังรอการอนุมัติเข้าใช้งาน";
            } else {
                // 5. ตั้งค่า Session ให้ครบถ้วนเพื่อใช้ในทุกหน้า Dashboard
                $_SESSION['user_id']    = $user['user_id'];
                $_SESSION['username']   = $user['username'];
                $_SESSION['role_id']    = (int)$user['role_id'];
                $_SESSION['dept_id']    = isset($user['dept_id']) ? $user['dept_id'] : null;
                
                // เก็บชื่อ-นามสกุล แยกและรวม เพื่อป้องกัน Error Undefined Key
                $_SESSION['first_name'] = isset($user['first_name']) ? $user['first_name'] : '';
                $_SESSION['last_name']  = isset($user['last_name']) ? $user['last_name'] : '';
                $_SESSION['full_name']  = $_SESSION['first_name'] . " " . $_SESSION['last_name'];

                // 6. แยกเส้นทางตาม Role (1-5)
                switch ($_SESSION['role_id']) {
                    case 1: header("Location: admin/admin_dashboard.php"); break;
                    case 2: header("Location: teacher/teacher_dashboard.php"); break;
                    case 3: header("Location: student/student_dashboard.php"); break;
                    case 4: header("Location: head/head_dashboard.php"); break;
                    case 5: header("Location: exec/exec_dashboard.php"); break;
                    default: $error = "สิทธิ์การใช้งานไม่ถูกต้อง"; break;
                }
                exit();
            }
        } else {
            $error = "รหัสผ่านไม่ถูกต้อง";
        }
    } else {
        $error = "ไม่พบชื่อผู้ใช้งานนี้ในระบบ";
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Login | HAYES Exam Bank</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@200;300;400&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #050505; color: #e5e7eb; }
        .glass-card { background: rgba(255, 255, 255, 0.02); border: 1px solid rgba(255, 255, 255, 0.05); backdrop-filter: blur(10px); }
        input { background: #000 !important; border: 1px solid rgba(255,255,255,0.1) !important; color: white !important; }
        input:focus { border-color: #14b8a6 !important; outline: none; box-shadow: 0 0 10px rgba(20, 184, 166, 0.2); }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-6 text-sm">
    <div class="max-w-md w-full glass-card p-10 shadow-2xl rounded-sm">
        <header class="text-center mb-10">
            <h1 class="text-3xl font-bold italic uppercase tracking-tighter text-white"> <span class="text-teal-500">Login</span></h1>
            <p class="text-[9px] uppercase tracking-[0.4em] text-gray-600 mt-2 italic font-bold">Secure Authentication</p>
        </header>
        
        <?php if($error): ?>
            <div class="mb-6 p-4 bg-red-500/10 border border-red-500/50 text-red-500 text-[10px] uppercase tracking-widest text-center italic">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php" class="space-y-6">
            <div>
                <label class="text-[9px] uppercase tracking-[0.3em] text-gray-500 block mb-2 font-bold">Username</label>
                <input type="text" name="username" class="w-full p-4 rounded-sm outline-none transition" required autofocus>
            </div>
            <div>
                <label class="text-[9px] uppercase tracking-[0.3em] text-gray-500 block mb-2 font-bold">Password</label>
                <input type="password" name="password" class="w-full p-4 rounded-sm outline-none transition" required>
            </div>
            <button type="submit" name="login" class="w-full bg-white hover:bg-teal-500 text-black hover:text-white font-bold py-4 uppercase tracking-[0.2em] transition shadow-lg text-[10px]">
                Sign In
            </button>
        </form>

        <div class="mt-8 text-center border-t border-white/5 pt-6">
            <p class="text-gray-600 text-[9px] uppercase tracking-widest mb-3 italic">Don't have an account?</p>
            <a href="register.php" class="inline-block text-teal-500 hover:text-white transition-all text-[10px] font-bold uppercase tracking-[0.2em] border border-teal-500/30 px-6 py-2 rounded-full hover:bg-teal-500/10">
                Create New Account
            </a>
        </div>
    </div>
</body>
</html>