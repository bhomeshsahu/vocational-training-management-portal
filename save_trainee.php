<?php
session_start();
include("db.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['trainee_name']);
    $mobile = trim($_POST['mobile']);
    $email = trim($_POST['email']);
    $college = trim($_POST['college']);
    $training_start = $_POST['training_start'];
    $training_end = $_POST['training_end'];
    $instructor = trim($_POST['instructor_name']);

    // Validate 10-digit mobile
    if (!preg_match('/^[0-9]{10}$/', $mobile)) {
        die("<script>alert('❌ Invalid Mobile Number! Enter 10 digits.'); window.history.back();</script>");
    }

    // Create username and default password
    $first3 = substr(strtolower(preg_replace('/\s+/', '', $name)), 0, 3);
    $last3 = substr($mobile, -3);
    $username = $first3 . $last3;
    $password = "user"; // Default password

    // Save trainee details WITH username
    $stmt = $conn->prepare("INSERT INTO trainee_details 
        (trainee_name, mobile, email, college, training_start, training_end, instructor_name, username)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssss", $name, $mobile, $email, $college, $training_start, $training_end, $instructor, $username);
    $stmt->execute();

    // Save login credentials
    $stmt2 = $conn->prepare("INSERT INTO user_master (username, password, user_type) VALUES (?, ?, 'student')");
    $stmt2->bind_param("ss", $username, $password);
    $stmt2->execute();

    echo "<script>
        alert('✅ Trainee Added Successfully!\\nUser ID: $username\\nPassword: $password');
        window.location='admin_dashboard.php';
    </script>";
}
?>