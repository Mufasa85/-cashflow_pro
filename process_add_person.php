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

// Fonction pour valider l'email
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Vérifier si la requête est POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: personnes.php');
    exit;
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    header('Location: personnes.php?error=' . urlencode('Jeton de sécurité invalide.'));
    exit;
}

// Récupérer et nettoyer les données
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$role = trim($_POST['role'] ?? '');
$typePersonne = trim($_POST['type_personne'] ?? '');
if (!in_array($typePersonne, ['client', 'fournisseur', 'autre'])) {
    $typePersonne = 'client';
}

// Validation
$errors = [];
if (empty($name)) {
    $errors[] = 'Le nom est requis.';
}
if (empty($email) || !isValidEmail($email)) {
    $errors[] = 'Un email valide est requis.';
}
if (empty($phone)) {
    $errors[] = 'Le téléphone est requis.';
}
if (empty($role)) {
    $errors[] = 'Le rôle est requis.';
}

if (!empty($errors)) {
    // Rediriger avec erreurs
    $errorString = implode('|', $errors);
    header('Location: personnes.php?error=' . urlencode($errorString));
    exit;
}

try {
    $pdo = getDBConnection();

    // Vérifier si l'email existe déjà
    $stmt = $pdo->prepare("SELECT id FROM personnes WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        header('Location: personnes.php?error=' . urlencode('Cet email est déjà utilisé.'));
        exit;
    }

    // Insérer la nouvelle personne
    $stmt = $pdo->prepare("
        INSERT INTO personnes (name, email, phone, role, type_personne, created_at)
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    $stmt->execute([$name, $email, $phone, $role, $typePersonne]);

    logAction('personne_ajoutee', "Nom: $name, Email: $email");

    // Rediriger avec succès
    header('Location: personnes.php?success=' . urlencode('Personne ajoutée avec succès.'));
    exit;

} catch (PDOException $e) {
    // En cas d'erreur de base de données
    header('Location: personnes.php?error=' . urlencode('Erreur lors de l\'ajout de la personne.'));
    exit;
}
?>
