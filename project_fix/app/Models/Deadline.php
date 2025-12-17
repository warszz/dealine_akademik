<?php
namespace App\Models; use App\Database;
class Deadline {
  private $db;
  public function __construct(){ $this->db=Database::connect(); }
  public function all(){ return $this->db->query("SELECT * FROM deadlines")->fetchAll(); }
  public function create($user,$title,$desc,$category,$priority,$start,$due){ $s=$this->db->prepare("INSERT INTO deadlines(user_id,title,description,category,priority,start_date,due_date,created_at,status) VALUES(?,?,?,?,?,?,?,?,?)"); return $s->execute([$user,$title,$desc,$category,$priority,$start,$due,date('Y-m-d H:i:s'),'sedang']); }
}