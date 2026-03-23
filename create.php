<?php
require 'db.php';

$title = '';
$content = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = isset($_POST['title']) ? trim($_POST['title']) : '';
    $content = isset($_POST['content']) ? trim($_POST['content']) : '';
    $image = $_FILES['image'] ?? null;

    if ($title === '' || mb_strlen($title) < 5 || mb_strlen($title) > 150) {
        $errors[] = "Title must be 5-150 characters.";
    }

    $plainContent = trim(strip_tags($content));
    if ($plainContent === '' || mb_strlen($plainContent) < 10) {
        $errors[] = "Content must be at least 10 characters.";
    }

    if (!$image || !isset($image['error']) || $image['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "Image upload is required.";
    } else {
        if ($image['size'] > 2 * 1024 * 1024) {
            $errors[] = "Image size must be less than 2MB.";
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $image['tmp_name']);
        finfo_close($finfo);

        $allowedMimes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png'
        ];

        if (!array_key_exists($mimeType, $allowedMimes)) {
            $errors[] = "Only JPG and PNG images are allowed.";
        }
    }

    if (empty($errors)) {
        if (!is_dir('uploads')) {
            mkdir('uploads', 0777, true);
        }

        $ext = $allowedMimes[$mimeType];
        $imgName = time() . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $uploadPath = 'uploads/' . $imgName;

        if (!move_uploaded_file($image['tmp_name'], $uploadPath)) {
            $errors[] = "Cannot save uploaded image.";
        }
    }

    if (empty($errors)) {
        $sql = "INSERT INTO posts (title, content, image) VALUES (?, ?, ?)";
        $pdo->prepare($sql)->execute([$title, $content, $imgName]);
        header("Location: index.php");
        exit;
    }
}
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Post</title>
    <style>
        :root {
            --bg: #f4f7fb;
            --surface: #ffffff;
            --ink: #1f2937;
            --subtle: #6b7280;
            --primary: #0f766e;
            --primary-dark: #115e59;
            --ring: #99f6e4;
            --danger-bg: #fef2f2;
            --danger-text: #b91c1c;
            --border: #dbe3ec;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
            color: var(--ink);
            background:
                radial-gradient(circle at 10% 10%, #e0f2fe 0, transparent 45%),
                radial-gradient(circle at 90% 10%, #d1fae5 0, transparent 35%),
                var(--bg);
            padding: 32px 16px;
        }

        .wrap {
            max-width: 860px;
            margin: 0 auto;
        }

        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 16px 30px rgba(15, 23, 42, 0.07);
        }

        h2 {
            margin: 0 0 8px;
            font-size: 28px;
        }

        .muted {
            margin: 0 0 20px;
            color: var(--subtle);
        }

        .error {
            background: var(--danger-bg);
            color: var(--danger-text);
            border: 1px solid #fecaca;
            border-radius: 8px;
            padding: 10px 12px;
            margin: 0 0 8px;
        }

        .grid {
            display: grid;
            gap: 14px;
        }

        label {
            font-weight: 600;
            display: block;
            margin-bottom: 6px;
        }

        input[type="text"],
        input[type="file"],
        textarea {
            width: 100%;
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 10px 12px;
            font-size: 15px;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
            background: #fff;
        }

        input:focus,
        textarea:focus,
        .editor:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 4px var(--ring);
        }

        .editor-shell {
            border: 1px solid var(--border);
            border-radius: 10px;
            overflow: hidden;
            background: #fff;
        }

        .toolbar {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            padding: 10px;
            border-bottom: 1px solid var(--border);
            background: #f8fafc;
        }

        .tool-btn {
            border: 1px solid #cbd5e1;
            background: white;
            border-radius: 8px;
            padding: 6px 10px;
            font-size: 13px;
            cursor: pointer;
        }

        .tool-btn:hover {
            border-color: var(--primary);
            color: var(--primary);
        }

        .editor {
            min-height: 220px;
            padding: 12px;
            outline: none;
            line-height: 1.55;
        }

        .editor:empty:before {
            content: attr(data-placeholder);
            color: #94a3b8;
        }

        .actions {
            margin-top: 10px;
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .btn {
            border: 0;
            border-radius: 10px;
            background: var(--primary);
            color: #fff;
            padding: 11px 16px;
            font-weight: 600;
            cursor: pointer;
        }

        .btn:hover {
            background: var(--primary-dark);
        }

        .link {
            color: #0c4a6e;
            text-decoration: none;
            font-weight: 600;
        }

        .link:hover {
            text-decoration: underline;
        }

        @media (max-width: 640px) {
            .card {
                padding: 16px;
            }

            h2 {
                font-size: 22px;
            }
        }
    </style>
</head>
<body>
<div class="wrap">
    <div class="card">
        <h2>Create New Post</h2>
        <p class="muted">Upload image and write content with mini Word editor.</p>

<?php foreach ($errors as $err): ?>
    <p class="error"><?= htmlspecialchars($err) ?></p>
<?php endforeach; ?>

        <form method="POST" enctype="multipart/form-data" id="createForm">
            <div class="grid">
                <div>
                    <label for="image">Image (JPG/PNG, max 2MB)</label>
                    <input type="file" id="image" name="image" accept=".jpg,.jpeg,.png,image/jpeg,image/png" required>
                </div>

                <div>
                    <label for="title">Title</label>
                    <input type="text" id="title" name="title" minlength="5" maxlength="150" value="<?= htmlspecialchars($title) ?>" required>
                </div>

                <div>
                    <label for="editor">Content (Mini Word)</label>
                    <div class="editor-shell">
                        <div class="toolbar">
                            <button class="tool-btn" type="button" data-cmd="bold"><strong>B</strong></button>
                            <button class="tool-btn" type="button" data-cmd="italic"><em>I</em></button>
                            <button class="tool-btn" type="button" data-cmd="underline"><u>U</u></button>
                            <button class="tool-btn" type="button" data-cmd="insertUnorderedList">• List</button>
                            <button class="tool-btn" type="button" data-cmd="insertOrderedList">1. List</button>
                            <button class="tool-btn" type="button" data-cmd="justifyLeft">Left</button>
                            <button class="tool-btn" type="button" data-cmd="justifyCenter">Center</button>
                            <button class="tool-btn" type="button" data-cmd="justifyRight">Right</button>
                            <button class="tool-btn" type="button" id="addLinkBtn">Link</button>
                            <button class="tool-btn" type="button" data-cmd="removeFormat">Clear</button>
                        </div>
                        <div id="editor" class="editor" contenteditable="true" data-placeholder="Write your content here..."><?= $content ?></div>
                    </div>
                    <textarea id="content" name="content" minlength="10" required style="display:none;"></textarea>
                </div>
            </div>

            <div class="actions">
                <button class="btn" type="submit">SAVE</button>
                <a class="link" href="index.php">Back to list</a>
            </div>
        </form>
    </div>
</div>

<script>
    (function () {
        var editor = document.getElementById('editor');
        var contentInput = document.getElementById('content');
        var form = document.getElementById('createForm');

        function syncContent() {
            contentInput.value = editor.innerHTML.trim();
        }

        document.querySelectorAll('[data-cmd]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var cmd = btn.getAttribute('data-cmd');
                document.execCommand(cmd, false, null);
                editor.focus();
                syncContent();
            });
        });

        document.getElementById('addLinkBtn').addEventListener('click', function () {
            var url = window.prompt('Enter URL (https://...)');
            if (!url) {
                return;
            }
            document.execCommand('createLink', false, url);
            editor.focus();
            syncContent();
        });

        editor.addEventListener('input', syncContent);

        form.addEventListener('submit', function () {
            syncContent();
        });

        syncContent();
    })();
</script>
</body>
</html>