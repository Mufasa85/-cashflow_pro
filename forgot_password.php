<?php
session_start();
require_once 'db.php';

$pageTitle = 'Mot de passe oublié';
$error = $_GET['error'] ?? '';
$success = $_GET['success'] ?? '';
$devLink = $_GET['dev_link'] ?? '';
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
                <h1 class="auth-title">Mot de passe oublié</h1>
                <p class="auth-subtitle">Saisissez votre email pour recevoir un lien de réinitialisation</p>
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

            <?php if ($devLink): ?>
                <div class="alert alert-warning" style="margin-bottom: 1rem; word-break: break-all;">
                    <strong>Mode développement :</strong> l'email n'a pas pu être envoyé. Utilisez ce lien :<br>
                    <a href="<?php echo htmlspecialchars($devLink); ?>" style="color: inherit; text-decoration: underline;"><?php echo htmlspecialchars($devLink); ?></a>
                </div>
            <?php endif; ?>

            <form method="POST" action="process_forgot_password.php" class="auth-form">
                <input type="hidden" name="csrf_token" value="<?php echo getCsrfToken(); ?>">
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-input" placeholder="votre@email.com" required>
                </div>

                <button type="submit" class="btn btn-primary auth-submit">
                    Envoyer le lien
                </button>
            </form>

            <div class="auth-footer">
                <p><a href="login.php" class="link">Retour à la connexion</a></p>
            </div>
        </div>
    </div>
</body>
</html>
