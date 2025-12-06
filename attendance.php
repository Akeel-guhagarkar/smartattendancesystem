<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "attendance";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Determine active tab
$activeTab = $_GET['tab'] ?? 'current'; // 'current', 'month', 'year'

// Handle selected month and year
$selectedMonth = $_GET['month'] ?? date('m');
$selectedYear = $_GET['year'] ?? date('Y');

// Generate months list for previous month tab
if ($activeTab === 'month') {
    $prevMonthTime = strtotime("first day of -1 month");
    $prevMonth = date('m', $prevMonthTime);
    $prevYear = date('Y', $prevMonthTime);
}

// Generate years list for previous year tab (from last year down to 2025)
if ($activeTab === 'year') {
    $currentYear = date('Y');
    $years = [];
    for ($y = $currentYear - 1; $y >= 2025; $y--) {
        $years[] = $y;
    }
}

// Check if current year is 2025 for showing the message
$isCurrentYear2025 = (date('Y') == 2025);

// Fetch data based on active tab
if ($activeTab === 'current') {
    $today = date("Y-m-d");
    $checkHoliday = $conn->query("SELECT COUNT(*) AS total FROM attendance WHERE date = '$today'");
    $isHoliday = $checkHoliday->fetch_assoc()['total'] == 0;

    $sql = "SELECT s.roll_no, s.student_name, s.finger_id, s.face_id, a.entry_time, a.exit_time, a.date
            FROM students s
            LEFT JOIN attendance a ON s.roll_no = a.roll_no AND a.date = '$today'
            ORDER BY s.roll_no";
    $result = $conn->query($sql);
} elseif ($activeTab === 'month') {
    $sql = "SELECT s.roll_no, s.student_name, s.finger_id, s.face_id, a.entry_time, a.exit_time, a.date
            FROM students s
            LEFT JOIN attendance a ON s.roll_no = a.roll_no AND MONTH(a.date) = '$selectedMonth' AND YEAR(a.date) = '$selectedYear'
            ORDER BY s.roll_no";
    $result = $conn->query($sql);
} elseif ($activeTab === 'year') {
    $sql = "SELECT s.roll_no, s.student_name, s.finger_id, s.face_id, a.entry_time, a.exit_time, a.date
            FROM students s
            LEFT JOIN attendance a ON s.roll_no = a.roll_no AND YEAR(a.date) = '$selectedYear'
            ORDER BY s.roll_no";
    $result = $conn->query($sql);
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8" />
<title>Attendance System</title>
<!-- Font Awesome for icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
<style>
body {
    font-family: Arial, sans-serif;
    margin:20px;
}
h2 {
    text-align: center;
    margin-top:10px;
    color: #00AEEF;
}
h3 {
    text-align: center;
    margin-bottom: 20px;
}
.logo-container {
    text-align: center;
    margin-bottom: 10px;
}
.logo-container img {
    width:80px;
}
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
}
th, td {
    padding: 8px;
    border: 1px solid #000;
    text-align: center;
}
th {
    background-color: #80d4ff;
}
.green {
    background-color: #ccffcc;
}
.red {
    background-color: #ffcccc;
}
.tabs {
    text-align: center;
    margin-top: 20px;
}
.tab-btn {
    padding: 10px 20px;
    margin: 5px;
    border: none;
    border-radius: 8px;
    font-weight: bold;
    cursor: pointer;
}
.tab-default {
    background-color: #66b3ff;
    color: white;
}
.tab-active {
    background-color: #0052cc;
    color: white;
}
.month-tabs, .year-tabs {
    margin: 10px 0;
    text-align: center;
}
.month-tab {
    padding: 8px 12px;
    margin: 2px;
    border-radius: 6px;
    background-color: #f0f0f0; /* Light blue for inactive */
    cursor: pointer;
    display: inline-block;
}
.month-tab.active {
    background-color: #66b3ff; /* Blue when active */
    color: white;
}
.year-tab {
    padding: 8px 12px;
    margin: 2px;
    border-radius: 6px;
    background-color: #f0f0f0; /* Light gray for inactive */
    cursor: pointer;
    display: inline-block;
}
.year-tab.disabled {
    background-color: #f0f0f0;
    color: red; /* Show message in red */
    cursor: not-allowed;
}
.year-tab.active {
    background-color: #66b3ff;
    color: white;
}
.download-btn {
    background-color: #007bff;
    color: white;
    border: none;
    padding: 8px 14px;
    font-size: 14px;
    border-radius: 5px;
    cursor: pointer;
    float: right;
    margin-right: 2%;
}
.message {
    text-align: center;
    margin: 10px 0;
    font-weight: bold;
    color: red;
}
</style>
</head>
<body>

<!-- Logo and Heading -->
<div class="logo-container">
    <img src="college_logo.png" alt="College Logo" />
</div>
<h2>Finolex Academy of Management and Technology</h2>
<h3>Branch: Electrical Department | Class: SE</h3>

<!-- Main Tabs -->
<div class="tabs">
    <a href="?tab=current">
        <button class="tab-btn <?php echo ($activeTab==='current')?'tab-active':'tab-default'; ?>">
            <i class="fas fa-user-check"></i> Current Attendance
        </button>
    </a>
    <a href="?tab=month">
        <button class="tab-btn <?php echo ($activeTab==='month')?'tab-active':'tab-default'; ?>">
            <i class="fas fa-calendar"></i> Previous Month
        </button>
    </a>
    <a href="?tab=year">
        <button class="tab-btn <?php echo ($activeTab==='year')?'tab-active':'tab-default'; ?>">
            <i class="fas fa-undo"></i> Previous Year
        </button>
    </a>
</div>

<!-- Content: Current / Month / Year -->
<?php if ($activeTab==='current'): ?>
    <?php
    $today = date("Y-m-d");
    $checkHoliday = $conn->query("SELECT COUNT(*) AS total FROM attendance WHERE date = '$today'");
    $isHoliday = $checkHoliday->fetch_assoc()['total'] == 0;
    ?>
    <?php if ($isHoliday): ?>
        <h3 style="color:red;">Today is a Holiday (No attendance marked)</h3>
    <?php endif; ?>
</br>
<!-- Moved PDF download button above the table -->
<button onclick="downloadPDF('current')" class="download-btn"><i class="fas fa-download"></i> Download PDF</button>
<?php
$sql = "SELECT s.roll_no, s.student_name, s.finger_id, s.face_id, a.entry_time, a.exit_time, a.date
        FROM students s
        LEFT JOIN attendance a ON s.roll_no = a.roll_no AND a.date = '$today'
        ORDER BY s.roll_no";
$result = $conn->query($sql);
?>
<?php elseif ($activeTab==='month'): ?>
    <h3 style="text-align:center;">Attendance for <?php echo date('F Y', strtotime($selectedYear.'-'.$selectedMonth.'-01')); ?></h3>
    <button onclick="downloadPDF('month')" class="download-btn"><i class="fas fa-download"></i> Download PDF</button>
<?php elseif ($activeTab==='year'): ?>
    <h3 style="text-align:center;">Attendance for Year <?php echo $selectedYear; ?></h3>
    <button onclick="downloadPDF('year')" class="download-btn"><i class="fas fa-download"></i> Download PDF</button>
<?php endif; ?>

<!-- Sub tabs for months or years -->
<?php if ($activeTab==='month'): ?>
    <div class="month-tabs">
        <?php
        $prevMonthTime = strtotime("first day of -1 month");
        $prevMonth = date('m', $prevMonthTime);
        $prevYear = date('Y', $prevMonthTime);
        for ($m=1; $m<=12; $m++):
            $m_str = sprintf("%02d", $m);
            $label = date('F', mktime(0,0,0,$m,1,$prevYear));
        ?>
        <a href="?tab=month&month=<?=$m_str?>&year=<?=$prevYear?>">
            <div class="month-tab <?php echo ($m_str==$selectedMonth && $activeTab==='month')?'active':''; ?>"><?php echo $label; ?></div>
        </a>
        <?php endfor; ?>
    </div>
<?php elseif ($activeTab==='year'): ?>
    <!-- Year tabs with message for 2025 -->
    <div class="year-tabs">
        <?php
        $currentYear = date('Y');
        for ($y=$currentYear-1; $y>=2025; $y--):
            $isActive = ($y==$selectedYear && $activeTab==='year');
            $isDisabled = ($y==2025);
        ?>
        <?php if ($isDisabled): ?>
            <!-- Show message when year is 2025 -->
            <div class="year-tab disabled">Active After 2025 Ends</div>
        <?php else: ?>
            <a href="?tab=year&year=<?=$y?>">
                <div class="year-tab <?= $isActive?'active':''; ?>"><?= $y ?></div>
            </a>
        <?php endif; ?>
        <?php endfor; ?>
    </div>
<?php endif; ?>

<!-- Attendance Table -->
<table id="attendance-table">
<tr>
    <th>Roll No</th>
    <th>Student Name</th>
    <th>Date</th>
    <th>Finger ID</th>
    <th>Face ID</th>
    <th>Entry Time</th>
    <th>Exit Time</th>
    <th>Total Attendance</th>
</tr>
<?php
if ($result && $result->num_rows > 0):
    while($row = $result->fetch_assoc()):
        $entry = $row['entry_time'];
        $exit = $row['exit_time'];
        $entryColor = is_null($entry) ? "red" : "green";
        $exitColor = is_null($exit) ? "red" : "green";
        $total = 0;
        if (!is_null($entry) && !is_null($exit)) $total=1;
        else if (!is_null($entry) || !is_null($exit)) $total=0.5;
        $dateFormatted = isset($row['date']) ? date("d-m-Y", strtotime($row['date'])) : date("d-m-Y");
        ?>
        <tr>
            <td><?= $row['roll_no'] ?></td>
            <td><?= $row['student_name'] ?></td>
            <td><?= $dateFormatted ?></td>
            <td><?= $row['finger_id'] ?></td>
            <td><?= $row['face_id'] ?></td>
            <td class="<?= $entryColor ?>"><?= $entry ?? '' ?></td>
            <td class="<?= $exitColor ?>"><?= $exit ?? '' ?></td>
            <td><?= $total ?></td>
        </tr>
    <?php
    endwhile;
else:
    echo "<tr><td colspan='8'>No data available</td></tr>";
endif;
?>
</table>

<!-- PDF download script -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.29/jspdf.plugin.autotable.min.js"></script>
<script>
function downloadPDF(period) {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF();
    let title = "";
    if (period==='current') {
        title = "Current Attendance";
    } else if (period==='month') {
        title = "Attendance for <?php echo date('F Y', strtotime($selectedYear.'-'.$selectedMonth.'-01')); ?>";
    } else if (period==='year') {
        title = "Attendance for Year <?php echo $selectedYear; ?>";
    }
    doc.setFontSize(16);
    doc.text("Finolex Academy of Management and Technology", 14, 15);
    doc.setFontSize(12);
    doc.text(title, 14, 22);
    // Generate table from current table
    doc.autoTable({ 
        html: '#attendance-table', 
        startY: 30, 
        styles: { fontSize: 8 }, 
        headStyles: { fillColor: [0, 123, 255] }, 
        theme: 'grid' 
    });
    let filename = "Attendance_" + period + "_" + new Date().toISOString().slice(0,10) + ".pdf";
    // Save the PDF
    doc.save(filename);
}
</script>
</body>
</html>