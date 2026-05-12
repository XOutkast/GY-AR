<?php
// Ladda trending-sida med trendpoäng per video.
session_start();
require_once 'backend/config/db_cnnt.php';

global $pdo;

$isLoggedIn = isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true;
$username = $isLoggedIn ? $_SESSION['username'] : 'Gäst';

# Begränsa tidsfönstret till ett rimligt intervall.
$days = isset($_GET['days']) ? (int)$_GET['days'] : 7;
$days = max(1, min(30, $days));

# Bygg completion-uttrycket utifrån tillgängliga kolumner i watch_history.
$completionExpr = "0";
$columnStmt = $pdo->query("\n    SELECT COLUMN_NAME\n    FROM information_schema.COLUMNS\n    WHERE TABLE_SCHEMA = DATABASE()\n      AND TABLE_NAME = 'watch_history'\n");
$columns = $columnStmt->fetchAll(PDO::FETCH_COLUMN);
$columnSet = array_flip($columns ?: []);

$parts = [];
if (isset($columnSet['completion_percentage'])) {
    $parts[] = 'wh.completion_percentage';
}
if (isset($columnSet['watch_duration_seconds']) && isset($columnSet['total_video_duration'])) {
    $parts[] = "CASE WHEN wh.total_video_duration IS NOT NULL AND wh.total_video_duration > 0 THEN (wh.watch_duration_seconds / wh.total_video_duration) * 100 ELSE 0 END";
}
if (!empty($parts)) {
    $completionExpr = 'COALESCE(' . implode(', ', $parts) . ', 0)';
}

# Hämta videor och räkna ut trendpoäng för listan.
$sql = "
    SELECT
        v.id,
        v.title,
        v.video_url,
        v.thumbnail_url,
        v.duration_seconds,
        v.view_count,
        v.like_count,
        v.uploaded_at,
        c.name AS category_name,
        COALESCE(w.recent_views, 0) AS recent_views,
        COALESCE(w.avg_completion, 0) AS avg_completion,
        (
            (v.view_count * 1.0)
            + (v.like_count * 12.0)
            + (COALESCE(w.recent_views, 0) * 4.0)
            + (COALESCE(w.avg_completion, 0) * 0.7)
        ) AS trend_score
    FROM videos v
    JOIN categories c ON c.id = v.category_id
    LEFT JOIN (
        SELECT
            wh.video_id,
            COUNT(*) AS recent_views,
            AVG($completionExpr) AS avg_completion
        FROM watch_history wh
        WHERE wh.watched_at >= (NOW() - INTERVAL ? DAY)
        GROUP BY wh.video_id
    ) w ON w.video_id = v.id
    WHERE v.is_active = 1
    ORDER BY trend_score DESC, v.uploaded_at DESC
    LIMIT 120
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$days]);
$videos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="sv">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daawasho - Trending</title>
    <link rel="stylesheet" href="frontend/css/explore.css">
</head>
<body>
<header class="topbar">
    <a href="feed.php" class="brand">▶ Daawasho</a>
    <nav class="top-actions">
        <a href="feed.php" class="nav-btn">Feed</a>
        <a href="explore.php" class="nav-btn">Utforska</a>
        <?php if ($isLoggedIn): ?>
            <a href="account.php" class="nav-btn nav-primary"><?php echo htmlspecialchars($username); ?></a>
        <?php else: ?>
            <a href="auth.php" class="nav-btn nav-primary">Logga in</a>
        <?php endif; ?>
    </nav>
</header>

<main class="container">
    <section class="search-panel">
        <h1>Trending</h1>
        <form method="GET" action="trending.php" class="search-form">
            <label style="display:flex;align-items:center;font-size:13px;color:#d1d5db;">Tidsfönster</label>
            <select name="days" onchange="this.form.submit()">
                <option value="3" <?php echo $days === 3 ? 'selected' : ''; ?>>3 dagar</option>
                <option value="7" <?php echo $days === 7 ? 'selected' : ''; ?>>7 dagar</option>
                <option value="14" <?php echo $days === 14 ? 'selected' : ''; ?>>14 dagar</option>
                <option value="30" <?php echo $days === 30 ? 'selected' : ''; ?>>30 dagar</option>
            </select>
            <span></span>
            <span></span>
            <a class="clear-link" href="trending.php">Reset</a>
        </form>
        <p class="result-meta"><?php echo count($videos); ?> trendande videor</p>
    </section>

    <section class="results-grid">
        <?php if (empty($videos)): ?>
            <article class="empty-state">
                <h2>Ingen trenddata ännu</h2>
                <p>Spela fler videor för att bygga trending-listan.</p>
            </article>
        <?php else: ?>
            <?php foreach ($videos as $video): ?>
                <article class="thumb-card">
                    <a class="thumb-link" href="feed.php?start_video_id=<?php echo urlencode((string)$video['id']); ?>" aria-label="Öppna i feed">
                        <?php if (!empty($video['thumbnail_url'])): ?>
                            <img class="thumb-image" src="<?php echo htmlspecialchars($video['thumbnail_url']); ?>" alt="Trending thumbnail" loading="lazy">
                        <?php else: ?>
                            <video class="thumb-video-preview" src="<?php echo htmlspecialchars($video['video_url']); ?>" muted playsinline preload="metadata"></video>
                        <?php endif; ?>
                        <div class="thumb-overlay">
                            <span class="thumb-pill">#<?php echo htmlspecialchars($video['category_name']); ?></span>
                            <span class="thumb-pill">🔥 <?php echo number_format((int)round((float)$video['trend_score'])); ?></span>
                            <span class="thumb-pill">👁 <?php echo number_format((int)$video['recent_views']); ?></span>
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
            }
        });
    });
</script>
</body>
</html>
