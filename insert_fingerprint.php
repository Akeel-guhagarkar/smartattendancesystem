

<?php
date_default_timezone_set('Asia/Kolkata'); // ✅ ADD THIS LINE ONLY
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "attendance";

// Connect to DB
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get parameters from ESP32
$finger_id = isset($_GET['finger_id']) ? intval($_GET['finger_id']) : 0;
$now_db = date("Y-m-d"); // Format used in database for comparison
$now_display = date("d-m-Y"); // Format you want to store/display
$current_time = date("H:i:s");
$current_hour = date("H"); // Current hour for time checks
$current_minute = date("i"); // Current minute for time checks

// Get roll number based on finger_id
$student_sql = "SELECT roll_no FROM students WHERE finger_id = $finger_id";
$student_result = $conn->query($student_sql);

if ($student_result->num_rows > 0) {
    $row = $student_result->fetch_assoc();
    $roll_no = $row['roll_no'];

    // Check if there's already an attendance entry for today
    $check_sql = "SELECT * FROM attendance WHERE roll_no = $roll_no AND date = '$now_db'";
    $check_result = $conn->query($check_sql);

    if ($check_result->num_rows > 0) {
        $row = $check_result->fetch_assoc();

        // If entry_time already exists, update exit_time
        if (!empty($row['entry_time']) && empty($row['exit_time'])) {
            // Exit time logic: Accept only between 03:15 PM and 03:30 PM
            if ($current_hour == 15 && $current_minute >= 15 && $current_minute <= 30) {
                $update_sql = "UPDATE attendance SET exit_time = '$current_time' WHERE roll_no = $roll_no AND date = '$now_db'";
                $conn->query($update_sql);
                echo "✅ Exit time recorded for Finger ID: $finger_id";

                // ✅ After updating exit_time, calculate total_attendance
                $total_sql = "SELECT entry_time, exit_time FROM attendance WHERE roll_no = $roll_no AND date = '$now_db'";
                $total_result = $conn->query($total_sql);
                if ($total_result->num_rows > 0) {
                    $row = $total_result->fetch_assoc();
                    $entry_time = $row['entry_time'];
                    $exit_time = $row['exit_time'];

                    $total_attendance = 0;
                    if (!empty($entry_time) && !empty($exit_time)) {
                        $total_attendance = 1;
                    } elseif (!empty($entry_time) || !empty($exit_time)) {
                        $total_attendance = 0.5;
                    } else {
                        $total_attendance = 0;
                    }

                    $update_total_sql = "UPDATE attendance SET total_attendance = $total_attendance WHERE roll_no = $roll_no AND date = '$now_db'";
                    $conn->query($update_total_sql);
                }
            } else {
                echo "❌ Exit time can only be marked between 03:15 PM and 03:30 PM";
            }
        }
    } else {
        // Entry time logic: Accept only between 09:15 AM and 09:30 AM
        if ($current_hour == 9 && $current_minute >= 15 && $current_minute <= 30) {
            $insert_sql = "INSERT INTO attendance (roll_no, date, entry_time) VALUES ($roll_no, '$now_db', '$current_time')";
            $conn->query($insert_sql);
            echo "✅ Entry time recorded for Finger ID: $finger_id";

            // ✅ After inserting entry_time, calculate total_attendance
            $total_sql = "SELECT entry_time, exit_time FROM attendance WHERE roll_no = $roll_no AND date = '$now_db'";
            $total_result = $conn->query($total_sql);
            if ($total_result->num_rows > 0) {
                $row = $total_result->fetch_assoc();
                $entry_time = $row['entry_time'];
                $exit_time = $row['exit_time'];

                $total_attendance = 0;
                if (!empty($entry_time) && !empty($exit_time)) {
                    $total_attendance = 1;
                } elseif (!empty($entry_time) || !empty($exit_time)) {
                    $total_attendance = 0.5;
                } else {
                    $total_attendance = 0;
                }

                $update_total_sql = "UPDATE attendance SET total_attendance = $total_attendance WHERE roll_no = $roll_no AND date = '$now_db'";
                $conn->query($update_total_sql);
            }
        } elseif ($current_hour < 9 || ($current_hour == 9 && $current_minute < 15)) {
            // Early for entry
            echo "❌ Wait for Attendance. Entry time starts at 09:15 AM";
        } elseif ($current_hour > 9 || ($current_hour == 9 && $current_minute > 30)) {
            // Late for entry
            echo "❌ You are late for entry. Entry time is between 09:15 AM and 09:30 AM";
        }
    }
} else {
    echo "❌ Invalid Finger ID";
}

$conn->close();
?>