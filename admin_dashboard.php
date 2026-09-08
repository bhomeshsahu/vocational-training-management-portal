<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['user_type'] != 'admin') {
    header("Location: index.html");
    exit();
}
include("db.php");

// Enable error reporting for debugging
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; }
        
        .container { display: flex; height: 100vh; }
        
        /* Sidebar Styling */
        .sidebar { 
            width: 260px; 
            background: linear-gradient(180deg, #2c3e50 0%, #34495e 100%); 
            color: white; 
            display: flex; 
            flex-direction: column; 
            padding: 20px; 
            box-shadow: 2px 0 10px rgba(0,0,0,0.3);
            overflow-y: auto;
        }
        
        .sidebar h2 { 
            text-align: center; 
            margin: 20px 0; 
            font-size: 18px;
            padding-bottom: 15px;
            border-bottom: 2px solid #1abc9c;
        }
        
        .sidebar a { 
            text-decoration: none; 
            color: white; 
            background: linear-gradient(135deg, #1abc9c 0%, #16a085 100%);
            padding: 12px; 
            margin: 10px 0; 
            border-radius: 6px; 
            text-align: center;
            transition: all 0.3s ease;
            font-weight: 500;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }
        
        .sidebar a:hover { 
            background: linear-gradient(135deg, #16a085 0%, #117a65 100%);
            transform: translateX(5px);
            box-shadow: 0 4px 10px rgba(0,0,0,0.3);
        }
        
        .logout-btn { 
            margin-top: auto;
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            transition: all 0.3s ease;
        }
        
        .logout-btn:hover { 
            background: linear-gradient(135deg, #c0392b 0%, #a93226 100%);
            transform: translateX(5px);
        }
        
        /* Main Content */
        .main-content { 
            flex: 1; 
            padding: 30px; 
            text-align: center; 
            overflow-y: auto;
            background: #f8f9fa;
        }
        
        h3 { 
            color: #2c3e50; 
            margin-bottom: 20px;
            font-size: 24px;
        }
        
        /* Form Styling */
        .form-box { 
            background: white; 
            padding: 30px; 
            border-radius: 10px; 
            max-width: 500px; 
            margin: auto; 
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border: 2px solid #ecf0f1;
        }
        
        .form-box h3 {
            margin-bottom: 20px;
            color: #1abc9c;
        }
        
        input, label { 
            width: 100%; 
            padding: 10px; 
            margin: 8px 0; 
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        input:focus {
            outline: none;
            border-color: #1abc9c;
            box-shadow: 0 0 5px rgba(26, 188, 156, 0.3);
        }
        
        .form-box label {
            display: block;
            text-align: left;
            font-weight: bold;
            color: #2c3e50;
            background: none;
            border: none;
            padding: 5px 0;
            margin-top: 10px;
        }
        
        .btn { 
            background: linear-gradient(135deg, #1abc9c 0%, #16a085 100%);
            color: white; 
            padding: 11px; 
            border: none; 
            border-radius: 5px; 
            cursor: pointer; 
            margin-top: 10px; 
            width: 100%;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        }
        
        .btn:hover { 
            background: linear-gradient(135deg, #16a085 0%, #117a65 100%);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }
        
        /* Search Form */
        .search-form { 
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }
        
        .search-form input[type="text"] { 
            width: 300px;
            padding: 10px 15px;
            border: 2px solid #1abc9c;
            border-radius: 5px;
            font-size: 14px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .search-form input[type="submit"] { 
            width: auto; 
            padding: 10px 30px;
            background: linear-gradient(135deg, #1abc9c 0%, #16a085 100%);
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        }
        
        .search-form input[type="submit"]:hover {
            background: linear-gradient(135deg, #16a085 0%, #117a65 100%);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }
        
        /* Table Styling */
        .table-wrapper {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        table { 
            width: 100%; 
            border-collapse: collapse;
            margin: 0;
        }
        
        th { 
            background: linear-gradient(135deg, #1abc9c 0%, #16a085 100%);
            color: white; 
            padding: 12px;
            font-weight: 600;
            text-align: left;
            border-bottom: 3px solid #117a65;
        }
        
        td { 
            border-bottom: 1px solid #ecf0f1; 
            padding: 12px;
            text-align: left;
        }
        
        tr:hover {
            background-color: #f8f9fa;
        }
        
        .btn-small {
            width: auto;
            padding: 8px 15px;
            font-size: 12px;
            margin: 0;
        }
        
        .welcome-box {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            max-width: 600px;
            margin: 50px auto;
        }
        
        .welcome-box h2 {
            color: #1abc9c;
            margin-bottom: 15px;
            font-size: 28px;
        }
        
        .welcome-box p {
            color: #7f8c8d;
            font-size: 16px;
        }

        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="sidebar">
        <h2>👑 Admin Panel</h2>
        <p style="text-align: center; font-size: 14px; color: #bdc3c7; margin-bottom: 20px;">
            <?php echo htmlspecialchars($_SESSION['username']); ?>
        </p>
        <a href="admin_dashboard.php?action=add">➕ Add Trainee</a>
        <a href="admin_dashboard.php?action=report">📊 Show Report</a>
        <a href="logout.php" class="logout-btn">🚪 Logout</a>
    </div>

    <div class="main-content">
        <?php if (isset($_GET['action']) && $_GET['action']=="add"): ?>
            <div class="form-box">
                <h3>➕ Add Trainee Details</h3>
                <form action="save_trainee.php" method="POST">
                    <input type="text" name="trainee_name" placeholder="Trainee Name" required>
                    <input type="text" name="mobile" placeholder="Mobile Number" required pattern="[0-9]{10}" maxlength="10" title="Enter 10 digit mobile number">
                    <input type="email" name="email" placeholder="Email" required>
                    <input type="text" name="college" placeholder="College Name" required>

                    <label>📅 Training Start Date:</label>
                    <input type="date" name="training_start" required>

                    <label>📅 Training End Date:</label>
                    <input type="date" name="training_end" required>

                    <input type="text" name="instructor_name" placeholder="Instructor Name" required>
                    <input type="submit" class="btn" value="💾 Save Trainee">
                </form>
            </div>

        <?php elseif (isset($_GET['action']) && $_GET['action']=="report"): ?>
            
            <?php
            try {
                $search = "";
                $result = null;
                
                if(isset($_GET['search']) && !empty(trim($_GET['search']))){
                    $search = trim($_GET['search']);
                    $like_search = "%$search%";
                    
                    $stmt_report = $conn->prepare("SELECT * FROM trainee_details WHERE trainee_name LIKE ? OR mobile LIKE ? OR username LIKE ? ORDER BY trainee_name ASC");
                    
                    if (!$stmt_report) {
                        throw new Exception("Prepare failed: " . $conn->error);
                    }
                    
                    $stmt_report->bind_param("sss", $like_search, $like_search, $like_search);
                    
                    if (!$stmt_report->execute()) {
                        throw new Exception("Execute failed: " . $stmt_report->error);
                    }
                    
                    $result = $stmt_report->get_result();
                } else {
                    $result = $conn->query("SELECT * FROM trainee_details ORDER BY trainee_name ASC");
                    
                    if (!$result) {
                        throw new Exception("Query failed: " . $conn->error);
                    }
                }
            } catch (Exception $e) {
                echo '<div class="error-message">⚠️ Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
                $result = null;
            }
            ?>

            <h3>📊 All Trainees</h3>

            <!-- Search Form -->
            <form method="GET" class="search-form">
                <input type="hidden" name="action" value="report">
                <input type="text" name="search" placeholder="🔍 Search by Name, Mobile, or Username" value="<?= htmlspecialchars($search); ?>">
                <input type="submit" value="🔍 Search">
            </form>

            <?php if ($result && $result->num_rows > 0): ?>
                <div class="table-wrapper">
                    <table border="0" cellpadding="0" cellspacing="0">
                        <tr>
                            <th>Name</th>
                            <th>User Id</th>
                            <th>Mobile</th>
                            <th>Email</th>
                            <th>College</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Instructor</th>
                            <th>Action</th>
                        </tr>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['trainee_name']); ?></td>
                                <td><strong><?= htmlspecialchars($row['username']); ?></strong></td>
                                <td><?= htmlspecialchars($row['mobile']); ?></td>
                                <td><?= htmlspecialchars($row['email']); ?></td>
                                <td><?= htmlspecialchars($row['college']); ?></td>
                                <td><?= htmlspecialchars($row['training_start']); ?></td>
                                <td><?= htmlspecialchars($row['training_end']); ?></td>
                                <td><?= htmlspecialchars($row['instructor_name']); ?></td>
                                <td>
                                    <form method="GET" action="daily_report_admin.php" style="margin:0; display:inline;">
                                        <input type="hidden" name="username" value="<?= htmlspecialchars($row['username']); ?>">
                                        <input type="submit" class="btn btn-small" value="📝 Report">
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </table>
                </div>
            <?php else: ?>
                <div class="error-message">
                    ⚠️ No trainees found matching your search.
                </div>
            <?php endif; ?>

        <?php else: ?>
            <div class="welcome-box">
                <h2>👋 Welcome Admin!</h2>
                <p>Select an option from the sidebar to get started.</p>
                <p style="margin-top: 20px; font-size: 14px; color: #95a5a6;">
                    📌 Use "Add Trainee" to register new students<br>
                    📌 Use "Show Report" to view all trainees and their reports
                </p>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>