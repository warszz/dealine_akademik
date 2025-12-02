<?php
class AnalyticsService {
    // example: compute workload per week and return array
    public static function workloadByWeek($user_id, $weeks = 12){
        $pdo = DB::pdo();
        $stmt = $pdo->prepare("SELECT due_date FROM deadlines WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $dates = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $counts = [];
        $start = new DateTime();
        for($i=0;$i<$weeks;$i++){
            $wstart = (clone $start)->modify("+{$i} weeks");
            $wend = (clone $wstart)->modify('+6 days')->setTime(23,59,59);
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM deadlines WHERE user_id=? AND due_date BETWEEN ? AND ?");
            $stmt->execute([$user_id, $wstart->format('Y-m-d H:i:s'), $wend->format('Y-m-d H:i:s')]);
            $counts[] = (int)$stmt->fetchColumn();
        }
        return $counts;
    }
    public static function exportCsv($user_id){
        $pdo = DB::pdo();
        $stmt = $pdo->prepare("SELECT * FROM deadlines WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $out = fopen('php://memory','r+');
        fputcsv($out, array_keys($rows[0] ?? ['id','title']));
        foreach($rows as $r) fputcsv($out, $r);
        rewind($out); $csv = stream_get_contents($out); fclose($out);
        header('Content-Type: text/csv'); header('Content-Disposition: attachment; filename=deadlines.csv');
        echo $csv; exit;
    }
}
