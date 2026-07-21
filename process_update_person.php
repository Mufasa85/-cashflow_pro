<?php
require_once 'db.php'; // contient getDBConnection()

// Démarrer la session si pas déjà démarrée
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vérifier que l’utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Fonction pour valider l'email
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Vérifier la méthode HTTP
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: personnes.php');
    exit;
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    header('Location: modif.php?id=' . ((int)($_POST['personne_id'] ?? 0)) . '&error=' . urlencode('Jeton de sécurité invalide.'));
    exit;
}

// Récupération et nettoyage des données
$personneId = trim($_POST['personne_id'] ?? '');
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$role = trim($_POST['role'] ?? '');
$typePersonne = trim($_POST['type_personne'] ?? '');
if (!in_array($typePersonne, ['client', 'fournisseur', 'autre'])) {
    $typePersonne = 'client';
}

$errors = [];

// Gestion de l'upload de photo
$photoPath = null;
if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
    $fileTmpPath = $_FILES['photo']['tmp_name'];
    $fileName = $_FILES['photo']['name'];
    $fileSize = $_FILES['photo']['size'];
    $fileType = $_FILES['photo']['type'];

    // Validation du fichier
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
    $maxSize = 2 * 1024 * 1024; // 2MB

    if (!in_array($fileType, $allowedTypes)) {
        $errors[] = 'Type de fichier non autorisé. Utilisez JPG, PNG ou GIF.';
    } elseif ($fileSize > $maxSize) {
        $errors[] = 'La taille du fichier dépasse 2MB.';
    } else {
        // Générer un nom unique
        $fileExtension = pathinfo($fileName, PATHINFO_EXTENSION);
        $newFileName = uniqid('photo_', true) . '.' . $fileExtension;
        $uploadPath = 'uploads/' . $newFileName;

        if (move_uploaded_file($fileTmpPath, $uploadPath)) {
            $photoPath = $uploadPath;
        } else {
            $errors[] = 'Erreur lors de l\'upload du fichier.';
        }
    }
}

// Validation
if (empty($personneId) || !is_numeric($personneId)) {
    $errors[] = 'ID de la personne invalide.';
}
if (empty($name)) {
    $errors[] = 'Le nom est requis.';
}
if (empty($email) || !isValidEmail($email)) {
    $errors[] = 'Un email valide est requis.';
}
if (empty($role)) {
    $errors[] = 'Le rôle est requis.';
}

// Si erreurs → redirection avec message
if (!empty($errors)) {
    $errorString = implode('|', $errors);
    header("Location: modif.php?id=$personneId&error=" . urlencode($errorString));
    exit;
}

try {
    $pdo = getDBConnection();

    // Vérifier si la personne existe
    $stmt = $pdo->prepare("SELECT id FROM personnes WHERE id = ?");
    $stmt->execute([$personneId]);
    if (!$stmt->fetch()) {
        header('Location: personnes.php?error=' . urlencode('Personne introuvable.'));
        exit;
    }

    // Vérifier si l'email existe déjà pour une autre personne
    $stmt = $pdo->prepare("SELECT id FROM personnes WHERE email = ? AND id != ?");
    $stmt->execute([$email, $personneId]);
    if ($stmt->fetch()) {
        header("Location: modif.php?id=$personneId&error=" . urlencode('Cet email est déjà utilisé par une autre personne.'));
        exit;
    }

    // Mettre à jour la personne
    $updateFields = "name = ?, email = ?, phone = ?, role = ?, type_personne = ?, updated_at = NOW()";
    $params = [$name, $email, $phone, $role, $typePersonne];

    if ($photoPath !== null) {
        $updateFields .= ", photo = ?";
        $params[] = $photoPath;
    }

    $stmt = $pdo->prepare("
        UPDATE personnes
        SET $updateFields
        WHERE id = ?
    ");
    $params[] = $personneId;
    $stmt->execute($params);

    logAction('personne_modifiee', "ID: $personneId, Nom: $name, Email: $email");

    // Redirection avec succès
    header("Location: modif.php?id=$personneId&success=" . urlencode('Informations modifiées avec succès.'));
    exit;

} catch (PDOException $e) {
    // En cas d'erreur SQL → afficher un message propre
    header("Location: modif.php?id=$personneId&error=" . urlencode('Erreur lors de la mise à jour : ' . $e->getMessage()));
    exit;
}
?>
