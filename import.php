<?php
require_once 'config.php';

$pageTitle = 'Import CSV';
$pageDescription = 'Importer des personnes ou des transactions depuis un fichier CSV';

$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';

ob_start();
?>

<main class="main-content">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="header-title">Import CSV</h1>
                <p class="header-subtitle">Importez rapidement des personnes ou transactions</p>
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
                <form method="POST" action="process_import.php" enctype="multipart/form-data">
                    <div class="form-group">
                        <label class="form-label">Type d'import</label>
                        <select name="resource" class="form-select" required>
                            <option value="personnes">Personnes</option>
                            <option value="transactions">Transactions</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Fichier CSV (UTF-8, séparateur ;)</label>
                        <input type="file" name="csv" accept=".csv" class="form-input" required>
                    </div>
                    <div class="form-buttons">
                        <a href="index.php" class="btn btn-outline">Annuler</a>
                        <button type="submit" class="btn btn-primary">Importer</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card mt-4" style="max-width: 600px;">
            <div class="card-header">
                <h3 class="card-title">Format attendu</h3>
            </div>
            <div class="card-body">
                <p><strong>Personnes :</strong> <code>name;email;phone;role</code></p>
                <p class="text-muted" style="font-size: 0.9rem;">Ex: Mufasa King;mufasa@email.com;0810000000;client</p>
                <p><strong>Transactions :</strong> <code>personne_name;type;amount;date;description;groupe_nom;categorie_nom;notes</code></p>
                <p class="text-muted" style="font-size: 0.9rem;">Ex: Mufasa King;Entrée;5000;2024-06-15;Vente de produits;Groupe A;Vente;Note optionnelle</p>
            </div>
        </div>
    </div>
</main>

<?php
$content = ob_get_clean();
include 'layout.php';
?>
