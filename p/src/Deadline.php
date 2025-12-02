<?php
class Deadline {
    public static function allByUser($user_id){
        $stmt = DB::pdo()->prepare("SELECT * FROM deadlines WHERE user_id = ? ORDER BY tanggal ASC");
        $stmt->execute([$user_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public static function find($id){
        $stmt = DB::pdo()->prepare("SELECT * FROM deadlines WHERE id = ?");
        $stmt->execute([$id]); 
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public static function create($data){
        $stmt = DB::pdo()->prepare("INSERT INTO deadlines (user_id, judul, deskripsi, tanggal, status, prioritas) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $data['user_id'], 
            $data['judul'] ?? $data['title'] ?? '',
            $data['deskripsi'] ?? $data['description'] ?? '',
            $data['tanggal'] ?? $data['due_date'] ?? date('Y-m-d'),
            $data['status'] ?? 'Pending',
            $data['prioritas'] ?? $data['priority'] ?? 'Sedang'
        ]);
        return DB::pdo()->lastInsertId();
    }
    
    public static function update($id, $data){
        $stmt = DB::pdo()->prepare("UPDATE deadlines SET 
            judul = ?, 
            deskripsi = ?, 
            tanggal = ?, 
            status = ?, 
            prioritas = ? 
            WHERE id = ?");
        return $stmt->execute([
            $data['judul'] ?? $data['title'] ?? '',
            $data['deskripsi'] ?? $data['description'] ?? '',
            $data['tanggal'] ?? $data['due_date'] ?? date('Y-m-d'),
            $data['status'] ?? 'Pending',
            $data['prioritas'] ?? $data['priority'] ?? 'Sedang',
            $id
        ]);
    }
    
    public static function delete($id){
        $stmt = DB::pdo()->prepare("DELETE FROM deadlines WHERE id = ?");
        return $stmt->execute([$id]);
    }
    
    // Method untuk menghitung statistik
    public static function getStats($user_id){
        $pdo = DB::pdo();
        
        // Total deadlines
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM deadlines WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $total = $stmt->fetchColumn();
        
        // Deadline selesai
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM deadlines WHERE user_id = ? AND status = 'Selesai'");
        $stmt->execute([$user_id]);
        $selesai = $stmt->fetchColumn();
        
        // Deadline pending
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM deadlines WHERE user_id = ? AND status = 'Pending'");
        $stmt->execute([$user_id]);
        $pending = $stmt->fetchColumn();
        
        // Deadline mendatang (7 hari ke depan)
        $nextWeek = date('Y-m-d', strtotime('+7 days'));
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM deadlines WHERE user_id = ? AND status = 'Pending' AND tanggal BETWEEN CURDATE() AND ?");
        $stmt->execute([$user_id, $nextWeek]);
        $mendatang = $stmt->fetchColumn();
        
        return [
            'total' => $total,
            'selesai' => $selesai,
            'pending' => $pending,
            'mendatang' => $mendatang
        ];
    }
}