<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'team') {
    header("Location: ../index.php");
    exit();
}

include '../db_connect.php';
$username = $_SESSION['username'];
$user_id = $_SESSION['user_id'];

// Get user data
$sql = "SELECT * FROM users WHERE id='$user_id'";
$result = mysqli_query($conn, $sql);
$user_data = mysqli_fetch_assoc($result);

// Get team member's statistics
$my_projects = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM projects WHERE user_id='$user_id'"))['total'];

$my_tasks = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM tasks WHERE user_id='$user_id'"))['total'];

$completed_tasks = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM tasks WHERE user_id='$user_id' AND status='completed'"))['total'];

$pending_tasks = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM tasks WHERE user_id='$user_id' AND status='todo'"))['total'];

// Get my projects
$projects = mysqli_query($conn, "SELECT * FROM projects WHERE user_id='$user_id' ORDER BY created_at DESC LIMIT 5");

// Get my tasks
$tasks = mysqli_query($conn, "SELECT t.*, p.project_name FROM tasks t LEFT JOIN projects p ON t.project_id = p.id WHERE t.user_id='$user_id' ORDER BY t.due_date ASC");

// Get my activities
$activities = mysqli_query($conn, "SELECT * FROM activities WHERE user_id='$user_id' ORDER BY created_at DESC LIMIT 6");

// Calculate productivity
$productivity = $my_tasks > 0 ? round(($completed_tasks / $my_tasks) * 100) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Team Member Dashboard</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-wrapper">
        
        <!-- SIDEBAR -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h3>👥 Team Portal</h3>
                <p>Member Dashboard</p>
            </div>
            
            <nav>
                <ul class="sidebar-menu">
                    <li><a href="#" class="active"><i class="fas fa-home"></i> <span>Dashboard</span></a></li>
                    <li><a href="#"><i class="fas fa-folder"></i> <span>My Projects</span></a></li>
                    <li><a href="#"><i class="fas fa-tasks"></i> <span>My Tasks</span></a></li>
                    <li><a href="#"><i class="fas fa-calendar"></i> <span>Calendar</span></a></li>
                    <li><a href="#"><i class="fas fa-clock"></i> <span>Time Tracking</span></a></li>
                    <li><a href="#"><i class="fas fa-comments"></i> <span>Messages</span></a></li>
                    <li><a href="#"><i class="fas fa-user"></i> <span>Profile</span></a></li>
                    <li><a href="#"><i class="fas fa-cog"></i> <span>Settings</span></a></li>
                </ul>
            </nav>
            
            <div class="sidebar-footer">
                <a href="../logout.php" class="logout-btn-sidebar">
                    <i class="fas fa-sign-out-alt"></i> <span>Logout</span>
                </a>
            </div>
        </aside>
        
        <!-- MAIN CONTENT -->
        <main class="main-content">
            
            <!-- HEADER -->
            <div class="dashboard-header">
                <div>
                    <h1>Hello, <?php echo htmlspecialchars($username); ?>! 👋</h1>
                    <p style="color: #64748b; margin-top: 5px;">Ready to tackle today's tasks?</p>
                </div>
                <div class="user-info">
                    <div class="user-avatar" style="background: linear-gradient(135deg, #10b981, #059669);">
                        <?php echo strtoupper(substr($username, 0, 1)); ?>
                    </div>
                    <div>
                        <p style="font-weight: 600; margin-bottom: 2px;"><?php echo htmlspecialchars($username); ?></p>
                        <p style="font-size: 13px; color: #64748b;">Team Member</p>
                    </div>
                </div>
            </div>
            
            <!-- STATS CARDS -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon primary">
                            <i class="fas fa-folder"></i>
                        </div>
                    </div>
                    <div class="stat-value"><?php echo $my_projects; ?></div>
                    <div class="stat-label">My Projects</div>
                    <div class="stat-change positive">
                        <i class="fas fa-briefcase"></i> Active assignments
                    </div>
                </div>
                
                <div class="stat-card success">
                    <div class="stat-header">
                        <div class="stat-icon success">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                    <div class="stat-value"><?php echo $completed_tasks; ?></div>
                    <div class="stat-label">Completed Tasks</div>
                    <div class="stat-change positive">
                        <i class="fas fa-trophy"></i> Great job!
                    </div>
                </div>
                
                <div class="stat-card warning">
                    <div class="stat-header">
                        <div class="stat-icon warning">
                            <i class="fas fa-exclamation-circle"></i>
                        </div>
                    </div>
                    <div class="stat-value"><?php echo $pending_tasks; ?></div>
                    <div class="stat-label">Pending Tasks</div>
                    <div class="stat-change">
                        <i class="fas fa-clock"></i> Need attention
                    </div>
                </div>
                
                <div class="stat-card danger">
                    <div class="stat-header">
                        <div class="stat-icon danger">
                            <i class="fas fa-chart-line"></i>
                        </div>
                    </div>
                    <div class="stat-value"><?php echo $productivity; ?>%</div>
                    <div class="stat-label">Productivity Rate</div>
                    <div class="stat-change positive">
                        <i class="fas fa-arrow-up"></i> Keep it up!
                    </div>
                </div>
            </div>
            
            <!-- CONTENT GRID -->
            <div class="content-grid">
                
                <!-- MY TASKS -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-list-check"></i> My Tasks</h3>
                        <a href="#" class="view-all">View All <i class="fas fa-arrow-right"></i></a>
                    </div>
                    
                    <table class="tasks-table">
                        <thead>
                            <tr>
                                <th>Task</th>
                                <th>Project</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th>Due Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if (mysqli_num_rows($tasks) > 0) {
                                $count = 0;
                                while($task = mysqli_fetch_assoc($tasks)) {
                                    if ($count >= 6) break;
                                    
                                    // Check if task is overdue
                                    $is_overdue = strtotime($task['due_date']) < strtotime('today') && $task['status'] != 'completed';
                                    
                                    echo '<tr' . ($is_overdue ? ' style="background: #fef2f2;"' : '') . '>';
                                    echo '<td>' . htmlspecialchars($task['task_name']) . '</td>';
                                    echo '<td>' . htmlspecialchars($task['project_name']) . '</td>';
                                    echo '<td><span class="task-priority ' . $task['priority'] . '">' . ucfirst($task['priority']) . '</span></td>';
                                    echo '<td><span class="task-status-badge ' . $task['status'] . '">' . str_replace('_', ' ', ucfirst($task['status'])) . '</span></td>';
                                    echo '<td>' . date('M d, Y', strtotime($task['due_date'])) . ($is_overdue ? ' <span style="color: #ef4444;">⚠️ Overdue</span>' : '') . '</td>';
                                    echo '</tr>';
                                    $count++;
                                }
                            } else {
                                echo '<tr><td colspan="5" style="text-align: center; padding: 20px; color: #64748b;">No tasks assigned yet</td></tr>';
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- ACTIVITY FEED -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-clock"></i> My Activity</h3>
                    </div>
                    
                    <div class="activity-list">
                        <?php
                        if (mysqli_num_rows($activities) > 0) {
                            while($activity = mysqli_fetch_assoc($activities)) {
                                $icon_class = 'update';
                                $icon = 'fa-info-circle';
                                
                                if ($activity['activity_type'] == 'task_completed') {
                                    $icon_class = 'completed';
                                    $icon = 'fa-check-circle';
                                } elseif ($activity['activity_type'] == 'file_upload') {
                                    $icon_class = 'upload';
                                    $icon = 'fa-upload';
                                } elseif ($activity['activity_type'] == 'task_started') {
                                    $icon_class = 'update';
                                    $icon = 'fa-play-circle';
                                }
                                
                                echo '<div class="activity-item">';
                                echo '<div class="activity-icon ' . $icon_class . '">';
                                echo '<i class="fas ' . $icon . '"></i>';
                                echo '</div>';
                                echo '<div class="activity-content">';
                                echo '<p>' . htmlspecialchars($activity['description']) . '</p>';
                                echo '<span class="activity-time">' . date('M d, Y - h:i A', strtotime($activity['created_at'])) . '</span>';
                                echo '</div>';
                                echo '</div>';
                            }
                        } else {
                            echo '<p style="color: #64748b; text-align: center; padding: 20px;">No recent activity</p>';
                        }
                        ?>
                    </div>
                </div>
                
            </div>
            
            <!-- MY PROJECTS -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-folder-open"></i> My Projects</h3>
                    <a href="#" class="view-all">View All <i class="fas fa-arrow-right"></i></a>
                </div>
                
                <div class="projects-list">
                    <?php
                    if (mysqli_num_rows($projects) > 0) {
                        while($project = mysqli_fetch_assoc($projects)) {
                            echo '<div class="project-item">';
                            echo '<div class="project-header">';
                            echo '<span class="project-name">' . htmlspecialchars($project['project_name']) . '</span>';
                            echo '<span class="project-status ' . $project['status'] . '">' . ucfirst($project['status']) . '</span>';
                            echo '</div>';
                            echo '<p class="project-description">' . htmlspecialchars($project['description']) . '</p>';
                            echo '<p style="font-size: 12px; color: #64748b; margin-bottom: 10px;">📅 ' . date('M d', strtotime($project['start_date'])) . ' - ' . date('M d, Y', strtotime($project['end_date'])) . '</p>';
                            echo '<div class="progress-bar">';
                            echo '<div class="progress-fill" style="width: ' . $project['progress'] . '%"></div>';
                            echo '</div>';
                            echo '<span class="progress-text">' . $project['progress'] . '% Complete</span>';
                            echo '</div>';
                        }
                    } else {
                        echo '<p style="color: #64748b; text-align: center; padding: 20px;">No projects assigned yet</p>';
                    }
                    ?>
                </div>
            </div>
            
        </main>
        
    </div>
</body>
</html>