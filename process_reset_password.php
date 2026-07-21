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

$token = $_POST['token'] ?? '';
$password = $_POST['password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';

if (empty($token) || empty($password) || $password !== $confirmPassword || strlen($password) < 6) {
    header('Location: reset_password.php?token=' . urlencode($token) . '&error=' . urlencode('Les mots de passe ne correspondent pas ou font moins de 6 caractères.'));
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

try {
    $pdo->beginTransaction();

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE users SET passwords = ? WHERE id = ?");
    $stmt->execute([$hashedPassword, $reset['user_id']]);

    $stmt = $pdo->prepare("UPDATE password_resets SET used = 1 WHERE id = ?");
    $stmt->execute([$reset['id']]);

    $pdo->commit();

    logAction('mot_de_passe_reinitialise', "User ID: {$reset['user_id']}");

    header('Location: login.php?success=' . urlencode('Mot de passe mis à jour. Connectez-vous.'));
    exit;
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    header('Location: reset_password.php?token=' . urlencode($token) . '&error=' . urlencode('Erreur lors de la mise à jour.'));
    exit;
}
