<?php
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/response.php";

$body = get_json_body();
$email = trim($body["email"] ?? "");
$password = (string)($body["password"] ?? "");

if ($email === "" || $password === "") fail("Email & password wajib.");
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) fail("Format email tidak valid.");

$stmt = $conn->prepare("SELECT id, email, username, password_hash FROM users WHERE email=? LIMIT 1");
$stmt->bind_param("s", $email);
$stmt->execute();
$res = $stmt->get_result();

if (!($row = $res->fetch_assoc())) {
  fail("Email tidak terdaftar.", 404);
}

if (!password_verify($password, $row["password_hash"])) {
  fail("Password salah.", 401);
}

ok([
  "message" => "Login berhasil.",
  "user" => [
    "id" => (int)$row["id"],
    "email" => $row["email"],
    "username" => $row["username"]
  ]
]);
