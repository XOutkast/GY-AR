<?php
// Logga tittdata för videovisningar i watch_history-tabellen
// Hantera deduplikering, schema-varianter och sessionsidentifiering

session_start();
header('Content-Type: application/json');
require_once '../config/db_cnnt.php';
global $pdo;

// Hämta POST-data från JavaScript-förfrågan
$input = json_decode(file_get_contents('php://input'), true);

// Validera att obligatoriska parametrar är närvarande
if (!isset($input['video_id']) || !isset($input['watch_duration']) || !isset($input['completion_percentage'])) {
    echo json_encode(['success' => false, 'error' => 'Saknade parametrar']);
    exit;
}

// Extrahera och konvertera indata-parametrar
$videoId = intval($input['video_id']);
$watchDuration = intval($input['watch_duration']);
$completionPercentage = intval($input['completion_percentage']);
$sessionId = isset($input['session_id']) ? $input['session_id'] : null;
$totalVideoDuration = isset($input['total_video_duration']) ? intval($input['total_video_duration']) : 0;

// Definiera deduplikerings-fönster (förhindra dubblering inom 30 minuter)
$dedupeWindowMinutes = 30;
$cutoffTimestamp = date('Y-m-d H:i:s', time() - ($dedupeWindowMinutes * 60));

// Hämta användaren från sessionen när inloggad
$userId = isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true ? $_SESSION['user_id'] : null;

// Validera att antingen en registrerad användare eller en sessionssträng finns
if ($userId === null && $sessionId === null) {
    echo json_encode(['success' => false, 'error' => 'Ingen användare eller session']);
    exit;
}

try {
    // Validera att tittdurationen är minst 1 sekund
    if ($watchDuration < 1) {
        echo json_encode(['success' => false, 'error' => 'För kort watch-duration']);
        exit;
    }

    // Kontrollera om denna video redan loggats för denna användare/session inom dedupe-fönstret
    if ($userId !== null) {
        // Sök tidigare tittningar för inloggad användare
        $dedupeStmt = $pdo->prepare("\n            SELECT id\n            FROM watch_history\n            WHERE video_id = ?\n              AND user_id = ?\n              AND watched_at >= ?\n            ORDER BY watched_at DESC\n            LIMIT 1\n        ");
        $dedupeStmt->execute([$videoId, $userId, $cutoffTimestamp]);
    } else {
        // Sök tidigare tittningar för gästsession
        $dedupeStmt = $pdo->prepare("\n            SELECT id\n            FROM watch_history\n            WHERE video_id = ?\n              AND session_id = ?\n              AND watched_at >= ?\n            ORDER BY watched_at DESC\n            LIMIT 1\n        ");
        $dedupeStmt->execute([$videoId, $sessionId, $cutoffTimestamp]);
    }

    // Avbryt om tittningen redan är loggad för att förhindra dubblering
    $recentViewExists = (bool)$dedupeStmt->fetchColumn();
    if ($recentViewExists) {
        echo json_encode([
            'success' => true,
            'deduped' => true,
            'message' => 'View redan loggad i dedupe-fönstret',
            'watch_duration' => $watchDuration,
            'completion_percentage' => $completionPercentage,
            'dedupe_window_minutes' => $dedupeWindowMinutes
        ]);
        exit;
    }

    // Bestäm videons totala längd för lagringsschema
    $durationForSchema = $totalVideoDuration > 0
        ? $totalVideoDuration
        : max($watchDuration, 1);

    // Infoga tittdata i watch_history och hantera båda schema-varianter
    try {
        // Försök med nytt schema (watch_duration_seconds, total_video_duration)
        $stmt = $pdo->prepare("
            INSERT INTO watch_history (user_id, video_id, session_id, watch_duration_seconds, total_video_duration)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$userId, $videoId, $sessionId, $watchDuration, $durationForSchema]);
    } catch (PDOException $schemaV2Error) {
        // Fallback: använd gamla schema (watch_duration, completion_percentage)
        $stmt = $pdo->prepare("
            INSERT INTO watch_history (user_id, video_id, session_id, watch_duration, completion_percentage)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$userId, $videoId, $sessionId, $watchDuration, $completionPercentage]);
    }

    // Returnera framgångsrespons med loggningsdetaljer
    echo json_encode([
        'success' => true,
        'deduped' => false,
        'message' => 'Watch time loggad',
        'watch_duration' => $watchDuration,
        'completion_percentage' => $completionPercentage,
        'dedupe_window_minutes' => $dedupeWindowMinutes
    ]);

} catch (PDOException $e) {
    // Logga databasfel och returnera felsvar
    error_log('watch_tracking.php DB error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Databasfel']);
}
?>
