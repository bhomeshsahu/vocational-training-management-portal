<?php
session_start();
include("db.php");

if (!isset($_SESSION['username']) || $_SESSION['user_type'] != 'student') {
    header("Location: index.html");
    exit();
}

$username = $_SESSION['username'];

// Check if student using default password "user"
$stmt_check = $conn->prepare("SELECT password FROM user_master WHERE username=?");
$stmt_check->bind_param("s", $username);
$stmt_check->execute();
$res_check = $stmt_check->get_result();
$row_check = $res_check->fetch_assoc();

if ($row_check && $row_check['password'] === 'user') {
    $_SESSION['force_change_password'] = true;
} else {
    $_SESSION['force_change_password'] = false;
}

// Fetch trainee details using USERNAME
$stmt = $conn->prepare("SELECT * FROM trainee_details WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();
$trainee = $result->fetch_assoc();

// Handle daily report submission - FIXED: use username instead of trainee_name
if (isset($_POST['submit_report'])) {
    $report_date = $_POST['report_date'];
    $report_text = trim($_POST['report_text']);
    
    if (empty($report_text)) {
        $report_error = "❌ Report cannot be empty!";
    } else {
        $stmt2 = $conn->prepare("INSERT INTO daily_reports (username, report_date, report_text) VALUES (?, ?, ?)");
        if (!$stmt2) {
            $report_error = "Database error: " . $conn->error;
        } else {
            $stmt2->bind_param("sss", $username, $report_date, $report_text);
            if ($stmt2->execute()) {
                echo "<script>alert('✅ Daily Report Added Successfully!'); window.location='dashboard.php';</script>";
                exit();
            } else {
                $report_error = "Error submitting report: " . $stmt2->error;
            }
        }
    }
}

// Handle password change
if (isset($_POST['change_password'])) {
    $current_password = trim($_POST['current_password']);
    $new_password = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);

    if ($new_password !== $confirm_password) {
        $password_error = "❌ New passwords do not match!";
    } else if (strlen($new_password) < 5) {
        $password_error = "❌ New password must be at least 5 characters long!";
    } else {
        $stmt_pass = $conn->prepare("SELECT * FROM user_master WHERE username=? AND password=? AND user_type='student'");
        $stmt_pass->bind_param("ss", $username, $current_password);
        $stmt_pass->execute();
        $res_pass = $stmt_pass->get_result();

        if ($res_pass->num_rows > 0) {
            $stmt_update = $conn->prepare("UPDATE user_master SET password=? WHERE username=?");
            $stmt_update->bind_param("ss", $new_password, $username);
            $stmt_update->execute();
            $_SESSION['force_change_password'] = false;
            echo "<script>alert('✅ Password changed successfully!'); window.location='dashboard.php';</script>";
            exit();
        } else {
            $password_error = "❌ Current password is incorrect!";
        }
    }
}

// Fetch recent reports for this student
$stmt_reports = $conn->prepare("SELECT id, report_date, report_text FROM daily_reports WHERE username=? ORDER BY report_date DESC LIMIT 5");
$stmt_reports->bind_param("s", $username);
$stmt_reports->execute();
$recent_reports = $stmt_reports->get_result();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
        }

        .header {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .header h2 {
            color: #2c3e50;
            font-size: 24px;
        }

        .header-subtitle {
            color: #7f8c8d;
            font-size: 12px;
        }

        .logout-btn {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            color: white;
            padding: 10px 25px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
        }

        .logout-btn:hover {
            background: linear-gradient(135deg, #c0392b 0%, #a93226 100%);
            transform: translateY(-2px);
        }

        .card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .card h3 {
            color: #1abc9c;
            margin-bottom: 20px;
            font-size: 20px;
            border-bottom: 2px solid #1abc9c;
            padding-bottom: 10px;
        }

        .force-change-card {
            background: #fff3cd;
            border: 2px solid #ffc107;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 20px;
        }

        .force-change-card h3 {
            color: #856404;
            border-color: #ffc107;
        }

        .form-group {
            margin-bottom: 15px;
        }

        label {
            display: block;
            color: #2c3e50;
            font-weight: 600;
            margin-bottom: 8px;
            font-size: 14px;
        }

        input,
        textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #ecf0f1;
            border-radius: 5px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }

        input:focus,
        textarea:focus {
            outline: none;
            border-color: #1abc9c;
            box-shadow: 0 0 5px rgba(26, 188, 156, 0.3);
        }

        textarea {
            resize: vertical;
            min-height: 120px;
        }

        .button-group {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .btn {
            display: inline-block;
            padding: 12px 25px;
            background: linear-gradient(135deg, #1abc9c 0%, #16a085 100%);
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
            font-size: 14px;
            flex: 1;
            min-width: 150px;
            text-align: center;
        }

        .btn:hover {
            background: linear-gradient(135deg, #16a085 0%, #117a65 100%);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }

        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 12px;
            border-radius: 5px;
            border: 1px solid #f5c6cb;
            margin-bottom: 15px;
        }

        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 5px;
            border: 1px solid #c3e6cb;
            margin-bottom: 15px;
        }

        .details-box {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
        }

        .detail-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            border-left: 4px solid #1abc9c;
        }

        .detail-label {
            color: #7f8c8d;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 5px;
        }

        .detail-value {
            color: #2c3e50;
            font-size: 16px;
            font-weight: 500;
        }

        .report-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            border-left: 4px solid #1abc9c;
            margin-bottom: 12px;
        }

        .report-date {
            color: #1abc9c;
            font-weight: 600;
            font-size: 13px;
            margin-bottom: 8px;
        }

        .report-text {
            color: #2c3e50;
            line-height: 1.6;
            white-space: pre-wrap;
            word-break: break-word;
            font-size: 14px;
        }

        .no-reports {
            text-align: center;
            color: #7f8c8d;
            padding: 30px;
            font-style: italic;
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                align-items: flex-start;
            }

            .logout-btn {
                width: 100%;
                text-align: center;
            }

            .button-group {
                flex-direction: column;
            }

            .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <?php if($_SESSION['force_change_password']): ?>
            <!-- Force Change Password Section -->
            <div class="force-change-card">
                <h3>⚠️ Change Default Password</h3>
                <p style="color: #856404; margin-bottom: 20px;">You are using the default password. Please change it for security.</p>
                
                <?php if(isset($password_error)): ?>
                    <div class="error-message"><?php echo $password_error; ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="form-group">
                        <label for="current_password">Current Password:</label>
                        <input type="password" id="current_password" name="current_password" placeholder="Enter current password" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="new_password">New Password:</label>
                        <input type="password" id="new_password" name="new_password" placeholder="Enter new password (min 5 characters)" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password:</label>
                        <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm new password" required>
                    </div>
                    
                    <button type="submit" name="change_password" class="btn">Change Password</button>
                </form>
            </div>

        <?php else: ?>

            <!-- Header -->
            <div class="header">
                <div>
                    <h2>Welcome, <?php echo htmlspecialchars($trainee['trainee_name']); ?> 👋</h2>
                    <p class="header-subtitle">Vocational Training - SECL Bilaspur</p>
                </div>
                <a href="logout.php" class="logout-btn">🚪 Logout</a>
            </div>

            <?php if ($trainee): ?>

                <!-- Dashboard Buttons -->
                <div class="card">
                    <div class="button-group">
                        <button onclick="toggleSection('details')" class="btn">📋 View Details</button>
                        <button onclick="toggleSection('report')" class="btn">📝 Add Report</button>
                        <button onclick="toggleSection('history')" class="btn">📊 Report History</button>
                    </div>
                </div>

                <!-- Trainee Details Section -->
                <div id="details" class="card" style="display:none;">
                    <h3>Your Training Details</h3>
                    <div class="details-box">
                        <div class="detail-item">
                            <div class="detail-label">Full Name</div>
                            <div class="detail-value"><?= htmlspecialchars($trainee['trainee_name']); ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Username</div>
                            <div class="detail-value"><?= htmlspecialchars($trainee['username']); ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Email</div>
                            <div class="detail-value"><?= htmlspecialchars($trainee['email']); ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Mobile</div>
                            <div class="detail-value"><?= htmlspecialchars($trainee['mobile']); ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">College</div>
                            <div class="detail-value"><?= htmlspecialchars($trainee['college']); ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Instructor</div>
                            <div class="detail-value"><?= htmlspecialchars($trainee['instructor_name']); ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Training Start</div>
                            <div class="detail-value"><?= htmlspecialchars($trainee['training_start']); ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Training End</div>
                            <div class="detail-value"><?= htmlspecialchars($trainee['training_end']); ?></div>
                        </div>
                    </div>
                </div>

                <!-- Add Daily Report Form -->
                <div id="report" class="card" style="display:none;">
                    <h3>Add Daily Report</h3>
                    
                    <?php if(isset($report_error)): ?>
                        <div class="error-message"><?php echo $report_error; ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="form-group">
                            <label for="report_date">Date:</label>
                            <input type="date" id="report_date" name="report_date" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="report_text">Daily Report:</label>
                            <textarea id="report_text" name="report_text" placeholder="Write about your daily activities, learnings, and progress..." required></textarea>
                        </div>
                        
                        <button type="submit" name="submit_report" class="btn">💾 Submit Report</button>
                    </form>
                </div>

                <!-- Report History -->
                <div id="history" class="card" style="display:none;">
                    <h3>Recent Reports</h3>
                    <?php if ($recent_reports->num_rows > 0): ?>
                        <?php while ($report = $recent_reports->fetch_assoc()): ?>
                            <div class="report-item">
                                <div class="report-date">📅 <?= htmlspecialchars($report['report_date']); ?></div>
                                <div class="report-text"><?= htmlspecialchars($report['report_text']); ?></div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="no-reports">No reports submitted yet.</div>
                    <?php endif; ?>
                </div>

            <?php else: ?>
                <div class="card" style="text-align: center;">
                    <p style="color: #e74c3c; font-size: 16px;">⚠️ No training details found!</p>
                    <p style="color: #7f8c8d; margin-top: 10px;">Please contact the admin to register.</p>
                    <a href="logout.php" class="btn" style="margin-top: 20px;">Logout</a>
                </div>
            <?php endif; ?>

        <?php endif; ?>
    </div>

    <script>
        function toggleSection(section) {
            const sections = ['details', 'report', 'history'];
            sections.forEach(sec => {
                document.getElementById(sec).style.display = 'none';
            });
            document.getElementById(section).style.display = 'block';
        }
    </script>
</body>
</html>