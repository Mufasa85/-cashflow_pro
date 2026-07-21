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

$nom = trim($_POST['nom'] ?? '');
$description = trim($_POST['description'] ?? '');

if (empty($nom)) {
    header('Location: groupes.php?error=' . urlencode('Le nom du groupe est requis.'));
    exit;
}

try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("INSERT INTO groupes (nom, description) VALUES (?, ?)");
    $stmt->execute([$nom, $description]);

    logAction('groupe_cree', "Nom: $nom");

    header('Location: groupes.php?success=' . urlencode('Groupe créé avec succès.'));
    exit;
} catch (PDOException $e) {
    header('Location: groupes.php?error=' . urlencode('Erreur lors de la création : ' . $e->getMessage()));
    exit;
}
