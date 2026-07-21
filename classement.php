<?php
require_once 'config.php';

$pageTitle = 'Classement des personnes';
$pageDescription = 'Visualisez le classement par solde';

// Récupérer toutes les personnes avec leur solde calculé
$pdo = getDBConnection();

$stmt = $pdo->query("
    SELECT
        p.id,
        p.name,
        p.photo,
        COALESCE(SUM(CASE WHEN t.type = 'Entrée' THEN t.amount ELSE -t.amount END), 0) AS total_amount
    FROM personnes p
    LEFT JOIN transactions t ON p.id = t.personne_id
    GROUP BY p.id, p.name, p.photo
    ORDER BY total_amount DESC
");

$personnesWithSolde = $stmt->fetchAll();

// Trouver le montant maximum (premier du classement)
$maxSolde = count($personnesWithSolde) > 0 ? $personnesWithSolde[0]['total_amount'] : 0;

ob_start();
?>

<main class="main-content">
    <div class="container">
        <!-- En-tête -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="header-title">Classement par Solde</h1>
                <p class="header-subtitle">Les meilleures contributions à la caisse</p>
            </div>
        </div>

        <?php if (empty($personnesWithSolde)): ?>
            <div class="card">
                <div class="card-body text-center text-muted py-5">
                    Aucune personne trouvée avec des transactions.
                </div>
            </div>
        <?php else: ?>
            
            <!-- Podium pour les top 3 -->
            <?php if (count($personnesWithSolde) >= 3): ?>
            <div class="podium-container">
                <!-- Deuxième place -->
                <div class="podium-item podium-2">
                    <div class="podium-photo">
                        <?php if (!empty($personnesWithSolde[1]['photo'])): ?>
                            <img src="<?php echo htmlspecialchars($personnesWithSolde[1]['photo']); ?>" alt="<?php echo htmlspecialchars($personnesWithSolde[1]['name']); ?>">
                        <?php else: ?>
                            <div class="photo-placeholder"><?php echo strtoupper(substr($personnesWithSolde[1]['name'], 0, 1)); ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="podium-rank">2ème</div>
                    <div class="podium-name"><?php echo htmlspecialchars($personnesWithSolde[1]['name']); ?></div>
                    <div class="podium-solde"><?php echo number_format($personnesWithSolde[1]['total_amount'], 0, ',', ' '); ?> fc</div>
                </div>
                
                <!-- Première place -->
                <div class="podium-item podium-1">
                    <div class="crown">👑</div>
                    <div class="podium-photo">
                        <?php if (!empty($personnesWithSolde[0]['photo'])): ?>
                            <img src="<?php echo htmlspecialchars($personnesWithSolde[0]['photo']); ?>" alt="<?php echo htmlspecialchars($personnesWithSolde[0]['name']); ?>">
                        <?php else: ?>
                            <div class="photo-placeholder"><?php echo strtoupper(substr($personnesWithSolde[0]['name'], 0, 1)); ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="podium-rank">1er</div>
                    <div class="podium-name"><?php echo htmlspecialchars($personnesWithSolde[0]['name']); ?></div>
                    <div class="podium-solde"><?php echo number_format($personnesWithSolde[0]['total_amount'], 0, ',', ' '); ?> fc</div>
                </div>
                
                <!-- Troisième place -->
                <div class="podium-item podium-3">
                    <div class="podium-photo">
                        <?php if (!empty($personnesWithSolde[2]['photo'])): ?>
                            <img src="<?php echo htmlspecialchars($personnesWithSolde[2]['photo']); ?>" alt="<?php echo htmlspecialchars($personnesWithSolde[2]['name']); ?>">
                        <?php else: ?>
                            <div class="photo-placeholder"><?php echo strtoupper(substr($personnesWithSolde[2]['name'], 0, 1)); ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="podium-rank">3ème</div>
                    <div class="podium-name"><?php echo htmlspecialchars($personnesWithSolde[2]['name']); ?></div>
                    <div class="podium-solde"><?php echo number_format($personnesWithSolde[2]['total_amount'], 0, ',', ' '); ?> fc</div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Tableau du classement -->
            <div class="table-container">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">Classement général</h3>
                    <?php if ($maxSolde > 0): ?>
                        <span class="badge badge-success">Premier: <?php echo number_format($maxSolde, 0, ',', ' '); ?> fc</span>
                    <?php endif; ?>
                </div>
                
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Rang</th>
                                <th>Profil</th>
                                <th>Nom</th>
                                <th class="text-right">Solde en fc</th>
                                <th class="text-right">Manque en fc</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($personnesWithSolde as $index => $personne): ?>
                                <?php 
                                    $manque = $maxSolde - $personne['total_amount'];
                                    $isFirst = $index === 0;
                                ?>
                                <tr class="<?php echo $isFirst ? 'first-place' : ''; ?>">
                                    <td>
                                        <?php if ($index === 0): ?>
                                            <span class="rank-badge rank-1">🥇</span>
                                        <?php elseif ($index === 1): ?>
                                            <span class="rank-badge rank-2">🥈</span>
                                        <?php elseif ($index === 2): ?>
                                            <span class="rank-badge rank-3">🥉</span>
                                        <?php else: ?>
                                            <span class="rank-number"><?php echo $index + 1; ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($personne['photo'])): ?>
                                            <img src="<?php echo htmlspecialchars($personne['photo']); ?>" alt="<?php echo htmlspecialchars($personne['name']); ?>" class="person-photo">
                                        <?php else: ?>
                                            <div class="photo-placeholder-small"><?php echo strtoupper(substr($personne['name'], 0, 1)); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="font-weight-600"><?php echo htmlspecialchars($personne['name']); ?></td>
                                    <td class="text-right font-weight-700 <?php echo $personne['total_amount'] >= 0 ? 'text-success' : 'text-danger'; ?>">
                                        <?php echo number_format($personne['total_amount'], 0, ',', ' '); ?> fc
                                    </td>
                                    <td class="text-right">
                                        <?php if ($isFirst): ?>
                                            <span class="text-muted">-</span>
                                        <?php else: ?>
                                            <span class="text-warning"><?php echo number_format($manque, 0, ',', ' '); ?> fc</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

<style>
.podium-container {
    display: flex;
    justify-content: center;
    align-items: flex-end;
    gap: 20px;
    padding: 30px 20px;
    margin-bottom: 30px;
}

.podium-item {
    background: var(--bg-card);
    border-radius: var(--border-radius);
    padding: 1rem;
    text-align: center;
    min-width: 120px;
    box-shadow: var(--shadow);
}

.podium-1 {
    order: 2;
    transform: scale(1.1);
    border: 2px solid #fbbf24;
    background: linear-gradient(135deg, var(--bg-card), #fbbf2422);
}

.podium-2 {
    order: 1;
    border: 2px solid #94a3b8;
}

.podium-3 {
    order: 3;
    border: 2px solid #cd7f32;
}

.podium-photo {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    margin: 0 auto 0.5rem;
    overflow: hidden;
}

.podium-photo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.photo-placeholder {
    width: 100%;
    height: 100%;
    background: var(--primary);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    font-weight: bold;
}

.photo-placeholder-small {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: var(--primary);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.875rem;
    font-weight: bold;
}

.crown {
    font-size: 2rem;
    margin-bottom: -10px;
}

.podium-rank {
    font-size: 0.875rem;
    font-weight: 700;
    color: #fbbf24;
    margin-bottom: 0.25rem;
}

.podium-name {
    font-weight: 600;
    font-size: 0.875rem;
    color: var(--text-primary);
    margin-bottom: 0.25rem;
}

.podium-solde {
    color: var(--success);
    font-weight: 700;
    font-size: 0.875rem;
}

.rank-badge {
    font-size: 1.25rem;
}

.rank-number {
    font-weight: 600;
    color: var(--text-muted);
}

.person-photo {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    object-fit: cover;
}

.first-place {
    background: rgba(251, 191, 36, 0.1);
}

.font-weight-600 {
    font-weight: 600;
}

.font-weight-700 {
    font-weight: 700;
}

.text-success {
    color: var(--success);
}

.text-danger {
    color: var(--danger);
}

.text-warning {
    color: #f59e0b;
}

.text-muted {
    color: var(--text-muted);
}

.text-right {
    text-align: right;
}
</style>

<?php
$content = ob_get_clean();
include 'layout.php';
?>
