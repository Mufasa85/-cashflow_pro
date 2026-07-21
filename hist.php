<?php
require_once 'config.php';
include 'data-manager.php';

$pageTitle = 'Historique des Transactions';
$pageDescription = 'Historique détaillé des transactions par personne';

ob_start();
$pdo = getDBConnection();
    $personneId = isset($_GET['id']) ? intval($_GET['id']) : 0;
    if ($personneId <= 0) {
        http_response_code(400);
        echo "ID invalide. Passez un paramètre id valide dans l'URL, par ex. ?id=1";
        exit;
    }

    $sqlPerson = "SELECT id, name, email, phone, role, photo, created_at FROM personnes WHERE id = :id LIMIT 1";
    $stmt = $pdo->prepare($sqlPerson);
    $stmt->execute([':id' => $personneId]);
    $person = $stmt->fetch();

    if (!$person) {
        http_response_code(404);
        echo "Personne introuvable pour l'ID " . htmlspecialchars($personneId);
        exit;
    }

    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = 10;
    $offset = ($page - 1) * $perPage;

    $sqlCount = "SELECT COUNT(*) FROM transactions WHERE personne_id = :id";
    $stmt = $pdo->prepare($sqlCount);
    $stmt->execute([':id' => $personneId]);
    $total = (int)$stmt->fetchColumn();
    $totalPages = (int)max(1, ceil($total / $perPage));

    $sqlTransactions = "
        SELECT
            t.id,
            t.type,
            t.description,
            t.notes,
            t.amount,
            t.dates AS date_op,
            t.created_at
        FROM transactions t
        WHERE t.personne_id = :id
        ORDER BY t.dates DESC, t.created_at DESC
        LIMIT :limit OFFSET :offset
    ";
    $stmt = $pdo->prepare($sqlTransactions);
    $stmt->bindValue(':id', $personneId, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $transactions = $stmt->fetchAll();

    // --- Totaux (Entrées, Sorties, Solde) calculés côté SQL pour efficacité ---
    $sqlTotals = "
        SELECT
            SUM(CASE WHEN type = 'Entrée' THEN amount ELSE 0 END) AS total_entrees,
            SUM(CASE WHEN type = 'Sortie' THEN amount ELSE 0 END) AS total_sorties
        FROM transactions
        WHERE personne_id = :id
    ";
    $stmt = $pdo->prepare($sqlTotals);
    $stmt->execute([':id' => $personneId]);
    $totals = $stmt->fetch();
    $totalEntrees = $totals['total_entrees'] !== null ? (float)$totals['total_entrees'] : 0.00;
    $totalSorties = $totals['total_sorties'] !== null ? (float)$totals['total_sorties'] : 0.00;
    $balance = $totalEntrees - $totalSorties;

?>
<main class="main-content">
    <div class="container">
        <!-- Informations de la personne -->
        <div class="card mb-4">
            <div class="card-header">
                <div class="d-flex align-items-center gap-3">
                    <div class="user-avatar-large">
                        <?php if (!empty($person['photo']) && file_exists($person['photo'])): ?>
                            <img src="<?= htmlspecialchars($person['photo']) ?>" alt="Photo de <?= htmlspecialchars($person['name']) ?>" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">
                        <?php else: ?>
                            <div class="initials-large">
                                <?php
                                $parts = explode(' ', $person['name']);
                                echo strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
                                ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div>
                        <h3 class="card-title">
                            <svg width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                            Historique de <?= htmlspecialchars($person['name']) ?>
                        </h3>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <p class="text-muted mb-2">
                            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="me-2">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 4.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                            <strong>Email:</strong> <?= htmlspecialchars($person['email']) ?>
                        </p>
                        <p class="text-muted mb-2">
                            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="me-2">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                            </svg>
                            <strong>Téléphone:</strong> <?= htmlspecialchars($person['phone'] ?? '-') ?>
                        </p>
                    </div>
                    <div class="col-md-6">
                        <p class="text-muted mb-2">
                            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="me-2">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <strong>Rôle:</strong> <?= htmlspecialchars($person['role'] ?? '-') ?>
                        </p>
                        <p class="text-muted mb-0">
                            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="me-2">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            <strong>Membre depuis:</strong> <?= date('d/m/Y', strtotime($person['created_at'])) ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistiques -->
        <div class="stats-grid mb-4">
            <div class="stat-card income">
                <div class="stat-header">
                    <div class="stat-icon income">
                        <svg width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z" />
                        </svg>
                    </div>
                </div>
                <div class="stat-value"><?= number_format($totalEntrees, 0, ',', ' ') ?> fc</div>
                <div class="stat-label">Total Entrées</div>
            </div>

            <div class="stat-card expense">
                <div class="stat-header">
                    <div class="stat-icon expense">
                       <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 13l-5 5m0 0l-5-5m5 5V6"/></svg>
                    </div>
                </div>
                <div class="stat-value"><?= number_format($totalSorties, 0, ',', ' ') ?> fc</div>
                <div class="stat-label">Total Sorties</div>
            </div>

            <div class="stat-card balance">
                <div class="stat-header">
                    <div class="stat-icon balance">
                        <svg width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                    </div>
                </div>
                <div class="stat-value <?= $balance < 0 ? 'text-danger' : 'text-success' ?>">
                    <?= number_format($balance, 0, ',', ' ') ?> fc
                </div>
                <div class="stat-label">Solde Actuel</div>
            </div>
        </div>

        <!-- Liste des transactions -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <svg width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                    </svg>
                    Liste des Transactions
                </h3>
            </div>
            <div class="card-body">
                <?php if (count($transactions) === 0): ?>
                    <div class="text-center py-5">
                        <svg width="64" height="64" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="text-muted mb-3">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                        </svg>
                        <h4 class="text-muted">Aucune transaction trouvée</h4>
                        <p class="text-muted">Cette personne n'a encore effectué aucune transaction.</p>
                    </div>
                <?php else: ?>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Date</th>
                                     <th>Heure</th>
                                    <th>Type</th>
                                    <th>Motif</th>
                                    <th>Notes</th>
                                    <th class="text-right">Montant</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($transactions as $t): ?>
                                    <tr>
                                        <td>
                                            <span class="badge badge-primary">#<?= htmlspecialchars($t['id']) ?></span>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-column">
                                                <span class="font-weight-bold"><?= date('d/m/Y', strtotime($t['date_op'])) ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-column">
                                                <span class="font-weight-bold"><?= date('H:i', strtotime($t['created_at'])) ?> h</span>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($t['type'] === 'Entrée'): ?>
                                                <span class="badge badge-success">
                                                    <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="me-1">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4" />
                                                    </svg>
                                                    Entrée
                                                </span>
                                            <?php else: ?>
                                                <span class="badge badge-danger">
                                                    <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="me-1">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 13l-5 5m0 0l-5-5m5 5V6" />
                                                    </svg>
                                                    Sortie
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong><?= htmlspecialchars($t['description']) ?></strong>
                                        </td>
                                        <td class="text-muted" style="font-size: 0.85rem;">
                                            <?= !empty($t['notes']) ? nl2br(htmlspecialchars($t['notes'])) : '-' ?>
                                        </td>
                                        <td class="text-right">
                                            <span class="font-weight-bold <?= $t['type'] === 'Entrée' ? 'text-success' : 'text-danger' ?>">
                                                <?= $t['type'] === 'Entrée' ? '+' : '-' ?><?= number_format((float)$t['amount'], 0, ',', ' ') ?> fc
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if ($totalPages > 1): ?>
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <span class="text-muted" style="font-size: 0.9rem;">Page <?php echo $page; ?> / <?php echo $totalPages; ?> (<?php echo $total; ?> résultats)</span>
                            <div class="d-flex gap-2">
                                <?php if ($page > 1): ?>
                                    <a href="hist.php?id=<?php echo $personneId; ?>&page=<?php echo $page - 1; ?>" class="btn btn-outline">Précédent</a>
                                <?php endif; ?>
                                <?php if ($page < $totalPages): ?>
                                    <a href="hist.php?id=<?php echo $personneId; ?>&page=<?php echo $page + 1; ?>" class="btn btn-outline">Suivant</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php
$content = ob_get_clean();
include 'layout.php';
?>

<style>
.user-avatar-large {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background: var(--primary);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    font-weight: bold;
}

.initials-large {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background: var(--primary);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    font-weight: bold;
}
</style>

