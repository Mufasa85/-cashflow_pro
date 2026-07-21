<?php
require_once 'config.php';

$personneId = (int)($_GET['id'] ?? 0);
if (empty($personneId)) {
    header('Location: personnes.php');
    exit;
}

$pdo = getDBConnection();

// Informations de la personne
$stmt = $pdo->prepare("SELECT * FROM personnes WHERE id = ?");
$stmt->execute([$personneId]);
$personne = $stmt->fetch();

if (!$personne) {
    header('Location: personnes.php?error=' . urlencode('Personne introuvable.'));
    exit;
}

$pageTitle = 'Compte de ' . $personne['name'];
$pageDescription = 'Historique, dettes et solde personnel';

// Transactions de la personne
$stmt = $pdo->prepare("
    SELECT t.*, g.nom AS groupe_nom
    FROM transactions t
    LEFT JOIN groupes g ON t.groupe_id = g.id
    WHERE t.personne_id = ?
    ORDER BY t.dates DESC, t.id DESC
");
$stmt->execute([$personneId]);
$transactions = $stmt->fetchAll();

$totalEntrees = 0;
$totalSorties = 0;
foreach ($transactions as $t) {
    if ($t['type'] === 'Entrée') {
        $totalEntrees += $t['amount'];
    } else {
        $totalSorties += $t['amount'];
    }
}
$soldeTransactions = $totalEntrees - $totalSorties;

// Dettes de la personne
$stmt = $pdo->prepare("SELECT * FROM dettes WHERE personne_id = ? ORDER BY date_pret DESC");
$stmt->execute([$personneId]);
$dettes = $stmt->fetchAll();

$totalDettesInitiales = 0;
$totalDettesRestantes = 0;
foreach ($dettes as $key => $dette) {
    $stmt = $pdo->prepare("SELECT * FROM remboursements WHERE dette_id = ? ORDER BY date_remboursement DESC");
    $stmt->execute([$dette['id']]);
    $dettes[$key]['remboursements'] = $stmt->fetchAll();

    $totalDettesInitiales += $dette['montant_initial'];
    $totalDettesRestantes += $dette['montant_restant'];
}

$soldeGlobal = $soldeTransactions - $totalDettesRestantes;

ob_start();
?>

<main class="main-content">
    <div class="container">
        <!-- En-tête -->
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
            <div class="d-flex align-items-center gap-3">
                <?php if (!empty($personne['photo'])): ?>
                    <img src="<?php echo htmlspecialchars($personne['photo']); ?>" alt="Photo" style="width: 70px; height: 70px; border-radius: 50%; object-fit: cover;">
                <?php else: ?>
                    <div style="width: 70px; height: 70px; border-radius: 50%; background-color: var(--primary); display: flex; align-items: center; justify-content: center; color: #fff; font-size: 1.5rem; font-weight: 600;">
                        <?php echo strtoupper(mb_substr($personne['name'], 0, 1)); ?>
                    </div>
                <?php endif; ?>
                <div>
                    <h1 class="header-title" style="margin: 0;"><?php echo htmlspecialchars($personne['name']); ?></h1>
                    <p class="header-subtitle" style="margin: 0;"><?php echo htmlspecialchars($personne['email']); ?> · <?php echo htmlspecialchars($personne['phone'] ?? '-'); ?> · <?php echo htmlspecialchars($personne['role']); ?></p>
                </div>
            </div>
            <a href="personnes.php" class="btn btn-outline">Retour aux personnes</a>
        </div>

        <!-- Statistiques -->
        <div class="stats-grid mb-4">
            <div class="stat-card balance">
                <div class="stat-label">Solde global</div>
                <div class="stat-value <?php echo $soldeGlobal >= 0 ? 'text-success' : 'text-danger'; ?>">
                    <?php echo number_format($soldeGlobal, 0, ',', ' '); ?> fc
                </div>
                <small style="opacity: 0.8;">Transactions - reste des dettes</small>
            </div>
            <div class="stat-card income">
                <div class="stat-label">Entrées</div>
                <div class="stat-value text-success">+<?php echo number_format($totalEntrees, 0, ',', ' '); ?> fc</div>
            </div>
            <div class="stat-card expense">
                <div class="stat-label">Sorties</div>
                <div class="stat-value text-danger">-<?php echo number_format($totalSorties, 0, ',', ' '); ?> fc</div>
            </div>
            <div class="stat-card balance">
                <div class="stat-label">Dettes restantes</div>
                <div class="stat-value <?php echo $totalDettesRestantes > 0 ? 'text-warning' : 'text-success'; ?>">
                    <?php echo number_format($totalDettesRestantes, 0, ',', ' '); ?> fc
                </div>
                <small style="opacity: 0.8;">sur <?php echo number_format($totalDettesInitiales, 0, ',', ' '); ?> fc</small>
            </div>
        </div>

        <!-- Transactions -->
        <div class="card mb-4">
            <div class="card-header">
                <h3 class="card-title">Transactions</h3>
            </div>
            <div class="card-body table-responsive">
                <?php if (empty($transactions)): ?>
                    <p class="text-muted">Aucune transaction.</p>
                <?php else: ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Groupe</th>
                                <th>Type</th>
                                <th>Description</th>
                                <th class="text-right">Montant</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transactions as $t): ?>
                                <tr>
                                    <td><?php echo date('d/m/Y', strtotime($t['dates'])); ?></td>
                                    <td class="text-muted"><?php echo !empty($t['groupe_nom']) ? htmlspecialchars($t['groupe_nom']) : '-'; ?></td>
                                    <td>
                                        <span class="badge <?php echo $t['type'] === 'Entrée' ? 'badge-success' : 'badge-danger'; ?>">
                                            <?php echo htmlspecialchars($t['type']); ?>
                                        </span>
                                    </td>
                                    <td class="text-muted"><?php echo htmlspecialchars($t['description']); ?></td>
                                    <td class="text-right font-weight-700 <?php echo $t['type'] === 'Entrée' ? 'text-success' : 'text-danger'; ?>">
                                        <?php echo $t['type'] === 'Entrée' ? '+' : '-'; ?><?php echo number_format($t['amount'], 0, ',', ' '); ?> fc
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <!-- Dettes -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Dettes et remboursements</h3>
            </div>
            <div class="card-body">
                <?php if (empty($dettes)): ?>
                    <p class="text-muted">Aucune dette.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Date prêt</th>
                                    <th>Description</th>
                                    <th class="text-right">Initial</th>
                                    <th class="text-right">Reste</th>
                                    <th>Statut</th>
                                    <th>Remboursements</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($dettes as $dette): ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y', strtotime($dette['date_pret'])); ?></td>
                                        <td class="text-muted"><?php echo htmlspecialchars($dette['description'] ?? '-'); ?></td>
                                        <td class="text-right"><?php echo number_format($dette['montant_initial'], 0, ',', ' '); ?> fc</td>
                                        <td class="text-right font-weight-700 <?php echo $dette['montant_restant'] > 0 ? 'text-danger' : 'text-success'; ?>">
                                            <?php echo number_format($dette['montant_restant'], 0, ',', ' '); ?> fc
                                        </td>
                                        <td>
                                            <?php if ($dette['statut'] === 'remboursee'): ?>
                                                <span class="badge badge-success">Remboursée</span>
                                            <?php elseif ($dette['statut'] === 'annulee'): ?>
                                                <span class="badge badge-secondary">Annulée</span>
                                            <?php else: ?>
                                                <span class="badge badge-warning">En cours</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($dette['remboursements'])): ?>
                                                <details>
                                                    <summary style="cursor: pointer; color: var(--primary);"><?php echo count($dette['remboursements']); ?> remb.</summary>
                                                    <ul style="list-style: none; padding: 0.5rem 0 0 0; margin: 0; font-size: 0.85rem;">
                                                        <?php foreach ($dette['remboursements'] as $r): ?>
                                                            <li class="d-flex justify-content-between">
                                                                <span><?php echo date('d/m/Y', strtotime($r['date_remboursement'])); ?></span>
                                                                <span class="font-weight-600"><?php echo number_format($r['montant'], 0, ',', ' '); ?> fc</span>
                                                            </li>
                                                        <?php endforeach; ?>
                                                    </ul>
                                                </details>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php
$content = ob_get_clean();
include 'layout.php';
?>
