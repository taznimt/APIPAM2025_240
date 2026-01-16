<?php
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/response.php";

$id = (int)($_GET["id"] ?? 0);
$user_id = (int)($_GET["user_id"] ?? 0);
if ($id <= 0 || $user_id <= 0) fail("id & user_id wajib.");

$stmt = $conn->prepare(
  "SELECT o.*, t.concert_name, t.ticket_category, t.price
   FROM orders o
   JOIN tickets t ON t.id = o.ticket_id
   WHERE o.id=? AND o.user_id=? LIMIT 1"
);
$stmt->bind_param("ii", $id, $user_id);
$stmt->execute();
$res = $stmt->get_result();
if (!($row = $res->fetch_assoc())) fail("Pesanan tidak ditemukan.", 404);

$row["id"] = (int)$row["id"];
$row["user_id"] = (int)$row["user_id"];
$row["ticket_id"] = (int)$row["ticket_id"];
$row["qty"] = (int)$row["qty"];
$row["price_total"] = (int)$row["price_total"];
$row["dp_amount"] = (int)$row["dp_amount"];
$row["remaining_amount"] = (int)$row["remaining_amount"];
$row["price"] = (int)$row["price"];

ok(["order" => $row]);
