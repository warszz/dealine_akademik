<?php
// Cek apakah class sudah didefinisikan
if (!class_exists('DB')) {
    class DB {
        private static $pdo;
        public static function init(){
            if(self::$pdo) return;
            $host = Config::get('DB_HOST','127.0.0.1');
            $db = Config::get('DB_NAME','fp_deadline');
            $user = Config::get('DB_USER','root');
            $pass = Config::get('DB_PASS','anwar291221');
            $dsn = "mysql:host=$host;dbname=$db;charset=utf8mb4";
            self::$pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
        }
        public static function pdo(){ self::init(); return self::$pdo; }
    }
}