<?php
require 'db.php';

function validateImage(array $image): array
{
    if (!isset($image['error']) || $image['error'] !== UPLOAD_ERR_OK) {
        return ['Image upload failed.', null, null];
    }

    if ($image['size'] > 2 * 1024 * 1024) {
        return ['Image size must be less than 2MB.', null, null];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $image['tmp_name']);
    finfo_close($finfo);

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png'
    ];

    if (!array_key_exists($mimeType, $allowedMimes)) {
        return ['Only JPG and PNG images are allowed.', null, null];
    }

    return [null, $mimeType, $allowedMimes[$mimeType]];
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $title = isset($_POST['title']) ? trim($_POST['title']) : '';
    $content = isset($_POST['content']) ? trim($_POST['content']) : '';

    if ($id <= 0) {
        $errors[] = 'Invalid post id.';
    }

    if ($title === '' || mb_strlen($title) < 5 || mb_strlen($title) > 150) {
        $errors[] = 'Title must be 5-150 characters.';
    }

    if ($content === '' || mb_strlen($content) < 10) {
        $errors[] = 'Content must be at least 10 characters.';
    }

    $stmt = $pdo->prepare('SELECT * FROM posts WHERE id = ?');
    $stmt->execute([$id]);
    $post = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$post) {
        $errors[] = 'Post not found.';
    }

    $newImageName = $post['image'] ?? '';

    if (isset($_FILES['image']) && isset($_FILES['image']['error']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        [$imageError, $mimeType, $ext] = validateImage($_FILES['image']);

        if ($imageError) {
            $errors[] = $imageError;
        } else {
            if (!is_dir('uploads')) {
                mkdir('uploads', 0777, true);
            }

            $newImageName = time() . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
            $newPath = 'uploads/' . $newImageName;

            if (!move_uploaded_file($_FILES['image']['tmp_name'], $newPath)) {
                $errors[] = 'Cannot save uploaded image.';
            }
        }
    }

    if (empty($errors)) {
        $sql = 'UPDATE posts SET title = ?, content = ?, image = ? WHERE id = ?';
        $pdo->prepare($sql)->execute([$title, $content, $newImageName, $id]);

        if ($newImageName !== ($post['image'] ?? '') && !empty($post['image'])) {
            $oldPath = 'uploads/' . $post['image'];
            if (is_file($oldPath)) {
                unlink($oldPath);
            }
        }

        header('Location: index.php');
        exit;
    }

    foreach ($errors as $error) {
        echo '<p style="color:red">' . htmlspecialchars($error) . '</p>';
    }

    echo '<p><a href="index.php">Back</a></p>';
    exit;
}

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

<h2>Edit Post</h2>
<form method="POST" enctype="multipart/form-data">
    <input type="hidden" name="id" value="<?= (int)$post['id'] ?>">

    <label>Title</label><br>
    <input type="text" name="title" minlength="5" maxlength="150" value="<?= htmlspecialchars($post['title']) ?>" required><br><br>

    <label>Content</label><br>
    <textarea name="content" minlength="10" required><?= htmlspecialchars($post['content']) ?></textarea><br><br>

    <label>Current Image</label><br>
    <img src="uploads/<?= rawurlencode($post['image']) ?>" width="150" alt="<?= htmlspecialchars($post['title']) ?>"><br><br>

    <label>New Image (optional)</label><br>
    <input type="file" name="image" accept=".jpg,.jpeg,.png,image/jpeg,image/png"><br><br>

    <button type="submit">Update</button>
    <a href="index.php">Cancel</a>
</form>
