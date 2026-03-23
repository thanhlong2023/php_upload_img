<?php
require 'db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    die('Invalid post id.');
}

$stmt = $pdo->prepare('SELECT * FROM posts WHERE id = ?');
$stmt->execute([$id]);
$post = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$post) {
    die('Post not found.');
}
?>

<h2>Post Detail</h2>
<p><a href="index.php">Back</a></p>
<p><img src="uploads/<?= rawurlencode($post['image']) ?>" width="220" alt="<?= htmlspecialchars($post['title']) ?>"></p>
<p><strong>Title:</strong> <?= htmlspecialchars($post['title']) ?></p>
<p><strong>Content:</strong><br><?= nl2br(htmlspecialchars($post['content'])) ?></p>
