<?php
require_once 'config.php';

$pageTitle = 'Dettes et remboursements';
$pageDescription = 'Suivi des dettes personnelles et de leurs remboursements';

$pdo = getDBConnection();

$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';

// Récupérer toutes les dettes avec infos personne
$stmt = $pdo->query("
    SELECT d.*, p.name AS personne_name, p.photo AS personne_photo
    FROM dettes d
    JOIN personnes p ON d.personne_id = p.id
    ORDER BY d.created_at DESC
");
$dettes = $stmt->fetchAll();

// Récupérer les remboursements pour chaque dette
foreach ($dettes as $key => $dette) {
    $stmt = $pdo->prepare("
        SELECT * FROM remboursements WHERE dette_id = ? ORDER BY date_remboursement DESC, id DESC
    ");
    $stmt->execute([$dette['id']]);
    $dettes[$key]['remboursements'] = $stmt->fetchAll();
}

// Liste des personnes pour le formulaire d'ajout
$stmt = $pdo->query("SELECT id, name FROM personnes ORDER BY name");
$personnesList = $stmt->fetchAll();

ob_start();
?>

<main class="main-content">
    <div class="container">
        <!-- Messages -->
        <?php if (!empty($success)): ?>
            <div class="alert alert-success mb-4">
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger mb-4">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="header-title">Dettes et remboursements</h1>
                <p class="header-subtitle">Suivez qui doit quoi et combien il reste à rembourser</p>
            </div>
            <button onclick="openDetteModal()" class="btn btn-primary">
                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                </svg>
                Nouvelle dette
            </button>
        </div>

        <div class="stats-grid mb-4">
            <?php
            $totalDu = array_sum(array_column($dettes, 'montant_restant'));
            $totalInitial = array_sum(array_column($dettes, 'montant_initial'));
            ?>
            <div class="stat-card balance">
                <div class="stat-value"><?php echo number_format($totalDu, 0, ',', ' '); ?> fc</div>
                <div class="stat-label">Reste dû total</div>
            </div>
            <div class="stat-card expense">
                <div class="stat-value"><?php echo number_format($totalInitial, 0, ',', ' '); ?> fc</div>
                <div class="stat-label">Dettes initiales</div>
            </div>
        </div>

        <div class="table-container">
            <div class="card-header">
                <h3 class="card-title">Liste des dettes</h3>
            </div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Personne</th>
                            <th>Description</th>
                            <th>Date prêt</th>
                            <th>Échéance</th>
                            <th class="text-right">Initial</th>
                            <th class="text-right">Reste</th>
                            <th>Statut</th>
                            <th>Remboursements</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($dettes as $dette): ?>
                            <tr>
                                <td class="font-weight-600"><?php echo htmlspecialchars($dette['personne_name']); ?></td>
                                <td class="text-muted"><?php echo htmlspecialchars($dette['description'] ?? '-'); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($dette['date_pret'])); ?></td>
                                <td>
                                    <?php if (!empty($dette['date_echeance'])): ?>
                                        <?php
                                        $today = new DateTime();
                                        $echeance = new DateTime($dette['date_echeance']);
                                        $diff = (int)$today->diff($echeance)->format('%r%a');
                                        $class = $diff < 0 ? 'text-danger' : ($diff <= 7 ? 'text-warning' : 'text-muted');
                                        ?>
                                        <span class="<?php echo $class; ?>" style="font-weight: 600;">
                                            <?php echo date('d/m/Y', strtotime($dette['date_echeance'])); ?>
                                            <?php if ($diff < 0): ?> (en retard)
                                            <?php elseif ($diff <= 7): ?> (dans <?php echo $diff; ?> j)
                                            <?php endif; ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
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
                                <td>
                                    <?php if ($dette['statut'] === 'en_cours'): ?>
                                        <button onclick="openRemboursementModal(<?php echo $dette['id']; ?>, <?php echo $dette['montant_restant']; ?>)" class="btn btn-sm btn-secondary">
                                            Rembourser
                                        </button>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($dettes)): ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">Aucune dette enregistrée</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<!-- Modal nouvelle dette -->
<div id="addDetteModal" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="form-header">
            <h3 class="form-title">Nouvelle dette</h3>
            <p style="margin: 0; opacity: 0.9;">Enregistrez un prêt à rembourser</p>
        </div>
        <div class="form-body">
            <form method="POST" action="process_add_dette.php">
                <input type="hidden" name="csrf_token" value="<?php echo getCsrfToken(); ?>">
                <div class="form-group">
                    <label class="form-label">Personne</label>
                    <select name="personne_id" class="form-select" required>
                        <option value="">Choisir</option>
                        <?php foreach ($personnesList as $p): ?>
                            <option value="<?php echo $p['id']; ?>"><?php echo htmlspecialchars($p['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Montant initial</label>
                    <input type="number" name="montant" step="0.01" min="0" class="form-input" required placeholder="0.00">
                </div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <input type="text" name="description" class="form-input" placeholder="Ex: Prêt pour achat matériel">
                </div>
                <div class="form-group">
                    <label class="form-label">Date du prêt</label>
                    <input type="date" name="date_pret" class="form-input" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Date d'échéance (optionnelle)</label>
                    <input type="date" name="date_echeance" class="form-input">
                </div>
                <div class="form-buttons">
                    <button type="button" onclick="closeDetteModal()" class="btn btn-outline">Annuler</button>
                    <button type="submit" class="btn btn-primary">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal remboursement -->
<div id="addRemboursementModal" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="form-header">
            <h3 class="form-title">Rembourser une dette</h3>
            <p style="margin: 0; opacity: 0.9;">Le montant reste dû sera mis à jour automatiquement</p>
        </div>
        <div class="form-body">
            <form method="POST" action="process_add_remboursement.php">
                <input type="hidden" name="csrf_token" value="<?php echo getCsrfToken(); ?>">
                <input type="hidden" name="dette_id" id="remboursementDetteId">
                <div class="form-group">
                    <label class="form-label">Montant du remboursement (fc)</label>
                    <input type="number" name="montant" id="remboursementMontant" step="0.01" min="0" class="form-input" required placeholder="0.00">
                </div>
                <div class="form-group">
                    <label class="form-label">Date</label>
                    <input type="date" name="date_remboursement" class="form-input" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <input type="text" name="description" class="form-input" placeholder="Ex: Versement partiel">
                </div>
                <div class="form-buttons">
                    <button type="button" onclick="closeRemboursementModal()" class="btn btn-outline">Annuler</button>
                    <button type="submit" class="btn btn-primary">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 1000;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 1rem;
}
.modal-content {
    background: var(--bg-card);
    border-radius: var(--border-radius);
    box-shadow: var(--shadow-lg);
    max-width: 500px;
    width: 100%;
    max-height: 90vh;
    overflow-y: auto;
}
.btn-sm {
    padding: 0.35rem 0.75rem;
    font-size: 0.85rem;
}
</style>

<script>
function openDetteModal() {
    document.getElementById('addDetteModal').style.display = 'flex';
}
function closeDetteModal() {
    document.getElementById('addDetteModal').style.display = 'none';
}
function openRemboursementModal(detteId, restant) {
    document.getElementById('remboursementDetteId').value = detteId;
    const input = document.getElementById('remboursementMontant');
    input.max = restant;
    input.placeholder = 'Max ' + restant + ' fc';
    document.getElementById('addRemboursementModal').style.display = 'flex';
}
function closeRemboursementModal() {
    document.getElementById('addRemboursementModal').style.display = 'none';
}
document.addEventListener('click', function(event) {
    const detteModal = document.getElementById('addDetteModal');
    const rembModal = document.getElementById('addRemboursementModal');
    if (event.target === detteModal) closeDetteModal();
    if (event.target === rembModal) closeRemboursementModal();
});
</script>

<?php
$content = ob_get_clean();
include 'layout.php';
?>
