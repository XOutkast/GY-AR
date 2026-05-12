<!DOCTYPE html>
<html lang="sv">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daawasho - Logga in / Registrera</title>
    <link rel="stylesheet" href="frontend/css/auth.css">
</head>
<body>
    <?php
    session_start();
    
    // Skicka vidare till feed när användaren redan är inloggad.
    if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) {
        header("Location: feed.php");
        exit();
    }
    
    // Ladda databas och auth-hjälpfunktioner.
    require_once 'backend/config/db_cnnt.php';
    require_once 'backend/utils/auth_functions.php';

    global $pdo;
    
    // Spara fel- och success-meddelanden till vyn.
    $error = '';
    $success = '';
    
    // Hantera inloggning.
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
        $username = sanitizeInput($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        
        // Validera inmatning.
        if (empty($username) || empty($password)) {
            $error = 'Ange både användarnamn och lösenord';
        } else {
            // Hämta användare från databasen.
            $stmt = $pdo->prepare("
                SELECT id, username, email, password_hash, role 
                FROM users 
                WHERE username = ? AND is_active = 1
            ");
            $stmt->execute([$username]);
            $user = $stmt->fetch();
            
            // Kontrollera lösenord mot hash.
            if ($user && verifyPassword($password, $user['password_hash'])) {
                // Sätt session efter lyckad inloggning.
                createUserSession($user);
                
                // Skicka vidare till feed efter inloggning.
                header("Location: feed.php");
                exit();
            } else {
                $error = "Fel användarnamn eller lösenord";
            }
        }
    }
    
    // Hantera registrering.
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
        $username = sanitizeInput($_POST['reg_username'] ?? '');
        $email = sanitizeInput($_POST['reg_email'] ?? '');
        $password = $_POST['reg_password'] ?? '';
        $password_confirm = $_POST['reg_password_confirm'] ?? '';
        
        // Validera inmatning.
        $validation_errors = [];
        
        $usernameValidation = validateUsername($username);
        if (!$usernameValidation['valid']) {
            $validation_errors[] = $usernameValidation['error'];
        }
        
        $emailValidation = validateEmail($email);
        if (!$emailValidation['valid']) {
            $validation_errors[] = $emailValidation['error'];
        }
        
        $passwordValidation = validatePassword($password);
        if (!$passwordValidation['valid']) {
            $validation_errors[] = $passwordValidation['error'];
        }
        
        if ($password !== $password_confirm) {
            $validation_errors[] = 'Lösenorden matchar inte';
        }
        
        if (!empty($validation_errors)) {
            $error = implode('<br>', $validation_errors);
        } else {
            // Stoppa registrering när användarnamn eller email redan finns.
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            
            if ($stmt->rowCount() > 0) {
                $error = 'Användarnamn eller email är redan taget';
            } else {
                // Skapa ny användare.
                $password_hash = hashPassword($password);
                
                $stmt = $pdo->prepare("
                    INSERT INTO users (username, email, password_hash, role, is_active) 
                    VALUES (?, ?, ?, 'user', 1)
                ");
                
                if ($stmt->execute([$username, $email, $password_hash])) {
                    $success = 'Konto skapat! Du kan nu logga in.';
                } else {
                    $error = 'Något gick fel. Försök igen.';
                }
            }
        }
    }
    ?>
    
    <div class="container">
        <!-- Visa logotyp och gästlänk. -->
        <div class="logo">
            <h1>🎥 Daawasho</h1>
            <p>Kort-video-plattform med AI-rekommendationer</p>
            <a href="feed.php" style="color: #6366f1; text-decoration: none; font-size: 14px; margin-top: 10px; display: inline-block;">
                ← Fortsätt som gäst
            </a>
        </div>
        
        <!-- Visa fel- och successmeddelanden. -->
        <?php if ($error): ?>
            <div class="alert alert-error">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                 <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <!-- Växla mellan inloggning och registrering. -->
        <div class="tabs">
            <button class="tab-btn active" onclick="showTab('login')">Logga in</button>
            <button class="tab-btn" onclick="showTab('register')">Registrera</button>
        </div>
        
        <!-- Visa inloggningsformulär. -->
        <div id="login-tab" class="tab-content active">
            <form method="POST" action="auth.php">
                <div class="form-group">
                    <label for="username">Användarnamn</label>
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        placeholder="Ditt användarnamn" 
                        required
                        autofocus
                    >
                </div>
                
                <div class="form-group">
                    <label for="password">Lösenord</label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        placeholder="Ditt lösenord" 
                        required
                    >
                </div>
                
                <button type="submit" name="login" class="btn btn-primary">
                    Logga in
                </button>
            </form>
        </div>
        
        <!-- Visa registreringsformulär. -->
        <div id="register-tab" class="tab-content">
            <form method="POST" action="auth.php">
                <div class="form-group">
                    <label for="reg_username">Användarnamn</label>
                    <input 
                        type="text" 
                        id="reg_username" 
                        name="reg_username" 
                        placeholder="Välj användarnamn" 
                        required
                        minlength="3"
                        maxlength="50"
                    >
                </div>
                
                <div class="form-group">
                    <label for="reg_email">Email</label>
                    <input 
                        type="email" 
                        id="reg_email" 
                        name="reg_email" 
                        placeholder="TEST@mail.se" 
                        required
                    >
                </div>
                
                <div class="form-group">
                    <label for="reg_password">Lösenord</label>
                    <input 
                        type="password" 
                        id="reg_password" 
                        name="reg_password" 
                        placeholder="Minst 4 tecken" 
                        required
                        minlength="4"
                    >
                </div>
                
                <div class="form-group">
                    <label for="reg_password_confirm">Bekräfta lösenord</label>
                    <input 
                        type="password" 
                        id="reg_password_confirm" 
                        name="reg_password_confirm" 
                        placeholder="Upprepa lösenordet" 
                        required
                        minlength="4"
                    >
                </div>
                
                <button type="submit" name="register" class="btn btn-primary">
                    Registrera konto
                </button>
            </form>
        </div>
    </div>
    
    <script>
        // Växla mellan flikarna login och registrering.
        function showTab(tabName) {
            // Dölj alla flikar.
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Nollställ aktiv knapp.
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Visa vald flik och markera rätt knapp.
            if (tabName === 'login') {
                document.getElementById('login-tab').classList.add('active');
                document.querySelectorAll('.tab-btn')[0].classList.add('active');
            } else {
                document.getElementById('register-tab').classList.add('active');
                document.querySelectorAll('.tab-btn')[1].classList.add('active');
            }
        }
    </script>
</body>
</html>
