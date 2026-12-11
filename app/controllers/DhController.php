<?php
require_once __DIR__ . '/../models/FacultyModel.php';
require_once __DIR__ . '/../models/ReportModel.php';
require_once __DIR__ . '/../helpers/session_helper.php';

$allowed_roles = ['department_head', 'admin', 'super_admin'];
if (!is_logged_in() || !in_array($_SESSION['role'] ?? null, $allowed_roles)) {
    header("Location: /facoms/");
    exit;
}

$facultyModel = new FacultyModel();
$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'add') {
        $data = [
            'first_name' => trim($_POST['first_name'] ?? ''),
            'last_name' => trim($_POST['last_name'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'username' => trim($_POST['username'] ?? ''),
            'password' => trim($_POST['password'] ?? '')
        ];
        $file = $_FILES['photo'] ?? null;
        $ok = $facultyModel->addFaculty($data, $file);
        header("Location: /facoms/app/views/dh/manage_faculty.php?added=" . ($ok ? '1' : '0'));
        exit;
    } elseif ($action === 'edit') {
        $id = intval($_POST['id'] ?? 0);
        $data = [
            'first_name' => trim($_POST['first_name'] ?? ''),
            'last_name' => trim($_POST['last_name'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'username' => trim($_POST['username'] ?? '')
        ];
        // include password if provided
        if (isset($_POST['password'])) {
            $data['password'] = trim($_POST['password']);
        }
        $file = $_FILES['photo'] ?? null;
        $ok = $facultyModel->updateFaculty($id, $data, $file);
        header("Location: /facoms/app/views/dh/manage_faculty.php?edited=" . ($ok ? '1' : '0'));
        exit;
    }
}

// Reports management actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'update_report_status') {
        $id = intval($_POST['id'] ?? 0);
        $status = $_POST['status'] ?? 'pending';
        $rm = new ReportModel();
        $ok = $rm->updateStatus($id, $status);
        header("Location: /facoms/app/views/dh/manage_reports.php?updated=" . ($ok ? '1' : '0'));
        exit;
    } elseif ($action === 'delete_report') {
        $id = intval($_POST['id'] ?? 0);
        $rm = new ReportModel();
        $ok = $rm->deleteReport($id);
        header("Location: /facoms/app/views/dh/manage_reports.php?deleted=" . ($ok ? '1' : '0'));
        exit;
    }
}

if ($action === 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $ok = $facultyModel->deleteFaculty($id);
    header("Location: /facoms/app/views/dh/manage_faculty.php?deleted=" . ($ok ? '1' : '0'));
    exit;
}

if ($action === 'password_request' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $val = intval($_GET['val'] ?? 1);
    $ok = $facultyModel->setPasswordRequest($id, $val);
    header("Location: /facoms/app/views/dh/manage_faculty.php?pwreq=" . ($ok ? '1' : '0'));
    exit;
}

// default: redirect to manage faculty
header("Location: /facoms/app/views/dh/manage_faculty.php");
exit;
?>