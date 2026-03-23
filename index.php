<?php
require 'db.php';

// Xử lý phân trang
$limit = 5;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$page = max($page, 1);
$offset = ($page - 1) * $limit;

$stmt = $pdo->prepare("SELECT * FROM posts LIMIT :limit OFFSET :offset");
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$posts = $stmt->fetchAll();

// Đếm tổng để phân trang
$total = $pdo->query("SELECT count(*) FROM posts")->fetchColumn();
$pages = ceil($total / $limit);
?>

<style>
    body {
        font-family: Arial, sans-serif;
    }

    .btn {
        display: inline-block;
        text-decoration: none;
        color: #fff;
        padding: 8px 12px;
        border-radius: 4px;
        border: 0;
        cursor: pointer;
    }

    .btn-add {
        background: green;
    }

    .btn-link {
        color: #0d47a1;
        text-decoration: none;
        margin-right: 8px;
    }

    .pagination a {
        display: inline-block;
        padding: 4px 8px;
        border: 1px solid #ddd;
        margin-right: 4px;
        text-decoration: none;
    }

    .pagination a.active {
        background: #0d47a1;
        color: white;
        border-color: #0d47a1;
    }

    .modal-overlay {
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, 0.5);
        display: none;
        align-items: center;
        justify-content: center;
        z-index: 1000;
    }

    .modal {
        width: min(680px, 92vw);
        background: #fff;
        border-radius: 8px;
        padding: 16px;
    }

    .modal-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 12px;
    }

    .modal-close {
        border: 0;
        background: transparent;
        font-size: 22px;
        cursor: pointer;
    }

    .modal img {
        max-width: 100%;
        height: auto;
        border-radius: 4px;
    }

    .field {
        margin-bottom: 10px;
    }

    .field label {
        display: block;
        margin-bottom: 4px;
    }

    .field input,
    .field textarea {
        width: 100%;
        box-sizing: border-box;
        padding: 8px;
    }
</style>

<h2>Exam PHP - Danh sách bài viết</h2>
<a href="create.php" class="btn btn-add">ADD POST</a>
<?php if (empty($posts)): ?>
    <div style="background:#f8d7da; color:#721c24; padding:10px; margin-top:10px;">
        Data Post is not present.
    </div>
<?php else: ?>
    <table border="1" width="100%" style="margin-top:20px; border-collapse: collapse;">
        <tr>
            <th>Image</th>
            <th>Title</th>
            <th>Content</th>
            <th>Note</th>
        </tr>
        <?php foreach ($posts as $post): ?>
            <tr>
                <td>
                    <img src="uploads/<?= rawurlencode($post['image']) ?>" width="100" alt="<?= htmlspecialchars($post['title']) ?>">
                </td>
                <td><?= htmlspecialchars($post['title']) ?></td>
                <td><?= nl2br(htmlspecialchars($post['content'])) ?></td>
                <td>
                    <a href="show.php?id=<?= (int)$post['id'] ?>"
                       class="btn-link js-show"
                       data-id="<?= (int)$post['id'] ?>"
                       data-title="<?= htmlspecialchars($post['title'], ENT_QUOTES) ?>"
                       data-content="<?= htmlspecialchars($post['content'], ENT_QUOTES) ?>"
                       data-image="<?= htmlspecialchars($post['image'], ENT_QUOTES) ?>">SHOW</a>

                    <a href="edit.php?id=<?= (int)$post['id'] ?>"
                       class="btn-link js-edit"
                       data-id="<?= (int)$post['id'] ?>"
                       data-title="<?= htmlspecialchars($post['title'], ENT_QUOTES) ?>"
                       data-content="<?= htmlspecialchars($post['content'], ENT_QUOTES) ?>">EDIT</a>

                    <a href="delete.php?id=<?= (int)$post['id'] ?>"
                       class="btn-link js-delete"
                       data-id="<?= (int)$post['id'] ?>"
                       data-title="<?= htmlspecialchars($post['title'], ENT_QUOTES) ?>">DELETE</a>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>

    <div class="pagination" style="margin-top:10px;">
        <?php for ($i = 1; $i <= $pages; $i++): ?>
            <a href="index.php?page=<?= $i ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div>
<?php endif; ?>

<div class="modal-overlay" id="showModalOverlay">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="showTitle">
        <div class="modal-head">
            <h3 id="showTitle">Post Detail</h3>
            <button type="button" class="modal-close" data-close="showModalOverlay">x</button>
        </div>
        <div id="showBody"></div>
    </div>
</div>

<div class="modal-overlay" id="editModalOverlay">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="editTitle">
        <div class="modal-head">
            <h3 id="editTitle">Edit Post</h3>
            <button type="button" class="modal-close" data-close="editModalOverlay">x</button>
        </div>
        <form method="POST" action="edit.php" enctype="multipart/form-data">
            <input type="hidden" name="id" id="edit_id">
            <div class="field">
                <label for="edit_title">Title</label>
                <input type="text" id="edit_title" name="title" minlength="5" maxlength="150" required>
            </div>
            <div class="field">
                <label for="edit_content">Content</label>
                <textarea id="edit_content" name="content" minlength="10" required></textarea>
            </div>
            <div class="field">
                <label for="edit_image">Image (optional, JPG/PNG)</label>
                <input type="file" id="edit_image" name="image" accept=".jpg,.jpeg,.png,image/jpeg,image/png">
            </div>
            <button type="submit" class="btn btn-add">Save Changes</button>
        </form>
    </div>
</div>

<div class="modal-overlay" id="deleteModalOverlay">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="deleteTitle">
        <div class="modal-head">
            <h3 id="deleteTitle">Delete Post</h3>
            <button type="button" class="modal-close" data-close="deleteModalOverlay">x</button>
        </div>
        <p id="deleteText"></p>
        <form method="POST" action="delete.php">
            <input type="hidden" name="id" id="delete_id">
            <button type="submit" class="btn" style="background:#c62828;">Delete</button>
        </form>
    </div>
</div>

<script>
    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function openModal(id) {
        document.getElementById(id).style.display = 'flex';
    }

    function closeModal(id) {
        document.getElementById(id).style.display = 'none';
    }

    document.querySelectorAll('[data-close]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            closeModal(btn.getAttribute('data-close'));
        });
    });

    document.querySelectorAll('.modal-overlay').forEach(function (overlay) {
        overlay.addEventListener('click', function (e) {
            if (e.target === overlay) {
                overlay.style.display = 'none';
            }
        });
    });

    document.querySelectorAll('.js-show').forEach(function (link) {
        link.addEventListener('click', function (e) {
            e.preventDefault();
            var title = link.dataset.title || '';
            var content = link.dataset.content || '';
            var image = link.dataset.image || '';
            var body = document.getElementById('showBody');

            body.innerHTML = '' +
                '<p><strong>Title:</strong> ' + escapeHtml(title) + '</p>' +
                '<p><strong>Content:</strong><br>' + escapeHtml(content).replace(/\n/g, '<br>') + '</p>' +
                '<p><img src="uploads/' + encodeURIComponent(image) + '" alt="' + escapeHtml(title) + '"></p>';

            openModal('showModalOverlay');
        });
    });

    document.querySelectorAll('.js-edit').forEach(function (link) {
        link.addEventListener('click', function (e) {
            e.preventDefault();
            document.getElementById('edit_id').value = link.dataset.id || '';
            document.getElementById('edit_title').value = link.dataset.title || '';
            document.getElementById('edit_content').value = link.dataset.content || '';
            document.getElementById('edit_image').value = '';
            openModal('editModalOverlay');
        });
    });

    document.querySelectorAll('.js-delete').forEach(function (link) {
        link.addEventListener('click', function (e) {
            e.preventDefault();
            document.getElementById('delete_id').value = link.dataset.id || '';
            document.getElementById('deleteText').textContent = 'Delete post: "' + (link.dataset.title || '') + '" ?';
            openModal('deleteModalOverlay');
        });
    });
</script>