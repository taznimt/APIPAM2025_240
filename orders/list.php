<?php
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/response.php";

$user_id = (int)($_GET["user_id"] ?? 0);
$keyword = trim($_GET["q"] ?? "");

if ($user_id <= 0) fail("user_id wajib.");

$sql = "SELECT o.id, o.qty, o.status, o.dp_amount, o.remaining_amount,
               t.concert_name, t.ticket_category, o.created_at
        FROM orders o
        JOIN tickets t ON t.id = o.ticket_id
        WHERE o.user_id = ?";

if ($keyword !== "") {
  $sql .= " AND (t.concert_name LIKE CONCAT('%', ?, '%')
            OR t.ticket_category LIKE CONCAT('%', ?, '%'))";
  $sql .= " ORDER BY o.created_at DESC";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("iss", $user_id, $keyword, $keyword);
} else {
  $sql .= " ORDER BY o.created_at DESC";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("i", $user_id);
}

$stmt->execute();
$res = $stmt->get_result();

$orders = [];
while ($row = $res->fetch_assoc()) {
  $orders[] = [
    "id" => (int)$row["id"],
    "concert_name" => $row["concert_name"],
    "ticket_category" => $row["ticket_category"],
    "qty" => (int)$row["qty"],
    "status" => $row["status"],
    "dp_amount" => (int)$row["dp_amount"],
    "remaining_amount" => (int)$row["remaining_amount"],
    "created_at" => $row["created_at"]
  ];
}
ok(["orders" => $orders]);
