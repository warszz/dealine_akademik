<?php
namespace App\Services;

use PDO;

class AnalyticsService {
    private PDO $db;

    // ✅ PDO DI-INJECT
    public function __construct(PDO $pdo){
        $this->db = $pdo;
    }

    public function overallStats(){
        return $this->db
            ->query("SELECT COUNT(*) AS total_deadlines, SUM(status='selesai') AS total_done FROM deadlines")
            ->fetch();
    }

    public function timeSeriesDeadlines($days = 30){
        $s = $this->db->prepare("
            SELECT DATE(created_at) dt, COUNT(*) cnt 
            FROM deadlines 
            WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY) 
            GROUP BY DATE(created_at) 
            ORDER BY DATE(created_at)
        ");
        $s->execute([$days]);
        return $s->fetchAll();
    }

    public function categoryCounts(){
        return $this->db
            ->query("SELECT category, COUNT(*) cnt FROM deadlines GROUP BY category")
            ->fetchAll();
    }

    public function summaryCards(){
        $totalUsers     = $this->db->query("SELECT COUNT(*) FROM users")->fetchColumn();
        $totalDeadlines = $this->db->query("SELECT COUNT(*) FROM deadlines")->fetchColumn();
        $done           = $this->db->query("SELECT SUM(status='selesai') FROM deadlines")->fetchColumn();

        return [
            [
                'label' => 'Total User',
                'value' => $totalUsers,
                'sub'   => ''
            ],
            [
                'label' => 'Total Deadline',
                'value' => $totalDeadlines,
                'sub'   => ''
            ],
            [
                'label' => 'Tingkat Penyelesaian',
                'value' => $totalDeadlines
                    ? round($done / $totalDeadlines * 100, 2) . '%'
                    : '0%',
                'sub' => ''
            ],
            [
                'label' => 'Rata-rata per User',
                'value' => $totalUsers
                    ? round($totalDeadlines / $totalUsers, 2)
                    : 0,
                'sub' => 'deadline per user'
            ]
        ];
    }
}
