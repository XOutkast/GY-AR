<?php
// Hämta rekommenderade videor till feeden.
session_start();
header('Content-Type: application/json');

require_once '../config/db_cnnt.php';
require_once '../utils/recommendation_service.php';
global $pdo;

try {
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 20;
    $limit = max(1, min(100, $limit));
    $categoryId = isset($_GET['category_id']) ? intval($_GET['category_id']) : 0;
    $categoryId = $categoryId > 0 ? $categoryId : null;

    $isLoggedIn = isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true;
    $userId = $isLoggedIn ? intval($_SESSION['user_id']) : null;
    $sessionId = $_SESSION['guest_session_id'] ?? null;

    // Skapa en gästsession när ingen identifierare finns
    if (!$isLoggedIn && !$sessionId) {
        $_SESSION['guest_session_id'] = 'guest_' . bin2hex(random_bytes(16));
        $sessionId = $_SESSION['guest_session_id'];
    }

    $source = 'fallback';
    $videos = getRecommendedFeedVideos($pdo, $userId, $sessionId, $limit, $source, $categoryId);

    $videoIds = array_values(array_map(fn($video) => intval($video['id']), $videos));

    $includeVideos = isset($_GET['include_videos']) && $_GET['include_videos'] === '1';

    $response = [
        'success' => true,
        'source' => $source,
        'category_id' => $categoryId,
        'count' => count($videoIds),
        'video_ids' => $videoIds,
    ];

    if ($includeVideos) {
        $response['videos'] = $videos;
    }

    echo json_encode($response);
} catch (Throwable $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Kunde inte hämta rekommendationer',
        'video_ids' => [],
    ]);
}
