<?php
// Hantera auth-hjälpfunktioner för login och session.
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

// Verifiera lösenord mot sparad hash.
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Kolla om hash behöver uppdateras med ny algoritm.
function needsRehash($hash) {
    return password_needs_rehash($hash, PASSWORD_BCRYPT, ['cost' => 12]);
}

// Validera användarnamn innan registrering.
function validateUsername($username) {
    if (empty($username)) {
        return ['valid' => false, 'error' => 'Användarnamn krävs'];
    }
    
    if (strlen($username) < 3) {
        return ['valid' => false, 'error' => 'Användarnamn måste vara minst 3 tecken'];
    }
    
    if (strlen($username) > 50) {
        return ['valid' => false, 'error' => 'Användarnamn får max vara 50 tecken'];
    }
    
    if (!preg_match('/^[a-zA-Z0-9_åäöÅÄÖ]+$/', $username)) {
        return ['valid' => false, 'error' => 'Användarnamn får bara innehålla bokstäver, siffror och _'];
    }
    
    return ['valid' => true, 'error' => ''];
}

// Validera email-format.
function validateEmail($email) {
    if (empty($email)) {
        return ['valid' => false, 'error' => 'Email krävs'];
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['valid' => false, 'error' => 'Ogiltig email-adress'];
    }
    
    return ['valid' => true, 'error' => ''];
}

// Validera lösenord med enkel regel.
function validatePassword($password) {
    if (empty($password)) {
        return ['valid' => false, 'error' => 'Lösenord krävs'];
    }
    
    if (strlen($password) < 4) {
        return ['valid' => false, 'error' => 'Lösenord måste vara minst 4 tecken'];
    }
    
    return ['valid' => true, 'error' => ''];
}

// Skapa session efter godkänd login.
function createUserSession($user) {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }

    // Sätt session-variabler för användaren.
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['loggedin'] = true;
}

// Rensa session och cookies vid logout.
function destroyUserSession() {
    // Ta bort session-variabler.
    $_SESSION = array();
    
    // Ta bort session-cookie.
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Ta bort gamla remember-me-cookies från tidigare versioner.
    setcookie('user_id', '', time() - 3600, '/');
    setcookie('username', '', time() - 3600, '/');
    setcookie('role', '', time() - 3600, '/');
    
    // Avsluta session.
    session_destroy();
}

// Kolla om användaren är inloggad.
function isLoggedIn() {
    return isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true;
}

// Kolla om användaren har admin-roll.
function isAdmin() {
    return isLoggedIn() && isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// Kräva inloggning och skicka vidare om behövs.
function requireLogin($redirect_to = 'auth.php') {
    if (!isLoggedIn()) {
        header("Location: $redirect_to");
        exit();
    }
}

// Kräva admin-roll och skicka vidare om behövs.
function requireAdmin($redirect_to = 'feed.php') {
    if (!isAdmin()) {
        header("Location: $redirect_to");
        exit();
    }
}

// Rensa enkel inmatning innan behandling.
function sanitizeInput($data) {
    return trim($data);
}

?>
