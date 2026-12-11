<?php
session_start();
require_once __DIR__ . '/../helpers/session_helper.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/UserModel.php';

// Check if user is admin
if (!isset($_SESSION['id']) || !in_array($_SESSION['role'] ?? null, ['admin', 'super_admin'])) {
    header("Location: /facoms/app/views/auth/login.php");
    exit;
}

$db = new Database();
$conn = $db->getConnection();
$userModel = new UserModel();

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'manage_dh':
        handleManageDH();
        break;

    case 'delete_dh':
        handleDeleteDH();
        break;

    default:
        header("Location: /facoms/app/views/admin/dashboard.php");
        exit;
}

/**
 * Handle adding or editing a Department Head
 */
function handleManageDH() {
    global $conn, $userModel;

    $dh_id = $_POST['dh_id'] ?? '';
    $first_name = $_POST['first_name'] ?? '';
    $last_name = $_POST['last_name'] ?? '';
    $email = $_POST['email'] ?? '';
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    // Handle photo upload if provided
    $photoFilename = null;
    if (isset($_FILES['photo']) && isset($_FILES['photo']['error']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $tmp = $_FILES['photo']['tmp_name'];
        $orig = $_FILES['photo']['name'];
        $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif'];
        if (!in_array($ext, $allowed)) {
            $_SESSION['error'] = 'Invalid photo format. Allowed: jpg, png, gif.';
            header("Location: /facoms/app/views/admin/dashboard.php");
            exit;
        }

        $uploadDir = __DIR__ . '/../public/assets/uploads/';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }

        $photoFilename = time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $dest = $uploadDir . $photoFilename;
        if (!move_uploaded_file($tmp, $dest)) {
            $_SESSION['error'] = 'Failed to upload photo.';
            header("Location: /facoms/app/views/admin/dashboard.php");
            exit;
        }
    }

    // Validation
    if (empty($first_name) || empty($last_name) || empty($username)) {
        $_SESSION['error'] = 'First name, last name, and username are required.';
        header("Location: /facoms/app/views/admin/dashboard.php");
        exit;
    }

    // Check if username is unique (for new accounts or if changed)
    if (empty($dh_id)) {
        // New account - password is required
        if (empty($password)) {
            $_SESSION['error'] = 'Password is required for new accounts.';
            header("Location: /facoms/app/views/admin/dashboard.php");
            exit;
        }

        // Check if username already exists
        $checkStmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $checkStmt->execute([$username]);
        if ($checkStmt->fetch()) {
            $_SESSION['error'] = 'Username already exists. Please choose a different username.';
            header("Location: /facoms/app/views/admin/dashboard.php");
            exit;
        }

        // Insert new Department Head
        try {
            if ($photoFilename) {
                $stmt = $conn->prepare("
                    INSERT INTO users (first_name, last_name, email, username, password, photo, role, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, 'department_head', NOW())
                ");
                $stmt->execute([$first_name, $last_name, $email, $username, $password, $photoFilename]);
            } else {
                $stmt = $conn->prepare("
                    INSERT INTO users (first_name, last_name, email, username, password, role, created_at)
                    VALUES (?, ?, ?, ?, ?, 'department_head', NOW())
                ");
                $stmt->execute([$first_name, $last_name, $email, $username, $password]);
            }
            $_SESSION['success'] = 'Department Head account created successfully!';
        } catch (PDOException $e) {
            // cleanup uploaded photo on failure
            if ($photoFilename && file_exists($uploadDir . $photoFilename)) {
                @unlink($uploadDir . $photoFilename);
            }
            $_SESSION['error'] = 'Error creating account: ' . $e->getMessage();
        }
    } else {
        // Edit existing Department Head
        try {
            // fetch existing photo to delete if replaced
            $existingPhoto = null;
            $sel = $conn->prepare("SELECT photo FROM users WHERE id = ? AND role = 'department_head'");
            $sel->execute([$dh_id]);
            $row = $sel->fetch(PDO::FETCH_ASSOC);
            if ($row) $existingPhoto = $row['photo'];

            if (!empty($password)) {
                if ($photoFilename) {
                    $stmt = $conn->prepare("
                        UPDATE users
                        SET first_name = ?, last_name = ?, email = ?, username = ?, password = ?, photo = ?
                        WHERE id = ? AND role = 'department_head'
                    ");
                    $stmt->execute([$first_name, $last_name, $email, $username, $password, $photoFilename, $dh_id]);
                } else {
                    $stmt = $conn->prepare("
                        UPDATE users
                        SET first_name = ?, last_name = ?, email = ?, username = ?, password = ?
                        WHERE id = ? AND role = 'department_head'
                    ");
                    $stmt->execute([$first_name, $last_name, $email, $username, $password, $dh_id]);
                }
            } else {
                if ($photoFilename) {
                    $stmt = $conn->prepare("
                        UPDATE users
                        SET first_name = ?, last_name = ?, email = ?, username = ?, photo = ?
                        WHERE id = ? AND role = 'department_head'
                    ");
                    $stmt->execute([$first_name, $last_name, $email, $username, $photoFilename, $dh_id]);
                } else {
                    $stmt = $conn->prepare("
                        UPDATE users
                        SET first_name = ?, last_name = ?, email = ?, username = ?
                        WHERE id = ? AND role = 'department_head'
                    ");
                    $stmt->execute([$first_name, $last_name, $email, $username, $dh_id]);
                }
            }

            // delete old photo if replaced
            if ($photoFilename && !empty($existingPhoto)) {
                $oldPath = __DIR__ . '/../public/assets/uploads/' . $existingPhoto;
                if (file_exists($oldPath)) @unlink($oldPath);
            }

            $_SESSION['success'] = 'Department Head account updated successfully!';
        } catch (PDOException $e) {
            // cleanup uploaded photo on failure
            if ($photoFilename && file_exists($uploadDir . $photoFilename)) {
                @unlink($uploadDir . $photoFilename);
            }
            $_SESSION['error'] = 'Error updating account: ' . $e->getMessage();
        }
    }

    header("Location: /facoms/app/views/admin/dashboard.php");
    exit;
}

/**
 * Handle deleting a Department Head
 */
function handleDeleteDH() {
    global $conn;

    $dh_id = intval($_GET['id'] ?? 0);

    if ($dh_id <= 0) {
        $_SESSION['error'] = 'Invalid Department Head ID.';
        header("Location: /facoms/app/views/admin/dashboard.php");
        exit;
    }

    try {
        // Check if the user is a department head
        $checkStmt = $conn->prepare("SELECT id FROM users WHERE id = ? AND role = 'department_head'");
        $checkStmt->execute([$dh_id]);

        if (!$checkStmt->fetch()) {
            $_SESSION['error'] = 'Department Head not found.';
            header("Location: /facoms/app/views/admin/dashboard.php");
            exit;
        }

        // Delete the Department Head
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'department_head'");
        $stmt->execute([$dh_id]);

        $_SESSION['success'] = 'Department Head account deleted successfully!';
    } catch (PDOException $e) {
        $_SESSION['error'] = 'Error deleting account: ' . $e->getMessage();
    }

    header("Location: /facoms/app/views/admin/dashboard.php");
    exit;
}
?>
