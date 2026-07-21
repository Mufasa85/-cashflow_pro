<?php
require_once 'db.php';

// Préparer les données pour les graphiques
$chartData = [
    'stats' => $stats,
    'weeklyData' => $weeklyData,
    'monthlyData' => $monthlyData,
    'personnes' => $personnes,
    'transactions' => $transactions,
    'historiqueTransactions' => $historiqueTransactions ?? []
];

// Données supplémentaires pour les graphiques avancés
$pdo = getDBConnection();

$groupeFilter = $_GET['group'] ?? null;
$groupeWhere = '';
$groupeParams = [];
if ($groupeFilter !== null && $groupeFilter !== 'all') {
    $groupeWhere = ' AND t.groupe_id = :groupe_id';
    $groupeParams[':groupe_id'] = (int)$groupeFilter;
}

// Transactions du jour
$today = date('Y-m-d');
$stmt = $pdo->prepare("
    SELECT
        t.*,
        p.name AS personne_name,
        CASE WHEN t.type = 'Entrée' THEN t.amount ELSE 0 END AS depot,
        CASE WHEN t.type = 'Sortie' THEN t.amount ELSE 0 END AS retrait
    FROM transactions t
    JOIN personnes p ON t.personne_id = p.id
    WHERE DATE(t.dates) = :today $groupeWhere
    ORDER BY t.dates DESC
");
$stmt->execute(array_merge([':today' => $today], $groupeParams));
$transactionsJour = $stmt->fetchAll();

// Conditions WHERE pour les requêtes sans alias t
$groupeWhereNoAlias = '';
$groupeParamsNoAlias = [];
if ($groupeFilter !== null && $groupeFilter !== 'all') {
    $groupeWhereNoAlias = ' AND groupe_id = :groupe_id';
    $groupeParamsNoAlias[':groupe_id'] = (int)$groupeFilter;
}

// Top 10 personnes avec le plus de transactions ce mois
$stmt = $pdo->prepare("
    SELECT
        p.name,
        COUNT(t.id) AS nb_transactions,
        SUM(CASE WHEN t.type = 'Entrée' THEN t.amount ELSE -t.amount END) AS solde
    FROM personnes p
    LEFT JOIN transactions t ON p.id = t.personne_id
    WHERE MONTH(t.dates) = MONTH(CURDATE()) AND YEAR(t.dates) = YEAR(CURDATE()) $groupeWhere
    GROUP BY p.id, p.name
    ORDER BY nb_transactions DESC
    LIMIT 10
");
$stmt->execute($groupeParams);
$topPersonnesMois = $stmt->fetchAll();

// Évolution des transactions par jour (7 derniers jours)
$stmt = $pdo->prepare("
    SELECT
        DATE(dates) AS jour,
        SUM(CASE WHEN type = 'Entrée' THEN amount ELSE 0 END) AS total_entrees,
        SUM(CASE WHEN type = 'Sortie' THEN amount ELSE 0 END) AS total_sorties,
        COUNT(*) AS nb_transactions
    FROM transactions
    WHERE dates >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) $groupeWhereNoAlias
    GROUP BY DATE(dates)
    ORDER BY DATE(dates)
");
$stmt->execute($groupeParamsNoAlias);
$evolution7Jours = $stmt->fetchAll();

// Répartition des transactions par type
$stmt = $pdo->prepare("
    SELECT
        type,
        COUNT(*) AS nb_transactions,
        SUM(amount) AS total_montant
    FROM transactions
    WHERE 1=1 $groupeWhereNoAlias
    GROUP BY type
");
$stmt->execute($groupeParamsNoAlias);
$repartitionType = $stmt->fetchAll();

// Ajouter les nouvelles données
$chartData['transactionsJour'] = $transactionsJour;
$chartData['topPersonnesMois'] = $topPersonnesMois;
$chartData['evolution7Jours'] = $evolution7Jours;
$chartData['repartitionType'] = $repartitionType;

// Passer les données PHP à JavaScript
?>
<script>
    // Passer les données PHP à JavaScript pour les graphiques
    window.chartData = {
        stats: <?php echo json_encode($chartData['stats']); ?>,
        weeklyData: <?php echo json_encode($chartData['weeklyData']); ?>,
        monthlyData: <?php echo json_encode($chartData['monthlyData']); ?>,
        personnes: <?php echo json_encode($chartData['personnes']); ?>,
        transactions: <?php echo json_encode($chartData['transactions']); ?>,
        historiqueTransactions: <?php echo json_encode($chartData['historiqueTransactions']); ?>,
        transactionsJour: <?php echo json_encode($chartData['transactionsJour']); ?>,
        topPersonnesMois: <?php echo json_encode($chartData['topPersonnesMois']); ?>,
        evolution7Jours: <?php echo json_encode($chartData['evolution7Jours']); ?>,
        repartitionType: <?php echo json_encode($chartData['repartitionType']); ?>
    };

    // Debug: afficher les données dans la console
    console.log('Chart Data:', window.chartData);
</script>
