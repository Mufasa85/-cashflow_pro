<?php
session_start();
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: forgot_password.php');
    exit;
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    header('Location: forgot_password.php?error=' . urlencode('Jeton de sécurité invalide.'));
    exit;
}

$email = trim($_POST['email'] ?? '');
if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: forgot_password.php?error=' . urlencode('Email invalide.'));
    exit;
}

$pdo = getDBConnection();
$stmt = $pdo->prepare("SELECT id, username FROM users WHERE email = ? LIMIT 1");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user) {
    // On affiche le même message pour ne pas confirmer l'existence de l'email
    header('Location: forgot_password.php?success=' . urlencode('Si cet email est associé à un compte, un lien de réinitialisation a été envoyé.'));
    exit;
}

// Générer un token sécurisé
$token = bin2hex(random_bytes(32));
$tokenHash = hash('sha256', $token);
$expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));

$stmt = $pdo->prepare("INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)");
$stmt->execute([$user['id'], $tokenHash, $expiresAt]);

logAction('mot_de_passe_oublie_demande', "User ID: {$user['id']}, Email: $email");

// Construire le lien de réinitialisation
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$resetLink = $scheme . '://' . $host . '/reset_password.php?token=' . $token;

// Sujet et contenu de l'email
$subject = 'Réinitialisation de votre mot de passe Truncash';
$message = "Bonjour " . $user['username'] . ",\n\n";
$message .= "Cliquez sur le lien suivant pour réinitialiser votre mot de passe :\n";
$message .= $resetLink . "\n\n";
$message .= "Ce lien est valable 1 heure.\n\n";
$message .= "Si vous n'êtes pas à l'origine de cette demande, ignorez cet email.";

$headers = 'From: noreply@truncash.com' . "\r\n";

// Essayer d'envoyer l'email
$mailSent = @mail($email, $subject, $message, $headers);

if ($mailSent) {
    header('Location: forgot_password.php?success=' . urlencode('Un email avec les instructions a été envoyé.'));
} else {
    // Fallback en mode développement : afficher le lien à l'écran
    header('Location: forgot_password.php?success=' . urlencode('Mode développement : l\'envoi d\'email a échoué.') . '&dev_link=' . urlencode($resetLink));
}
exit;
