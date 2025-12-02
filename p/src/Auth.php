<?php
class Auth {
    public static function attempt($username, $password){
        $pdo = DB::pdo();
        // Ganti email dengan username
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $u = $stmt->fetch(PDO::FETCH_ASSOC);
        if($u && password_verify($password, $u['password'])){
            $_SESSION['user'] = [
                'id' => $u['id'],
                'username' => $u['username'],
                'name' => $u['name'] ?? $u['username'],
                'email' => $u['email'] ?? '',
                'role' => $u['role'] ?? 'user'
            ];
            return true;
        }
        return false;
    }
    public static function user(){ return $_SESSION['user'] ?? null; }
    public static function check(){ return !empty($_SESSION['user']); }
    public static function logout(){ unset($_SESSION['user']); }
}
