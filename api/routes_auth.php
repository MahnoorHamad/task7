<?php

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

function auth_register(){
  global $pdo;
  $b = body_json();
  $name = trim($b['name'] ?? '');
  $email = strtolower(trim($b['email'] ?? ''));
  $password = (string)($b['password'] ?? '');
  if ($name==='' || $email==='' || $password==='') send_json(['error'=>'name, email, password required'], 422);
  $stmt = $pdo->prepare("SELECT id FROM users WHERE email=:e");
  $stmt->execute([':e'=>$email]);
  if ($stmt->fetch()) send_json(['error'=>'Email already exists'], 409);
  $hash = password_hash($password, PASSWORD_DEFAULT);
  $stmt = $pdo->prepare("INSERT INTO users (name,email,password_hash,role,created_at) VALUES (:n,:e,:h,'viewer',NOW())");
  $stmt->execute([':n'=>$name, ':e'=>$email, ':h'=>$hash]);
  send_json(['message'=>'Registered as viewer'], 201);
}

function auth_login(){
  global $pdo;
  $b = body_json();
  $email = strtolower(trim($b['email'] ?? ''));
  $password = (string)($b['password'] ?? '');
  if ($email==='' || $password==='') send_json(['error'=>'email and password required'], 422);
  $stmt = $pdo->prepare("SELECT id,name,email,password_hash,role FROM users WHERE email=:e");
  $stmt->execute([':e'=>$email]);
  $u = $stmt->fetch();
  if (!$u || !password_verify($password, $u['password_hash'])) send_json(['error'=>'Invalid credentials'], 401);
  session_regenerate_id(true);
  $_SESSION['user'] = ['id'=>$u['id'],'name'=>$u['name'],'email'=>$u['email'],'role'=>$u['role']];
  send_json(['message'=>'Logged in', 'user'=>$_SESSION['user']]);
}

function auth_logout(){
  session_unset(); session_destroy(); session_start();
  send_json(['message'=>'Logged out']);
}

function auth_me(){
  if (empty($_SESSION['user'])) send_json(['user'=>null]);
  send_json(['user'=>$_SESSION['user']]);
}
