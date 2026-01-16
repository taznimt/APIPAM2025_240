<?php
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/response.php";

$body = get_json_body();
$email = trim($body["email"] ?? "");
$username = trim($body["username"] ?? "");
$password = (string)($body["password"] ?? "");

if ($email === "" || $username === "" || $password === "") fail("Email/username/password wajib.", 400);
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) fail("Format email tidak valid.", 400);
if (strlen($password) < 6) fail("Password minimal 6 karakter.", 400);

$hash = password_hash($password, PASSWORD_DEFAULT);

// ✅ cek dulu biar pesan jelas
$check = $conn->prepare("SELECT id FROM users WHERE email=? OR username=? LIMIT 1");
if (!$check) fail("Query prepare gagal.", 500);

$check->bind_param("ss", $email, $username);
$check->execute();
$checkRes = $check->get_result();
if ($checkRes && $checkRes->fetch_assoc()) {
  $check->close();
  fail("Email atau username sudah terdaftar.", 409);
}
$check->close();

$stmt = $conn->prepare("INSERT INTO users (email, username, password_hash, created_at) VALUES (?, ?, ?, NOW())");
if (!$stmt) fail("Query prepare gagal.", 500);

$stmt->bind_param("sss", $email, $username, $hash);

if (!$stmt->execute()) {
  $stmt->close();
  // fallback kalau ada race condition
  fail("Email atau username sudah terdaftar.", 409);
}

$newId = (int)$conn->insert_id;
$stmt->close();

ok([
  "message" => "Register berhasil.",
  "user" => [
    "id" => $newId,
    "email" => $email,
    "username" => $username
  ]
]);
