<?php

function send_json($data, $status=200){ http_response_code($status); echo json_encode($data, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); exit; }
function body_json(){
  $raw = file_get_contents('php://input');
  $d = json_decode($raw, true);
  if ($d === null && json_last_error() !== JSON_ERROR_NONE) send_json(['error'=>'Invalid JSON'], 400);
  return $d ?: [];
}
function me_required(){
  if (empty($_SESSION['user'])) send_json(['error'=>'Unauthorized'], 401);
  return $_SESSION['user'];
}
function role_is($role){
  if (empty($_SESSION['user'])) return false;
  return $_SESSION['user']['role'] === $role;
}
