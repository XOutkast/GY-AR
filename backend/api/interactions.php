<?php
// Hantera like, dislike och spara för en video
session_start();
header('Content-Type: application/json');
require_once '../config/db_cnnt.php';
global $pdo;

// Kräv inloggning innan interaktion
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    echo json_encode(['success' => false, 'error' => 'Inte inloggad']);
    exit;
}

// Hämta POST-data
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['video_id'], $input['action'])) {
    echo json_encode(['success' => false, 'error' => 'Saknade parametrar']);
    exit;
}

$videoId = intval($input['video_id']);
$action = $input['action'];
$state = !isset($input['state']) || (bool)$input['state'];
$userId = $_SESSION['user_id'];

try {
    if ($action === 'like') {
        // Hantera like i interactions-tabellen

        if ($state) {
            // Ta bort eventuell dislike och lägg sedan till like
            $stmt = $pdo->prepare("DELETE FROM interactions WHERE user_id = ? AND video_id = ? AND interaction_type = 'dislike'");
            $stmt->execute([$userId, $videoId]);

            // Skapa eller uppdatera like-rad
            $stmt = $pdo->prepare("INSERT INTO interactions (user_id, video_id, interaction_type) VALUES (?, ?, 'like') ON DUPLICATE KEY UPDATE created_at = CURRENT_TIMESTAMP");
            $stmt->execute([$userId, $videoId]);

            echo json_encode(['success' => true, 'message' => 'Gillad']);
        } else {
            // Ta bort like
            $stmt = $pdo->prepare("DELETE FROM interactions WHERE user_id = ? AND video_id = ? AND interaction_type = 'like'");
            $stmt->execute([$userId, $videoId]);

            echo json_encode(['success' => true, 'message' => 'Like borttagen']);
        }

    } elseif ($action === 'dislike') {
        // Hantera dislike i interactions-tabellen

        if ($state) {
            // Ta bort eventuell like och lägg sedan till dislike
            $stmt = $pdo->prepare("DELETE FROM interactions WHERE user_id = ? AND video_id = ? AND interaction_type = 'like'");
            $stmt->execute([$userId, $videoId]);

            // Skapa eller uppdatera dislike-rad
            $stmt = $pdo->prepare("INSERT INTO interactions (user_id, video_id, interaction_type) VALUES (?, ?, 'dislike') ON DUPLICATE KEY UPDATE created_at = CURRENT_TIMESTAMP");
            $stmt->execute([$userId, $videoId]);

            echo json_encode(['success' => true, 'message' => 'Ogillade']);
        } else {
            // Ta bort dislike
            $stmt = $pdo->prepare("DELETE FROM interactions WHERE user_id = ? AND video_id = ? AND interaction_type = 'dislike'");
            $stmt->execute([$userId, $videoId]);

            echo json_encode(['success' => true, 'message' => 'Dislike borttagen']);
        }

    } elseif ($action === 'save') {
        // Hantera sparad video i saved_videos

        if ($state) {
            // Lägg till i sparade videor
            $stmt = $pdo->prepare("INSERT IGNORE INTO saved_videos (user_id, video_id) VALUES (?, ?)");
            $stmt->execute([$userId, $videoId]);

            echo json_encode(['success' => true, 'message' => 'Sparad']);
        } else {
            // Ta bort från sparade videor
            $stmt = $pdo->prepare("DELETE FROM saved_videos WHERE user_id = ? AND video_id = ?");
            $stmt->execute([$userId, $videoId]);

            echo json_encode(['success' => true, 'message' => 'Bortagen från sparade']);
        }

    } else {
        echo json_encode(['success' => false, 'error' => 'Ogiltig action']);
    }

} catch (PDOException $e) {
    error_log('interactions.php DB error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Databasfel']);
}
?>
