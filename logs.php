<?php
require_once 'config.php';

if (($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: index.php?error=' . urlencode('Accès réservé aux administrateurs.'));
    exit;
}

$pageTitle = 'Logs d\'audit';
$pageDescription = 'Historique des actions sensibles du système';

$pdo = getDBConnection();

$stmt = $pdo->query("
    SELECT l.*, u.username
    FROM logs l
    LEFT JOIN users u ON l.user_id = u.id
    ORDER BY l.created_at DESC
    LIMIT 200
");
$logs = $stmt->fetchAll();

ob_start();
?>

<main class="main-content">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="header-title">Logs d'audit</h1>
                <p class="header-subtitle">Dernières actions sensibles enregistrées</p>
            </div>
        </div>

        <div class="table-container">
            <div class="card-header">
                <h3 class="card-title">Logs</h3>
            </div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Utilisateur</th>
                            <th>Action</th>
                            <th>Détails</th>
                            <th>IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td style="white-space: nowrap; font-size: 0.9rem;"><?php echo htmlspecialchars($log['created_at']); ?></td>
                                <td style="font-size: 0.9rem;"><?php echo $log['user_id'] ? htmlspecialchars($log['username']) : 'Visiteur'; ?></td>
                                <td><span class="badge badge-primary"><?php echo htmlspecialchars($log['action']); ?></span></td>
                                <td class="text-muted" style="font-size: 0.9rem;"><?php echo htmlspecialchars($log['details'] ?? '-'); ?></td>
                                <td style="font-size: 0.85rem;"><?php echo htmlspecialchars($log['ip_address'] ?? '-'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($logs)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">Aucun log enregistré</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<?php
$content = ob_get_clean();
include 'layout.php';
?>
