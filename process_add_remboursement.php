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

$dette_id = (int)($_POST['dette_id'] ?? 0);
$montant = trim($_POST['montant'] ?? '');
$date_remboursement = trim($_POST['date_remboursement'] ?? '');
$description = trim($_POST['description'] ?? '');

$errors = [];
if (empty($dette_id)) {
    $errors[] = 'La dette est requise.';
}
if (empty($montant) || !is_numeric($montant) || $montant <= 0) {
    $errors[] = 'Le montant doit être un nombre positif.';
}
if (empty($date_remboursement)) {
    $errors[] = 'La date de remboursement est requise.';
}

if (!empty($errors)) {
    header('Location: dettes.php?error=' . urlencode(implode('|', $errors)));
    exit;
}

try {
    $pdo = getDBConnection();

    // Vérifier la dette
    $stmt = $pdo->prepare("SELECT personne_id, montant_restant, statut FROM dettes WHERE id = ? FOR UPDATE");
    $stmt->execute([$dette_id]);
    $dette = $stmt->fetch();

    if (!$dette) {
        header('Location: dettes.php?error=' . urlencode('Dette introuvable.'));
        exit;
    }

    if ($dette['statut'] !== 'en_cours') {
        header('Location: dettes.php?error=' . urlencode('Cette dette est déjà soldée.'));
        exit;
    }

    $montant = (float)$montant;
    if ($montant > (float)$dette['montant_restant']) {
        header('Location: dettes.php?error=' . urlencode('Le remboursement dépasse le montant restant dû.'));
        exit;
    }

    $pdo->beginTransaction();

    // Enregistrer le remboursement
    $stmt = $pdo->prepare("
        INSERT INTO remboursements (dette_id, montant, date_remboursement, description)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([$dette_id, $montant, $date_remboursement, $description]);

    // Mettre à jour le montant restant et le statut
    $nouveauRestant = (float)$dette['montant_restant'] - $montant;
    $statut = $nouveauRestant <= 0 ? 'remboursee' : 'en_cours';

    $stmt = $pdo->prepare("UPDATE dettes SET montant_restant = ?, statut = ? WHERE id = ?");
    $stmt->execute([$nouveauRestant, $statut, $dette_id]);

    // Créer automatiquement une transaction d'entrée pour le remboursement
    $stmt = $pdo->prepare("
        INSERT INTO transactions (type, personne_id, description, amount, dates)
        VALUES ('Entrée', ?, ?, ?, ?)
    ");
    $stmt->execute([
        $dette['personne_id'],
        'Remboursement dette #' . $dette_id . ($description ? ' - ' . $description : ''),
        $montant,
        $date_remboursement
    ]);

    $pdo->commit();

    logAction('remboursement_ajoute', "Dette ID: $dette_id, Montant: $montant");

    header('Location: dettes.php?success=' . urlencode('Remboursement enregistré avec succès.'));
    exit;
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    header('Location: dettes.php?error=' . urlencode('Erreur lors du remboursement : ' . $e->getMessage()));
    exit;
}
