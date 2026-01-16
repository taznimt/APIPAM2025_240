<?php
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/response.php";

try {
  $body = get_json_body();
  $order_id = (int)($body["order_id"] ?? 0);
  $user_id  = (int)($body["user_id"] ?? 0);

  if ($order_id <= 0 || $user_id <= 0) fail("Data tidak valid.");

  $stmt = $conn->prepare("SELECT status FROM orders WHERE id=? AND user_id=? LIMIT 1");
  $stmt->bind_param("ii", $order_id, $user_id);
  $stmt->execute();
  $res = $stmt->get_result();

  if (!($row = $res->fetch_assoc())) fail("Pesanan tidak ditemukan.", 404);

  // normalisasi biar aman dari spasi/newline
  $current = trim((string)$row["status"]);
  if ($current !== "Belum Bayar") fail("Konfirmasi hanya bisa saat status Belum Bayar.");

  $newStatus = "DP Diterima";
  $stmt2 = $conn->prepare("UPDATE orders SET status=?, updated_at=NOW() WHERE id=? AND user_id=?");
  $stmt2->bind_param("sii", $newStatus, $order_id, $user_id);

  if (!$stmt2->execute()) fail("Gagal update status.", 500);

  ok([
    "message" => "DP berhasil dikonfirmasi.",
    "status" => $newStatus
  ]);
} catch (Throwable $e) {
  fail("Server error.", 500);
}
