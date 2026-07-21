<?php
require_once 'config.php';

$pageTitle = 'Transactions';
$pageDescription = 'Gérez toutes vos entrées et sorties';

$searchTerm = $_GET['search'] ?? '';
$filterType = $_GET['filter'] ?? 'all';
$filterGroup = $_GET['group'] ?? 'all';
$filterCategorie = $_GET['categorie'] ?? 'all';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

$pdo = getDBConnection();

// Listes pour filtres et formulaire
$stmt = $pdo->query("SELECT id, nom FROM groupes ORDER BY nom");
$groupesList = $stmt->fetchAll();

$stmt = $pdo->query("SELECT id, nom, type FROM categories ORDER BY nom");
$categoriesList = $stmt->fetchAll();

$where = [];
$params = [];
if ($searchTerm !== '') {
    $where[] = "(t.description LIKE :search OR p.name LIKE :search OR g.nom LIKE :search OR c.nom LIKE :search)";
    $params[':search'] = '%' . $searchTerm . '%';
}
if ($filterType !== 'all') {
    $where[] = "t.type = :type";
    $params[':type'] = $filterType;
}
if ($filterGroup !== 'all') {
    $where[] = "t.groupe_id = :groupe_id";
    $params[':groupe_id'] = (int)$filterGroup;
}
if ($filterCategorie !== 'all') {
    $where[] = "t.categorie_id = :categorie_id";
    $params[':categorie_id'] = (int)$filterCategorie;
}
$whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Compte total
$countStmt = $pdo->prepare("
    SELECT COUNT(*) FROM transactions t
    JOIN personnes p ON t.personne_id = p.id
    LEFT JOIN groupes g ON t.groupe_id = g.id
    LEFT JOIN categories c ON t.categorie_id = c.id
    $whereSql
");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$totalPages = (int)max(1, ceil($total / $perPage));

// Récupération paginée
$stmt = $pdo->prepare("
    SELECT t.*, p.name AS personne, p.photo AS personne_photo, g.nom AS groupe_nom, c.nom AS categorie_nom, c.couleur AS categorie_couleur
    FROM transactions t
    JOIN personnes p ON t.personne_id = p.id
    LEFT JOIN groupes g ON t.groupe_id = g.id
    LEFT JOIN categories c ON t.categorie_id = c.id
    $whereSql
    ORDER BY t.dates DESC, t.id DESC
    LIMIT :limit OFFSET :offset
");
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$transactions = $stmt->fetchAll();

$transactions = array_map(function($transaction) {
    return [
        'id' => $transaction['id'],
        'type' => $transaction['type'],
        'personne' => $transaction['personne'],
        'photo' => $transaction['personne_photo'],
        'groupe_id' => $transaction['groupe_id'],
        'groupe_nom' => $transaction['groupe_nom'],
        'categorie_id' => $transaction['categorie_id'],
        'categorie_nom' => $transaction['categorie_nom'],
        'categorie_couleur' => $transaction['categorie_couleur'],
        'description' => $transaction['description'],
        'notes' => $transaction['notes'],
        'amount' => $transaction['amount'],
        'dates' => date('d M Y', strtotime($transaction['dates'])),
    ];
}, $transactions);

ob_start();
?>

<main class="main-content">
    <div class="container">
        <!-- Messages -->
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success mb-4">
                <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                <?php echo htmlspecialchars($_GET['success']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger mb-4">
                <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div>
                    <?php
                    $errors = explode('|', $_GET['error']);
                    foreach ($errors as $err) {
                        if (trim($err) === '') continue;
                        echo '<p style="margin:0 0 6px 0;">' . htmlspecialchars($err) . '</p>';
                    }
                    ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- En-tête avec bouton d'ajout -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="header-title">Liste des transactions</h1>
                <p class="header-subtitle">Enregistrez et suivez vos mouvements</p>
            </div>
            <div class="d-flex gap-2">
                <a href="export_transactions_csv.php" class="btn btn-outline">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    Export CSV
                </a>
                <button onclick="openAddModal()" class="btn btn-primary">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                    </svg>
                    Ajouter une transaction
                </button>
            </div>
        </div>

        <!-- Filtres -->
        <div class="card mb-4">
            <div class="card-body">
                <div class="d-flex gap-3 flex-wrap">
                    <div class="flex-1" style="min-width: 300px;">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                            <label class="form-label mb-0">Rechercher</label>
                        </div>
                        <input
                            id="searchInput"
                            type="text"
                            placeholder="Rechercher une transaction..."
                            value="<?php echo htmlspecialchars($searchTerm); ?>"
                            onchange="filterTransactions()"
                            class="form-input"
                        />
                    </div>
                    <div style="min-width: 160px;">
                        <label class="form-label">Type</label>
                        <select id="filterType" onchange="filterTransactions()" class="form-select">
                            <option value="all" <?php echo $filterType === 'all' ? 'selected' : ''; ?>>Tous</option>
                            <option value="Entrée" <?php echo $filterType === 'Entrée' ? 'selected' : ''; ?>>Entrées</option>
                            <option value="Sortie" <?php echo $filterType === 'Sortie' ? 'selected' : ''; ?>>Sorties</option>
                        </select>
                    </div>
                    <div style="min-width: 180px;">
                        <label class="form-label">Groupe</label>
                        <select id="filterGroup" onchange="filterTransactions()" class="form-select">
                            <option value="all" <?php echo $filterGroup === 'all' ? 'selected' : ''; ?>>Tous les groupes</option>
                            <?php foreach ($groupesList as $g): ?>
                                <option value="<?php echo $g['id']; ?>" <?php echo (string)$filterGroup === (string)$g['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($g['nom']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div style="min-width: 180px;">
                        <label class="form-label">Catégorie</label>
                        <select id="filterCategorie" onchange="filterTransactions()" class="form-select">
                            <option value="all" <?php echo $filterCategorie === 'all' ? 'selected' : ''; ?>>Toutes</option>
                            <?php foreach ($categoriesList as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo (string)$filterCategorie === (string)$cat['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($cat['nom']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tableau des transactions -->
        <div class="table-container">
            <div class="card-header">
                <h3 class="card-title">Historique des transactions</h3>
            </div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Profil</th>
                            <th>Personne</th>
                            <th>Groupe</th>
                            <th>Catégorie</th>
                            <th>Type</th>
                            <th>Motif</th>
                            <th>Notes</th>
                            <th class="text-right">Montant</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $transaction): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($transaction['dates']); ?></td>
                                <td>
                                    <?php if (!empty($transaction['photo'])): ?>
                                        <img src="<?php echo htmlspecialchars($transaction['photo']); ?>" alt="Photo de <?php echo htmlspecialchars($transaction['personne']); ?>" style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover;">
                                    <?php else: ?>
                                        <div style="width: 40px; height: 40px; border-radius: 50%; background-color: #ccc; display: flex; align-items: center; justify-content: center; color: #fff; font-weight: bold;">?</div>
                                    <?php endif; ?>
                                </td>
                                <td class="font-weight-600"><?php echo htmlspecialchars($transaction['personne']); ?></td>
                                <td class="text-muted" style="font-size: 0.9rem;">
                                    <?php echo !empty($transaction['groupe_nom']) ? htmlspecialchars($transaction['groupe_nom']) : '-'; ?>
                                </td>
                                <td>
                                    <?php if (!empty($transaction['categorie_nom'])): ?>
                                        <span class="badge" style="background-color: <?php echo htmlspecialchars($transaction['categorie_couleur']); ?>; color: #fff;">
                                            <?php echo htmlspecialchars($transaction['categorie_nom']); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?php echo strtolower($transaction['type']) === 'entrée' ? 'badge-success' : 'badge-danger'; ?>">
                                        <?php echo htmlspecialchars($transaction['type']); ?>
                                    </span>
                                </td>
                                <td class="text-muted"><?php echo htmlspecialchars($transaction['description']); ?></td>
                                <td class="text-muted" style="font-size: 0.85rem;"><?php echo !empty($transaction['notes']) ? nl2br(htmlspecialchars($transaction['notes'])) : '-'; ?></td>
                                <td class="text-right font-weight-700 <?php echo strtolower($transaction['type']) === 'entrée' ? 'text-success' : 'text-danger'; ?>">
                                    <?php echo strtolower($transaction['type']) === 'entrée' ? '+' : '-'; ?><?php echo number_format($transaction['amount'], 0, ',', ' '); ?> fc
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($transactions)): ?>
                            <tr>
                                <td colspan="9" class="text-center text-muted py-4">Aucune transaction trouvée</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($totalPages > 1): ?>
                <div class="d-flex justify-content-between align-items-center mt-3" style="padding: 0 1rem 1rem;">
                    <span class="text-muted" style="font-size: 0.9rem;">Page <?php echo $page; ?> / <?php echo $totalPages; ?> (<?php echo $total; ?> résultats)</span>
                    <div class="d-flex gap-2">
                        <?php
                        $getParams = $_GET;
                        unset($getParams['page']);
                        $queryString = http_build_query($getParams);
                        ?>
                        <?php if ($page > 1): ?>
                            <a href="transactions.php?<?php echo $queryString ? $queryString . '&' : ''; ?>page=<?php echo $page - 1; ?>" class="btn btn-outline">Précédent</a>
                        <?php endif; ?>
                        <?php if ($page < $totalPages): ?>
                            <a href="transactions.php?<?php echo $queryString ? $queryString . '&' : ''; ?>page=<?php echo $page + 1; ?>" class="btn btn-outline">Suivant</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

    <!-- Modal d'ajout de transaction -->
    <div id="addModal" class="modal" style="display: none;">
        <div class="modal-content">
            <div class="form-header">
                <h3 class="form-title">Ajouter une transaction</h3>
                <p style="margin: 0; opacity: 0.9;">Enregistrez une nouvelle entrée ou sortie d'argent</p>
            </div>
            <div class="form-body">
                <form method="POST" action="process_transaction.php">
                    <input type="hidden" name="csrf_token" value="<?php echo getCsrfToken(); ?>">
                    <div class="form-group">
                        <label class="form-label">Personne</label>
                        <select class="form-select" name="personne_id" required>
                            <option value="">Sélectionner une personne</option>
                            <?php foreach ($personnes as $personne): ?>
                                <option value="<?php echo $personne['id']; ?>"><?php echo htmlspecialchars($personne['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Groupe de caisse</label>
                        <select class="form-select" name="groupe_id">
                            <option value="">Aucun groupe</option>
                            <?php foreach ($groupesList as $g): ?>
                                <option value="<?php echo $g['id']; ?>"><?php echo htmlspecialchars($g['nom']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Catégorie</label>
                        <select class="form-select" name="categorie_id">
                            <option value="">Aucune catégorie</option>
                            <?php foreach ($categoriesList as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" data-type="<?php echo htmlspecialchars($cat['type']); ?>"><?php echo htmlspecialchars($cat['nom']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Type de transaction</label>
                        <div class="d-flex gap-3">
                            <label class="d-flex align-items-center gap-2" style="cursor: pointer;">
                                <input type="radio" name="type" value="Entrée" required style="margin: 0;">
                                <span class="badge badge-success">Entrée</span>
                            </label>
                            <label class="d-flex align-items-center gap-2" style="cursor: pointer;">
                                <input type="radio" name="type" value="Sortie" required style="margin: 0;">
                                <span class="badge badge-danger">Sortie</span>
                            </label>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Montant (fc)</label>
                        <input type="number" class="form-input" name="amount" step="0.01" min="0" required placeholder="0.00">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Motif</label>
                        <input type="text" class="form-input" name="description" placeholder="Ex: Vente produit, Achat fournitures..." required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Notes / commentaires</label>
                        <textarea class="form-input" name="notes" rows="3" placeholder="Commentaire éventuel..."></textarea>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Date</label>
                        <input type="datetime-local" class="form-input" name="date" value="<?php echo date('Y-m-d\TH:i'); ?>" required>
                    </div>

                    <div class="form-buttons">
                        <button type="button" onclick="closeAddModal()" class="btn btn-outline">Annuler</button>
                        <button type="submit" class="btn btn-primary">
                            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            Enregistrer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

<script>
function openAddModal() {
    document.getElementById('addModal').style.display = 'flex';
}

function closeAddModal() {
    document.getElementById('addModal').style.display = 'none';
}

function filterTransactions() {
    const searchInput = document.getElementById('searchInput');
    const searchTerm = searchInput ? searchInput.value : document.querySelector('input[type="text"]').value;
    const filterType = document.getElementById('filterType').value;
    const filterGroup = document.getElementById('filterGroup').value;
    const filterCategorie = document.getElementById('filterCategorie').value;

    // Construire l'URL avec les paramètres
    const url = new URL(window.location);
    url.searchParams.set('search', searchTerm);
    url.searchParams.set('filter', filterType);
    url.searchParams.set('group', filterGroup);
    url.searchParams.set('categorie', filterCategorie);
    url.searchParams.delete('page');

    // Rediriger vers la nouvelle URL
    window.location.href = url.toString();
}

function updateCategoriesByType(type) {
    const select = document.querySelector('select[name="categorie_id"]');
    if (!select) return;
    const options = select.querySelectorAll('option');
    options.forEach(option => {
        if (!option.value) return;
        const catType = option.dataset.type;
        if (catType === 'Les deux' || catType === type) {
            option.style.display = '';
        } else {
            option.style.display = 'none';
        }
    });
}

// Filtrer les catégories selon le type sélectionné dans le modal
const typeInputs = document.querySelectorAll('input[name="type"]');
typeInputs.forEach(input => {
    input.addEventListener('change', function() {
        if (this.checked) {
            updateCategoriesByType(this.value);
        }
    });
});

// Fermer le modal en cliquant à l'extérieur
document.addEventListener('click', function(event) {
    const modal = document.getElementById('addModal');
    if (event.target === modal) {
        closeAddModal();
    }
});

// Masquer automatiquement les messages d'alerte après 5 secondes
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            alert.style.transform = 'translateX(100%)';
            setTimeout(() => alert.remove(), 300);
        }, 5000);
    });
});
</script>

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

.table-responsive {
    overflow-x: auto;
}

.font-weight-600 {
    font-weight: 600;
}

.font-weight-700 {
    font-weight: 700;
}

.alert {
    padding: 1rem 1.5rem;
    border-radius: 0.5rem;
    margin-bottom: 1.5rem;
    border-left: 4px solid;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    transition: all 0.3s ease;
}

.alert-success {
    background: rgba(40, 167, 69, 0.1);
    color: var(--success);
    border-left-color: var(--success);
}

.alert-danger {
    background: rgba(220, 53, 69, 0.1);
    color: var(--danger);
    border-left-color: var(--danger);
}

.alert svg {
    flex-shrink: 0;
}
</style>

<?php
$content = ob_get_clean();
include 'layout.php';
?>
