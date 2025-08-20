<?php

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

function comments_index($post_id){
  global $pdo;
  $page = max(1, (int)($_GET['page'] ?? 1));
  $limit = max(1, min(50, (int)($_GET['limit'] ?? 10)));
  $offset = ($page-1)*$limit;
  // ensure post exists
  $chk = $pdo->prepare("SELECT id FROM posts WHERE id=:id");
  $chk->execute([':id'=>$post_id]);
  if (!$chk->fetch()) send_json(['error'=>'Post not found'], 404);

  $stmt = $pdo->prepare("SELECT SQL_CALC_FOUND_ROWS c.*, u.name AS author_name
    FROM comments c JOIN users u ON u.id=c.user_id
    WHERE c.post_id=:p ORDER BY c.created_at DESC LIMIT :limit OFFSET :offset");
  $stmt->bindParam(':p', $post_id, PDO::PARAM_INT);
  $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
  $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
  $stmt->execute();
  $rows = $stmt->fetchAll();
  $total = (int)$pdo->query("SELECT FOUND_ROWS()")->fetchColumn();
  send_json(['data'=>$rows,'pagination'=>['page'=>$page,'limit'=>$limit,'total'=>$total,'pages'=>(int)ceil($total/$limit)]]);
}

function comments_create($post_id){
  $u = me_required();
  global $pdo;
  // ensure post exists
  $chk = $pdo->prepare("SELECT id FROM posts WHERE id=:id");
  $chk->execute([':id'=>$post_id]);
  if (!$chk->fetch()) send_json(['error'=>'Post not found'], 404);
  $b = body_json();
  $body = trim($b['body'] ?? '');
  if ($body==='') send_json(['error'=>'body required'], 422);
  $stmt = $pdo->prepare("INSERT INTO comments (post_id,user_id,body,created_at) VALUES (:p,:u,:b,NOW())");
  $stmt->execute([':p'=>$post_id, ':u'=>$u['id'], ':b'=>$body]);
  send_json(['message':'Comment added','id'=>$pdo->lastInsertId()], 201);
}

function comments_delete($id){
  $u = me_required();
  global $pdo;
  $stmt = $pdo->prepare("SELECT user_id FROM comments WHERE id=:id");
  $stmt->execute([':id'=>$id]);
  $c = $stmt->fetch();
  if (!$c) send_json(['error'=>'Comment not found'], 404);
  if ($c['user_id'] != $u['id'] && $u['role'] !== 'admin') send_json(['error'=>'Forbidden'], 403);
  $pdo->prepare("DELETE FROM comments WHERE id=:id")->execute([':id'=>$id]);
  http_response_code(204); exit;
}
