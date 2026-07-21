<?php
require_once 'db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: groupes.php?error=' . urlencode('Accès non autorisé.'));
    exit;
}

$id = (int)($_GET['id'] ?? 0);
if (!verifyCsrfToken($_GET['csrf_token'] ?? '')) {
    header('Location: groupes.php?error=' . urlencode('Jeton de sécurité invalide.'));
    exit;
}
if (empty($id)) {
    header('Location: groupes.php?error=' . urlencode('ID invalide.'));
    exit;
}

try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("DELETE FROM groupes_membres WHERE id = ?");
    $stmt->execute([$id]);

    logAction('membre_groupe_supprime', "ID membre: $id");

    header('Location: groupes.php?success=' . urlencode('Membre retiré avec succès.'));
    exit;
} catch (PDOException $e) {
    header('Location: groupes.php?error=' . urlencode('Erreur lors de la suppression : ' . $e->getMessage()));
    exit;
}
