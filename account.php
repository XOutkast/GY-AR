<!DOCTYPE html>
<html lang="sv">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mitt Konto - Daawasho</title>
    <link rel="stylesheet" href="frontend/css/auth.css">
</head>
<body>
<?php
session_start();

// Kräva inloggning innan kontosidan visas.
require_once 'backend/utils/auth_functions.php';
requireLogin('auth.php');

require_once 'backend/config/db_cnnt.php';

global $pdo;

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Hämta användarens kontodata.
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    destroyUserSession();
    header("Location: feed.php");
    exit();
}

// Uppdatera profilnamn och bio.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $display_name = sanitizeInput($_POST['display_name'] ?? '');
    $bio = sanitizeInput($_POST['bio'] ?? '');

    if (strlen($display_name) > 100) {
        $error = 'Visningsnamn får max vara 100 tecken';
    if (!$user) {
        destroyUserSession();
        header("Location: feed.php");
        exit();
    }
        $error = 'Fel nuvarande lösenord';
    } else {
        $passwordValidation = validatePassword($new_password);
        if (!$passwordValidation['valid']) {
            $error = $passwordValidation['error'];
        } elseif ($new_password !== $new_password_confirm) {
            $error = 'Nya lösenorden matchar inte';
        } else {
            $new_password_hash = hashPassword($new_password);
            $stmt = $pdo->prepare("UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?");

            if ($stmt->execute([$new_password_hash, $user_id])) {
                $success = 'Lösenord ändrat!';
                $user['password_hash'] = $new_password_hash;
            } else {
                $error = 'Något gick fel';
            }
        }
    }
}

// Radera konto.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_account'])) {
    $confirm_password = $_POST['confirm_password'] ?? '';
    $confirm_text = $_POST['confirm_text'] ?? '';

    if ($confirm_text !== 'RADERA') {
        $error = 'Du måste skriva RADERA för att bekräfta';
    } elseif (!verifyPassword($confirm_password, $user['password_hash'])) {
        $error = 'Fel lösenord';
    } else {
        // Ta bort användare och relaterad data via cascade-regler.
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        if ($stmt->execute([$user_id])) {
            destroyUserSession();
            header("Location: feed.php");
            exit();
        } else {
            $error = 'Något gick fel';
        }
    }
}

// Logga ut användaren.
if (isset($_GET['logout'])) {
    destroyUserSession();
    header("Location: feed.php");
    exit();
}
?>

<div class="container account-container">
    <!-- Visa kontots sidhuvud och snabblänkar. -->
    <div class="account-header">
        <h1>⚙️ Mitt Konto</h1>
        <div class="header-actions">
            <a href="feed.php" class="btn btn-secondary">← Tillbaka till Feed</a>
            <?php if (isAdmin()): ?>
                <a href="admin.php" class="btn btn-secondary">🛠️ Admin</a>
            <?php endif; ?>
            <a href="?logout" class="btn btn-danger">Logga ut</a>
        </div>
    </div>

    <!-- Visa fel- och successmeddelanden. -->
    <?php if ($error): ?>
        <div class="alert alert-error">❌ <?php echo $error; ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success">✅ <?php echo $success; ?></div>
    <?php endif; ?>

    <div class="account-grid">
        <!-- Visa användarens profilinformation. -->
        <div class="card card-profile">
            <h2>👤 Profilinformation</h2>
            <div class="user-info">
                <p><strong>Användarnamn:</strong> <?php echo htmlspecialchars($user['username']); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
                <p><strong>Roll:</strong> <?php echo htmlspecialchars($user['role']); ?></p>
                <p><strong>Medlem sedan:</strong> <?php echo date('Y-m-d', strtotime($user['created_at'])); ?></p>
            </div>
        </div>

        <!-- Visa formulär för lösenordsbyte. -->
        <div class="card card-password">
            <h2>🔒 Ändra Lösenord</h2>
            <form method="POST" class="password-grid-form">
                <div class="form-group">
                    <label for="current_password">Nuvarande lösenord</label>
                    <input
                            type="password"
                            id="current_password"
                            name="current_password"
                            required
                    >
                </div>

                <div class="form-group">
                    <label for="new_password">Nytt lösenord</label>
                    <input
                            type="password"
                            id="new_password"
                            name="new_password"
                            placeholder="Minst 4 tecken"
                            required
                            minlength="4"
                    >
                </div>

                <div class="form-group">
                    <label for="new_password_confirm">Bekräfta nytt lösenord</label>
                    <input
                            type="password"
                            id="new_password_confirm"
                            name="new_password_confirm"
                            required
                            minlength="4"
                    >
                </div>

                <button type="submit" name="change_password" class="btn btn-primary card-span-2-btn">
                    Ändra lösenord
                </button>
            </form>
        </div>

        <!-- Visa formulär för kontoradering. -->
        <div class="card card-danger card-delete">
            <h2>⚠️ Radera Konto</h2>
            <p class="warning-text">
                <strong>Varning!</strong> Detta raderar permanent ditt konto, alla dina videor, kommentarer och
                interaktioner.
                Denna åtgärd kan inte ångras.
            </p>

            <details>
                <summary>Visa raderingsformulär</summary>
                <form method="POST" onsubmit="return confirm('Är du HELT säker på att du vill radera ditt konto?');">
                    <div class="form-group">
                        <label for="confirm_password">Bekräfta med lösenord</label>
                        <input
                                type="password"
                                id="confirm_password"
                                name="confirm_password"
                                required
                        >
                    </div>

                    <div class="form-group">
                        <label for="confirm_text">Skriv "RADERA" för att bekräfta</label>
                        <input
                                type="text"
                                id="confirm_text"
                                name="confirm_text"
                                placeholder="RADERA"
                                required
                        >
                    </div>

                    <button type="submit" name="delete_account" class="btn btn-danger">
                        Radera mitt konto permanent
                    </button>
                </form>
            </details>
        </div>
    </div>
</div>
</body>
</html>
