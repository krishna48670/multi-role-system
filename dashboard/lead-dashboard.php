<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

include '../db_connect.php';
$username = $_SESSION['username'];
$role = $_SESSION['role'];

// Fetch all projects
$projects_query = "SELECT * FROM lead_projects ORDER BY sr_no ASC";
$projects_result = mysqli_query($conn, $projects_query);

// Calculate stats
$total_projects = mysqli_num_rows($projects_result);
$completed = 0;
$in_progress = 0;
$paid = 0;
$overdue = 0;
$pending = 0;

mysqli_data_seek($projects_result, 0); // Reset pointer
while($project = mysqli_fetch_assoc($projects_result)) {
    if (!empty($project['final_handover'])) {
        $completed++;
    } else if (!empty($project['handed_sabri'])) {
        $in_progress++;
    }
    
    // Check payment status
    $payment_status = strtolower(trim($project['payment'] ?? ''));
    
    if (stripos($payment_status, 'paid') !== false) {
        $paid++;
    } elseif (stripos($payment_status, 'overdue') !== false) {
        $overdue++;
    } elseif ($payment_status == 'pending' || $payment_status == 'not needed' || empty($payment_status) || $payment_status == '#NUM!') {
        // Auto-convert to overdue if it's pending, not needed, empty, or invalid
        $overdue++;
        
        // Auto-update in database
        $update_payment = "UPDATE lead_projects SET payment = 'Overdue' WHERE id = " . $project['id'];
        mysqli_query($conn, $update_payment);
    }
}

mysqli_data_seek($projects_result, 0); // Reset again for display
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lead Sheet Pro - Dashboard</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        .timeline-boxes {
            display: flex;
            gap: 5px;
            margin: 10px 0;
        }
        .timeline-box {
            width: 35px;
            height: 35px;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 700;
            border: 2px solid #e2e8f0;
            background: #f8fafc;
            color: #94a3b8;
        }
        .timeline-box.completed {
            background: #10b981;
            border-color: #059669;
            color: white;
        }
        .btn-details {
            padding: 6px 12px;
            background: #6366f1;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
        }
        .btn-details:hover {
            background: #4f46e5;
        }
        .detail-popup {
            display: none;
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            z-index: 1000;
            max-width: 800px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
        }
        .detail-popup.active {
            display: block;
        }
        .popup-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 999;
        }
        .popup-overlay.active {
            display: block;
        }
        .close-popup {
            position: absolute;
            top: 15px;
            right: 15px;
            font-size: 24px;
            cursor: pointer;
            color: #64748b;
        }
        .detail-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-top: 20px;
        }
        .detail-item {
            padding: 12px;
            background: #f8fafc;
            border-radius: 8px;
        }
        .detail-item strong {
            display: block;
            color: #64748b;
            font-size: 11px;
            margin-bottom: 5px;
            text-transform: uppercase;
        }
        .filter-bar {
            background: white;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .filter-bar input,
        .filter-bar select {
            padding: 10px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
            min-width: 200px;
        }
        .payment-dropdown {
            padding: 4px 8px;
            border-radius: 6px;
            border: 2px solid #e2e8f0;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            min-width: 100px;
            text-align: center;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
        }
        .payment-dropdown:hover {
            transform: translateY(-1px);
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .payment-paid {
            background: #10b981 !important;
            color: white;
            border-color: #059669;
        }
        .payment-overdue {
            background: #ef4444 !important;
            color: white;
            border-color: #dc2626;
        }
        .payment-pending {
            background: #f59e0b !important;
            color: white;
            border-color: #d97706;
        }
        .payment-select {
            width: 100%;
            padding: 6px;
            border-radius: 4px;
            border: 1px solid #ddd;
            font-size: 12px;
            margin-bottom: 5px;
        }
        .save-payment-btn {
            padding: 6px 12px;
            background: #6366f1;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 11px;
            font-weight: 600;
            width: 100%;
            transition: all 0.3s;
        }
        .save-payment-btn:hover {
            background: #4f46e5;
            transform: translateY(-1px);
        }
        .save-payment-btn:disabled {
            background: #94a3b8;
            cursor: not-allowed;
            opacity: 0.7;
        }
        
        /* Success animation */
        @keyframes successFlash {
            0% { 
                background-color: #10b981;
                color: white;
                transform: scale(1.05);
            }
            70% {
                background-color: #10b981;
                color: white;
                transform: scale(1.05);
            }
            100% { 
                background-color: inherit;
                color: inherit;
                transform: scale(1);
            }
        }
        
        .success-flash {
            animation: successFlash 1s ease;
        }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        
        <!-- SIDEBAR -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h3>📊 Lead Sheet Pro</h3>
                <p><?php echo ucfirst($role); ?> Portal</p>
            </div>
            
            <nav>
                <ul class="sidebar-menu">
                    <li><a href="#" class="active"><i class="fas fa-home"></i> <span>Dashboard</span></a></li>
                    <li><a href="#projects"><i class="fas fa-folder"></i> <span>Projects</span></a></li>
                    <li><a href="#" onclick="location.reload()"><i class="fas fa-sync"></i> <span>Refresh</span></a></li>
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
                    <h1>Lead Sheet Pro Installation Tracker</h1>
                    <p style="color: #64748b; margin-top: 5px;">Welcome, <?php echo htmlspecialchars($username); ?>! 👋</p>
                </div>
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($username, 0, 1)); ?>
                    </div>
                    <div>
                        <p style="font-weight: 600;"><?php echo htmlspecialchars($username); ?></p>
                        <p style="font-size: 13px; color: #64748b;"><?php echo ucfirst($role); ?></p>
                    </div>
                </div>
            </div>
            
            <!-- STATS CARDS -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon primary">
                            <i class="fas fa-folder-open"></i>
                        </div>
                    </div>
                    <div class="stat-value"><?php echo $total_projects; ?></div>
                    <div class="stat-label">Total Projects</div>
                    <div class="stat-change positive">
                        <i class="fas fa-database"></i> Live Data
                    </div>
                </div>
                
                <div class="stat-card success">
                    <div class="stat-header">
                        <div class="stat-icon success">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                    <div class="stat-value"><?php echo $completed; ?></div>
                    <div class="stat-label">Completed</div>
                    <div class="stat-change positive">
                        <i class="fas fa-trophy"></i> Finished
                    </div>
                </div>
                
                <div class="stat-card warning">
                    <div class="stat-header">
                        <div class="stat-icon warning">
                            <i class="fas fa-spinner"></i>
                        </div>
                    </div>
                    <div class="stat-value"><?php echo $in_progress; ?></div>
                    <div class="stat-label">In Progress</div>
                    <div class="stat-change">
                        <i class="fas fa-tools"></i> Active
                    </div>
                </div>
                
                <div class="stat-card success">
                    <div class="stat-header">
                        <div class="stat-icon success">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                    </div>
                    <div class="stat-value"><?php echo $paid; ?></div>
                    <div class="stat-label">Paid Projects</div>
                    <div class="stat-change positive">
                        <i class="fas fa-money-bill-wave"></i> Received
                    </div>
                </div>
                
                <div class="stat-card danger">
                    <div class="stat-header">
                        <div class="stat-icon danger">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                    </div>
                    <div class="stat-value"><?php echo $overdue; ?></div>
                    <div class="stat-label">Overdue</div>
                    <div class="stat-change negative">
                        <i class="fas fa-clock"></i> Pending Payment
                    </div>
                </div>
            </div>
            
            <!-- FILTER BAR -->
            <div class="filter-bar">
                <input type="text" id="searchInput" placeholder="🔍 Search company or contact..." onkeyup="filterTable()">
                <select id="paymentFilter" onchange="filterTable()">
                    <option value="">All Payments</option>
                    <option value="paid">Paid</option>
                    <option value="overdue">Overdue</option>
                    <option value="pending">Pending</option>
                </select>
                <select id="statusFilter" onchange="filterTable()">
                    <option value="">All Status</option>
                    <option value="completed">Completed</option>
                    <option value="progress">In Progress</option>
                    <option value="pending">Pending</option>
                </select>
            </div>
            
            <!-- PROJECTS TABLE -->
            <div class="card" id="projects">
                <div class="card-header">
                    <h3><i class="fas fa-table"></i> All Projects (<span id="projectCount"><?php echo $total_projects; ?></span>)</h3>
                    <button onclick="location.reload()" class="view-all" style="cursor: pointer; background: none; border: none; color: #6366f1; font-weight: 600;">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                </div>
                
                <div style="overflow-x: auto;">
                    <table class="tasks-table" id="projectsTable">
                        <thead>
                            <tr>
                                <th>Sr</th>
                                <th>Company</th>
                                <th>Contact</th>
                                <th>Payment</th>
                                <th>Form Date</th>
                                <th>Timeline (10 Stages)</th>
                                <th>Progress</th>
                                <th>Doer</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            mysqli_data_seek($projects_result, 0);
                            while($project = mysqli_fetch_assoc($projects_result)) {
                                // Auto-convert old payment values
                                $payment_value = $project['payment'] ?? '';
                                $payment_lower = strtolower(trim($payment_value));
                                
                                if ($payment_lower == 'not needed' || empty($payment_value) || $payment_value == '#NUM!') {
                                    $payment_value = 'Overdue';
                                    $payment_lower = 'overdue';
                                }
                                
                                // Calculate progress
                                $stages = [
                                    $project['drop_msg_jm'],
                                    $project['stages_approved'],
                                    $project['handed_sabri'],
                                    $project['lsp_made'],
                                    $project['testing_done'],
                                    $project['errors_corrected'],
                                    $project['v1_shown'],
                                    $project['changes_approved'],
                                    $project['changes_done'],
                                    $project['final_handover']
                                ];
                                
                                $completed_stages = 0;
                                foreach($stages as $stage) {
                                    if (!empty($stage) && $stage != '#NUM!') {
                                        $completed_stages++;
                                    }
                                }
                                
                                $progress = round(($completed_stages / 10) * 100);
                                
                                // Status
                                $status = 'pending';
                                if (!empty($project['final_handover'])) {
                                    $status = 'completed';
                                } else if (!empty($project['handed_sabri'])) {
                                    $status = 'progress';
                                }
                                
                                echo '<tr class="project-row" 
                                        data-company="' . strtolower($project['company_name']) . '"
                                        data-contact="' . strtolower($project['contact_person'] ?? '') . '"
                                        data-payment="' . $payment_lower . '"
                                        data-status="' . $status . '">';
                                
                                echo '<td><strong>' . $project['sr_no'] . '</strong></td>';
                                echo '<td><strong>' . htmlspecialchars($project['company_name']) . '</strong></td>';
                                echo '<td>' . htmlspecialchars($project['contact_person'] ?? '-') . '</td>';
                                
                                // Payment section with dropdown
                                echo '<td>';
                                echo '<div class="payment-dropdown payment-' . $payment_lower . '" onclick="togglePaymentEdit(' . $project['id'] . ', this)">';
                                echo htmlspecialchars($payment_value);
                                echo '</div>';
                                echo '<div id="paymentEdit_' . $project['id'] . '" style="display: none; padding: 5px; background: #f8fafc; border-radius: 6px; margin-top: 5px;">';
                                echo '<select class="payment-select" id="paymentSelect_' . $project['id'] . '">';
                                echo '<option value="Paid" ' . ($payment_lower == 'paid' ? 'selected' : '') . '>Paid</option>';
                                echo '<option value="Overdue" ' . ($payment_lower == 'overdue' ? 'selected' : '') . '>Overdue</option>';
                                echo '<option value="Pending" ' . ($payment_lower == 'pending' ? 'selected' : '') . '>Pending</option>';
                                echo '</select>';
                                echo '<button class="save-payment-btn" onclick="updatePayment(' . $project['id'] . ')">Save</button>';
                                echo '</div>';
                                echo '</td>';
                                
                                echo '<td><small>' . htmlspecialchars($project['form_filled_date'] ?? '-') . '</small></td>';
                                
                                // Timeline boxes
                                echo '<td>';
                                echo '<div class="timeline-boxes">';
                                for($i = 0; $i < 10; $i++) {
                                    $stageCompleted = !empty($stages[$i]) && $stages[$i] != '#NUM!';
                                    $boxClass = $stageCompleted ? 'completed' : '';
                                    echo '<div class="timeline-box ' . $boxClass . '" title="Stage ' . ($i+1) . '">' . ($i+1) . '</div>';
                                }
                                echo '</div>';
                                echo '</td>';
                                
                                // Progress
                                echo '<td>';
                                echo '<div class="progress-bar" style="width: 100px; height: 8px; background: #e2e8f0; border-radius: 4px; overflow: hidden;">';
                                echo '<div style="width: ' . $progress . '%; height: 100%; background: linear-gradient(90deg, #6366f1, #8b5cf6);"></div>';
                                echo '</div>';
                                echo '<small style="color: #64748b;">' . $progress . '%</small>';
                                echo '</td>';
                                
                                echo '<td><small><strong>' . htmlspecialchars($project['doer'] ?? '-') . '</strong></small></td>';
                                echo '<td><button class="btn-details" onclick="showDetails(' . $project['id'] . ')">View</button></td>';
                                echo '</tr>';
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
        </main>
        
    </div>
    
    <!-- POPUP OVERLAY -->
    <div class="popup-overlay" id="popupOverlay" onclick="closePopup()"></div>
    
    <!-- DETAIL POPUP -->
    <div class="detail-popup" id="detailPopup">
        <span class="close-popup" onclick="closePopup()">&times;</span>
        <h2 id="popupTitle">Project Details</h2>
        <div id="popupContent"></div>
    </div>
    
    <script>
// Global variables
const projects = <?php 
    mysqli_data_seek($projects_result, 0);
    $arr = [];
    while($p = mysqli_fetch_assoc($projects_result)) {
        // Auto-convert payment values for JSON
        $payment_value = $p['payment'] ?? '';
        $payment_lower = strtolower(trim($payment_value));
        if ($payment_lower == 'not needed' || empty($payment_value) || $payment_value == '#NUM!') {
            $p['payment'] = 'Overdue';
        }
        $arr[] = $p;
    }
    echo json_encode($arr); 
?>;

// Payment update functions
let activeEdit = null;

function togglePaymentEdit(projectId, element) {
    const editDiv = document.getElementById('paymentEdit_' + projectId);
    
    // Close any other active edit
    if (activeEdit && activeEdit !== editDiv) {
        const prevDropdown = activeEdit.previousElementSibling;
        activeEdit.style.display = 'none';
        if (prevDropdown) {
            prevDropdown.style.display = 'flex';
        }
    }
    
    // Toggle current edit
    if (editDiv.style.display === 'none' || editDiv.style.display === '') {
        editDiv.style.display = 'block';
        element.style.display = 'none';
        activeEdit = editDiv;
        
        // Focus on the select element for better UX
        setTimeout(() => {
            const selectEl = document.getElementById('paymentSelect_' + projectId);
            if (selectEl) selectEl.focus();
        }, 100);
    } else {
        editDiv.style.display = 'none';
        element.style.display = 'flex';
        activeEdit = null;
    }
}

function updatePayment(projectId) {
    const selectElement = document.getElementById('paymentSelect_' + projectId);
    const newPayment = selectElement.value;
    const editDiv = document.getElementById('paymentEdit_' + projectId);
    const dropdownElement = editDiv.previousElementSibling;
    
    // Validate selection
    if (!newPayment) {
        alert('Please select a payment status');
        return;
    }
    
    // Show loading state
    const saveBtn = editDiv.querySelector('.save-payment-btn');
    const originalText = saveBtn.textContent;
    saveBtn.textContent = 'Saving...';
    saveBtn.disabled = true;
    saveBtn.style.cursor = 'wait';
    
    // Store original values
    const originalPayment = dropdownElement.textContent;
    const originalClass = dropdownElement.className;
    
    // Update UI immediately (optimistic update)
    dropdownElement.textContent = newPayment;
    dropdownElement.className = 'payment-dropdown payment-' + newPayment.toLowerCase();
    
    // Send AJAX request to update database
    // Try different paths to find the update_payment.php file
    const possiblePaths = [
        'update_payment.php',                    // Same folder (dashboard/)
        '../update_payment.php',                 // Parent folder (root/)
        './update_payment.php',                  // Current folder
        window.location.pathname.split('/').slice(0, -1).join('/') + '/update_payment.php' // Relative to current
    ];
    
    // Function to try each path
    const tryUpdate = (pathIndex = 0) => {
        if (pathIndex >= possiblePaths.length) {
            // All paths failed
            saveBtn.textContent = originalText;
            saveBtn.disabled = false;
            saveBtn.style.cursor = 'pointer';
            alert('Error: Cannot find update_payment.php file. Please check if the file exists in the dashboard folder.');
            
            // Revert UI
            dropdownElement.textContent = originalPayment;
            dropdownElement.className = originalClass;
            editDiv.style.display = 'block';
            dropdownElement.style.display = 'none';
            return;
        }
        
        const path = possiblePaths[pathIndex];
        console.log('Trying path:', path);
        
        fetch(path, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'project_id=' + projectId + '&payment=' + encodeURIComponent(newPayment)
        })
        .then(response => {
            console.log('Response status:', response.status, 'Path:', path);
            
            if (!response.ok) {
                // Try next path if 404
                if (response.status === 404 && pathIndex < possiblePaths.length - 1) {
                    console.log('404 - Trying next path...');
                    tryUpdate(pathIndex + 1);
                    return null;
                }
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.text();
        })
        .then(data => {
            if (!data) return; // Skip if we're trying next path
            
            // Restore button state
            saveBtn.textContent = originalText;
            saveBtn.disabled = false;
            saveBtn.style.cursor = 'pointer';
            
            console.log('Server response:', data);
            
            // Check response
            if (data.includes('success') || data.trim() === 'success' || data.includes('Payment updated')) {
                // Success - hide edit section and show dropdown
                editDiv.style.display = 'none';
                dropdownElement.style.display = 'flex';
                activeEdit = null;
                
                // Update data attribute for filtering
                const row = dropdownElement.closest('.project-row');
                row.setAttribute('data-payment', newPayment.toLowerCase());
                
                // Show success animation
                dropdownElement.classList.add('success-flash');
                setTimeout(() => {
                    dropdownElement.classList.remove('success-flash');
                }, 1000);
                
                // Optional: Show success message
                console.log('Payment updated successfully via path: ' + path);
                
            } else {
                // Error from server
                alert('Error: ' + data);
                
                // Revert UI changes
                dropdownElement.textContent = originalPayment;
                dropdownElement.className = originalClass;
                
                // Keep edit section open for retry
                editDiv.style.display = 'block';
                dropdownElement.style.display = 'none';
            }
        })
        .catch(error => {
            if (error.message.includes('404') && pathIndex < possiblePaths.length - 1) {
                // Try next path
                tryUpdate(pathIndex + 1);
                return;
            }
            
            // Restore button state
            saveBtn.textContent = originalText;
            saveBtn.disabled = false;
            saveBtn.style.cursor = 'pointer';
            
            console.error('Fetch Error:', error);
            alert('Network error: ' + error.message + '\nPlease check console for details.');
            
            // Revert UI on network error
            dropdownElement.textContent = originalPayment;
            dropdownElement.className = originalClass;
            editDiv.style.display = 'block';
            dropdownElement.style.display = 'none';
        });
    };
    
    // Start trying paths
    tryUpdate(0);
}

// Close payment edit when clicking outside
document.addEventListener('click', function(event) {
    if (activeEdit && !activeEdit.contains(event.target) && 
        !event.target.classList.contains('payment-dropdown') &&
        !event.target.closest('.payment-dropdown')) {
        
        const dropdown = activeEdit.previousElementSibling;
        if (dropdown) {
            activeEdit.style.display = 'none';
            dropdown.style.display = 'flex';
            activeEdit = null;
        }
    }
});

// Escape key to cancel edit
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape' && activeEdit) {
        const dropdown = activeEdit.previousElementSibling;
        if (dropdown) {
            activeEdit.style.display = 'none';
            dropdown.style.display = 'flex';
            activeEdit = null;
        }
    }
});

// Existing functions (keep these as they are)
function showDetails(id) {
    const project = projects.find(p => p.id == id);
    if (!project) return;
    
    document.getElementById('popupTitle').textContent = project.company_name + ' - Full Details';
    
    const content = `
        <div class="detail-grid">
            <div class="detail-item"><strong>Company</strong>${project.company_name}</div>
            <div class="detail-item"><strong>Contact Person</strong>${project.contact_person || '-'}</div>
            <div class="detail-item"><strong>Payment</strong>${project.payment || '-'}</div>
            <div class="detail-item"><strong>Total Days</strong>${project.total_days || '-'}</div>
            <div class="detail-item"><strong>Form Filled</strong>${project.form_filled_date || '-'}</div>
            <div class="detail-item"><strong>No. of Callers</strong>${project.no_of_callers || '-'}</div>
            
            <div class="detail-item"><strong>1️⃣ Drop Msg to JM</strong>${project.drop_msg_jm || '-'}</div>
            <div class="detail-item"><strong>2️⃣ Stages Approved</strong>${project.stages_approved || '-'}</div>
            <div class="detail-item"><strong>3️⃣ Handed to Sabri</strong>${project.handed_sabri || '-'}</div>
            <div class="detail-item"><strong>4️⃣ LSP Made</strong>${project.lsp_made || '-'}</div>
            <div class="detail-item"><strong>5️⃣ Testing Done</strong>${project.testing_done || '-'}</div>
            <div class="detail-item"><strong>6️⃣ Errors Corrected</strong>${project.errors_corrected || '-'}</div>
            <div class="detail-item"><strong>7️⃣ V1 Shown</strong>${project.v1_shown || '-'}</div>
            <div class="detail-item"><strong>8️⃣ Changes Approved</strong>${project.changes_approved || '-'}</div>
            <div class="detail-item"><strong>9️⃣ Changes Done</strong>${project.changes_done || '-'}</div>
            <div class="detail-item"><strong>🎉 Final Handover</strong>${project.final_handover || '-'}</div>
            
            <div class="detail-item"><strong>Subscription Fee</strong>${project.subscription_fee || '-'}</div>
            <div class="detail-item"><strong>Username/Password</strong>${project.username_password || '-'}</div>
            <div class="detail-item"><strong>Doer</strong>${project.doer || '-'}</div>
        </div>
    `;
    
    document.getElementById('popupContent').innerHTML = content;
    document.getElementById('popupOverlay').classList.add('active');
    document.getElementById('detailPopup').classList.add('active');
}

function closePopup() {
    document.getElementById('popupOverlay').classList.remove('active');
    document.getElementById('detailPopup').classList.remove('active');
}

function filterTable() {
    const searchText = document.getElementById('searchInput').value.toLowerCase();
    const paymentFilter = document.getElementById('paymentFilter').value.toLowerCase();
    const statusFilter = document.getElementById('statusFilter').value.toLowerCase();
    
    const rows = document.querySelectorAll('.project-row');
    let visible = 0;
    
    rows.forEach(row => {
        const company = row.getAttribute('data-company');
        const contact = row.getAttribute('data-contact');
        const payment = row.getAttribute('data-payment');
        const status = row.getAttribute('data-status');
        
        let show = true;
        
        if (searchText && !company.includes(searchText) && !contact.includes(searchText)) {
            show = false;
        }
        
        if (paymentFilter && !payment.includes(paymentFilter)) {
            show = false;
        }
        
        if (statusFilter && status !== statusFilter) {
            show = false;
        }
        
        row.style.display = show ? '' : 'none';
        if (show) visible++;
    });
    
    document.getElementById('projectCount').textContent = visible;
}
</script>
</body>
</html>