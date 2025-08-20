<?php
Front Controller
require_once __DIR__ . '/routes_auth.php';
require_once __DIR__ . '/routes_posts.php';
require_once __DIR__ . '/routes_comments.php';

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$scriptDir = str_replace('\\','/', dirname($_SERVER['SCRIPT_NAME']));
$basePath = rtrim($scriptDir, '/');
$path = preg_replace('#^' . preg_quote($basePath, '#') . '#', '', $uri);
$path = '/' . ltrim($path, '/');
$method = $_SERVER['REQUEST_METHOD'];
$segments = array_values(array_filter(explode('/', $path)));

if (count($segments) === 0) { echo json_encode(['message'=>'Blog API – use /auth, /posts, /comments']); exit; }

// AUTH
if ($segments[0] === 'auth') {
  if ($method === 'POST' && ($segments[1] ?? '') === 'register') auth_register();
  if ($method === 'POST' && ($segments[1] ?? '') === 'login')    auth_login();
  if ($method === 'POST' && ($segments[1] ?? '') === 'logout')   auth_logout();
  if ($method === 'GET'  && ($segments[1] ?? '') === 'me')       auth_me();
}

// POSTS
if ($segments[0] === 'posts') {
  if ($method === 'GET'  && count($segments)===1) posts_index();
  if ($method === 'GET'  && count($segments)===2 && is_numeric($segments[1])) posts_show((int)$segments[1]);
  if ($method === 'POST' && count($segments)===1) posts_create();
  if (($method === 'PUT') && count($segments)===2 && is_numeric($segments[1])) posts_update((int)$segments[1]);
  if ($method === 'DELETE' && count($segments)===2 && is_numeric($segments[1])) posts_delete((int)$segments[1]);
  if ($method === 'POST' && count($segments)===3 && is_numeric($segments[1]) && $segments[2]==='like') posts_like_toggle((int)$segments[1]);
}

// COMMENTS
if ($segments[0] === 'posts' && count($segments)===3 && is_numeric($segments[1]) && $segments[2]==='comments') {
  if ($method === 'GET') comments_index((int)$segments[1]);
  if ($method === 'POST') comments_create((int)$segments[1]);
}
if ($segments[0] === 'comments' && count($segments)===2 && is_numeric($segments[1])) {
  if ($method === 'DELETE') comments_delete((int)$segments[1]);
}

http_response_code(404);
echo json_encode(['error'=>'Route not found']);
