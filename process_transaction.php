<?php
require_once 'db.php';

// Démarrer la session si pas déjà démarrée
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Rediriger vers login si pas connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Vérifier si la requête est POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: transactions.php');
    exit;
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    header('Location: transactions.php?error=' . urlencode('Jeton de sécurité invalide.'));
    exit;
}

// Récupérer et nettoyer les données
$personne_id = trim($_POST['personne_id'] ?? '');
$groupe_id = trim($_POST['groupe_id'] ?? '');
$categorie_id = trim($_POST['categorie_id'] ?? '');
$type = trim($_POST['type'] ?? '');
$amount = trim($_POST['amount'] ?? '');
$description = trim($_POST['description'] ?? '');
$notes = trim($_POST['notes'] ?? '');
$date = trim($_POST['date'] ?? '');

// Validation
$errors = [];
if (empty($personne_id) || !is_numeric($personne_id)) {
    $errors[] = 'Une personne valide est requise.';
}
if (empty($type) || !in_array($type, ['Entrée', 'Sortie'])) {
    $errors[] = 'Le type de transaction doit être Entrée ou Sortie.';
}
if (empty($amount) || !is_numeric($amount) || $amount <= 0) {
    $errors[] = 'Le montant doit être un nombre positif.';
}
if (empty($description)) {
    $errors[] = 'La description est requise.';
}
if (empty($date)) {
    $errors[] = 'La date est requise.';
} else {
    // Valider le format de la date
    $dateTime = DateTime::createFromFormat('Y-m-d\TH:i', $date);
    if (!$dateTime) {
        $errors[] = 'Le format de la date est invalide.';
    }
}

if (!empty($errors)) {
    // Rediriger avec erreurs
    $errorString = implode('|', $errors);
    header('Location: transactions.php?error=' . urlencode($errorString));
    exit;
}

try {
    $pdo = getDBConnection();

    // Vérifier si la personne existe
    $stmt = $pdo->prepare("SELECT id FROM personnes WHERE id = ?");
    $stmt->execute([$personne_id]);
    if (!$stmt->fetch()) {
        header('Location: transactions.php?error=' . urlencode('Personne introuvable.'));
        exit;
    }

    // Convertir la date datetime-local en date pour la base de données
    $dateTime = DateTime::createFromFormat('Y-m-d\TH:i', $date);
    $dateForDB = $dateTime->format('Y-m-d');

    // Insérer la transaction
    $stmt = $pdo->prepare("
        INSERT INTO transactions (type, personne_id, groupe_id, categorie_id, description, notes, amount, dates)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $type,
        $personne_id,
        !empty($groupe_id) && is_numeric($groupe_id) ? (int)$groupe_id : null,
        !empty($categorie_id) && is_numeric($categorie_id) ? (int)$categorie_id : null,
        $description,
        $notes,
        $amount,
        $dateForDB
    ]);

    logAction('transaction_ajoutee', "Type: $type, Montant: $amount, Personne ID: $personne_id");

    // Rediriger avec succès
    header('Location: transactions.php?success=' . urlencode('Transaction enregistrée avec succès.'));
    exit;

} catch (PDOException $e) {
    // En cas d'erreur de base de données - afficher l'erreur exacte pour le debug
    error_log('Erreur lors de l\'enregistrement de la transaction : ' . $e->getMessage());
    $errorMsg = 'Erreur lors de l\'enregistrement : ' . $e->getMessage();
    header('Location: transactions.php?error=' . urlencode($errorMsg));
    exit;
}
?>
