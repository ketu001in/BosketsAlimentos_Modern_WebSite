<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
header('Content-Type: application/json');
$q = trim($_GET['q'] ?? '');
if (mb_strlen($q) < 2) { echo json_encode(['results' => []]); exit; }
$st = db()->prepare("SELECT r.id,r.title,r.image,c.name AS category FROM recipes r LEFT JOIN categories c ON c.id=r.category_id WHERE r.status='published' AND r.title LIKE ? ORDER BY r.views DESC LIMIT 8");
$st->execute(['%' . $q . '%']);
echo json_encode(['results' => $st->fetchAll()]);
