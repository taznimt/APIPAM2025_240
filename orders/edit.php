<?php
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/response.php";

$body = get_json_body();

$order_id = (int)($body["order_id"] ?? 0);
$user_id  = (int)($body["user_id"] ?? 0);

$qty = (int)($body["qty"] ?? 0);
$seat_zone = trim((string)($body["seat_zone"] ?? ""));
$buyer_name = trim((string)($body["buyer_name"] ?? ""));
$buyer_contact = trim((string)($body["buyer_contact"] ?? ""));

if ($order_id <= 0 || $user_id <= 0) fail("Data tidak valid.", 400);

// ✅ batas qty (samakan dengan Android)
$MAX_QTY = 10;
if ($qty < 1 || $qty > $MAX_QTY) fail("Jumlah tiket harus 1 sampai $MAX_QTY.", 400);

if ($seat_zone === "") fail("Kursi/Zona wajib diisi.", 400);

if (mb_strlen($buyer_name) < 3) fail("Nama pemesan minimal 3 karakter.", 400);

// ✅ kontak hanya angka + panjang 10-13
if (!preg_match('/^[0-9]{10,13}$/', $buyer_contact)) {
  fail("Kontak pemesan harus 10–13 angka (tanpa huruf).", 400);
}

// ambil data order lama untuk:
// - cek status DP Diterima
// - cek no-change
// - ambil ticket_id
$stmt = $conn->prepare(
  "SELECT status, ticket_id, qty, seat_zone, buyer_name, buyer_contact
   FROM orders
   WHERE id=? AND user_id=?
   LIMIT 1"
);
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$res = $stmt->get_result();
if (!($row = $res->fetch_assoc())) fail("Pesanan tidak ditemukan.", 404);

if ($row["status"] !== "DP Diterima") {
  fail("Edit hanya bisa saat status DP Diterima.", 400);
}

// ✅ no-change check (POIN #10)
$old_qty = (int)$row["qty"];
$old_seat = (string)$row["seat_zone"];
$old_name = (string)$row["buyer_name"];
$old_contact = (string)$row["buyer_contact"];

if ($qty === $old_qty &&
    $seat_zone === $old_seat &&
    $buyer_name === $old_name &&
    $buyer_contact === $old_contact) {
  fail("Tidak ada perubahan. Silakan ubah data dulu.", 409);
}

$ticket_id = (int)$row["ticket_id"];

// ambil harga tiket untuk hitung total & dp
$stmtT = $conn->prepare("SELECT price FROM tickets WHERE id=? LIMIT 1");
$stmtT->bind_param("i", $ticket_id);
$stmtT->execute();
$resT = $stmtT->get_result();
if (!($t = $resT->fetch_assoc())) fail("Tiket tidak ditemukan.", 404);

$price = (int)$t["price"];
$price_total = $price * $qty;
$dp_amount = (int) round($price_total * 0.5);
$remaining = $price_total - $dp_amount;

// update
$stmt2 = $conn->prepare(
  "UPDATE orders
   SET qty=?, seat_zone=?, buyer_name=?, buyer_contact=?, price_total=?, dp_amount=?, remaining_amount=?
   WHERE id=? AND user_id=?"
);
$stmt2->bind_param(
  "isssiiiii",
  $qty, $seat_zone, $buyer_name, $buyer_contact,
  $price_total, $dp_amount, $remaining,
  $order_id, $user_id
);

if (!$stmt2->execute()) fail("Gagal menyimpan perubahan.", 500);

// ✅ kalau tidak ada row yang terupdate, kasih error (lebih aman)
if ($stmt2->affected_rows <= 0) {
  fail("Perubahan tidak tersimpan. Coba lagi.", 500);
}

ok(["message" => "Pesanan berhasil diperbarui."]);
