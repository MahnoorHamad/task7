<?php

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

function posts_index(){
  global $pdo;
  $page = max(1, (int)($_GET['page'] ?? 1));
  $limit = max(1, min(50, (int)($_GET['limit'] ?? 10)));
  $offset = ($page-1)*$limit;
  $q = trim($_GET['q'] ?? '');

  if ($q !== '') {
    $stmt = $pdo->prepare("SELECT SQL_CALC_FOUND_ROWS p.*, u.name AS author_name,
      (SELECT COUNT(*) FROM likes l WHERE l.post_id=p.id) AS likes_count
      FROM posts p JOIN users u ON u.id=p.user_id
      WHERE p.title LIKE :q OR p.content LIKE :q
      ORDER BY p.created_at DESC LIMIT :limit OFFSET :offset");
    $like = '%'.$q.'%';
    $stmt->bindParam(':q', $like, PDO::PARAM_STR);
  } else {
    $stmt = $pdo->prepare("SELECT SQL_CALC_FOUND_ROWS p.*, u.name AS author_name,
      (SELECT COUNT(*) FROM likes l WHERE l.post_id=p.id) AS likes_count
      FROM posts p JOIN users u ON u.id=p.user_id
      ORDER BY p.created_at DESC LIMIT :limit OFFSET :offset");
  }
  $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
  $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
  $stmt->execute();
  $rows = $stmt->fetchAll();
  $total = (int)$pdo->query("SELECT FOUND_ROWS()")->fetchColumn();

  send_json(['data'=>$rows,'pagination'=>['page'=>$page,'limit'=>$limit,'total'=>$total,'pages'=>(int)ceil($total/$limit)]]);
}

function posts_show($id){
  global $pdo;
  $stmt = $pdo->prepare("SELECT p.*, u.name AS author_name,
    (SELECT COUNT(*) FROM likes l WHERE l.post_id=p.id) AS likes_count
   FROM posts p JOIN users u ON u.id=p.user_id WHERE p.id=:id");
  $stmt->execute([':id'=>$id]);
  $row = $stmt->fetch();
  if (!$row) send_json(['error'=>'Post not found'], 404);
  send_json($row);
}

function posts_create(){
  $u = me_required();
  global $pdo;
  $b = body_json();
  $title = trim($b['title'] ?? '');
  $content = trim($b['content'] ?? '');
  if ($title==='' || $content==='') send_json(['error'=>'title and content required'], 422);
  $stmt = $pdo->prepare("INSERT INTO posts (title,content,user_id,created_at,updated_at) VALUES (:t,:c,:uid,NOW(),NOW())");
  $stmt->execute([':t'=>$title, ':c'=>$content, ':uid'=>$u['id']]);
  send_json(['message'=>'Post created','id'=>$pdo->lastInsertId()], 201);
}

function posts_update($id){
  $u = me_required();
  global $pdo;
  // ownership or admin
  $own = $pdo->prepare("SELECT user_id FROM posts WHERE id=:id");
  $own->execute([':id'=>$id]);
  $x = $own->fetch();
  if (!$x) send_json(['error'=>'Post not found'], 404);
  if ($x['user_id'] != $u['id'] && $u['role'] !== 'admin') send_json(['error'=>'Forbidden'], 403);

  $b = body_json();
  $title = trim($b['title'] ?? '');
  $content = trim($b['content'] ?? '');
  if ($title==='' || $content==='') send_json(['error'=>'title and content required'], 422);
  $stmt = $pdo->prepare("UPDATE posts SET title=:t, content=:c, updated_at=NOW() WHERE id=:id");
  $stmt->execute([':t'=>$title, ':c'=>$content, ':id'=>$id]);
  send_json(['message'=>'Post updated']);
}

function posts_delete($id){
  $u = me_required();
  global $pdo;
  $own = $pdo->prepare("SELECT user_id FROM posts WHERE id=:id");
  $own->execute([':id'=>$id]);
  $x = $own->fetch();
  if (!$x) send_json(['error'=>'Post not found'], 404);
  if ($x['user_id'] != $u['id'] && $u['role'] !== 'admin') send_json(['error'=>'Forbidden'], 403);
  $pdo->prepare("DELETE FROM posts WHERE id=:id")->execute([':id'=>$id]);
  http_response_code(204); exit;
}

function posts_like_toggle($id){
  $u = me_required();
  global $pdo;
  // ensure post exists
  $chk = $pdo->prepare("SELECT id FROM posts WHERE id=:id");
  $chk->execute([':id'=>$id]);
  if (!$chk->fetch()) send_json(['error'=>'Post not found'], 404);
  // toggle
  $has = $pdo->prepare("SELECT 1 FROM likes WHERE post_id=:p AND user_id=:u");
  $has->execute([':p'=>$id, ':u'=>$u['id']]);
  if ($has->fetch()){
    $pdo->prepare("DELETE FROM likes WHERE post_id=:p AND user_id=:u")->execute([':p'=>$id, ':u'=>$u['id']]);
    send_json(['liked'=>false, 'message'=>'Unliked']);
  } else {
    $pdo->prepare("INSERT INTO likes (post_id,user_id,created_at) VALUES (:p,:u,NOW())")->execute([':p'=>$id, ':u'=>$u['id']]);
    send_json(['liked'=>true, 'message'=>'Liked']);
  }
}
