<?php
// student/available_exams.php
include('../db_connect.php');
session_start();

// ตรวจสอบสิทธิ์ (Role 3: Student)
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 3) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// --- Logic: จัดการการส่งคำขอเข้าสอบ ---
if (isset($_POST['request_exam'])) {
    $s_id = intval($_POST['subject_id']);
    
    // ตรวจสอบว่าเคยส่งคำขอไปหรือยัง (เพื่อป้องกันการส่งซ้ำ)
    $check_req = mysqli_query($conn, "SELECT * FROM Exam_Requests WHERE user_id = $user_id AND subject_id = $s_id");
    
    if (mysqli_num_rows($check_req) == 0) {
        $insert_query = "INSERT INTO Exam_Requests (user_id, subject_id, status) VALUES ($user_id, $s_id, 'pending')";
        if (mysqli_query($conn, $insert_query)) {
            $success_msg = "ส่งคำขอเข้าสอบเรียบร้อยแล้ว โปรดรออาจารย์อนุมัติ";
        }
    } else {
        $error_msg = "คุณได้ส่งคำขอวิชานี้ไปแล้ว";
    }
}

// รับค่าการค้นหา
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

// Query: ดึงรายวิชาจากทุกแผนก พร้อมชื่ออาจารย์และชื่อแผนก
$query = "SELECT s.*, u.first_name, u.last_name, d.dept_name 
          FROM Subjects s 
          LEFT JOIN Users u ON s.teacher_id = u.user_id 
          LEFT JOIN Departments d ON s.dept_id = d.dept_id
          WHERE 1=1";

if (!empty($search)) {
    $query .= " AND (s.subject_name LIKE '%$search%' 
                OR s.subject_code LIKE '%$search%' 
                OR d.dept_name LIKE '%$search%')";
}

$query .= " ORDER BY d.dept_name ASC, s.subject_code ASC";
$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Exams | HAYES SYSTEM</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@200;300;400;500&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #050505; color: #e5e7eb; }
        .glass-card { 
            background: rgba(255, 255, 255, 0.02); 
            border: 1px solid rgba(255, 255, 255, 0.05); 
            transition: all 0.4s ease;
        }
        .glass-card:hover {
            border-color: #3b82f6;
            background: rgba(59, 130, 246, 0.03);
        }
    </style>
</head>
<body class="flex min-h-screen">

    <?php include('student_sidebar.php'); ?>

    <main class="flex-1 p-8 md:p-16">
        
        <?php if(isset($success_msg)): ?>
            <div class="mb-8 p-4 bg-teal-500/10 border border-teal-500/50 text-teal-500 text-xs uppercase tracking-widest text-center">
                <?php echo $success_msg; ?>
            </div>
        <?php endif; ?>

        <header class="mb-16 flex flex-col lg:flex-row justify-between items-start lg:items-end gap-8">
            <div>
                <h2 class="text-6xl font-thin text-white mb-4 italic uppercase tracking-tighter">
                    Exam <span class="text-blue-500 font-normal">Library</span>
                </h2>
                <p class="text-gray-500 text-[10px] uppercase tracking-[0.2em]">ค้นหาและขออนุมัติเข้าสอบจากทุกแผนกวิชา</p>
            </div>
            
            <form method="GET" class="w-full lg:w-96">
                <div class="relative">
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                           placeholder="Search by subject or department..."
                           class="w-full bg-white/5 border border-white/10 py-4 px-6 text-sm outline-none focus:border-blue-500 transition-all rounded-sm">
                    <button type="submit" class="absolute right-4 top-4 text-gray-500 hover:text-white">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                          <path d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </button>
                </div>
            </form>
        </header>

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-8">
            <?php 
            if (mysqli_num_rows($result) > 0):
                while($row = mysqli_fetch_assoc($result)): 
                    $sid = $row['subject_id'];
                    
                    // 1. นับจำนวนข้อสอบในวิชานี้
                    $q_count_res = mysqli_query($conn, "SELECT COUNT(*) as total FROM Questions WHERE subject_id = $sid");
                    $q_count = mysqli_fetch_assoc($q_count_res)['total'];

                    // 2. เช็คสถานะการขออนุมัติของนักเรียนคนนี้ต่อวิชานี้
                    $req_query = mysqli_query($conn, "SELECT status FROM Exam_Requests WHERE user_id = $user_id AND subject_id = $sid");
                    $req_data = mysqli_fetch_assoc($req_query);
                    $approval_status = $req_data['status'] ?? null; // จะเป็น pending, approved หรือ null
            ?>
            <div class="glass-card p-10 flex flex-col justify-between">
                <div>
                    <div class="flex justify-between items-start mb-6">
                        <span class="text-[10px] font-mono text-blue-500 bg-blue-500/10 px-2 py-1 uppercase"><?php echo $row['subject_code']; ?></span>
                        <span class="text-[10px] text-gray-600 uppercase tracking-widest italic"><?php echo $row['dept_name']; ?></span>
                    </div>
                    
                    <h3 class="text-2xl text-white font-medium mb-1"><?php echo $row['subject_name']; ?></h3>
                    <p class="text-[10px] text-gray-500 uppercase mb-8">Instructor: <?php echo $row['first_name'] . " " . $row['last_name']; ?></p>
                </div>

                <div class="pt-8 border-t border-white/5 flex flex-col gap-4">
                    <?php if ($q_count == 0): ?>
                        <span class="text-[10px] text-red-900 font-bold uppercase tracking-widest">No Questions Available</span>
                    <?php else: ?>
                        
                        <?php if ($approval_status === 'approved'): ?>
                            <a href="take_exam.php?id=<?php echo $sid; ?>" 
                               class="w-full text-center bg-blue-600 hover:bg-blue-500 text-white text-[10px] font-bold py-3 uppercase tracking-[0.2em] transition">
                                Enter Examination
                            </a>
                            <span class="text-[9px] text-teal-500 uppercase text-center tracking-widest">Status: Approved</span>

                        <?php elseif ($approval_status === 'pending'): ?>
                            <button disabled class="w-full bg-white/5 text-gray-500 text-[10px] font-bold py-3 uppercase tracking-[0.2em] cursor-not-allowed">
                                Waiting for Approval
                            </button>
                            <span class="text-[9px] text-yellow-600 uppercase text-center tracking-widest italic">โปรดแจ้งอาจารย์ผู้สอนเพื่ออนุมัติ</span>

                        <?php else: ?>
                            <form method="POST">
                                <input type="hidden" name="subject_id" value="<?php echo $sid; ?>">
                                <button type="submit" name="request_exam" 
                                        class="w-full border border-blue-500 text-blue-500 hover:bg-blue-500 hover:text-white text-[10px] font-bold py-3 uppercase tracking-[0.2em] transition">
                                    Request Access
                                </button>
                            </form>
                        <?php endif; ?>

                    <?php endif; ?>
                </div>
            </div>
            <?php endwhile; else: ?>
                <div class="col-span-full py-20 text-center text-gray-600 uppercase tracking-widest text-xs italic">
                    No matching subjects found.
                </div>
            <?php endif; ?>
        </div>
    </main>

</body>
</html>