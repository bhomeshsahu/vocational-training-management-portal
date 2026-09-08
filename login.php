<?php
session_start();
include("db.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $user_type = $_POST['role'];

    $sql = "SELECT * FROM user_master WHERE username=? AND password=? AND user_type=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $username, $password, $user_type);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $_SESSION['username'] = $username;
        $_SESSION['user_type'] = $user_type;

        if ($user_type == "student") {
            // Check if password is still default
            $row = $result->fetch_assoc();
            if ($row['password'] == "user") {
                $_SESSION['force_change_password'] = true;
            }
            header("Location: dashboard.php");
        } else {
            header("Location: admin_dashboard.php");
        }
        exit();
    } else {
        echo "<script>alert('Invalid user!'); window.location='index.html';</script>";
    }
}
?>
