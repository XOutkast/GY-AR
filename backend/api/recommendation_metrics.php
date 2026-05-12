<?php
// Beräkna KPI-mått för rekommendationer och engagemang.
session_start();
header('Content-Type: application/json');

require_once '../config/db_cnnt.php';
global $pdo;

# Hämta watch_history-kolumner för att stödja flera schema-varianter.
function getWatchSchema(PDO $pdo): array
{
    $stmt = $pdo->query("\n        SELECT COLUMN_NAME\n        FROM information_schema.COLUMNS\n        WHERE TABLE_SCHEMA = DATABASE()\n          AND TABLE_NAME = 'watch_history'\n    ");

    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $set = array_flip($columns ?: []);

    return [
        'has_completion' => isset($set['completion_percentage']),
        'has_duration_seconds' => isset($set['watch_duration_seconds']),
        'has_total_duration' => isset($set['total_video_duration']),
        'has_watch_duration' => isset($set['watch_duration']),
    ];
}

# Bygg completion-uttryck beroende på vilket schema som används.
function buildCompletionExpression(array $schema): string
{
    $parts = [];

    if (!empty($schema['has_completion'])) {
        $parts[] = 'wh.completion_percentage';
    }

    if (!empty($schema['has_duration_seconds']) && !empty($schema['has_total_duration'])) {
        $parts[] = "CASE\n            WHEN wh.total_video_duration IS NOT NULL AND wh.total_video_duration > 0\n            THEN (wh.watch_duration_seconds / wh.total_video_duration) * 100\n            ELSE 0\n        END";
    }

    if (empty($parts)) {
        return '0';
    }

    return 'COALESCE(' . implode(', ', $parts) . ', 0)';
}

try {
    // Begränsa tidsfönster och tolka scope från query-strängen.
    $days = isset($_GET['days']) ? intval($_GET['days']) : 14;
    $days = max(1, min(90, $days));

    $isLoggedIn = isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true;
    $userId = $isLoggedIn ? intval($_SESSION['user_id']) : null;

    $scope = $_GET['scope'] ?? 'global'; // global | me
    if ($scope === 'me' && !$isLoggedIn) {
        echo json_encode([
            'success' => false,
            'error' => 'Logga in för scope=me'
        ]);
        exit;
    }

    $schema = getWatchSchema($pdo);
    $completionExpr = buildCompletionExpression($schema);

    // Bygg filter för global vy eller egen vy.
    $viewerFilter = '';
    $viewerParams = [$days];

    if ($scope === 'me') {
        $viewerFilter = ' AND wh.user_id = ?';
        $viewerParams[] = $userId;
    }

    $watchSql = "
        SELECT
            COUNT(*) AS total_views,
            COUNT(DISTINCT CASE
                WHEN wh.user_id IS NOT NULL THEN CONCAT('u:', wh.user_id)
                WHEN wh.session_id IS NOT NULL THEN CONCAT('s:', wh.session_id)
                ELSE NULL
            END) AS unique_viewers,
            AVG($completionExpr) AS avg_completion,
            SUM(CASE WHEN ($completionExpr) >= 70 THEN 1 ELSE 0 END) AS strong_completions
        FROM watch_history wh
        WHERE wh.watched_at >= (NOW() - INTERVAL ? DAY)
        $viewerFilter
    ";

    $watchStmt = $pdo->prepare($watchSql);
    $watchStmt->execute($viewerParams);
    $watchRow = $watchStmt->fetch(PDO::FETCH_ASSOC) ?: [];

    // Samla likes och dislikes i samma tidsfönster.
    $interactionFilter = '';
    $interactionParams = [$days];
    if ($scope === 'me') {
        $interactionFilter = ' AND i.user_id = ?';
        $interactionParams[] = $userId;
    }

    $interactionStmt = $pdo->prepare("\n        SELECT\n            SUM(CASE WHEN i.interaction_type = 'like' THEN 1 ELSE 0 END) AS likes,\n            SUM(CASE WHEN i.interaction_type = 'dislike' THEN 1 ELSE 0 END) AS dislikes\n        FROM interactions i\n        WHERE i.created_at >= (NOW() - INTERVAL ? DAY)\n        $interactionFilter\n    ");
    $interactionStmt->execute($interactionParams);
    $interactionRow = $interactionStmt->fetch(PDO::FETCH_ASSOC) ?: [];

    // Räkna sparade videor i samma tidsfönster.
    $saveFilter = '';
    $saveParams = [$days];
    if ($scope === 'me') {
        $saveFilter = ' AND s.user_id = ?';
        $saveParams[] = $userId;
    }

    $saveStmt = $pdo->prepare("\n        SELECT COUNT(*) AS saves\n        FROM saved_videos s\n        WHERE s.saved_at >= (NOW() - INTERVAL ? DAY)\n        $saveFilter\n    ");
    $saveStmt->execute($saveParams);
    $saveRow = $saveStmt->fetch(PDO::FETCH_ASSOC) ?: [];

    // Hämta toppkategorier för att visa var engagemanget är starkast.
    $categoryFilter = '';
    $categoryParams = [$days];
    if ($scope === 'me') {
        $categoryFilter = ' AND wh.user_id = ?';
        $categoryParams[] = $userId;
    }

    $categoryStmt = $pdo->prepare("\n        SELECT\n            c.name AS category_name,\n            COUNT(*) AS views,\n            AVG($completionExpr) AS avg_completion\n        FROM watch_history wh\n        JOIN videos v ON v.id = wh.video_id\n        JOIN categories c ON c.id = v.category_id\n        WHERE wh.watched_at >= (NOW() - INTERVAL ? DAY)\n          $categoryFilter\n        GROUP BY c.id, c.name\n        ORDER BY views DESC, avg_completion DESC\n        LIMIT 5\n    ");
    $categoryStmt->execute($categoryParams);
    $topCategories = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);

    $totalViews = intval($watchRow['total_views'] ?? 0);
    $uniqueViewers = intval($watchRow['unique_viewers'] ?? 0);
    $avgCompletion = round(floatval($watchRow['avg_completion'] ?? 0), 2);
    $strongCompletions = intval($watchRow['strong_completions'] ?? 0);

    $likes = intval($interactionRow['likes'] ?? 0);
    $dislikes = intval($interactionRow['dislikes'] ?? 0);
    $saves = intval($saveRow['saves'] ?? 0);

    $strongCompletionRate = $totalViews > 0 ? round(($strongCompletions / $totalViews) * 100, 2) : 0;
    $likeRatePerView = $totalViews > 0 ? round(($likes / $totalViews) * 100, 2) : 0;
    $saveRatePerView = $totalViews > 0 ? round(($saves / $totalViews) * 100, 2) : 0;
    $dislikeRatePerView = $totalViews > 0 ? round(($dislikes / $totalViews) * 100, 2) : 0;

    $engagementScore = round(
        ($avgCompletion * 0.45)
        + ($likeRatePerView * 0.30)
        + ($saveRatePerView * 0.20)
        - ($dislikeRatePerView * 0.15),
        2
    );

    echo json_encode([
        'success' => true,
        'window_days' => $days,
        'scope' => $scope,
        'metrics' => [
            'total_views' => $totalViews,
            'unique_viewers' => $uniqueViewers,
            'avg_completion_pct' => $avgCompletion,
            'strong_completion_rate_pct' => $strongCompletionRate,
            'like_rate_per_view_pct' => $likeRatePerView,
            'save_rate_per_view_pct' => $saveRatePerView,
            'dislike_rate_per_view_pct' => $dislikeRatePerView,
            'engagement_score' => $engagementScore,
            'likes' => $likes,
            'saves' => $saves,
            'dislikes' => $dislikes,
        ],
        'top_categories' => $topCategories,
    ]);
} catch (Throwable $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Kunde inte beräkna metrics',
    ]);
}
