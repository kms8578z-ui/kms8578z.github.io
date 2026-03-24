<?php
// 1. ตรวจสอบการเชื่อมต่อฐานข้อมูล (ป้องกัน Fatal Error)
$db_path = '../db_connect.php';
if (!file_exists($db_path)) {
    die("Error: ไม่พบไฟล์ db_connect.php โปรดตรวจสอบตำแหน่งไฟล์");
}
include($db_path);

session_start();

// ตรวจสอบสิทธิ์ผู้บริหาร (Role 5)
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 5) {
    header("Location: ../login.php"); 
    exit();
}

// ตรวจสอบตัวแปร $conn
if (!$conn) {
    die("Database Connection Error: " . mysqli_connect_error());
}

// --- [SECTION 1: ดึงข้อมูลตัวเลข (Numeric Data)] ---
$total_students = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM Users WHERE role_id = 3"))['t'] ?? 0;
$total_teachers = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM Users WHERE role_id = 2"))['t'] ?? 0;
$total_subjects = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM Subjects"))['t'] ?? 0;
$total_exams = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM Exam_Results"))['t'] ?? 0;

// ดึงข้อมูลรายแผนก (สำหรับตารางล่างและกราฟส่วนใหญ่)
$dept_summary_res = mysqli_query($conn, "
    SELECT d.dept_id, d.dept_name, 
    (SELECT COUNT(*) FROM Users u WHERE u.dept_id = d.dept_id AND u.role_id = 2) as t_count,
    (SELECT COUNT(*) FROM Users u WHERE u.dept_id = d.dept_id AND u.role_id = 3) as s_count,
    (SELECT COUNT(*) FROM Exam_Results er JOIN Subjects s ON er.subject_id = s.subject_id WHERE s.dept_id = d.dept_id) as ex_count
    FROM Departments d
");
$dept_data = [];
while($row = mysqli_fetch_assoc($dept_summary_res)) { $dept_data[] = $row; }

// รายงานรายวิชา 6 หัวข้อ (Numeric View ตัวหลัก)
$all_subjects_res = mysqli_query($conn, "
    SELECT s.*, d.dept_name, 
    (SELECT COUNT(*) FROM Questions q WHERE q.subject_id = s.subject_id) as q_bank
    FROM Subjects s
    JOIN Departments d ON s.dept_id = d.dept_id
    ORDER BY s.subject_code ASC
");
$subject_inventory = [];
while($row = mysqli_fetch_assoc($all_subjects_res)) { $subject_inventory[] = $row; }

// --- [SECTION 2: ดึงข้อมูลสำหรับกราฟ (Graphic Data)] ---
// ข้อ 2: จำนวนรายวิชาแต่ละแผนก
$sub_count_res = mysqli_query($conn, "SELECT d.dept_id, d.dept_name, COUNT(s.subject_id) as sub_count FROM Departments d LEFT JOIN Subjects s ON d.dept_id = s.dept_id GROUP BY d.dept_id");
$subject_counts = [];
while($r = mysqli_fetch_assoc($sub_count_res)) { $subject_counts[] = $r; }

// ข้อ 3: ข้อมูลเจาะลึกรายวิชาในแผนก (สำหรับ Interactive Chart)
$dept_subject_exams = [];
$sub_exam_res = mysqli_query($conn, "
    SELECT d.dept_id, s.subject_name, COUNT(er.result_id) as exam_count
    FROM Subjects s
    JOIN Departments d ON s.dept_id = d.dept_id
    LEFT JOIN Exam_Results er ON s.subject_id = er.subject_id
    GROUP BY s.subject_id
");
while($row = mysqli_fetch_assoc($sub_exam_res)) {
    $dept_subject_exams[$row['dept_id']][] = ['name' => $row['subject_name'], 'count' => (int)$row['exam_count']];
}

// ข้อมูลสำหรับ Modal รายชื่อ
$details = [];
$user_res = mysqli_query($conn, "SELECT first_name, last_name, role_id, dept_id FROM Users WHERE role_id IN (2,3)");
while($u = mysqli_fetch_assoc($user_res)) { $details[$u['dept_id']][] = $u; }
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Executive Analytics | HAYES</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@200;300;400;500&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #000; color: #e5e7eb; overflow-x: hidden; }
        .solid-card { background-color: #111; border: 1px solid #222; }
        .view-btn { background-color: #1a1a1a; color: #666; transition: all 0.3s; }
        .view-btn.active { background-color: #3b82f6 !important; color: white !important; box-shadow: 0 4px 15px rgba(59, 130, 246, 0.4); }
        .hidden { display: none !important; }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-thumb { background: #333; border-radius: 10px; }
    </style>
</head>
<body class="min-h-screen flex flex-col md:flex-row">
    <?php include('exec_sidebar.php'); ?>

    <main class="flex-1 p-8 md:p-12 h-screen overflow-y-auto">
        <header class="mb-10 flex justify-between items-center border-b border-white/10 pb-8">
            <h2 class="text-3xl font-thin uppercase italic text-white">Executive <span class="text-blue-500 font-bold">Insights</span></h2>
            <div class="flex bg-[#111] p-1 rounded-xl border border-white/5">
                <button onclick="switchView('numeric')" id="btn-num" class="view-btn active px-6 py-2 text-[10px] font-bold rounded-lg">NUMERIC VIEW</button>
                <button onclick="switchView('graphic')" id="btn-gra" class="view-btn px-6 py-2 text-[10px] font-bold rounded-lg ml-1">GRAPHIC ANALYTICS</button>
            </div>
        </header>

        <div id="numeric-view" class="space-y-10">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="solid-card p-6 rounded-2xl border-l-4 border-blue-500">
                    <p class="text-[9px] text-gray-500 uppercase tracking-widest">นักเรียน</p>
                    <h3 class="text-3xl font-bold"><?php echo number_format($total_students); ?></h3>
                </div>
                <div class="solid-card p-6 rounded-2xl border-l-4 border-green-500">
                    <p class="text-[9px] text-gray-500 uppercase tracking-widest">อาจารย์</p>
                    <h3 class="text-3xl font-bold"><?php echo number_format($total_teachers); ?></h3>
                </div>
                <div class="solid-card p-6 rounded-2xl border-l-4 border-purple-500">
                    <p class="text-[9px] text-gray-500 uppercase tracking-widest">รายวิชา</p>
                    <h3 class="text-3xl font-bold"><?php echo number_format($total_subjects); ?></h3>
                </div>
                <div class="solid-card p-6 rounded-2xl border-l-4 border-red-500">
                    <p class="text-[9px] text-gray-500 uppercase tracking-widest">การเข้าสอบ</p>
                    <h3 class="text-3xl font-bold text-blue-500"><?php echo number_format($total_exams); ?></h3>
                </div>
            </div>

            <section>
                <div class="flex justify-between items-center mb-4">
                    <h4 class="text-xs font-bold text-blue-500 uppercase italic tracking-wider">รายงานรายวิชาในคลังข้อสอบ</h4>
                    <input type="text" id="subSearch" onkeyup="filterTable()" placeholder="ค้นหารายวิชา..." class="bg-[#1a1a1a] border border-white/10 text-xs rounded-lg px-4 py-2 text-white outline-none focus:border-blue-500 w-64">
                </div>
                <div class="solid-card rounded-2xl overflow-hidden shadow-2xl">
                    <table class="w-full text-left text-sm" id="subTable">
                        <thead class="bg-[#1a1a1a] text-[10px] uppercase text-gray-400 border-b border-white/10">
                            <tr>
                                <th class="p-5">1. รหัสวิชา</th>
                                <th class="p-5">2. ชื่อรายวิชา</th>
                                <th class="p-5">3. แผนก</th>
                                <th class="p-5 text-center border-l border-white/10">4. ในคลัง</th>
                                <th class="p-5 text-center border-l border-white/10 text-blue-400">5. ใช้จริง (ข้อ)</th>
                                <th class="p-5 text-center border-l border-white/10 text-teal-400">6. เวลา (นาที)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/5">
                            <?php foreach($subject_inventory as $s): ?>
                            <tr class="hover:bg-[#1a1f2e] transition">
                                <td class="p-5 font-mono text-blue-500 font-bold"><?php echo $s['subject_code']; ?></td>
                                <td class="p-5 text-white/90 font-medium"><?php echo $s['subject_name']; ?></td>
                                <td class="p-5 text-gray-400 text-xs"><?php echo $s['dept_name']; ?></td>
                                <td class="p-5 text-center border-l border-white/10"><?php echo number_format($s['q_bank']); ?> ข้อ</td>
                                <td class="p-5 text-center border-l border-white/10 font-bold text-blue-400"><?php echo $s['exam_limit'] ?: '20'; ?></td>
                                <td class="p-5 text-center border-l border-white/10 font-bold text-teal-400"><?php echo $s['exam_duration'] ?: '60'; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section>
                <h4 class="text-xs font-bold text-gray-500 uppercase italic mb-4">สรุปข้อมูลแผนก (คลิกเพื่อดูชื่ออาจารย์/นักเรียน)</h4>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <?php foreach($dept_data as $d): ?>
                    <div onclick="openDeptModal(<?php echo $d['dept_id']; ?>, '<?php echo $d['dept_name']; ?>')" class="solid-card p-6 rounded-2xl hover:bg-[#1a1a1a] transition-all cursor-pointer group border border-white/5">
                        <h5 class="text-sm font-bold text-white mb-4 group-hover:text-blue-500"><?php echo $d['dept_name']; ?></h5>
                        <div class="flex justify-between text-[10px] text-gray-500 font-bold">
                            <span>Teacher: <b class="text-white"><?php echo $d['t_count']; ?></b></span>
                            <span>Student: <b class="text-white"><?php echo $d['s_count']; ?></b></span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>
        </div>

        <div id="graphic-view" class="hidden space-y-8">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="solid-card p-6 rounded-3xl min-h-[400px]">
                    <h4 class="text-[10px] uppercase text-gray-500 font-bold mb-4 tracking-widest">1. จำนวนสมาชิกรายแผนก</h4>
                    <div class="h-[320px]"><canvas id="memberLineChart"></canvas></div>
                </div>

                <div class="solid-card p-6 rounded-3xl min-h-[400px]">
                    <h4 class="text-[10px] uppercase text-gray-500 font-bold mb-4 tracking-widest">2. สัดส่วนรายวิชาต่อแผนก</h4>
                    <div class="h-[320px]"><canvas id="subjectPieChart"></canvas></div>
                </div>

                <div class="solid-card p-6 rounded-3xl min-h-[400px] md:col-span-2">
                    <div class="flex justify-between items-center mb-4">
                        <h4 class="text-[10px] uppercase text-gray-500 font-bold tracking-widest">3. สถิติการเข้าสอบ (คลิกที่จุดเพื่อดูรายวิชา)</h4>
                        <button onclick="renderMainExamChart()" id="backBtn" class="hidden text-[9px] bg-blue-600 px-3 py-1 rounded-full text-white">กลับไปดูภาพรวม</button>
                    </div>
                    <div class="h-[320px]"><canvas id="examInteractiveChart"></canvas></div>
                </div>

                <div class="solid-card p-6 rounded-3xl min-h-[350px] md:col-span-2">
                    <h4 class="text-[10px] uppercase text-gray-500 font-bold mb-4 tracking-widest">4. จำนวนอาจารย์ผู้สอนรายแผนก</h4>
                    <div class="h-[270px]"><canvas id="teacherBarChart"></canvas></div>
                </div>
            </div>
        </div>
    </main>

    <div id="deptModal" class="fixed inset-0 bg-black/95 hidden items-center justify-center z-[999] p-4">
        <div class="solid-card w-full max-w-4xl max-h-[85vh] rounded-3xl overflow-hidden flex flex-col shadow-2xl border-blue-500/20">
            <div class="p-6 border-b border-white/10 flex justify-between items-center bg-[#1a1a1a]">
                <h3 id="modalTitle" class="text-xl font-bold text-blue-500 uppercase"></h3>
                <button onclick="closeModal()" class="text-gray-400 hover:text-white text-3xl">&times;</button>
            </div>
            <div class="p-8 overflow-y-auto grid grid-cols-1 md:grid-cols-2 gap-10">
                <div><h4 class="text-[10px] uppercase text-gray-500 font-black mb-4 border-b border-white/5 pb-2">อาจารย์</h4><div id="teacherList" class="space-y-2"></div></div>
                <div><h4 class="text-[10px] uppercase text-gray-500 font-black mb-4 border-b border-white/5 pb-2">นักเรียน</h4><div id="studentList" class="space-y-2"></div></div>
            </div>
        </div>
    </div>

    <script>
        const deptData = <?php echo json_encode($dept_data); ?>;
        const subjectData = <?php echo json_encode($subject_counts); ?>;
        const deptSubExams = <?php echo json_encode($dept_subject_exams); ?>;
        const details = <?php echo json_encode($details); ?>;
        let myCharts = {};

        function switchView(type) {
            document.getElementById('numeric-view').classList.toggle('hidden', type !== 'numeric');
            document.getElementById('graphic-view').classList.toggle('hidden', type !== 'graphic');
            document.getElementById('btn-num').classList.toggle('active', type === 'numeric');
            document.getElementById('btn-gra').classList.toggle('active', type === 'graphic');
            if(type === 'graphic') renderCharts();
        }

        function renderCharts() {
            Object.values(myCharts).forEach(c => c.destroy());
            
            // 1. Line Member
            myCharts.member = new Chart(document.getElementById('memberLineChart'), {
                type: 'line',
                data: { labels: deptData.map(d => d.dept_name), datasets: [{ label: 'สมาชิก', data: deptData.map(d => parseInt(d.t_count)+parseInt(d.s_count)), borderColor: '#3b82f6', tension: 0.4, fill: true, backgroundColor: 'rgba(59, 130, 246, 0.1)' }] },
                options: { responsive: true, maintainAspectRatio: false }
            });

            // 2. Pie Subjects
            myCharts.sub = new Chart(document.getElementById('subjectPieChart'), {
                type: 'pie',
                data: { labels: subjectData.map(d => d.dept_name), datasets: [{ data: subjectData.map(d => d.sub_count), backgroundColor: ['#3b82f6','#10b981','#f59e0b','#ef4444','#8b5cf6','#ec4899'] }] },
                options: { responsive: true, maintainAspectRatio: false }
            });

            // 3. Interactive Exam
            renderMainExamChart();

            // 4. Teacher Bar
            myCharts.teacher = new Chart(document.getElementById('teacherBarChart'), {
                type: 'bar',
                data: { labels: deptData.map(d => d.dept_name), datasets: [{ label: 'อาจารย์', data: deptData.map(d => d.t_count), backgroundColor: '#10b981' }] },
                options: { responsive: true, maintainAspectRatio: false }
            });
        }

        function renderMainExamChart() {
            if(myCharts.exam) myCharts.exam.destroy();
            document.getElementById('backBtn').classList.add('hidden');
            myCharts.exam = new Chart(document.getElementById('examInteractiveChart'), {
                type: 'line',
                data: { labels: deptData.map(d => d.dept_name), datasets: [{ label: 'ยอดสอบรวมรายแผนก', data: deptData.map(d => d.ex_count), borderColor: '#f59e0b', tension: 0.3, pointRadius: 5 }] },
                options: { 
                    responsive: true, maintainAspectRatio: false,
                    onClick: (e, el) => { if(el.length > 0) renderSubExamChart(deptData[el[0].index].dept_id, deptData[el[0].index].dept_name); }
                }
            });
        }

        function renderSubExamChart(id, name) {
            if(!deptSubExams[id]) return;
            myCharts.exam.destroy();
            document.getElementById('backBtn').classList.remove('hidden');
            myCharts.exam = new Chart(document.getElementById('examInteractiveChart'), {
                type: 'bar',
                data: { labels: deptSubExams[id].map(s => s.name), datasets: [{ label: `วิชาใน ${name}`, data: deptSubExams[id].map(s => s.count), backgroundColor: '#6366f1' }] },
                options: { responsive: true, maintainAspectRatio: false }
            });
        }

        function openDeptModal(id, name) {
            document.getElementById('modalTitle').innerText = name;
            const tL = document.getElementById('teacherList'), sL = document.getElementById('studentList');
            tL.innerHTML = ''; sL.innerHTML = '';
            if (details[id]) {
                details[id].forEach(u => {
                    const h = `<div class="p-3 bg-white/5 rounded-xl text-xs text-white border border-white/5">${u.first_name} ${u.last_name}</div>`;
                    if (u.role_id == 2) tL.innerHTML += h; else sL.innerHTML += h;
                });
            }
            document.getElementById('deptModal').classList.replace('hidden', 'flex');
        }
        function closeModal() { document.getElementById('deptModal').classList.replace('flex', 'hidden'); }
        function filterTable() {
            let val = document.getElementById("subSearch").value.toUpperCase();
            document.querySelectorAll("#subTable tbody tr").forEach(tr => tr.style.display = tr.innerText.toUpperCase().includes(val) ? "" : "none");
        }
    </script>
</body>
</html>