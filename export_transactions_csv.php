<?php
require_once 'config.php';

$pdo = getDBConnection();

$groupeId = $_GET['group'] ?? null;
$where = '';
$params = [];
if ($groupeId !== null && $groupeId !== 'all') {
    $where = 'WHERE t.groupe_id = :groupe_id';
    $params[':groupe_id'] = (int)$groupeId;
}

$stmt = $pdo->prepare("
    SELECT
        t.id,
        t.type,
        p.name AS personne,
        g.nom AS groupe,
        c.nom AS categorie,
        t.description,
        t.notes,
        t.amount,
        t.dates
    FROM transactions t
    JOIN personnes p ON t.personne_id = p.id
    LEFT JOIN groupes g ON t.groupe_id = g.id
    LEFT JOIN categories c ON t.categorie_id = c.id
    $where
    ORDER BY t.dates DESC, t.id DESC
");
$stmt->execute($params);
$transactions = $stmt->fetchAll();

$filename = 'transactions_' . date('Y-m-d_H-i-s') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');

// BOM pour Excel
fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

fputcsv($output, ['ID', 'Date', 'Type', 'Personne', 'Groupe', 'Categorie', 'Description', 'Notes', 'Montant'], ';');

foreach ($transactions as $t) {
    fputcsv($output, [
        $t['id'],
        $t['dates'],
        $t['type'],
        $t['personne'],
        $t['groupe'] ?? '',
        $t['categorie'] ?? '',
        $t['description'],
        $t['notes'] ?? '',
        $t['amount']
    ], ';');
}

fclose($output);
exit;
