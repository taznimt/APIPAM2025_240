<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "jastip_kpop";

mysqli_report(MYSQLI_REPORT_OFF); // biar gak throw fatal ke output HTML

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
  http_response_code(500);
  header("Content-Type: application/json; charset=utf-8");
  echo json_encode(["success" => false, "message" => "DB connection failed"]);
  exit();
}

$conn->set_charset("utf8mb4");
header("Content-Type: application/json; charset=utf-8");
?>
