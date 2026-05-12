<!DOCTYPE html>
<html lang="sv">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Daawasho — kortvideoplattform med AI-driven personalisering, autoplay och interaktionsloggning.">
    <title>Daawasho - Video Feed</title>
    <link rel="preload" href="frontend/css/feed.css" as="style" onload="this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="frontend/css/feed.css"></noscript>
</head>
<body>
<?php
session_start();
require_once 'backend/config/db_cnnt.php';
require_once 'backend/utils/recommendation_service.php';

global $pdo;

// Kontrollera om användaren är inloggad.
$isLoggedIn = isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true;
$userId = $isLoggedIn ? $_SESSION['user_id'] : null;
$username = $isLoggedIn ? $_SESSION['username'] : 'Gäst';

// Skapa eller hämta session-id för gäster.
if (!$isLoggedIn && !isset($_SESSION['guest_session_id'])) {
    $_SESSION['guest_session_id'] = 'guest_' . bin2hex(random_bytes(16));
}
$sessionId = $_SESSION['guest_session_id'] ?? null;

$selectedCategoryId = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
$selectedCategoryId = $selectedCategoryId > 0 ? $selectedCategoryId : 0;
$startVideoId = isset($_GET['start_video_id']) ? (int)$_GET['start_video_id'] : 0;
$startVideoId = $startVideoId > 0 ? $startVideoId : 0;

$catStmt = $pdo->query("SELECT id, name FROM categories ORDER BY name");
$categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);

// Hämta feed från AI först och fallback till populära videor.
$feedSource = 'fallback';
$videos = getRecommendedFeedVideos(
    $pdo,
    $userId,
    $sessionId,
    6,
    $feedSource,
    $selectedCategoryId > 0 ? $selectedCategoryId : null
);

// Hämta användarens interaktioner vid inloggat läge.
$userLikes = [];
$userDislikes = [];

$userSaved = [];

if ($isLoggedIn) {
    // Hämta likes.
    $stmt = $pdo->prepare("SELECT video_id FROM interactions WHERE user_id = ? AND interaction_type = 'like'");
    $stmt->execute([$userId]);
    $userLikes = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // Hämta dislikes.
    $stmt = $pdo->prepare("SELECT video_id FROM interactions WHERE user_id = ? AND interaction_type = 'dislike'");
    $stmt->execute([$userId]);
    $userDislikes = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // Hämta sparade videor.
    $stmt = $pdo->prepare("SELECT video_id FROM saved_videos WHERE user_id = ?");
    $stmt->execute([$userId]);
    $userSaved = $stmt->fetchAll(PDO::FETCH_COLUMN);
}
?>

<!-- Visa sidhuvud med navigering och kategorifilter. -->
<header class="feed-header">
    <div class="header-left">
        <a href="<?= $isLoggedIn ? 'feed.php' : 'landing.php' ?>" class="logo">
            <span class="logo-icon">▶</span>
            Daawasho
        </a>
    </div>
    <div class="header-center">
        <form method="GET" action="feed.php" class="category-filter-form">
            <label for="category_id" class="category-filter-label">Kategori</label>
            <select id="category_id" name="category_id" class="category-filter-select" onchange="this.form.submit()">
                <option value="">Alla</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int)$category['id'] ?>" <?= $selectedCategoryId === (int)$category['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($category['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>
    <div class="header-right">
        <a href="explore.php" class="user-btn">Utforska</a>
        <a href="trending.php" class="user-btn">Trending</a>
        <?php if ($isLoggedIn): ?>
            <a href="account.php" class="user-btn">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                </svg>
                Profil
            </a>
        <?php else: ?>
            <a href="auth.php" class="login-btn">Logga in</a>
        <?php endif; ?>
    </div>
</header>

<!-- Visa video-flödet med alla videokort. -->
<div class="feed-container" id="feedContainer">
    <?php foreach ($videos as $index => $video):
        $videoId = $video['id'];
        $isLiked = in_array($videoId, $userLikes);
        $isDisliked = in_array($videoId, $userDislikes);
        $isSaved = in_array($videoId, $userSaved);
        ?>
        <div class="video-item" data-video-id="<?= $videoId ?>" data-index="<?= $index ?>">
            <video
                    class="video-player"
                    data-video-id="<?= $videoId ?>"
                    src="<?= htmlspecialchars($video['video_url']) ?>"
                    poster="<?= htmlspecialchars($video['thumbnail_url']) ?>"
                    muted
                    loop
                    playsinline
                    preload="metadata"
            >
                <?php if (!empty($video['caption_url'])): ?>
                    <track kind="captions" srclang="sv" label="Svenska" src="<?= htmlspecialchars($video['caption_url']) ?>">
                <?php endif; ?>
            </video>

            <!-- Visa overlay-kontroller ovanpå videon. -->
            <div class="video-overlay">
                <!-- Visa information om video och skapare. -->
                <div class="video-info">
                    <div class="video-author">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                            <circle cx="12" cy="7" r="4"></circle>
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        </svg>
                        <span class="author-name">
                            <?= htmlspecialchars($video['uploader_display_name'] ?: $video['uploader_username']) ?>
                        </span>
                    </div>
                    <h3 class="video-title"><?= htmlspecialchars($video['title']) ?></h3>
                    <?php if ($video['description']): ?>
                        <p class="video-description"><?= htmlspecialchars($video['description']) ?></p>
                    <?php endif; ?>
                    <div class="video-meta">
                        <span class="category-badge"><?= htmlspecialchars($video['category_name']) ?></span>
                        <span class="view-count">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                 stroke-width="2">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                            <?= number_format($video['view_count']) ?>
                        </span>
                    </div>
                </div>

                <!-- Visa interaktionsknappar för videon. -->
                <div class="video-actions">
                    <!-- Växla ljud på eller av. -->
                    <button class="action-btn audio-btn"
                            data-video-id="<?= $videoId ?>"
                            data-action="audio"
                            aria-label="Ljud av/på">
                        <svg class="audio-on-icon" width="32" height="32" viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="2">
                            <polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"></polygon>
                            <path d="M15.54 8.46a5 5 0 0 1 0 7.07"></path>
                            <path d="M19.07 4.93a10 10 0 0 1 0 14.14"></path>
                        </svg>
                        <svg class="audio-off-icon" width="32" height="32" viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="2" style="display: none;">
                            <polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"></polygon>
                            <line x1="23" y1="9" x2="17" y2="15"></line>
                            <line x1="17" y1="9" x2="23" y2="15"></line>
                        </svg>
                        <span class="action-label audio-label">Ljud av</span>
                    </button>

                    <!-- Gilla videon. -->
                    <button class="action-btn like-btn <?= $isLiked ? 'active' : '' ?>"
                            data-video-id="<?= $videoId ?>"
                            data-action="like"
                            <?= !$isLoggedIn ? 'data-requires-login="true"' : '' ?>>
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="<?= $isLiked ? 'currentColor' : 'none' ?>"
                             stroke="currentColor" stroke-width="2">
                            <path d="M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3zM7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3"></path>
                        </svg>
                        <span class="action-count"><?= number_format($video['like_count']) ?></span>
                    </button>

                    <!-- Ogilla videon. -->
                    <button class="action-btn dislike-btn <?= $isDisliked ? 'active' : '' ?>"
                            data-video-id="<?= $videoId ?>"
                            data-action="dislike"
                            <?= !$isLoggedIn ? 'data-requires-login="true"' : '' ?>>
                        <svg width="32" height="32" viewBox="0 0 24 24"
                             fill="<?= $isDisliked ? 'currentColor' : 'none' ?>" stroke="currentColor" stroke-width="2">
                            <path d="M10 15v4a3 3 0 0 0 3 3l4-9V2H5.72a2 2 0 0 0-2 1.7l-1.38 9a2 2 0 0 0 2 2.3zm7-13h2.67A2.31 2.31 0 0 1 22 4v7a2.31 2.31 0 0 1-2.33 2H17"></path>
                        </svg>
                        <span class="action-count"><?= number_format($video['dislike_count']) ?></span>
                    </button>

                    <!-- Spara videon. -->
                    <button class="action-btn save-btn <?= $isSaved ? 'active' : '' ?>"
                            data-video-id="<?= $videoId ?>"
                            data-action="save"
                            <?= !$isLoggedIn ? 'data-requires-login="true"' : '' ?>>
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="<?= $isSaved ? 'currentColor' : 'none' ?>"
                             stroke="currentColor" stroke-width="2">
                            <path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"></path>
                        </svg>
                        <span class="action-label">Spara</span>
                    </button>

                    <!-- Dela videon. -->
                    <button class="action-btn share-btn" data-video-id="<?= $videoId ?>" data-action="share">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                             stroke-width="2">
                            <circle cx="18" cy="5" r="3"></circle>
                            <circle cx="6" cy="12" r="3"></circle>
                            <circle cx="18" cy="19" r="3"></circle>
                            <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line>
                            <line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line>
                        </svg>
                        <span class="action-label">Dela</span>
                    </button>
                </div>
            </div>

            <!-- Växla uppspelning mellan play och paus. -->
            <button class="play-pause-btn" data-video-id="<?= $videoId ?>" data-state="paused">
                <svg class="play-icon" width="80" height="80" viewBox="0 0 24 24" fill="white">
                    <path d="M8 5v14l11-7z"></path>
                </svg>
                <svg class="pause-icon" width="80" height="80" viewBox="0 0 24 24" fill="white">
                    <rect x="6" y="4" width="4" height="16"></rect>
                    <rect x="14" y="4" width="4" height="16"></rect>
                </svg>
            </button>

            <!-- Visa uppspelningsprogress för videon. -->
            <div class="video-progress">
                <div class="progress-bar" data-video-id="<?= $videoId ?>"></div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Visa indikatorer för att bläddra i flödet. -->
<div class="scroll-indicator scroll-up" style="display: none;">
    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <polyline points="18 15 12 9 6 15"></polyline>
    </svg>
</div>
<div class="scroll-indicator scroll-down">
    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <polyline points="6 9 12 15 18 9"></polyline>
    </svg>
</div>

<!-- Visa inloggningsmodal för skyddade interaktioner. -->
<div class="login-modal" id="login-modal" style="display: none;">
    <div class="modal-content">
        <h3>Logga in för att fortsätta</h3>
        <p>Du måste vara inloggad för att gilla, ogilla eller spara videor.</p>
        <div class="modal-actions">
            <a href="auth.php" class="btn btn-primary">Logga in</a>
            <button class="btn btn-secondary">Avbryt</button>
        </div>
    </div>
</div>

<!-- Skicka serverdata till JavaScript. -->
<script>
    const appBasePath = <?= json_encode(rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/')) ?>;
    window.APP_DATA = {
        isLoggedIn: <?= $isLoggedIn ? 'true' : 'false' ?>,
        userId: <?= $userId ?? 'null' ?>,
        sessionId: '<?= $sessionId ?? '' ?>',
        selectedCategoryId: <?= $selectedCategoryId ?>,
        startVideoId: <?= $startVideoId ?>,
        appBasePath: appBasePath,
        feedSource: '<?= htmlspecialchars($feedSource, ENT_QUOTES) ?>',
        videos: <?= json_encode($videos) ?>
    };
</script>

<script src="frontend/js/video-feed.js" defer></script>
</body>
</html>
