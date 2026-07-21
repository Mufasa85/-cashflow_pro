<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['csv']) || $_FILES['csv']['error'] !== UPLOAD_ERR_OK) {
    header('Location: import.php?error=' . urlencode('Veuillez sélectionner un fichier CSV valide.'));
    exit;
}

$resource = $_POST['resource'] ?? '';
if (!in_array($resource, ['personnes', 'transactions'])) {
    header('Location: import.php?error=' . urlencode('Type d\'import invalide.'));
    exit;
}

$pdo = getDBConnection();
$path = $_FILES['csv']['tmp_name'];
$handle = fopen($path, 'r');
if (!$handle) {
    header('Location: import.php?error=' . urlencode('Impossible de lire le fichier.'));
    exit;
}

$delimiters = [';', ',', "\t"];
$firstLine = fgets($handle);
rewind($handle);
$delimiter = ';';
foreach ($delimiters as $d) {
    if (substr_count($firstLine, $d) >= 2) {
        $delimiter = $d;
        break;
    }
}

$inserted = 0;
$errors = [];
$lineNumber = 0;

try {
    $pdo->beginTransaction();

    while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
        $lineNumber++;
        if ($lineNumber === 1 && strtolower(trim($row[0] ?? '')) === 'name') {
            continue; // header
        }

        if ($resource === 'personnes') {
            [$name, $email, $phone, $role] = array_pad(array_map('trim', $row), 4, '');
            if (empty($name) || empty($email) || empty($phone) || empty($role)) {
                $errors[] = "Ligne $lineNumber : champs manquants.";
                continue;
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = "Ligne $lineNumber : email invalide.";
                continue;
            }
            $stmt = $pdo->prepare("INSERT INTO personnes (name, email, phone, role) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $email, $phone, $role]);
            $inserted++;
        }

        if ($resource === 'transactions') {
            [$personneName, $type, $amount, $date, $description, $groupeNom, $categorieNom, $notes] = array_pad(array_map('trim', $row), 8, '');
            if (empty($personneName) || empty($type) || !is_numeric($amount) || empty($date) || empty($description)) {
                $errors[] = "Ligne $lineNumber : champs obligatoires manquants ou invalides.";
                continue;
            }
            if (!in_array($type, ['Entrée', 'Sortie'])) {
                $errors[] = "Ligne $lineNumber : le type doit être Entrée ou Sortie.";
                continue;
            }
            $stmt = $pdo->prepare("SELECT id FROM personnes WHERE name = ? LIMIT 1");
            $stmt->execute([$personneName]);
            $personne = $stmt->fetch();
            if (!$personne) {
                $errors[] = "Ligne $lineNumber : personne '$personneName' introuvable.";
                continue;
            }

            $groupeId = null;
            if (!empty($groupeNom)) {
                $stmt = $pdo->prepare("SELECT id FROM groupes WHERE nom = ? LIMIT 1");
                $stmt->execute([$groupeNom]);
                $groupe = $stmt->fetch();
                $groupeId = $groupe ? $groupe['id'] : null;
            }

            $categorieId = null;
            if (!empty($categorieNom)) {
                $stmt = $pdo->prepare("SELECT id FROM categories WHERE nom = ? LIMIT 1");
                $stmt->execute([$categorieNom]);
                $categorie = $stmt->fetch();
                $categorieId = $categorie ? $categorie['id'] : null;
            }

            $dateTime = DateTime::createFromFormat('Y-m-d', $date);
            if (!$dateTime) {
                $errors[] = "Ligne $lineNumber : date invalide (format YYYY-MM-DD attendu).";
                continue;
            }

            $stmt = $pdo->prepare("
                INSERT INTO transactions (type, personne_id, groupe_id, categorie_id, description, notes, amount, dates)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $type,
                $personne['id'],
                $groupeId,
                $categorieId,
                $description,
                $notes,
                $amount,
                $dateTime->format('Y-m-d')
            ]);
            $inserted++;
        }
    }

    fclose($handle);

    if (!empty($errors)) {
        $pdo->rollBack();
        header('Location: import.php?error=' . urlencode(implode(' | ', array_slice($errors, 0, 5))));
        exit;
    }

    $pdo->commit();

    logAction('import_csv', "Resource: $resource, Lignes insérées: $inserted");

    header('Location: import.php?success=' . urlencode("Import réussi : $inserted ligne(s) insérée(s)."));
    exit;
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fclose($handle);
    header('Location: import.php?error=' . urlencode('Erreur lors de l\'import : ' . $e->getMessage()));
    exit;
}
