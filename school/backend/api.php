<?php
session_start();
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user_role = $_SESSION['role'];
$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

function checkRole($allowed_roles) {
    global $user_role;
    if (!in_array($user_role, $allowed_roles)) {
        echo json_encode(['error' => 'Access denied']);
        exit;
    }
}

switch($action) {
    // ========== EXAMS (using exam_list table) ==========
    case 'get_exams':
        $stmt = $pdo->query("SELECT * FROM exam_list ORDER BY exam_date ASC");
        echo json_encode($stmt->fetchAll());
        break;
        
    case 'add_exam':
        checkRole(['admin', 'staff']);
        if($method === 'POST') {
            $data = json_decode(file_get_contents('php://input'), true);
            $stmt = $pdo->prepare("INSERT INTO exam_list (subject, exam_date, exam_time, room) VALUES (?, ?, ?, ?)");
            $stmt->execute([$data['subject'], $data['date'], $data['time'], $data['room']]);
            echo json_encode(['success' => true]);
        }
        break;
        
    case 'delete_exam':
        checkRole(['admin']);
        if($method === 'DELETE') {
            $id = $_GET['id'] ?? 0;
            $stmt = $pdo->prepare("DELETE FROM exam_list WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['success' => true]);
        }
        break;
        
    // ========== HOLIDAYS ==========
    case 'get_holidays':
        $stmt = $pdo->query("SELECT * FROM holidays ORDER BY holiday_date ASC");
        echo json_encode($stmt->fetchAll());
        break;
        
    case 'add_holiday':
        checkRole(['admin', 'staff']);
        if($method === 'POST') {
            $data = json_decode(file_get_contents('php://input'), true);
            $stmt = $pdo->prepare("INSERT INTO holidays (occasion, holiday_date, description) VALUES (?, ?, ?)");
            $stmt->execute([$data['occasion'], $data['date'], $data['desc']]);
            echo json_encode(['success' => true]);
        }
        break;
        
    case 'delete_holiday':
        checkRole(['admin']);
        if($method === 'DELETE') {
            $id = $_GET['id'] ?? 0;
            $stmt = $pdo->prepare("DELETE FROM holidays WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['success' => true]);
        }
        break;
        
    // ========== ALUMNI ==========
    case 'get_alumni':
        $stmt = $pdo->query("SELECT * FROM alumni ORDER BY passing_year DESC");
        echo json_encode($stmt->fetchAll());
        break;
        
    case 'add_alumni':
        checkRole(['admin', 'staff']);
        if($method === 'POST') {
            $data = json_decode(file_get_contents('php://input'), true);
            $stmt = $pdo->prepare("INSERT INTO alumni (name, passing_year, profession) VALUES (?, ?, ?)");
            $stmt->execute([$data['name'], $data['year'], $data['role']]);
            echo json_encode(['success' => true]);
        }
        break;
        
    case 'delete_alumni':
        checkRole(['admin']);
        if($method === 'DELETE') {
            $id = $_GET['id'] ?? 0;
            $stmt = $pdo->prepare("DELETE FROM alumni WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['success' => true]);
        }
        break;
        
    // ========== HOSTEL BOOKINGS ==========
    case 'get_bookings':
        $stmt = $pdo->query("SELECT * FROM hostel_bookings ORDER BY created_at DESC");
        echo json_encode($stmt->fetchAll());
        break;
        
    case 'add_booking':
        if($method === 'POST') {
            $data = json_decode(file_get_contents('php://input'), true);
            $stmt = $pdo->prepare("INSERT INTO hostel_bookings (student_name, email, room_type, move_in_date) VALUES (?, ?, ?, ?)");
            $stmt->execute([$data['name'], $data['email'], $data['room'], $data['date']]);
            echo json_encode(['success' => true]);
        }
        break;
        
    case 'delete_booking':
        checkRole(['admin']);
        if($method === 'DELETE') {
            $id = $_GET['id'] ?? 0;
            $stmt = $pdo->prepare("DELETE FROM hostel_bookings WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['success' => true]);
        }
        break;
        
    // ========== DASHBOARD STATS ==========
    case 'dashboard_stats':
        $exams = $pdo->query("SELECT COUNT(*) as count FROM exam_list")->fetch();
        $holidays = $pdo->query("SELECT COUNT(*) as count FROM holidays")->fetch();
        $alumni = $pdo->query("SELECT COUNT(*) as count FROM alumni")->fetch();
        $bookings = $pdo->query("SELECT COUNT(*) as count FROM hostel_bookings")->fetch();
        echo json_encode([
            'exams' => $exams['count'],
            'holidays' => $holidays['count'],
            'alumni' => $alumni['count'],
            'bookings' => $bookings['count']
        ]);
        break;
        
    // ========== USER INFO ==========
    case 'get_user_info':
        echo json_encode([
            'username' => $_SESSION['username'],
            'role' => $_SESSION['role'],
            'full_name' => $_SESSION['full_name']
        ]);
        break;
        
    default:
        echo json_encode(['error' => 'Invalid action']);
}
?>