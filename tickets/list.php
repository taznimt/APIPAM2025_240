<?php
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/response.php";

$q = $conn->query("SELECT id, concert_name, ticket_category, price FROM tickets ORDER BY created_at DESC, id DESC");
$tickets = [];
while ($row = $q->fetch_assoc()) {
  $price = (int)$row["price"];
  $dp = (int)round($price * 0.5);
  $tickets[] = [
    "id" => (int)$row["id"],
    "concert_name" => $row["concert_name"],
    "ticket_category" => $row["ticket_category"],
    "price" => $price,
    "dp_amount" => $dp,
    "remaining_amount" => $price - $dp
  ];
}
ok(["tickets" => $tickets]);
