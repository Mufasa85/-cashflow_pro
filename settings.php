<?php
require_once 'config.php';

$pageTitle = 'Paramètres';
$pageDescription = 'Configurez les options de l\'application';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Jeton de sécurité invalide.';
    } else {
        $budgetMensuel = trim($_POST['budget_mensuel'] ?? '');
        $appName = trim($_POST['app_name'] ?? 'TrunCash');
        $devise = trim($_POST['devise'] ?? 'fc');

        try {
            setSetting('budget_mensuel', $budgetMensuel !== '' ? $budgetMensuel : '0');
            setSetting('app_name', $appName);
            setSetting('devise', $devise);
            $success = 'Paramètres enregistrés avec succès.';
        } catch (PDOException $e) {
            $error = 'Erreur lors de l\'enregistrement.';
        }
    }
}

$budgetMensuel = getSetting('budget_mensuel', '0');
$appName = getSetting('app_name', 'TrunCash');
$devise = getSetting('devise', 'fc');

ob_start();
?>

<main class="main-content">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="header-title">Paramètres</h1>
                <p class="header-subtitle">Budget, nom de l'application et devise</p>
            </div>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success mb-4"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger mb-4"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="card" style="max-width: 600px;">
            <div class="card-body">
                <form method="POST" action="settings.php">
                    <input type="hidden" name="csrf_token" value="<?php echo getCsrfToken(); ?>">
                    <div class="form-group">
                        <label class="form-label">Budget mensuel (<?php echo htmlspecialchars($devise); ?>)</label>
                        <input type="number" name="budget_mensuel" class="form-input" value="<?php echo htmlspecialchars($budgetMensuel); ?>" step="0.01" min="0" placeholder="0.00">
                        <small class="text-muted">Alerte si les sorties du mois dépassent ce seuil.</small>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nom de l'application</label>
                        <input type="text" name="app_name" class="form-input" value="<?php echo htmlspecialchars($appName); ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Devise</label>
                        <input type="text" name="devise" class="form-input" value="<?php echo htmlspecialchars($devise); ?>" required>
                    </div>
                    <div class="form-buttons">
                        <a href="index.php" class="btn btn-outline">Annuler</a>
                        <button type="submit" class="btn btn-primary">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>

<?php
$content = ob_get_clean();
include 'layout.php';
?>
