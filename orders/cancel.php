<?php
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/response.php";

$body = get_json_body();
$order_id = (int)($body["order_id"] ?? 0);
$user_id  = (int)($body["user_id"] ?? 0);

if ($order_id <= 0 || $user_id <= 0) fail("Data tidak valid.", 400);

$stmt = $conn->prepare("SELECT status FROM orders WHERE id=? AND user_id=? LIMIT 1");
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$res = $stmt->get_result();
if (!($row = $res->fetch_assoc())) fail("Pesanan tidak ditemukan.", 404);

if ($row["status"] !== "Belum Bayar") {
  fail("Pesanan tidak dapat dibatalkan (DP sudah diterima).", 400);
}

// HARD DELETE
$stmt2 = $conn->prepare("DELETE FROM orders WHERE id=? AND user_id=?");
$stmt2->bind_param("ii", $order_id, $user_id);
if (!$stmt2->execute()) fail("Gagal menghapus pesanan.", 500);

ok(["message" => "Pesanan berhasil dibatalkan dan dihapus."]);
