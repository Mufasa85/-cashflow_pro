<?php
require_once 'config.php';

$pageTitle = 'Groupes de caisse';
$pageDescription = 'Gérez les groupes et les rôles (chef, sous-chef, caissier)';

$pdo = getDBConnection();

$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';

// Récupérer tous les groupes avec le nombre de membres
$stmt = $pdo->query("
    SELECT g.*, COUNT(gm.id) AS nb_membres
    FROM groupes g
    LEFT JOIN groupes_membres gm ON g.id = gm.groupe_id
    GROUP BY g.id
    ORDER BY g.nom
");
$groupes = $stmt->fetchAll();

// Récupérer les membres et la liste des utilisateurs pour chaque groupe
foreach ($groupes as $key => $groupe) {
    $stmt = $pdo->prepare("
        SELECT gm.id, gm.role_groupe, gm.date_affectation, u.username, u.email
        FROM groupes_membres gm
        JOIN users u ON gm.user_id = u.id
        WHERE gm.groupe_id = ?
        ORDER BY FIELD(gm.role_groupe, 'chef', 'sous_chef', 'caissier'), u.username
    ");
    $stmt->execute([$groupe['id']]);
    $groupes[$key]['membres'] = $stmt->fetchAll();
}

// Liste des utilisateurs pour l'affectation
$stmt = $pdo->query("SELECT id, username, email FROM users ORDER BY username");
$users = $stmt->fetchAll();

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
                <h1 class="header-title">Groupes de caisse</h1>
                <p class="header-subtitle">Organisez vos caisses par équipe</p>
            </div>
            <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                <button onclick="openGroupModal()" class="btn btn-primary">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                    </svg>
                    Créer un groupe
                </button>
            <?php endif; ?>
        </div>

        <div class="stats-grid">
            <?php foreach ($groupes as $groupe): ?>
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h3 class="card-title" style="margin: 0;"><?php echo htmlspecialchars($groupe['nom']); ?></h3>
                            <p style="color: var(--text-muted); margin: 0.25rem 0 0 0;"><?php echo htmlspecialchars($groupe['description'] ?? '-'); ?></p>
                        </div>
                        <span class="badge badge-primary"><?php echo (int)$groupe['nb_membres']; ?> membre(s)</span>
                    </div>

                    <h4 style="font-size: 0.95rem; margin: 0 0 0.75rem 0;">Membres</h4>
                    <div class="mb-3">
                        <?php if (empty($groupe['membres'])): ?>
                            <p class="text-muted" style="font-size: 0.9rem;">Aucun membre affecté.</p>
                        <?php else: ?>
                            <ul style="list-style: none; padding: 0; margin: 0;">
                                <?php foreach ($groupe['membres'] as $membre): ?>
                                    <li class="d-flex justify-content-between align-items-center" style="padding: 0.35rem 0; border-bottom: 1px solid var(--border-color);">
                                        <span style="font-size: 0.9rem;"><?php echo htmlspecialchars($membre['username']); ?> <small class="text-muted">(<?php echo htmlspecialchars($membre['email']); ?>)</small></span>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="badge <?php echo $membre['role_groupe'] === 'chef' ? 'badge-success' : ($membre['role_groupe'] === 'sous_chef' ? 'badge-warning' : 'badge-secondary'); ?>">
                                                <?php
                                                echo match ($membre['role_groupe']) {
                                                    'chef' => 'Chef',
                                                    'sous_chef' => 'Sous-chef',
                                                    default => 'Caissier',
                                                };
                                                ?>
                                            </span>
                                            <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                                                <a href="process_remove_group_member.php?id=<?php echo $membre['id']; ?>&csrf_token=<?php echo urlencode(getCsrfToken()); ?>" onclick="return confirm('Retirer ce membre ?')" style="color: var(--danger);" title="Retirer">
                                                    <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                    </svg>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>

                    <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                        <form method="POST" action="process_add_group_member.php" class="d-flex gap-2 flex-wrap" style="align-items: end;">
                            <input type="hidden" name="groupe_id" value="<?php echo $groupe['id']; ?>">
                            <input type="hidden" name="csrf_token" value="<?php echo getCsrfToken(); ?>">
                            <div style="flex: 1; min-width: 150px;">
                                <label class="form-label" style="font-size: 0.8rem; margin-bottom: 0.25rem;">Utilisateur</label>
                                <select name="user_id" class="form-select" required>
                                    <option value="">Choisir</option>
                                    <?php foreach ($users as $user): ?>
                                        <option value="<?php echo $user['id']; ?>"><?php echo htmlspecialchars($user['username']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div style="min-width: 140px;">
                                <label class="form-label" style="font-size: 0.8rem; margin-bottom: 0.25rem;">Rôle</label>
                                <select name="role_groupe" class="form-select" required>
                                    <option value="chef">Chef</option>
                                    <option value="sous_chef">Sous-chef</option>
                                    <option value="caissier" selected>Caissier</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-secondary">
                                <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                                </svg>
                                Ajouter
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>

            <?php if (empty($groupes)): ?>
                <div class="col-span-full text-center py-8 text-muted">
                    Aucun groupe créé pour le moment.
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
<div id="addGroupModal" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="form-header">
            <h3 class="form-title">Créer un groupe</h3>
            <p style="margin: 0; opacity: 0.9;">Ajoutez une nouvelle caisse / équipe</p>
        </div>
        <div class="form-body">
            <form method="POST" action="process_add_group.php">
                <input type="hidden" name="csrf_token" value="<?php echo getCsrfToken(); ?>">
                <div class="form-group">
                    <label class="form-label">Nom du groupe</label>
                    <input type="text" name="nom" class="form-input" required placeholder="Ex: Caisse principale">
                </div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-input" rows="3" placeholder="Ex: Groupe en charge des opérations quotidiennes"></textarea>
                </div>
                <div class="form-buttons">
                    <button type="button" onclick="closeGroupModal()" class="btn btn-outline">Annuler</button>
                    <button type="submit" class="btn btn-primary">Créer</button>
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
</style>

<script>
function openGroupModal() {
    document.getElementById('addGroupModal').style.display = 'flex';
}
function closeGroupModal() {
    document.getElementById('addGroupModal').style.display = 'none';
}
document.addEventListener('click', function(event) {
    const modal = document.getElementById('addGroupModal');
    if (event.target === modal) {
        closeGroupModal();
    }
});
</script>
<?php endif; ?>

<?php
$content = ob_get_clean();
include 'layout.php';
?>
