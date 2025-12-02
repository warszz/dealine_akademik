<?php
session_start();
require_once __DIR__ . '/../src/Config.php';
require_once __DIR__ . '/../src/DB.php';
require_once __DIR__ . '/../src/Auth.php';
require_once __DIR__ . '/../src/Deadline.php';
require_once __DIR__ . '/../src/Notification.php';
require_once __DIR__ . '/../src/AnalyticsService.php';
// Inisialisasi DB
DB::init();

$action = $_GET['action'] ?? 'home';


// Handle logout
if($action == 'logout'){ 
    Auth::logout(); 
    header('Location: /'); 
    exit; 
}

// Handle login POST
if($action == 'login' && $_SERVER['REQUEST_METHOD'] == 'POST'){
    if(Auth::attempt($_POST['username'] ?? '', $_POST['password'] ?? '')) {
        header('Location: /?action=deadlines');
        exit;
    } else { 
        $err = "Login gagal"; 
        include __DIR__.'/../views/auth/login.php'; 
    }
    exit;
}

// Handle register POST
if($action == 'register' && $_SERVER['REQUEST_METHOD'] == 'POST'){
    // Handle registration form submission
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $email = $_POST['email'] ?? '';
    
    if(empty($username) || empty($password)) {
        $error = "Username dan password harus diisi";
        include __DIR__.'/../views/auth/register.php';
        exit;
    }
    
    $pdo = DB::pdo();
    // Cek apakah username sudah ada
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    
    if($stmt->fetch()){
        $error = "Username sudah digunakan";
        include __DIR__.'/../views/auth/register.php';
        exit;
    }
    
    // Insert user baru
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (username, password, email, created_at) VALUES (?, ?, ?, NOW())");
    
    if($stmt->execute([$username, $hashed_password, $email])){
        $_SESSION['message'] = "Registrasi berhasil, silakan login!";
        header("Location: /?action=login");
        exit;
    } else {
        $error = "Registrasi gagal";
        include __DIR__.'/../views/auth/register.php';
        exit;
    }
}

// Handle register GET (show form)
if($action == 'register'){
    include __DIR__.'/../views/auth/register.php';
    exit;
}

// Handle login GET (show form)
if($action == 'login'){
    include __DIR__.'/../views/auth/login.php';
    exit;
}

// Handle deadlines page
if($action == 'deadlines'){
    if(!Auth::check()) { 
        header('Location: /?action=login'); 
        exit; 
    }
    $user = Auth::user();
    $items = Deadline::allByUser($user['id']);
    include __DIR__.'/../views/deadlines/list.php';
    exit;
}

// Handle analytics page
if($action == 'analytics'){
    if(!Auth::check()) { 
        header('Location: /?action=login'); 
        exit; 
    }
    // Include analytics view
    include __DIR__.'/../views/analytics/dashboard.php';
    exit;
}

// Handle export CSV
if($action == 'export_csv'){
    if(!Auth::check()) { 
        header('HTTP/1.1 403 Forbidden'); 
        exit; 
    }
    AnalyticsService::exportCsv(Auth::user()['id']);
    exit;
}

// Handle add deadline page
if($action == 'add-deadline'){
    if(!Auth::check()) { 
        header('Location: /?action=login'); 
        exit; 
    }
    include __DIR__.'/../views/deadlines/form.php';
    exit;
}

// Default: home page
// Set content view untuk layout.php
$content_view = __DIR__.'/../views/home.php';
include __DIR__.'/../views/layout.php';