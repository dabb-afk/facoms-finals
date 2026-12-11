<?php
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../helpers/session_helper.php';

class AuthController {
    private $userModel;
    public $error = '';

    public function __construct() {
        $this->userModel = new UserModel();
    }

    public function login() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = trim($_POST['username'] ?? '');
            $password = trim($_POST['password'] ?? '');

            if ($username === '' || $password === '') {
                $this->error = "Please fill both fields.";
                return false;
            }

            $user = $this->userModel->login($username, $password);
            if ($user) {
                $_SESSION['id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];

                if ($user['role'] === 'super_admin' || $user['role'] === 'admin') {
                    header("Location: /facoms/app/views/admin/dashboard.php");
                    exit;
                } elseif ($user['role'] === 'department_head') {
                    header("Location: /facoms/app/views/dh/dashboard.php");
                    exit;
                } elseif ($user['role'] === 'faculty') {
                    header("Location: /facoms/app/views/faculty/dashboard.php");
                    exit;
                } else {
                    $this->error = "Unknown role.";
                    return false;
                }
            } else {
                $this->error = "Invalid username or password.";
                return false;
            }
        }
        return false;
    }
}
?>
