<?php
header("Content-Type: application/json; charset=utf-8");

function ok($data = [], $code = 200) {
  http_response_code($code);
  echo json_encode(array_merge(["success" => true], $data));
  exit();
}

function fail($message = "Error", $code = 400) {
  http_response_code($code);
  echo json_encode(["success" => false, "message" => $message]);
  exit();
}

function get_json_body() {
  $raw = file_get_contents("php://input");
  $data = json_decode($raw, true);
  return is_array($data) ? $data : [];
}
