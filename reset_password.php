<?php
session_start();
require_once 'db.php';

$token = $_GET['token'] ?? '';
$error = $_GET['error'] ?? '';
$success = $_GET['success'] ?? '';

if (empty($token)) {
    header('Location: forgot_password.php?error=' . urlencode('Lien invalide.'));
    exit;
}

$pdo = getDBConnection();
$tokenHash = hash('sha256', $token);
$stmt = $pdo->prepare("SELECT id, user_id, expires_at, used FROM password_resets WHERE token_hash = ? AND expires_at > NOW() AND used = 0 ORDER BY id DESC LIMIT 1");
$stmt->execute([$tokenHash]);
$reset = $stmt->fetch();

if (!$reset) {
    header('Location: forgot_password.php?error=' . urlencode('Lien expiré ou déjà utilisé.'));
    exit;
}

$pageTitle = 'Réinitialiser le mot de passe';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?> - Truncash</title>
    <link rel="stylesheet" href="app/globals.css">
</head>
<body class="auth-body">
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h1 class="auth-title">Nouveau mot de passe</h1>
                <p class="auth-subtitle">Choisissez un mot de passe sécurisé</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger" style="margin-bottom: 1rem;">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success" style="margin-bottom: 1rem;">
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="process_reset_password.php" class="auth-form">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                <input type="hidden" name="csrf_token" value="<?php echo getCsrfToken(); ?>">
                <div class="form-group">
                    <label class="form-label">Nouveau mot de passe</label>
                    <input type="password" name="password" class="form-input" minlength="6" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Confirmer le mot de passe</label>
                    <input type="password" name="confirm_password" class="form-input" minlength="6" required>
                </div>
                <button type="submit" class="btn btn-primary auth-submit">
                    Réinitialiser
                </button>
            </form>

            <div class="auth-footer">
                <p><a href="login.php" class="link">Retour à la connexion</a></p>
            </div>
        </div>
    </div>
</body>
</html>
