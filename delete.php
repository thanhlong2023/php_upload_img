<?php
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($id > 0) {
        ?>
        <h3>Delete Post</h3>
        <p>Are you sure you want to delete this post?</p>
        <form method="POST">
            <input type="hidden" name="id" value="<?= $id ?>">
            <button type="submit" style="background:#c62828; color:#fff; border:0; padding:8px 12px;">Delete</button>
            <a href="index.php">Cancel</a>
        </form>
        <?php
        exit;
    }

    die('Invalid request.');
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if ($id <= 0) {
    die('Invalid post id.');
}

$stmt = $pdo->prepare('SELECT image FROM posts WHERE id = ?');
$stmt->execute([$id]);
$post = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$post) {
    die('Post not found.');
}

$pdo->prepare('DELETE FROM posts WHERE id = ?')->execute([$id]);

if (!empty($post['image'])) {
    $imagePath = 'uploads/' . $post['image'];
    if (is_file($imagePath)) {
        unlink($imagePath);
    }
}

header('Location: index.php');
exit;
