<?php
// simple config loader from .env-like
class Config {
    public static function get($k, $d = null){
        $env = file_exists(__DIR__.'/../.env') ? parse_ini_file(__DIR__.'/../.env') : [];
        return $env[$k] ?? $d;
    }
}
