<?php
session_start();
include("db.php");

if (!isset($_SESSION['username']) || $_SESSION['user_type'] != 'admin') {
    header("Location: index.html");
    exit();
}

$username = isset($_GET['username']) ? $_GET['username'] : null;

if (!$username) {
    die("No trainee selected.");
}

try {
    // Fetch trainee details from trainee_details table using username
    $stmt_trainee = $conn->prepare("SELECT id, trainee_name, email, mobile, college, training_start, training_end, instructor_name, username FROM trainee_details WHERE username=?");
    if (!$stmt_trainee) {
        throw new Exception("Prepare failed: " . $conn->error);
    }
    
    $stmt_trainee->bind_param("s", $username);
    $stmt_trainee->execute();
    $trainee_result = $stmt_trainee->get_result();
    
    if ($trainee_result->num_rows === 0) {
        throw new Exception("Trainee not found in the system.");
    }
    
    $trainee_data = $trainee_result->fetch_assoc();
    $trainee_name = $trainee_data['trainee_name'];
    
    // Fetch daily reports using username from daily_reports table
    $stmt_reports = $conn->prepare("SELECT id, username, report_date, report_text FROM daily_reports WHERE username=? ORDER BY report_date DESC");
    if (!$stmt_reports) {
        throw new Exception("Prepare failed: " . $conn->error);
    }
    
    $stmt_reports->bind_param("s", $username);
    $stmt_reports->execute();
    $reports_result = $stmt_reports->get_result();
    
    $error = null;
    
} catch (Exception $e) {
    $error = $e->getMessage();
    $trainee_data = null;
    $reports_result = null;
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trainee Report - <?= htmlspecialchars($trainee_name ?? ''); ?></title>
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
            max-width: 1200px;
            margin: 0 auto;
        }

        .header {
            background: white;
            border-radius: 10px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        .header h1 {
            color: #2c3e50;
            font-size: 28px;
        }

        .header-subtitle {
            color: #7f8c8d;
            font-size: 14px;
        }

        .btn-back {
            background: linear-gradient(135deg, #1abc9c 0%, #16a085 100%);
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
        }

        .btn-back:hover {
            background: linear-gradient(135deg, #16a085 0%, #117a65 100%);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }

        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 5px;
            border: 1px solid #f5c6cb;
            margin-bottom: 20px;
        }

        .info-card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .info-card h3 {
            color: #1abc9c;
            margin-bottom: 20px;
            font-size: 20px;
            border-bottom: 2px solid #1abc9c;
            padding-bottom: 10px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .info-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            border-left: 4px solid #1abc9c;
        }

        .info-label {
            color: #7f8c8d;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 5px;
        }

        .info-value {
            color: #2c3e50;
            font-size: 16px;
            font-weight: 500;
        }

        .reports-section {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .reports-section h3 {
            color: #1abc9c;
            margin-bottom: 20px;
            font-size: 20px;
            border-bottom: 2px solid #1abc9c;
            padding-bottom: 10px;
        }

        .report-item {
            background: #f8f9fa;
            border-left: 4px solid #1abc9c;
            padding: 15px;
            margin-bottom: 15px;
            border-radius: 5px;
            transition: all 0.3s ease;
        }

        .report-item:hover {
            box-shadow: 0 4px 10px rgba(26, 188, 156, 0.2);
            transform: translateY(-2px);
        }

        .report-date {
            color: #1abc9c;
            font-weight: 600;
            font-size: 14px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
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
            padding: 40px;
            background: #f8f9fa;
            border-radius: 5px;
            font-style: italic;
        }

        .stats {
            display: flex;
            gap: 15px;
            margin-top: 20px;
            flex-wrap: wrap;
        }

        .stat-box {
            background: white;
            padding: 15px;
            border-radius: 5px;
            border: 2px solid #ecf0f1;
            flex: 1;
            min-width: 150px;
            text-align: center;
        }

        .stat-number {
            color: #1abc9c;
            font-size: 24px;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #7f8c8d;
            font-size: 12px;
            text-transform: uppercase;
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                align-items: flex-start;
            }

            .info-grid {
                grid-template-columns: 1fr;
            }

            .btn-back {
                width: 100%;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div>
                <h1>Trainee Daily Reports</h1>
                <p class="header-subtitle">SECL Bilaspur Vocational Training</p>
            </div>
            <a href="admin_dashboard.php?action=report" class="btn-back">Back to Trainees</a>
        </div>

        <?php if ($error): ?>
            <div class="error-message">
                <strong>Error:</strong> <?= htmlspecialchars($error); ?>
            </div>
        <?php elseif ($trainee_data): ?>

            <div class="info-card">
                <h3>Trainee Information</h3>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Full Name</div>
                        <div class="info-value"><?= htmlspecialchars($trainee_data['trainee_name']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Username</div>
                        <div class="info-value"><?= htmlspecialchars($trainee_data['username']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Email</div>
                        <div class="info-value"><?= htmlspecialchars($trainee_data['email']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Mobile</div>
                        <div class="info-value"><?= htmlspecialchars($trainee_data['mobile']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">College</div>
                        <div class="info-value"><?= htmlspecialchars($trainee_data['college']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Training Start</div>
                        <div class="info-value"><?= htmlspecialchars($trainee_data['training_start']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Training End</div>
                        <div class="info-value"><?= htmlspecialchars($trainee_data['training_end']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Instructor</div>
                        <div class="info-value"><?= htmlspecialchars($trainee_data['instructor_name']); ?></div>
                    </div>
                </div>
            </div>

            <div class="reports-section">
                <h3>Daily Reports</h3>

                <?php if ($reports_result && $reports_result->num_rows > 0): ?>
                    <div class="stats">
                        <div class="stat-box">
                            <div class="stat-number"><?= $reports_result->num_rows; ?></div>
                            <div class="stat-label">Total Reports</div>
                        </div>
                    </div>

                    <div style="margin-top: 25px;">
                        <?php while ($row = $reports_result->fetch_assoc()): ?>
                            <div class="report-item">
                                <div class="report-date">
                                    <?= htmlspecialchars($row['report_date']); ?>
                                </div>
                                <div class="report-text">
                                    <?= htmlspecialchars($row['report_text']); ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>

                <?php else: ?>
                    <div class="no-reports">
                        No daily reports submitted by this trainee yet.
                    </div>
                <?php endif; ?>
            </div>

        <?php endif; ?>
    </div>
</body>
</html>