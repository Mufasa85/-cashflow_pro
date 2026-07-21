<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: profil.php');
    exit;
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    header('Location: profil.php?error=' . urlencode('Jeton de sécurité invalide.'));
    exit;
}

$username = trim($_POST['username'] ?? '');
$email = trim($_POST['email'] ?? '');
$currentPassword = $_POST['current_password'] ?? '';
$newPassword = $_POST['new_password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';

$errors = [];
if (empty($username)) {
    $errors[] = 'Le nom d\'utilisateur est requis.';
}
if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Un email valide est requis.';
}
if (empty($currentPassword)) {
    $errors[] = 'Le mot de passe actuel est requis.';
}
if ($newPassword !== '' && strlen($newPassword) < 6) {
    $errors[] = 'Le nouveau mot de passe doit faire au moins 6 caractères.';
}
if ($newPassword !== $confirmPassword) {
    $errors[] = 'Les mots de passe ne correspondent pas.';
}

if (!empty($errors)) {
    header('Location: profil.php?error=' . urlencode(implode('|', $errors)));
    exit;
}

try {
    $pdo = getDBConnection();

    $stmt = $pdo->prepare("SELECT id, username, email, passwords FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($currentPassword, $user['passwords'])) {
        header('Location: profil.php?error=' . urlencode('Mot de passe actuel incorrect.'));
        exit;
    }

    // Vérifier l'unicité du nouvel email et username
    $stmt = $pdo->prepare("SELECT id FROM users WHERE (email = ? OR username = ?) AND id != ?");
    $stmt->execute([$email, $username, $_SESSION['user_id']]);
    if ($stmt->fetch()) {
        header('Location: profil.php?error=' . urlencode('Cet email ou ce nom d\'utilisateur est déjà utilisé.'));
        exit;
    }

    if ($newPassword !== '') {
        $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, passwords = ? WHERE id = ?");
        $stmt->execute([$username, $email, $hashed, $_SESSION['user_id']]);
    } else {
        $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ? WHERE id = ?");
        $stmt->execute([$username, $email, $_SESSION['user_id']]);
    }

    $_SESSION['username'] = $username;

    logAction('profil_modifie', 'User ID: ' . $_SESSION['user_id']);

    header('Location: profil.php?success=' . urlencode('Profil mis à jour avec succès.'));
    exit;
} catch (PDOException $e) {
    header('Location: profil.php?error=' . urlencode('Erreur lors de la mise à jour.'));
    exit;
}
