<?php
// Ladda utforska-sida med sök, filter och ranking.
session_start();
require_once 'backend/config/db_cnnt.php';

global $pdo;

$isLoggedIn = isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true;
$userId = $isLoggedIn ? (int)$_SESSION['user_id'] : null;
$username = $isLoggedIn ? $_SESSION['username'] : 'Gäst';

$query = trim($_GET['q'] ?? '');
$categoryId = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
$categoryId = $categoryId > 0 ? $categoryId : null;
$tagId = isset($_GET['tag_id']) ? (int)$_GET['tag_id'] : 0;
$tagId = $tagId > 0 ? $tagId : null;

$hashtags = [];
$textTokens = [];

if ($query !== '') {
    // Dela upp söktext till hashtags och vanliga ord.
    $rawTokens = preg_split('/\s+/u', mb_strtolower($query));
    foreach ($rawTokens as $token) {
        if ($token === null || $token === '') {
            continue;
        }

        $startsWithHash = mb_substr($token, 0, 1) === '#';
        $normalized = $startsWithHash ? mb_substr($token, 1) : $token;
        $normalized = preg_replace('/[^\p{L}\p{N}_-]/u', '', $normalized ?? '');

        if ($normalized === null || mb_strlen($normalized) < 2) {
            continue;
        }

        if ($startsWithHash) {
            $hashtags[] = $normalized;
        } else {
            $textTokens[] = $normalized;
        }
    }
}

$hashtags = array_values(array_unique($hashtags));
$textTokens = array_values(array_unique($textTokens));

$categoryStmt = $pdo->query("SELECT id, name FROM categories ORDER BY name");
$categories = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);

$tagStmt = $pdo->query("SELECT id, name FROM tags ORDER BY usage_count DESC, name ASC LIMIT 80");
$tags = $tagStmt->fetchAll(PDO::FETCH_ASSOC);

$sql = "
    SELECT
        v.id,
        v.title,
        v.description,
        v.video_url,
        v.thumbnail_url,
        v.duration_seconds,
        v.view_count,
        v.like_count,
        v.dislike_count,
        v.uploaded_at,
        u.username AS uploader_username,
        u.display_name AS uploader_display_name,
        c.name AS category_name,
        0 AS relevance_score,
        GROUP_CONCAT(DISTINCT t.name ORDER BY t.name SEPARATOR ', ') AS tags_csv
    FROM videos v
    JOIN users u ON v.user_id = u.id
    JOIN categories c ON v.category_id = c.id
    LEFT JOIN video_tags vt ON vt.video_id = v.id
    LEFT JOIN tags t ON t.id = vt.tag_id
    WHERE v.is_active = 1
";

$params = [];

$scoreParts = [];
$scoreParams = [];
$tokenConditions = [];
$tokenConditionParams = [];

if ($query !== '') {
    // Bygg poängmodell för relevans i sökning.
    foreach ($hashtags as $hashtag) {
        $scoreParts[] = "(CASE WHEN EXISTS (
            SELECT 1 FROM video_tags vtx
            JOIN tags tx ON tx.id = vtx.tag_id
            WHERE vtx.video_id = v.id
              AND LOWER(tx.name) = ?
        ) THEN 120 ELSE 0 END)";
        $scoreParams[] = $hashtag;

        $scoreParts[] = "(CASE WHEN EXISTS (
            SELECT 1 FROM video_tags vtx
            JOIN tags tx ON tx.id = vtx.tag_id
            WHERE vtx.video_id = v.id
              AND LOWER(tx.name) LIKE ?
        ) THEN 25 ELSE 0 END)";
        $scoreParams[] = '%' . $hashtag . '%';

        $tokenConditions[] = "(
            EXISTS (
                SELECT 1 FROM video_tags vt2
                JOIN tags t2 ON t2.id = vt2.tag_id
                WHERE vt2.video_id = v.id
                  AND (LOWER(t2.name) = ? OR LOWER(t2.name) LIKE ?)
            )
            OR LOWER(v.title) LIKE ?
            OR LOWER(COALESCE(v.description, '')) LIKE ?
        )";
        $tokenConditionParams[] = $hashtag;
        $tokenConditionParams[] = '%' . $hashtag . '%';
        $tokenConditionParams[] = '%' . $hashtag . '%';
        $tokenConditionParams[] = '%' . $hashtag . '%';
    }

    foreach ($textTokens as $textToken) {
        $scoreParts[] = "(CASE WHEN EXISTS (
            SELECT 1 FROM video_tags vty
            JOIN tags ty ON ty.id = vty.tag_id
            WHERE vty.video_id = v.id
              AND LOWER(ty.name) = ?
        ) THEN 60 ELSE 0 END)";
        $scoreParams[] = $textToken;

        $scoreParts[] = "(CASE WHEN LOWER(v.title) LIKE ? THEN 35 ELSE 0 END)";
        $scoreParams[] = '%' . $textToken . '%';

        $scoreParts[] = "(CASE WHEN LOWER(COALESCE(v.description, '')) LIKE ? THEN 20 ELSE 0 END)";
        $scoreParams[] = '%' . $textToken . '%';

        $scoreParts[] = "(CASE WHEN EXISTS (
            SELECT 1 FROM video_tags vtz
            JOIN tags tz ON tz.id = vtz.tag_id
            WHERE vtz.video_id = v.id
              AND LOWER(tz.name) LIKE ?
        ) THEN 25 ELSE 0 END)";
        $scoreParams[] = '%' . $textToken . '%';

        $tokenConditions[] = "(
            LOWER(v.title) LIKE ?
            OR LOWER(COALESCE(v.description, '')) LIKE ?
            OR EXISTS (
                SELECT 1 FROM video_tags vt3
                JOIN tags t3 ON t3.id = vt3.tag_id
                WHERE vt3.video_id = v.id
                  AND LOWER(t3.name) LIKE ?
            )
        )";
        $tokenConditionParams[] = '%' . $textToken . '%';
        $tokenConditionParams[] = '%' . $textToken . '%';
        $tokenConditionParams[] = '%' . $textToken . '%';
    }

    if (empty($hashtags) && empty($textTokens)) {
        $scoreParts[] = "(CASE WHEN LOWER(v.title) LIKE ? THEN 35 ELSE 0 END)";
        $scoreParts[] = "(CASE WHEN LOWER(COALESCE(v.description, '')) LIKE ? THEN 20 ELSE 0 END)";
        $scoreParts[] = "(CASE WHEN EXISTS (
            SELECT 1 FROM video_tags vt4
            JOIN tags t4 ON t4.id = vt4.tag_id
            WHERE vt4.video_id = v.id
              AND LOWER(t4.name) LIKE ?
        ) THEN 25 ELSE 0 END)";

        $fallbackLike = '%' . mb_strtolower($query) . '%';
        $scoreParams[] = $fallbackLike;
        $scoreParams[] = $fallbackLike;
        $scoreParams[] = $fallbackLike;

        $tokenConditions[] = "(
            LOWER(v.title) LIKE ?
            OR LOWER(COALESCE(v.description, '')) LIKE ?
            OR EXISTS (
                SELECT 1 FROM video_tags vt5
                JOIN tags t5 ON t5.id = vt5.tag_id
                WHERE vt5.video_id = v.id
                  AND LOWER(t5.name) LIKE ?
            )
        )";
        $tokenConditionParams[] = $fallbackLike;
        $tokenConditionParams[] = $fallbackLike;
        $tokenConditionParams[] = $fallbackLike;
    }

    if (!empty($scoreParts)) {
        $scoreExpression = implode(' + ', $scoreParts);
        $sql = str_replace('0 AS relevance_score', "($scoreExpression) AS relevance_score", $sql);
    }

    if (!empty($tokenConditions)) {
        $sql .= " AND (" . implode(' OR ', $tokenConditions) . ")";
    }
}

if ($categoryId !== null) {
    $sql .= " AND v.category_id = ?";
    $params[] = $categoryId;
}

if ($tagId !== null) {
    $sql .= "
      AND EXISTS (
        SELECT 1
        FROM video_tags vt3
        WHERE vt3.video_id = v.id
          AND vt3.tag_id = ?
      )
    ";
    $params[] = $tagId;
}

$sql .= "
    GROUP BY v.id
    ORDER BY relevance_score DESC, v.view_count DESC, v.like_count DESC, v.uploaded_at DESC
    LIMIT 120
";

$params = array_merge($scoreParams, $params, $tokenConditionParams);

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$videos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="sv">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Utforska videor på Daawasho — sök, filtrera och hitta rekommenderat innehåll.">
    <title>Daawasho - Utforska</title>
    <link rel="preload" href="frontend/css/explore.css" as="style" onload="this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="frontend/css/explore.css"></noscript>
</head>
<body>
<header class="topbar">
    <a href="feed.php" class="brand">▶ Daawasho</a>
    <nav class="top-actions">
        <a href="feed.php" class="nav-btn">Feed</a>
        <?php if ($isLoggedIn): ?>
            <a href="account.php" class="nav-btn nav-primary"><?php echo htmlspecialchars($username); ?></a>
        <?php else: ?>
            <a href="auth.php" class="nav-btn nav-primary">Logga in</a>
        <?php endif; ?>
    </nav>
</header>

<main class="container">
    <section class="search-panel">
        <h1>Utforska videor</h1>
        <form method="GET" action="explore.php" class="search-form">
            <input type="text" name="q" value="<?php echo htmlspecialchars($query); ?>" placeholder="Sök titel, beskrivning eller tagg...">

            <select name="category_id">
                <option value="">Alla kategorier</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?php echo (int)$category['id']; ?>" <?php echo ($categoryId === (int)$category['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($category['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="tag_id">
                <option value="">Alla taggar</option>
                <?php foreach ($tags as $tag): ?>
                    <option value="<?php echo (int)$tag['id']; ?>" <?php echo ($tagId === (int)$tag['id']) ? 'selected' : ''; ?>>
                        #<?php echo htmlspecialchars($tag['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit">Sök</button>
            <a class="clear-link" href="explore.php">Rensa</a>
        </form>
        <?php if (!empty($hashtags)): ?>
            <div class="active-hashtags">
                <?php foreach ($hashtags as $hashtag): ?>
                    <span class="hashtag-chip">#<?php echo htmlspecialchars($hashtag); ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <p class="result-meta"><?php echo count($videos); ?> resultat</p>
    </section>

    <section class="results-grid">
        <?php if (empty($videos)): ?>
            <article class="empty-state">
                <h2>Inga videor hittades</h2>
                <p>Prova annan söktext eller ta bort filter.</p>
            </article>
        <?php else: ?>
            <?php foreach ($videos as $video): ?>
                <?php
                $feedLink = 'feed.php?start_video_id=' . urlencode((string)$video['id']);
                if ($categoryId !== null) {
                    $feedLink .= '&category_id=' . urlencode((string)$categoryId);
                }
                ?>
                <article class="thumb-card">
                    <a
                        class="thumb-link"
                        href="<?php echo $feedLink; ?>"
                        aria-label="Öppna i feed"
                    >
                        <?php if (!empty($video['thumbnail_url'])): ?>
                            <img
                                class="thumb-image"
                                src="<?php echo htmlspecialchars($video['thumbnail_url']); ?>"
                                alt="Video thumbnail"
                                loading="lazy"
                            >
                        <?php else: ?>
                            <video
                                class="thumb-video-preview"
                                src="<?php echo htmlspecialchars($video['video_url']); ?>"
                                muted
                                playsinline
                                preload="metadata"
                            >
                                <?php if (!empty($video['caption_url'])): ?>
                                    <track kind="captions" srclang="sv" label="Svenska" src="<?php echo htmlspecialchars($video['caption_url']); ?>">
                                <?php endif; ?>
                            </video>
                        <?php endif; ?>

                        <div class="thumb-overlay">
                            <span class="thumb-pill"><?php echo htmlspecialchars($video['category_name']); ?></span>
                            <span class="thumb-pill">👁 <?php echo number_format((int)$video['view_count']); ?></span>
                            <span class="thumb-pill">⏱ <?php echo (int)$video['duration_seconds']; ?>s</span>
                        </div>
                    </a>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</main>
<script>
    document.querySelectorAll('.thumb-video-preview').forEach((video) => {
        video.addEventListener('loadeddata', () => {
            try {
                if (video.readyState >= 2) {
                    video.currentTime = 0.12;
                }
            } catch (e) {
                // Hoppa över seek-fel från webbläsarens begränsningar.
            }
        });
    });
</script>
</body>
</html>
