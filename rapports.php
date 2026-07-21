<?php
require_once 'config.php';
include 'data-manager.php';

$pageTitle = "Rapports";
$pageDescription = "Analysez vos performances financières";

$periode = $_GET['periode'] ?? 'mois';
$selectedGroup = $_GET['group'] ?? 'all';

$pdo = getDBConnection();
$stmt = $pdo->query("SELECT id, nom FROM groupes ORDER BY nom");
$rapportsGroupes = $stmt->fetchAll();

// Les données sont maintenant gérées par data-manager.php

ob_start();
?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="js/chart-manager.js"></script>


<main class="main-content">
    <div class="container">
        <!-- Filtres -->
        <div class="card mb-4">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-3">
                        <label class="form-label mb-0">Période :</label>
                        <select class="form-select" style="width: 200px;" onchange="filterByPeriod(this.value)">
                            <option value="jour" <?php echo $periode === 'jour' ? 'selected' : ''; ?>>Aujourd'hui</option>
                            <option value="semaine" <?php echo $periode === 'semaine' ? 'selected' : ''; ?>>Cette semaine</option>
                            <option value="mois" <?php echo $periode === 'mois' ? 'selected' : ''; ?>>Ce mois</option>
                            <option value="annee" <?php echo $periode === 'annee' ? 'selected' : ''; ?>>Cette année</option>
                        </select>
                        <label class="form-label mb-0">Groupe :</label>
                        <select id="rapportGroup" class="form-select" style="width: 200px;" onchange="filterReports()">
                            <option value="all" <?php echo $selectedGroup === 'all' ? 'selected' : ''; ?>>Tous les groupes</option>
                            <?php foreach ($rapportsGroupes as $g): ?>
                                <option value="<?php echo $g['id']; ?>" <?php echo (string)$selectedGroup === (string)$g['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($g['nom']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <!-- Cartes de résumé -->
        <div class="stats-grid">
            <?php foreach ($stats as $stat): ?>
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon balance">
                        <svg width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                        </svg>
                    </div>
                </div>
                <div class="stat-value"><?php echo $stat['value']; ?></div>
                <div class="stat-label"><?php echo $stat['title']; ?></div>
                <div class="mt-2">
                    <span class="badge badge-info">
                        Données actuelles
                    </span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Conversion de devise -->
        <div class="card mb-4">
            <div class="card-header">
                <h3 class="card-title">Conversion en Dollars</h3>
            </div>
            <div class="card-body">
                <div class="row align-items-end">
                    <div class="col-md-4">
                        <label for="tauxJour" class="form-label">Taux du jour 1$ =...? FC</label>
                       <input 
                            type="number" 
                            class="form-control" 
                            id="tauxJour" 
                            placeholder="Ex: 2250" 
                            step="0.01" 
                            style="
                                color:var(--text-primary);
                                font-size: 1.1rem; 
                                padding: 0.6rem 1rem; 
                                border: 2px solid var(--border-color);   /* bordure verte */
                                border-radius: 10px;         /* arrondir les coins */
                                background-color: var(--bg-primary);  /* couleur de fond douce */
                                box-shadow: 0 2px 5px rgba(0,0,0,0.1); /* petite ombre */
                                outline: none;               /* retire la bordure bleue par défaut */
                                transition: all 0.3s ease;   /* animation fluide */
                            "
                            onfocus="this.style.borderColor='var( --border-color:)';" 
                            onblur="this.style.borderColor='#4CAF50';"
                            />
                    </div>
                    <div class="col-md-8">
                        <label class="form-label">Équivalent en Dollars</label>
                        <div id="montantDollars" class="form-control-plaintext" style="font-size: 1.2rem; font-weight: bold; color: var(--text-primary);">0.00 $</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Graphique de performance mensuelle -->
        <div class="card mb-4">
            <div class="card-header">
                <h3 class="card-title">Performance mensuelle</h3>
            </div>
            <div class="card-body">
                <canvas id="monthlyChart" width="400" height="200"></canvas>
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
                        <h3 class="card-title">Évolution des 7 derniers jours</h3>
                    </div>
                    <div class="card-body">
                        <canvas id="evolution7JoursChart"  width="400" height="200"></canvas>
                    </div>
                </div>
            </div>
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
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="js/chart-manager.js"></script>
<script>
function filterByPeriod(periode) {
    const url = new URL(window.location);
    url.searchParams.set('periode', periode);
    window.location.href = url.toString();
}

function filterReports() {
    const group = document.getElementById('rapportGroup').value;
    const url = new URL(window.location);
    url.searchParams.set('group', group);
    window.location.href = url.toString();
}

// Conversion de devise
document.getElementById('tauxJour').addEventListener('input', function() {
    const soldeActuel = parseFloat(window.chartData.stats[2].value.replace(/\s/g, '').replace('fc', ''));
    const tauxJour = parseFloat(this.value);

    if (soldeActuel && tauxJour && tauxJour > 0) {
        const montantDollars = soldeActuel / tauxJour;
        document.getElementById('montantDollars').textContent = montantDollars.toFixed(2) + '$';
    } else {
        document.getElementById('montantDollars').textContent = '0.00 $';
    }
});
</script>

<?php
$content = ob_get_clean();
include 'layout.php';
?>
