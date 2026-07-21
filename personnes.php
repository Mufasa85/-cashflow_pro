<?php
require_once 'config.php';

$pageTitle = 'Personnes';
$pageDescription = 'Gérez vos contacts et relations';

$searchTerm = $_GET['search'] ?? '';
$typeFilter = $_GET['type'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;
$offset = ($page - 1) * $perPage;

$pdo = getDBConnection();

$where = [];
$params = [];
if ($searchTerm !== '') {
    $where[] = "(p.name LIKE :search OR p.email LIKE :search OR p.phone LIKE :search OR p.role LIKE :search)";
    $params[':search'] = '%' . $searchTerm . '%';
}
if (in_array($typeFilter, ['client', 'fournisseur', 'autre'])) {
    $where[] = "p.type_personne = :type";
    $params[':type'] = $typeFilter;
}
$whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Compte total
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM personnes p $whereSql");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$totalPages = (int)max(1, ceil($total / $perPage));

// Récupération paginée avec solde
$stmt = $pdo->prepare("
    SELECT p.*,
           COALESCE(SUM(CASE WHEN t.type = 'Entrée' THEN t.amount ELSE -t.amount END), 0) AS total_amount
    FROM personnes p
    LEFT JOIN transactions t ON p.id = t.personne_id
    $whereSql
    GROUP BY p.id
    ORDER BY p.name
    LIMIT :limit OFFSET :offset
");
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$personnes = $stmt->fetchAll();

$personnes = array_map(function($personne) {
    $personne['totalTransactions'] = number_format($personne['total_amount'] ?? 0, 0, ',', ' ') . ' fc';
    $personne['solde'] = $personne['totalTransactions'];
    return $personne;
}, $personnes);

function getInitials($name) {
    $parts = explode(' ', $name);
    return strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
}

ob_start();

// Gestion des messages de succès/erreur
$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';

if (!empty($success)) {
    echo '<div class="alert alert-success" style="margin-bottom: var(--spacing-lg);">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        ' . htmlspecialchars($success) . '
    </div>';
}

if (!empty($error)) {
    $errors = explode('|', $error);
    echo '<div class="alert alert-danger" style="margin-bottom: var(--spacing-lg);">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <div>';
    foreach ($errors as $err) {
        echo '<p style="margin: 0 0 var(--spacing-xs) 0;">' . htmlspecialchars($err) . '</p>';
    }
    echo '</div></div>';
}
?>

<main class="main-content">
    <div class="container">
        <!-- En-tête avec bouton d'ajout -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="header-title">Contacts enregistrés</h1>
                <p class="header-subtitle"><?php echo $total; ?> personnes au total</p>
            </div>
            <button onclick="openAddModal()" class="btn btn-primary">
                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                </svg>
                Ajouter une personne
            </button>
        </div>

        <!-- Recherche -->
        <div class="card mb-4">
            <div class="card-body">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <label class="form-label mb-0">Rechercher</label>
                </div>
                <div class="d-flex gap-2">
                    <input
                        type="text"
                        placeholder="Rechercher une personne..."
                        value="<?php echo htmlspecialchars($searchTerm); ?>"
                        onchange="filterPersonnes()"
                        class="form-input"
                        style="flex: 1;"
                    />
                    <select id="typePersonneFilter" class="form-select" style="width: 160px;" onchange="filterPersonnes()">
                        <option value="" <?php echo $typeFilter === '' ? 'selected' : ''; ?>>Tous</option>
                        <option value="client" <?php echo $typeFilter === 'client' ? 'selected' : ''; ?>>Clients</option>
                        <option value="fournisseur" <?php echo $typeFilter === 'fournisseur' ? 'selected' : ''; ?>>Fournisseurs</option>
                        <option value="autre" <?php echo $typeFilter === 'autre' ? 'selected' : ''; ?>>Autres</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Grille des personnes -->
        <div class="stats-grid">
            <?php foreach ($personnes as $personne): ?>
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="user-avatar" style="width: 60px; height: 60px; font-size: 1.5rem;">
                            <?php if (!empty($personne['photo']) && file_exists($personne['photo'])): ?>
                                <img src="<?php echo htmlspecialchars($personne['photo']); ?>" alt="Photo de <?php echo htmlspecialchars($personne['name']); ?>" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">
                            <?php else: ?>
                                <?php echo getInitials($personne['name']); ?>
                            <?php endif; ?>
                        </div>
                        <div class="flex-1">
                            <h3 class="card-title" style="margin: 0;"><?php echo htmlspecialchars($personne['name']); ?></h3>
                            <p style="color: var(--text-muted); margin: 0;"><?php echo htmlspecialchars($personne['role']); ?></p>
                            <span class="badge <?php echo $personne['type_personne'] === 'fournisseur' ? 'badge-warning' : ($personne['type_personne'] === 'client' ? 'badge-success' : 'badge-secondary'); ?>" style="font-size: 0.75rem; margin-top: 0.25rem;">
                                <?php echo htmlspecialchars(ucfirst($personne['type_personne'] ?? 'client')); ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                            <span style="color: var(--text-muted); font-size: 0.9rem;"><?php echo htmlspecialchars($personne['email']); ?></span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                            </svg>
                            <span style="color: var(--text-muted); font-size: 0.9rem;"><?php echo htmlspecialchars($personne['phone']); ?></span>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <p style="color: var(--text-muted); font-size: 0.9rem; margin: 0;">Total transactions</p>
                            <p class="stat-value" style="font-size: 1.2rem; margin: 0; color: var(--primary);"><?php echo htmlspecialchars($personne['totalTransactions']); ?></p>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="d-flex gap-2">
                            <a href="compte.php?id=<?php echo $personne['id']; ?>" class="btn btn-primary" style="padding: 0.5rem;">
                                <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                                </svg>
                                Compte
                            </a>
                            <a href="hist.php?id=<?php echo $personne['id']; ?>" class="btn btn-outline" style="padding: 0.5rem;">
                                <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                </svg>
                                Historique
                            </a>
                            <a href="modif.php?id=<?php echo $personne['id']; ?>" class="btn btn-secondary" style="padding: 0.5rem;">
                                <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                </svg>
                                Modifier
                            </a>
                        </div>
                    </div>
                    
                </div>
            </div>
            <?php endforeach; ?>
            <?php if (empty($personnes)): ?>
                <div class="col-span-full text-center py-8 text-muted">
                    Aucune personne trouvée
                </div>
            <?php endif; ?>
        </div>

        <?php if ($totalPages > 1): ?>
            <div class="d-flex justify-content-between align-items-center mt-4">
                <span class="text-muted" style="font-size: 0.9rem;">Page <?php echo $page; ?> / <?php echo $totalPages; ?> (<?php echo $total; ?> résultats)</span>
                <div class="d-flex gap-2">
                    <?php
                    $getParams = $_GET;
                    unset($getParams['page']);
                    $queryString = http_build_query($getParams);
                    ?>
                    <?php if ($page > 1): ?>
                        <a href="personnes.php?<?php echo $queryString ? $queryString . '&' : ''; ?>page=<?php echo $page - 1; ?>" class="btn btn-outline">Précédent</a>
                    <?php endif; ?>
                    <?php if ($page < $totalPages): ?>
                        <a href="personnes.php?<?php echo $queryString ? $queryString . '&' : ''; ?>page=<?php echo $page + 1; ?>" class="btn btn-outline">Suivant</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

<!-- Modal d'ajout de personne -->
    <div id="addModal" class="modal" style="display: none;">
        <div class="modal-content">
            <div class="form-header">
                <h3 class="form-title">Ajouter une personne</h3>
                <p style="margin: 0; opacity: 0.9;">Enregistrez un nouveau contact dans votre système</p>
            </div>
            <div class="form-body">
                <form method="POST" action="process_add_person.php">
                    <input type="hidden" name="csrf_token" value="<?php echo getCsrfToken(); ?>">
                    <div class="form-group">
                        <label class="form-label">Nom complet</label>
                        <input type="text" name="name" placeholder="Ex: Mufasa the king" class="form-input" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" placeholder="mufasa@email.com" class="form-input" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Téléphone</label>
                        <input type="tel" name="phone" placeholder="0810000000" class="form-input" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Rôle</label>
                        <input type="text" name="role" placeholder="Ex: étudiant" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Type</label>
                        <select name="type_personne" class="form-select" required>
                            <option value="client">Client</option>
                            <option value="fournisseur">Fournisseur</option>
                            <option value="autre">Autre</option>
                        </select>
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

function filterPersonnes() {
    const searchTerm = document.querySelector('input[type="text"]').value;
    const type = document.getElementById('typePersonneFilter').value;
    const url = new URL(window.location);
    url.searchParams.set('search', searchTerm);
    url.searchParams.set('type', type);
    url.searchParams.delete('page');
    window.location.href = url.toString();
}

// Fermer le modal en cliquant à l'extérieur
document.addEventListener('click', function(event) {
    const modal = document.getElementById('addModal');
    if (event.target === modal) {
        closeAddModal();
    }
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
</style>

<?php
$content = ob_get_clean();
include 'layout.php';
?>
