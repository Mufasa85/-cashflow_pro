<?php
require_once 'db.php';

// CORS basiques pour une future app mobile / frontend
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Authorization, Content-Type');

$providedToken = $_GET['token'] ?? ($_SERVER['HTTP_AUTHORIZATION'] ?? '');
$expectedToken = $_ENV['API_TOKEN'] ?? '';

if ($providedToken !== $expectedToken) {
    http_response_code(401);
    echo json_encode(['error' => 'Token API invalide ou manquant.']);
    exit;
}

$pdo = getDBConnection();
$resource = $_GET['resource'] ?? '';
$limit = max(1, min(100, (int)($_GET['limit'] ?? 50)));

switch ($resource) {
    case 'transactions':
        $stmt = $pdo->prepare("
            SELECT t.id, t.type, t.amount, t.dates, t.description, t.notes, p.name AS personne, g.nom AS groupe, c.nom AS categorie
            FROM transactions t
            JOIN personnes p ON t.personne_id = p.id
            LEFT JOIN groupes g ON t.groupe_id = g.id
            LEFT JOIN categories c ON t.categorie_id = c.id
            ORDER BY t.dates DESC, t.id DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        echo json_encode(['resource' => 'transactions', 'data' => $stmt->fetchAll()]);
        break;

    case 'personnes':
        $stmt = $pdo->prepare("
            SELECT p.id, p.name, p.email, p.phone, p.role, p.photo,
                   COALESCE(SUM(CASE WHEN t.type = 'Entrée' THEN t.amount ELSE -t.amount END), 0) AS solde
            FROM personnes p
            LEFT JOIN transactions t ON p.id = t.personne_id
            GROUP BY p.id
            ORDER BY p.name
            LIMIT :limit
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        echo json_encode(['resource' => 'personnes', 'data' => $stmt->fetchAll()]);
        break;

    case 'groupes':
        $stmt = $pdo->query("SELECT id, nom, description, created_at FROM groupes ORDER BY nom");
        echo json_encode(['resource' => 'groupes', 'data' => $stmt->fetchAll()]);
        break;

    case 'dettes':
        $stmt = $pdo->prepare("
            SELECT d.id, p.name AS personne, d.montant_initial, d.montant_restant, d.statut, d.date_pret, d.description
            FROM dettes d
            JOIN personnes p ON d.personne_id = p.id
            ORDER BY d.id DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        echo json_encode(['resource' => 'dettes', 'data' => $stmt->fetchAll()]);
        break;

    case 'categories':
        $stmt = $pdo->query("SELECT id, nom, type, couleur FROM categories ORDER BY nom");
        echo json_encode(['resource' => 'categories', 'data' => $stmt->fetchAll()]);
        break;

    default:
        http_response_code(400);
        echo json_encode([
            'error' => 'Ressource inconnue. Utilisez ?resource=transactions|personnes|groupes|dettes|categories',
            'provided' => $resource
        ]);
}
