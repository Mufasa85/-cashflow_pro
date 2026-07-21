<?php
require_once 'db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dettes.php');
    exit;
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    header('Location: dettes.php?error=' . urlencode('Jeton de sécurité invalide.'));
    exit;
}

$personne_id = (int)($_POST['personne_id'] ?? 0);
$montant = trim($_POST['montant'] ?? '');
$description = trim($_POST['description'] ?? '');
$date_pret = trim($_POST['date_pret'] ?? '');
$date_echeance = trim($_POST['date_echeance'] ?? '');

$errors = [];
if (empty($personne_id)) {
    $errors[] = 'La personne est requise.';
}
if (empty($montant) || !is_numeric($montant) || $montant <= 0) {
    $errors[] = 'Le montant doit être un nombre positif.';
}
if (empty($date_pret)) {
    $errors[] = 'La date du prêt est requise.';
}

if (!empty($errors)) {
    header('Location: dettes.php?error=' . urlencode(implode('|', $errors)));
    exit;
}

try {
    $pdo = getDBConnection();

    // Vérifier que la personne existe
    $stmt = $pdo->prepare("SELECT id FROM personnes WHERE id = ?");
    $stmt->execute([$personne_id]);
    if (!$stmt->fetch()) {
        header('Location: dettes.php?error=' . urlencode('Personne introuvable.'));
        exit;
    }

    $stmt = $pdo->prepare("
        INSERT INTO dettes (personne_id, montant_initial, montant_restant, description, statut, date_pret, date_echeance)
        VALUES (?, ?, ?, ?, 'en_cours', ?, ?)
    ");
    $stmt->execute([$personne_id, $montant, $montant, $description, $date_pret, !empty($date_echeance) ? $date_echeance : null]);

    logAction('dette_ajoutee', "Personne ID: $personne_id, Montant: $montant");

    header('Location: dettes.php?success=' . urlencode('Dette enregistrée avec succès.'));
    exit;
} catch (PDOException $e) {
    header('Location: dettes.php?error=' . urlencode('Erreur lors de l\'enregistrement : ' . $e->getMessage()));
    exit;
}
