<?php
include('../db_connect.php');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 4) {
    header("Location: ../login.php"); exit();
}

$dept_id = $_SESSION['dept_id'];

// ประมวลผลการอนุมัติ
if (isset($_GET['approve_id'])) {
    $uid = intval($_GET['approve_id']);
    mysqli_query($conn, "UPDATE Users SET is_approved_by_head = 1 WHERE user_id = $uid AND dept_id = $dept_id");
    header("Location: head_approve_teachers.php"); exit();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Approve Teachers | HAYES</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@200;300;400&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #050505; color: #e5e7eb; }
        .glass-card { background: rgba(255, 255, 255, 0.02); border: 1px solid rgba(255, 255, 255, 0.05); }
    </style>
</head>
<body class="flex min-h-screen">
    <?php include('head_sidebar.php'); ?>

    <main class="flex-1 p-8 md:p-16 text-sm">
        <header class="mb-10">
            <h2 class="text-3xl font-bold text-white uppercase tracking-tighter italic">Teacher <span class="text-blue-500">Approval</span></h2>
        </header>

        <div class="glass-card rounded-sm overflow-hidden">
            <table class="w-full text-left border-collapse">
                <thead class="bg-white/5 text-[10px] uppercase tracking-widest text-gray-400">
                    <tr>
                        <th class="p-5">ชื่อ-นามสกุล</th>
                        <th class="p-5">Username</th>
                        <th class="p-5 text-center">จัดการ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    <?php
                    $res = mysqli_query($conn, "SELECT * FROM Users WHERE role_id = 2 AND dept_id = $dept_id AND is_approved_by_head = 0");
                    if(mysqli_num_rows($res) > 0):
                        while($row = mysqli_fetch_assoc($res)):
                    ?>
                    <tr class="hover:bg-white/5 transition">
                        <td class="p-5"><?php echo $row['first_name'] . " " . $row['last_name']; ?></td>
                        <td class="p-5 font-mono text-gray-500"><?php echo $row['username']; ?></td>
                        <td class="p-5 flex justify-center gap-4">
                            <a href="?approve_id=<?php echo $row['user_id']; ?>" class="bg-blue-600 px-4 py-1 text-[10px] uppercase tracking-widest font-bold hover:bg-blue-500 transition">Approve</a>
                        </td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr><td colspan="3" class="p-10 text-center text-gray-600 italic">ไม่มีคำขอที่รอการอนุมัติ</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>