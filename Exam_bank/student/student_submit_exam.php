<?php
// student/student_submit_exam.php
include('../db_connect.php');
session_start();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = $_SESSION['user_id'];
    $subject_id = intval($_POST['subject_id']);
    $answers = isset($_POST['answer']) ? $_POST['answer'] : [];

    // ดึงค่า exam_limit มาเป็นคะแนนเต็ม
    $s_query = mysqli_query($conn, "SELECT subject_name, exam_limit FROM subjects WHERE subject_id = $subject_id");
    $s_data = mysqli_fetch_assoc($s_query);
    $total_score_limit = intval($s_data['exam_limit']);
    $subject_name = $s_data['subject_name'];

    $score = 0;
    // ตรวจคำตอบ (ตรวจเฉพาะข้อที่ส่งมา)
    foreach ($answers as $q_id => $opt_id) {
        $q_id = intval($q_id);
        $opt_id = intval($opt_id);
        $check = mysqli_query($conn, "SELECT is_correct FROM question_options WHERE option_id = $opt_id AND question_id = $q_id");
        $result = mysqli_fetch_assoc($check);
        if ($result && $result['is_correct'] == 1) {
            $score++;
        }
    }

    // บันทึกผลสอบ
    $insert_sql = "INSERT INTO exam_results (user_id, subject_id, score, total_score, exam_date) 
                   VALUES ($user_id, $subject_id, $score, $total_score_limit, NOW())";
    
    if (mysqli_query($conn, $insert_sql)) {
        header("Location: student_results_view.php?score=$score&total=$total_score_limit&subject=" . urlencode($subject_name));
        exit();
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}