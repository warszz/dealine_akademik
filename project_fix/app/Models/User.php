<?php
namespace App\Models;

use PDO;

class User {

    private PDO $db;

    // ✅ PDO DI-INJECT
    public function __construct(PDO $pdo) {
        $this->db = $pdo;
    }

    public function all() {
    try {
        $stmt = $this->db->query("SELECT * FROM users");
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    } catch (\Throwable $e) {
        echo "<pre>";
        echo "USER::all ERROR\n";
        echo $e->getMessage();
        echo "</pre>";
        exit;
    }
}


    public function find($id) {
        $s = $this->db->prepare("SELECT * FROM users WHERE id = ?");
        $s->execute([$id]);
        return $s->fetch(PDO::FETCH_ASSOC);
    }

    public function findByEmail($email) {
        $s = $this->db->prepare("SELECT * FROM users WHERE email = ?");
        $s->execute([$email]);
        return $s->fetch(PDO::FETCH_ASSOC);
    }

    public function create($fullname, $email, $password, $role = 'user') {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $s = $this->db->prepare("
            INSERT INTO users (fullname, email, password, role, created_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
        return $s->execute([$fullname, $email, $hash, $role]);
    }

    public function update($id, $fullname, $email, $role = 'user') {
        $s = $this->db->prepare("
            UPDATE users 
            SET fullname = ?, email = ?, role = ?
            WHERE id = ?
        ");
        return $s->execute([$fullname, $email, $role, $id]);
    }

    public function delete($id) {
        $s = $this->db->prepare("DELETE FROM users WHERE id = ?");
        return $s->execute([$id]);
    }

    public function allWithStats() {
        $sql = "
            SELECT 
                u.*,
                COALESCE(SUM(d.status = 'sedang'), 0) AS aktif,
                COALESCE(SUM(d.status = 'selesai'), 0) AS selesai
            FROM users u
            LEFT JOIN deadlines d ON u.id = d.user_id
            GROUP BY u.id
        ";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function activeList() {
        $sql = "
            SELECT u.id, u.email
            FROM users u
            JOIN deadlines d ON u.id = d.user_id
            WHERE d.status = 'sedang'
            GROUP BY u.id
        ";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }
}
