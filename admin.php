<!DOCTYPE html>
<html lang="sv">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Videohantering</title>
    <link rel="stylesheet" href="frontend/css/auth.css">
    <style>
        .admin-wrap { max-width: 1100px; }
        .admin-nav { margin-top: 20px; display:flex; gap:10px; flex-wrap:wrap; }
        .admin-tabs { margin-top: 22px; display:flex; gap:10px; flex-wrap:wrap; }
        .tab-link {
            display:inline-block;
            padding:10px 14px;
            border-radius:10px;
            border:1px solid var(--border-color);
            text-decoration:none;
            color: var(--text-light);
            background: rgba(255,255,255,0.03);
            font-weight:600;
        }
        .tab-link.active {
            border-color: var(--primary-color);
            background: rgba(99,102,241,0.14);
        }
        .tab-panel { margin-top: 16px; }
        .meta-grid { display:grid; grid-template-columns: 1fr 1fr; gap:16px; }
        .list-box { max-height: 220px; overflow:auto; color: var(--text-muted); }
        .list-row { padding: 6px 0; border-bottom:1px solid var(--border-color); display:flex; justify-content:space-between; gap: 10px; }
        .table-wrap { margin-top: 10px; overflow:auto; max-height: 62vh; border: 1px solid var(--border-color); border-radius: 10px; }
        table { width:100%; border-collapse: collapse; }
        th, td { text-align:left; padding: 10px; border-bottom:1px solid var(--border-color); vertical-align: top; }
        .actions { display:flex; gap:8px; flex-wrap:wrap; }
        .editor-row { background: rgba(255,255,255,0.03); }
        .editor-box { padding: 12px; }
        .editor-grid { display:grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; }
        .tiny-note { margin-top: 10px; color: var(--text-muted); font-size: 14px; }
        @media (max-width: 900px) {
            .meta-grid { grid-template-columns: 1fr; }
            .editor-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<?php
// Ladda admin-sida för videohantering.
session_start();
require_once 'backend/utils/auth_functions.php';
requireLogin('auth.php');
requireAdmin('feed.php');
require_once 'backend/config/db_cnnt.php';

$error = '';
$success = '';
global $pdo;

$allowedTabs = ['videos', 'create', 'meta'];
$activeTab = $_GET['tab'] ?? ($_POST['active_tab'] ?? 'videos');
if (!in_array($activeTab, $allowedTabs, true)) {
    $activeTab = 'videos';
}

function normalizeTags(string $tagsRaw): array {
    // Rensa, normalisera och ta bort dubbletter i tagglistan.
    $tags = array_map(static function($tag) {
        return strtolower(trim($tag));
    }, explode(',', $tagsRaw));

    $tags = array_filter($tags, static function($tag) {
        return $tag !== '';
    });

    return array_values(array_unique($tags));
}

function upsertVideoTags(PDO $pdo, int $videoId, string $tagsRaw): void {
    // Ersatt gamla taggar med aktuell lista för videon.
    $pdo->prepare("DELETE FROM video_tags WHERE video_id = ?")->execute([$videoId]);
    $tags = normalizeTags($tagsRaw);

    foreach ($tags as $tagName) {
        $pdo->prepare("INSERT INTO tags (name, usage_count) VALUES (?, 0) ON DUPLICATE KEY UPDATE name = name")
            ->execute([$tagName]);

        $tagIdStmt = $pdo->prepare("SELECT id FROM tags WHERE name = ? LIMIT 1");
        $tagIdStmt->execute([$tagName]);
        $tagId = (int)$tagIdStmt->fetchColumn();

        if ($tagId > 0) {
            $pdo->prepare("INSERT IGNORE INTO video_tags (video_id, tag_id) VALUES (?, ?)")
                ->execute([$videoId, $tagId]);
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_category'])) {
    // Skapa eller uppdatera kategori.
    $activeTab = 'meta';
    $categoryName = sanitizeInput($_POST['category_name'] ?? '');
    $categoryDescription = sanitizeInput($_POST['category_description'] ?? '');

    if ($categoryName === '') {
        $error = 'Kategorinamn krävs';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO categories (name, description) VALUES (?, ?) ON DUPLICATE KEY UPDATE description = VALUES(description)");
            $stmt->execute([$categoryName, $categoryDescription !== '' ? $categoryDescription : null]);
            $success = 'Kategori sparad!';
        } catch (Throwable $e) {
            error_log('admin create_category error: ' . $e->getMessage());
            $error = 'Kunde inte spara kategori';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_tag'])) {
    // Skapa ny tagg.
    $activeTab = 'meta';
    $tagName = strtolower(sanitizeInput($_POST['tag_name'] ?? ''));

    if ($tagName === '') {
        $error = 'Taggnamn krävs';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO tags (name, usage_count) VALUES (?, 0) ON DUPLICATE KEY UPDATE name = name");
            $stmt->execute([$tagName]);
            $success = 'Tagg sparad!';
        } catch (Throwable $e) {
            error_log('admin create_tag error: ' . $e->getMessage());
            $error = 'Kunde inte spara tagg';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_video'])) {
    // Skapa ny video med kategori och taggar.
    $activeTab = 'create';
    $title = sanitizeInput($_POST['title'] ?? '');
    $description = sanitizeInput($_POST['description'] ?? '');
    $videoUrl = sanitizeInput($_POST['video_url'] ?? '');
    $thumbnailUrl = sanitizeInput($_POST['thumbnail_url'] ?? '');
    $durationSeconds = (int)($_POST['duration_seconds'] ?? 30);
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $newCategory = sanitizeInput($_POST['new_category'] ?? '');
    $tagsRaw = sanitizeInput($_POST['tags'] ?? '');

    if ($title === '' || $videoUrl === '') {
        $error = 'Titel och video-URL krävs';
    } elseif ($durationSeconds < 1) {
        $error = 'Duration måste vara minst 1 sekund';
    } else {
        try {
            $pdo->beginTransaction();

            if ($newCategory !== '') {
                $pdo->prepare("INSERT INTO categories (name, description) VALUES (?, ?) ON DUPLICATE KEY UPDATE name = name")
                    ->execute([$newCategory, 'Skapad av admin']);

                $catSel = $pdo->prepare("SELECT id FROM categories WHERE name = ? LIMIT 1");
                $catSel->execute([$newCategory]);
                $categoryId = (int)$catSel->fetchColumn();
            }

            if ($categoryId <= 0) {
                throw new Exception('Välj en kategori eller ange en ny kategori');
            }

            $pdo->prepare("INSERT INTO videos (user_id, category_id, title, description, video_url, thumbnail_url, duration_seconds, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, 1)")
                ->execute([
                    $_SESSION['user_id'],
                    $categoryId,
                    $title,
                    $description !== '' ? $description : null,
                    $videoUrl,
                    $thumbnailUrl !== '' ? $thumbnailUrl : null,
                    $durationSeconds
                ]);

            $videoId = (int)$pdo->lastInsertId();
            upsertVideoTags($pdo, $videoId, $tagsRaw);

            $pdo->commit();
            $success = 'Video skapad och länkad!';
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('admin create_video error: ' . $e->getMessage());
            $error = 'Kunde inte skapa video';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_video'])) {
    // Uppdatera befintlig video.
    $activeTab = 'videos';
    $videoId = (int)($_POST['video_id'] ?? 0);
    $title = sanitizeInput($_POST['title'] ?? '');
    $description = sanitizeInput($_POST['description'] ?? '');
    $videoUrl = sanitizeInput($_POST['video_url'] ?? '');
    $thumbnailUrl = sanitizeInput($_POST['thumbnail_url'] ?? '');
    $durationSeconds = (int)($_POST['duration_seconds'] ?? 30);
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $tagsRaw = sanitizeInput($_POST['tags'] ?? '');

    if ($videoId <= 0 || $title === '' || $videoUrl === '' || $categoryId <= 0) {
        $error = 'Ogiltig video-data för uppdatering';
    } elseif ($durationSeconds < 1) {
        $error = 'Duration måste vara minst 1 sekund';
    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("UPDATE videos SET category_id = ?, title = ?, description = ?, video_url = ?, thumbnail_url = ?, duration_seconds = ?, is_active = 1 WHERE id = ?");
            $stmt->execute([
                $categoryId,
                $title,
                $description !== '' ? $description : null,
                $videoUrl,
                $thumbnailUrl !== '' ? $thumbnailUrl : null,
                $durationSeconds,
                $videoId
            ]);

            upsertVideoTags($pdo, $videoId, $tagsRaw);

            $pdo->commit();
            $success = 'Video uppdaterad!';
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('admin update_video error: ' . $e->getMessage());
            $error = 'Kunde inte uppdatera video';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_video'])) {
    // Ta bort video.
    $activeTab = 'videos';
    $videoId = (int)($_POST['video_id'] ?? 0);

    if ($videoId <= 0) {
        $error = 'Ogiltigt video-id';
    } else {
        try {
            $stmt = $pdo->prepare("DELETE FROM videos WHERE id = ?");
            $stmt->execute([$videoId]);
            $success = 'Video borttagen!';
        } catch (Throwable $e) {
            error_log('admin delete_video error: ' . $e->getMessage());
            $error = 'Kunde inte radera video';
        }
    }
}

$categoryStmt = $pdo->query("SELECT id, name FROM categories ORDER BY name");
$categories = $categoryStmt->fetchAll();

$tagStmt = $pdo->query("SELECT id, name, usage_count FROM tags ORDER BY name");
$tags = $tagStmt->fetchAll();

$recentStmt = $pdo->prepare("SELECT v.id, v.title, v.description, v.video_url, v.thumbnail_url, v.duration_seconds, v.category_id, c.name AS category_name, v.uploaded_at, (SELECT GROUP_CONCAT(t.name ORDER BY t.name SEPARATOR ', ') FROM video_tags vt JOIN tags t ON t.id = vt.tag_id WHERE vt.video_id = v.id) AS tags_csv FROM videos v JOIN categories c ON c.id = v.category_id ORDER BY v.uploaded_at DESC LIMIT 50");
$recentStmt->execute();
$recentVideos = $recentStmt->fetchAll();
?>

<div class="container admin-wrap">
    <div class="card">
        <h1>🛠️ Admin: Hantera videor</h1>
        <p class="tiny-note">Endast admin kan skapa/ändra innehåll. Vanliga användare är view-only.</p>

        <div class="admin-nav">
            <a href="feed.php" class="btn btn-secondary" style="width:auto;">Till feed</a>
            <a href="feed.php" class="btn btn-secondary" style="width:auto;">Till feed</a>
            <a href="account.php" class="btn btn-secondary" style="width:auto;">Mitt konto</a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error" style="margin-top:16px;"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success" style="margin-top:16px;"><?php echo $success; ?></div>
        <?php endif; ?>

        <div class="admin-tabs">
            <a class="tab-link <?php echo $activeTab === 'videos' ? 'active' : ''; ?>" href="admin.php?tab=videos">🎬 Hantera videor</a>
            <a class="tab-link <?php echo $activeTab === 'create' ? 'active' : ''; ?>" href="admin.php?tab=create">➕ Lägg till video</a>
            <a class="tab-link <?php echo $activeTab === 'meta' ? 'active' : ''; ?>" href="admin.php?tab=meta">🏷️ Taggar/Kategorier</a>
        </div>

        <?php if ($activeTab === 'videos'): ?>
            <div class="tab-panel">
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th style="width: 26%;">Titel</th>
                                <th style="width: 14%;">Kategori</th>
                                <th style="width: 20%;">Taggar</th>
                                <th style="width: 24%;">URL</th>
                                <th style="width: 16%;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($recentVideos as $video): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($video['title']); ?></td>
                                <td><?php echo htmlspecialchars($video['category_name']); ?></td>
                                <td><?php echo htmlspecialchars($video['tags_csv'] ?? ''); ?></td>
                                <td style="max-width: 260px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?php echo htmlspecialchars($video['video_url']); ?></td>
                                <td>
                                    <div class="actions">
                                        <button class="btn btn-secondary" style="width:auto;" type="button" onclick="toggleEditor(<?php echo (int)$video['id']; ?>)">Redigera</button>
                                        <form method="POST" action="admin.php" onsubmit="return confirm('Radera denna video?');" style="display:inline;">
                                            <input type="hidden" name="active_tab" value="videos">
                                            <input type="hidden" name="delete_video" value="1">
                                            <input type="hidden" name="video_id" value="<?php echo (int)$video['id']; ?>">
                                            <button class="btn btn-danger" style="width:auto;" type="submit">Radera</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <tr id="editor-<?php echo (int)$video['id']; ?>" class="editor-row" style="display:none;">
                                <td colspan="5" class="editor-box">
                                    <form method="POST" action="admin.php">
                                        <input type="hidden" name="active_tab" value="videos">
                                        <input type="hidden" name="update_video" value="1">
                                        <input type="hidden" name="video_id" value="<?php echo (int)$video['id']; ?>">

                                        <div class="form-group">
                                            <label>Titel</label>
                                            <input type="text" name="title" required value="<?php echo htmlspecialchars($video['title'], ENT_QUOTES); ?>">
                                        </div>

                                        <div class="form-group">
                                            <label>Beskrivning</label>
                                            <textarea name="description" rows="2"><?php echo htmlspecialchars($video['description'] ?? ''); ?></textarea>
                                        </div>

                                        <div class="editor-grid">
                                            <div class="form-group">
                                                <label>Video URL</label>
                                                <input type="text" name="video_url" required value="<?php echo htmlspecialchars($video['video_url'], ENT_QUOTES); ?>">
                                            </div>
                                            <div class="form-group">
                                                <label>Thumbnail URL</label>
                                                <input type="text" name="thumbnail_url" value="<?php echo htmlspecialchars($video['thumbnail_url'] ?? '', ENT_QUOTES); ?>">
                                            </div>
                                            <div class="form-group">
                                                <label>Duration (sek)</label>
                                                <input type="number" name="duration_seconds" min="1" value="<?php echo (int)$video['duration_seconds']; ?>">
                                            </div>
                                        </div>

                                        <div class="editor-grid">
                                            <div class="form-group">
                                                <label>Kategori</label>
                                                <select name="category_id" required>
                                                    <?php foreach ($categories as $cat): ?>
                                                        <option value="<?php echo (int)$cat['id']; ?>" <?php echo ((int)$video['category_id'] === (int)$cat['id']) ? 'selected' : ''; ?>>
                                                            <?php echo htmlspecialchars($cat['name']); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="form-group" style="grid-column: span 2;">
                                                <label>Taggar (komma-separerat)</label>
                                                <input type="text" name="tags" value="<?php echo htmlspecialchars($video['tags_csv'] ?? '', ENT_QUOTES); ?>">
                                            </div>
                                        </div>

                                        <button class="btn btn-primary" style="width:auto;" type="submit">Spara ändringar</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($activeTab === 'create'): ?>
            <div class="tab-panel">
                <form method="POST" action="admin.php">
                    <input type="hidden" name="active_tab" value="create">
                    <input type="hidden" name="create_video" value="1">

                    <div class="form-group">
                        <label for="title">Titel *</label>
                        <input id="title" name="title" type="text" required placeholder="Ex: Neymar Skills Compilation">
                    </div>

                    <div class="form-group">
                        <label for="description">Beskrivning</label>
                        <textarea id="description" name="description" rows="3" placeholder="Kort beskrivning"></textarea>
                    </div>

                    <div class="form-group">
                        <label for="video_url">Video URL / lokal sökväg *</label>
                        <input id="video_url" name="video_url" type="text" required placeholder="Ex: sample/Neymar%27s%20skills.mp4">
                    </div>

                    <div class="form-group">
                        <label for="thumbnail_url">Thumbnail URL (valfritt)</label>
                        <input id="thumbnail_url" name="thumbnail_url" type="text" placeholder="Ex: /thumbs/neymar.jpg">
                    </div>

                    <div class="editor-grid">
                        <div class="form-group">
                            <label for="category_id">Kategori</label>
                            <select id="category_id" name="category_id">
                                <option value="0">Välj kategori</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo (int)$cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="new_category">Ny kategori (valfritt)</label>
                            <input id="new_category" name="new_category" type="text" placeholder="Ex: Documentary">
                        </div>

                        <div class="form-group">
                            <label for="duration_seconds">Duration (sekunder)</label>
                            <input id="duration_seconds" name="duration_seconds" type="number" min="1" value="30">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="tags">Taggar (komma-separerat)</label>
                        <input id="tags" name="tags" type="text" placeholder="Ex: football, skills, highlight">
                    </div>

                    <button class="btn btn-primary" type="submit" style="width:auto;">Spara video</button>
                </form>
            </div>
        <?php endif; ?>

        <?php if ($activeTab === 'meta'): ?>
            <div class="tab-panel">
                <div class="meta-grid">
                    <div class="card" style="margin:0;">
                        <h2>📁 Lägg till kategori</h2>
                        <form method="POST" action="admin.php" style="margin-top:12px;">
                            <input type="hidden" name="active_tab" value="meta">
                            <input type="hidden" name="create_category" value="1">
                            <div class="form-group">
                                <label for="category_name">Namn *</label>
                                <input id="category_name" name="category_name" type="text" required placeholder="Ex: Documentary">
                            </div>
                            <div class="form-group">
                                <label for="category_description">Beskrivning</label>
                                <input id="category_description" name="category_description" type="text" placeholder="Kort beskrivning">
                            </div>
                            <button class="btn btn-secondary" type="submit" style="width:auto;">Spara kategori</button>
                        </form>
                    </div>

                    <div class="card" style="margin:0;">
                        <h2># Lägg till tagg</h2>
                        <form method="POST" action="admin.php" style="margin-top:12px;">
                            <input type="hidden" name="active_tab" value="meta">
                            <input type="hidden" name="create_tag" value="1">
                            <div class="form-group">
                                <label for="tag_name">Taggnamn *</label>
                                <input id="tag_name" name="tag_name" type="text" required placeholder="Ex: football">
                            </div>
                            <button class="btn btn-secondary" type="submit" style="width:auto;">Spara tagg</button>
                        </form>
                    </div>
                </div>

                <div class="meta-grid" style="margin-top:16px;">
                    <div class="card" style="margin:0;">
                        <h3 style="margin-bottom:8px;">Kategorier (<?php echo count($categories); ?>)</h3>
                        <div class="list-box">
                            <?php foreach ($categories as $cat): ?>
                                <div class="list-row">
                                    <span><?php echo htmlspecialchars($cat['name']); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="card" style="margin:0;">
                        <h3 style="margin-bottom:8px;">Taggar (<?php echo count($tags); ?>)</h3>
                        <div class="list-box">
                            <?php foreach ($tags as $tag): ?>
                                <div class="list-row">
                                    <span><?php echo htmlspecialchars($tag['name']); ?></span>
                                    <span style="opacity:0.8;">anv: <?php echo (int)$tag['usage_count']; ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    function toggleEditor(videoId) {
        const row = document.getElementById(`editor-${videoId}`);
        if (!row) return;

        document.querySelectorAll('.editor-row').forEach((el) => {
            if (el.id !== `editor-${videoId}`) {
                el.style.display = 'none';
            }
        });

        row.style.display = row.style.display === 'none' ? 'table-row' : 'none';
    }
</script>
</body>
</html>
