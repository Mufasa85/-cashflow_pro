<?php
require_once 'config.php';

$pageTitle = 'Calendrier des échéances';
$pageDescription = 'Visualisez les dettes à échéance par mois';

$pdo = getDBConnection();

$year = (int)($_GET['year'] ?? date('Y'));
$month = (int)($_GET['month'] ?? date('n'));

if ($month < 1) {
    $month = 12;
    $year--;
} elseif ($month > 12) {
    $month = 1;
    $year++;
}

$firstDay = new DateTime("$year-$month-01");
$daysInMonth = (int)$firstDay->format('t');
$startWeekday = (int)$firstDay->format('N');
$monthName = $firstDay->format('F Y');

$startDate = $firstDay->format('Y-m-d');
$endDate = "$year-$month-$daysInMonth";

$stmt = $pdo->prepare("
    SELECT d.id, d.date_echeance, d.montant_restant, d.statut, p.name AS personne, p.id AS personne_id
    FROM dettes d
    JOIN personnes p ON d.personne_id = p.id
    WHERE d.date_echeance BETWEEN :start AND :end AND d.statut = 'en_cours' AND d.montant_restant > 0
    ORDER BY d.date_echeance, d.id
");
$stmt->execute([':start' => $startDate, ':end' => $endDate]);
$dettes = $stmt->fetchAll();

$events = [];
foreach ($dettes as $d) {
    $day = (int)substr($d['date_echeance'], 8, 2);
    $events[$day][] = $d;
}

ob_start();
?>

<main class="main-content">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
                <h1 class="header-title">Calendrier des échéances</h1>
                <p class="header-subtitle">Dettes à rembourser par mois</p>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="calendrier.php?year=<?php echo $year; ?>&month=<?php echo $month - 1; ?>" class="btn btn-outline">&lt;</a>
                <span class="font-weight-600" style="min-width: 140px; text-align: center;"><?php echo ucfirst($monthName); ?></span>
                <a href="calendrier.php?year=<?php echo $year; ?>&month=<?php echo $month + 1; ?>" class="btn btn-outline">&gt;</a>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="calendar-grid" style="display: grid; grid-template-columns: repeat(7, 1fr); gap: 0.5rem;">
                    <?php
                    $weekdays = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];
                    foreach ($weekdays as $wd): ?>
                        <div class="text-center text-muted font-weight-600" style="padding: 0.5rem;"><?php echo $wd; ?></div>
                    <?php endforeach; ?>

                    <?php for ($i = 1; $i < $startWeekday; $i++): ?>
                        <div></div>
                    <?php endfor; ?>

                    <?php for ($day = 1; $day <= $daysInMonth; $day++): ?>
                        <div class="calendar-day" style="min-height: 80px; border: 1px solid var(--border-color); border-radius: 8px; padding: 0.5rem; background: var(--bg-primary);">
                            <div class="font-weight-600" style="margin-bottom: 0.25rem;"><?php echo $day; ?></div>
                            <?php if (!empty($events[$day])): ?>
                                <?php foreach ($events[$day] as $ev): ?>
                                    <a href="compte.php?id=<?php echo $ev['personne_id']; ?>" class="badge badge-danger" style="display: block; margin-bottom: 0.25rem; white-space: normal; text-align: left; font-size: 0.75rem;">
                                        <?php echo htmlspecialchars($ev['personne']); ?> : <?php echo number_format($ev['montant_restant'], 0, ',', ' '); ?> fc
                                    </a>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>
        </div>
    </div>
</main>

<?php
$content = ob_get_clean();
include 'layout.php';
?>
