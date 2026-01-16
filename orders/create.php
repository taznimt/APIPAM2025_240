<?php
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/response.php";

$body = get_json_body();
$user_id = (int)($body["user_id"] ?? 0);
$ticket_id = (int)($body["ticket_id"] ?? 0);
$qty = (int)($body["qty"] ?? 0);
$seat_zone = trim($body["seat_zone"] ?? "");
$buyer_name = trim($body["buyer_name"] ?? "");
$buyer_contact = trim($body["buyer_contact"] ?? "");

if ($user_id <= 0 || $ticket_id <= 0) fail("Data user/tiket tidak valid.");
if ($qty <= 0) fail("Jumlah tiket harus lebih dari 0.");
if ($seat_zone === "" || $buyer_name === "" || $buyer_contact === "") fail("Data pesanan tidak lengkap.");

$stmt = $conn->prepare("SELECT price FROM tickets WHERE id=? LIMIT 1");
$stmt->bind_param("i", $ticket_id);
$stmt->execute();
$res = $stmt->get_result();
if (!($row = $res->fetch_assoc())) fail("Tiket tidak ditemukan.");

$price = (int)$row["price"];
$price_total = $price * $qty;
$dp_amount = (int)round($price_total * 0.5);
$remaining = $price_total - $dp_amount;

$status = "Belum Bayar";
$stmt2 = $conn->prepare("INSERT INTO orders (user_id, ticket_id, qty, seat_zone, buyer_name, buyer_contact, price_total, dp_amount, remaining_amount, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
$stmt2->bind_param("iiisssiiis", $user_id, $ticket_id, $qty, $seat_zone, $buyer_name, $buyer_contact, $price_total, $dp_amount, $remaining, $status);
if (!$stmt2->execute()) fail("Gagal membuat pesanan.", 500);

$order_id = $conn->insert_id;
ok(["order_id" => (int)$order_id, "status" => $status]);
