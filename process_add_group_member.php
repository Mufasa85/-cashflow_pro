<?php
require_once 'db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: groupes.php?error=' . urlencode('Accès non autorisé.'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: groupes.php');
    exit;
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    header('Location: groupes.php?error=' . urlencode('Jeton de sécurité invalide.'));
    exit;
}

$groupe_id = (int)($_POST['groupe_id'] ?? 0);
$user_id = (int)($_POST['user_id'] ?? 0);
$role_groupe = $_POST['role_groupe'] ?? '';

if (empty($groupe_id) || empty($user_id) || !in_array($role_groupe, ['chef', 'sous_chef', 'caissier'])) {
    header('Location: groupes.php?error=' . urlencode('Données invalides.'));
    exit;
}

try {
    $pdo = getDBConnection();

    $stmt = $pdo->prepare("SELECT id FROM groupes WHERE id = ?");
    $stmt->execute([$groupe_id]);
    if (!$stmt->fetch()) {
        header('Location: groupes.php?error=' . urlencode('Groupe introuvable.'));
        exit;
    }

    $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    if (!$stmt->fetch()) {
        header('Location: groupes.php?error=' . urlencode('Utilisateur introuvable.'));
        exit;
    }

    $stmt = $pdo->prepare("INSERT INTO groupes_membres (groupe_id, user_id, role_groupe, date_affectation) VALUES (?, ?, ?, CURDATE())");
    $stmt->execute([$groupe_id, $user_id, $role_groupe]);

    logAction('membre_groupe_ajoute', "Groupe ID: $groupe_id, User ID: $user_id, Role: $role_groupe");

    header('Location: groupes.php?success=' . urlencode('Membre ajouté avec succès.'));
    exit;
} catch (PDOException $e) {
    header('Location: groupes.php?error=' . urlencode('Erreur lors de l\'affectation : ' . $e->getMessage()));
    exit;
}
