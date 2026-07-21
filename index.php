<?php
    require_once 'config.php';
    include 'data-manager.php';

    $pageTitle = 'Tableau de bord - TrunCash';
    $pageDescription = 'Vue d\'ensemble de votre gestion de caisse';

    ob_start();
    ?>

    <main class="main-content">
        <div class="container">
            <!-- Filtre par groupe -->
            <?php
            $pdo = getDBConnection();
            $stmt = $pdo->query("SELECT id, nom FROM groupes ORDER BY nom");
            $dashboardGroupes = $stmt->fetchAll();
            $selectedGroup = $_GET['group'] ?? 'all';
            ?>
            <div class="card mb-4">
                <div class="card-body d-flex align-items-center gap-3 flex-wrap">
                    <label class="form-label mb-0">Filtrer par groupe :</label>
                    <form method="GET" action="index.php" class="d-flex align-items-center gap-2">
                        <select name="group" class="form-select" style="min-width: 200px;" onchange="this.form.submit()">
                            <option value="all" <?php echo $selectedGroup === 'all' ? 'selected' : ''; ?>>Tous les groupes</option>
                            <?php foreach ($dashboardGroupes as $g): ?>
                                <option value="<?php echo $g['id']; ?>" <?php echo (string)$selectedGroup === (string)$g['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($g['nom']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>
            </div>

            <?php
            $budgetMensuel = (float)getSetting('budget_mensuel', '0');

            $whereBudget = $selectedGroup !== 'all' ? 'AND groupe_id = :groupe_id' : '';
            $paramsBudget = [];
            if ($selectedGroup !== 'all') {
                $paramsBudget[':groupe_id'] = (int)$selectedGroup;
            }
            $stmt = $pdo->prepare("
                SELECT SUM(amount) AS total_sorties_mois
                FROM transactions
                WHERE type = 'Sortie' AND MONTH(dates) = MONTH(CURDATE()) AND YEAR(dates) = YEAR(CURDATE()) $whereBudget
            ");
            $stmt->execute($paramsBudget);
            $totalSortiesMois = (float)($stmt->fetchColumn() ?? 0);

            $stmt = $pdo->prepare("
                SELECT COUNT(*) FROM dettes
                WHERE statut = 'en_cours' AND montant_restant > 0 AND date_echeance IS NOT NULL AND date_echeance <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
            ");
            $stmt->execute();
            $dettesProches = (int)$stmt->fetchColumn();

            $soldeGlobal = (float)(str_replace([' ', 'fc'], '', $stats[2]['value'] ?? '0'));
            ?>

            <?php if ($budgetMensuel > 0 && $totalSortiesMois > $budgetMensuel): ?>
                <div class="alert alert-danger mb-4">
                    <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    Budget mensuel dépassé : <?php echo number_format($totalSortiesMois, 0, ',', ' '); ?> fc / <?php echo number_format($budgetMensuel, 0, ',', ' '); ?> fc
                </div>
            <?php endif; ?>

            <?php if ($soldeGlobal < 0): ?>
                <div class="alert alert-warning mb-4">
                    <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    Le solde est négatif. Pensez à équilibrer vos comptes.
                </div>
            <?php endif; ?>

            <?php if ($dettesProches > 0): ?>
                <div class="alert alert-info mb-4">
                    <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <?php echo $dettesProches; ?> dette(s) arrivée(s) à échéance dans les 7 prochains jours.
                    <a href="dettes.php" class="btn btn-sm btn-outline ml-2">Voir</a>
                </div>
            <?php endif; ?>

            <!-- Cartes de statistiques -->
            <div class="stats-grid">
                <?php foreach ($stats as $index => $stat): ?>
                <div class="stat-card <?php echo $index === 0 ? 'income' : ($index === 1 ? 'expense' : 'balance'); ?>">
                    <div class="stat-header">
                        <div class="stat-icon <?php echo $index === 0 ? 'income' : ($index === 1 ? 'expense' : 'balance'); ?>">
                            <?php echo $stat['icon']; ?>
                        </div>
                    </div>
                    <div class="stat-value"><?php echo $stat['value']; ?></div>
                    <div class="stat-label"><?php echo $stat['title']; ?></div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Graphique des 7 derniers jours -->
            <div class="card mb-4">
                <div class="card-header">
                    <h3 class="card-title">Évolution des 7 derniers jours</h3>
                </div>
                <div class="card-body">
                    <canvas id="weeklyChart" width="400" height="200"></canvas>
                </div>
            </div>

            <!-- Graphiques avancés -->
            <div class="row">
                <div class="col-md-6">
                    <div class="card mb-4">
                        <div class="card-header">
                            <h3 class="card-title">Transactions du jour</h3>
                        </div>
                        <div class="card-body">
                            <canvas id="transactionsJourChart" width="400" height="200"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card mb-4">
                        <div class="card-header">
                            <h3 class="card-title">Top 10 personnes (ce mois)</h3>
                        </div>
                        <div class="card-body">
                            <canvas id="topPersonnesChart" width="400" height="200"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="card mb-4">
                        <div class="card-header">
                            <h3 class="card-title">Répartition par type</h3>
                        </div>
                        <div class="card-body">
                            <canvas id="repartitionTypeChart" width="400" height="200"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card mb-4">
                        <div class="card-header">
                            <h3 class="card-title">Transactions mensuelles</h3>
                        </div>
                        <div class="card-body">
                            <canvas id="monthlyChart" width="400" height="200"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="js/chart-manager.js"></script>
    <script>
    // Graphique des transactions des 7 derniers jours (utilise les données centralisées)
    const weeklyCtx = document.getElementById('weeklyChart').getContext('2d');
    const weeklyData = window.chartData.weeklyData;

    // Fonction pour convertir les jours anglais en français
    function translateDay(day) {
        const translations = {
            'Mon': 'Lun',
            'Tue': 'Mar',
            'Wed': 'Mer',
            'Thu': 'Jeu',
            'Fri': 'Ven',
            'Sat': 'Sam',
            'Sun': 'Dim'
        };
        return translations[day] || day;
    }

    new Chart(weeklyCtx, {
        type: 'line',
        data: {
            labels: weeklyData.map(item => translateDay(item.day)),
            datasets: [{
                label: 'Entrées',
                data: weeklyData.map(item => item.entrees),
                borderColor: 'var(--success)',
                backgroundColor: 'rgba(40, 167, 69, 0.1)',
                tension: 0.4,
                fill: true
            }, {
                label: 'Sorties',
                data: weeklyData.map(item => item.sorties),
                borderColor: 'var(--danger)',
                backgroundColor: 'rgba(220, 53, 69, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'var(--border-color)'
                    },
                    ticks: {
                        color: 'var(--text-muted)',
                        callback: function(value) {
                            return value.toLocaleString() + ' fc';
                        }
                    }
                },
                x: {
                    grid: {
                        color: 'var(--border-color)'
                    },
                    ticks: {
                        color: 'var(--text-muted)'
                    }
                }
            }
        }
    });

    // Graphique mensuel (utilise les données centralisées)
    const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
    const monthlyData = window.chartData.monthlyData;

    new Chart(monthlyCtx, {
        type: 'bar',
        data: {
            labels: monthlyData.map(item => item.month),
            datasets: [{
                label: 'Entrées',
                data: monthlyData.map(item => item.entrees),
                backgroundColor: 'var(--success)',
                borderColor: 'var(--success)',
                borderWidth: 1
            }, {
                label: 'Sorties',
                data: monthlyData.map(item => item.sorties),
                backgroundColor: 'var(--danger)',
                borderColor: 'var(--danger)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'var(--border-color)'
                    },
                    ticks: {
                        color: 'var(--text-muted)'
                    }
                },
                x: {
                    grid: {
                        color: 'var(--border-color)'
                    },
                    ticks: {
                        color: 'var(--text-muted)'
                    }
                }
            }
        }
    });
    </script>

    <?php
    $content = ob_get_clean();
    include 'layout.php';
?>
