<?php

// Hämta AI-endpoint från miljövariabel eller använd standardadress
function getAiRecommendationUrl(): string
{
    $fromEnv = getenv('AI_RECOMMENDER_URL');
    if ($fromEnv && trim($fromEnv) !== '') {
        return trim($fromEnv);
    }

    return 'http://127.0.0.1:5001/recommend';
}

// Hämta rekommenderade video-id:n från AI-tjänsten
function fetchAiRecommendedVideoIds(?int $userId, ?string $sessionId, int $limit = 20, int $maxVideos = 500): array
{
    $url = getAiRecommendationUrl();

    // Avbryt AI-anrop när cURL saknas i PHP-miljön
    if (!function_exists('curl_init')) {
        error_log('AI recommendations skipped: cURL extension missing');
        return [];
    }

    // Skicka med användar- och sessionsdata för personlig ranking
    $payload = [
        'user_id' => $userId,
        'session_id' => $sessionId,
        'limit' => $limit,
        'max_videos' => min(500, max(50, $maxVideos)),
    ];

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_TIMEOUT_MS => 1800,
        CURLOPT_CONNECTTIMEOUT_MS => 600,
    ]);

    $response = curl_exec($ch);
    $errorNo = curl_errno($ch);
    $error = curl_error($ch);
    $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    // Stoppa och logga när AI-svaret misslyckas
    if ($errorNo !== 0 || $statusCode < 200 || $statusCode >= 300 || !$response) {
        error_log('AI recommendations request failed: ' . ($error ?: 'HTTP ' . $statusCode));
        return [];
    }

    $data = json_decode($response, true);
    // Acceptera bara giltigt svar med lista av video-id:n
    if (!is_array($data) || empty($data['success']) || !isset($data['video_ids']) || !is_array($data['video_ids'])) {
        return [];
    }

    // Rensa, begränsa och ta bort dubbletter innan retur
    $ids = array_values(array_filter(array_map('intval', $data['video_ids']), fn($id) => $id > 0));
    return array_values(array_unique(array_slice($ids, 0, $limit)));
}

// Hämta videor i exakt samma ordning som inkomna id:n
function fetchVideosByIds(PDO $pdo, array $videoIds, ?int $categoryId = null): array
{
    if (empty($videoIds)) {
        return [];
    }

    $placeholders = implode(',', array_fill(0, count($videoIds), '?'));

    $categoryClause = '';
    $params = $videoIds;

    // Filtrera på kategori när användaren valt en
    if ($categoryId !== null && $categoryId > 0) {
        $categoryClause = ' AND v.category_id = ?';
        $params[] = $categoryId;
    }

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
            u.username AS uploader_username,
            u.display_name AS uploader_display_name,
            c.name AS category_name
        FROM videos v
        JOIN users u ON v.user_id = u.id
        JOIN categories c ON v.category_id = c.id
        WHERE v.is_active = 1
          AND v.id IN ($placeholders)
                    $categoryClause
        ORDER BY FIELD(v.id, $placeholders)
    ";

        $params = array_merge($params, $videoIds);
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Hämta fallback-videor med popularitet och senaste uppladdning
function fetchFallbackVideos(PDO $pdo, int $limit = 20, array $excludeIds = [], ?int $categoryId = null): array
{
    $limit = max(1, min(100, $limit));

    $excludeClause = '';
    $params = [];

    // Begränsa fallback-listan till vald kategori
    if ($categoryId !== null && $categoryId > 0) {
        $excludeClause .= " AND v.category_id = ?";
        $params[] = $categoryId;
    }

    // Exkludera redan valda id:n för att undvika dubbelt resultat
    if (!empty($excludeIds)) {
        $excludePlaceholders = implode(',', array_fill(0, count($excludeIds), '?'));
        $excludeClause .= " AND v.id NOT IN ($excludePlaceholders)";
        $params = array_merge($params, array_values(array_map('intval', $excludeIds)));
    }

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
            u.username AS uploader_username,
            u.display_name AS uploader_display_name,
            c.name AS category_name
        FROM videos v
        JOIN users u ON v.user_id = u.id
        JOIN categories c ON v.category_id = c.id
        WHERE v.is_active = 1
        $excludeClause
        ORDER BY v.view_count DESC, v.like_count DESC, v.uploaded_at DESC
        LIMIT $limit
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Bygg feed med AI först och fallback när data saknas.
function getRecommendedFeedVideos(PDO $pdo, ?int $userId, ?string $sessionId, int $limit = 20, ?string &$source = null, ?int $categoryId = null): array
{
    $limit = max(1, min(100, $limit));
    $source = 'fallback';

    // Försök hämta AI-rankade id:n för aktuell användare eller session.
    $aiIds = fetchAiRecommendedVideoIds($userId, $sessionId, $limit, 500);
    if (empty($aiIds)) {
        return fetchFallbackVideos($pdo, $limit, [], $categoryId);
    }

    // Hämta videodata för AI-id:n med ev. kategorifilter.
    $recommendedVideos = fetchVideosByIds($pdo, $aiIds, $categoryId);
    if (empty($recommendedVideos)) {
        return fetchFallbackVideos($pdo, $limit, [], $categoryId);
    }

    $source = 'ai';

    if (count($recommendedVideos) >= $limit) {
        return array_slice($recommendedVideos, 0, $limit);
    }

    // Fyll upp med fallback när AI-listan inte räcker.
    $existingIds = array_map(fn($v) => (int) $v['id'], $recommendedVideos);
    $missing = $limit - count($recommendedVideos);
    $fallback = fetchFallbackVideos($pdo, $missing, $existingIds, $categoryId);

    return array_merge($recommendedVideos, $fallback);
}
