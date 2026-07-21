<?php
require_once 'config.php';

$pageTitle = 'Sauvegarde de la base';
$pageDescription = 'Télécharger un dump SQL de la base de données';

$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';

if (isset($_GET['download']) && $_GET['download'] === '1') {
    $dbname = DB_NAME;
    $host = DB_HOST;
    $user = DB_USER;
    $pass = DB_PASS;
    $date = date('Y-m-d_H-i-s');
    $filename = "backup_{$dbname}_{$date}.sql";

    header('Content-Type: application/sql');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-cache, must-revalidate');

    $mysqldump = 'mysqldump';
    $command = sprintf(
        '%s --host=%s --user=%s --password=%s --databases %s 2>&1',
        escapeshellarg($mysqldump),
        escapeshellarg($host),
        escapeshellarg($user),
        escapeshellarg($pass),
        escapeshellarg($dbname)
    );

    $output = shell_exec($command);
    if ($output !== null && strpos($output, 'ERROR') !== 0) {
        echo $output;
    } else {
        // Fallback PHP simple : structure et données des tables principales
        $pdo = getDBConnection();
        $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

        echo "-- Backup PHP de la base {$dbname}\n";
        echo "-- Date : {$date}\n\n";
        echo "SET FOREIGN_KEY_CHECKS=0;\n\n";

        $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($tables as $table) {
            $create = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_ASSOC);
            echo "DROP TABLE IF EXISTS `{$table}`;\n";
            echo $create['Create Table'] . ";\n\n";

            $stmt = $pdo->query("SELECT * FROM `{$table}`");
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $columns = implode('`, `', array_keys($row));
                $values = [];
                foreach ($row as $value) {
                    $values[] = is_null($value) ? 'NULL' : $pdo->quote($value);
                }
                echo "INSERT INTO `{$table}` (`{$columns}`) VALUES (" . implode(', ', $values) . ");\n";
            }
            echo "\n";
        }

        echo "SET FOREIGN_KEY_CHECKS=1;\n";
    }

    logAction('backup_sql', "Téléchargement d'un dump SQL");
    exit;
}

ob_start();
?>

<main class="main-content">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="header-title">Sauvegarde de la base</h1>
                <p class="header-subtitle">Téléchargez un dump SQL manuel</p>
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
                <p class="mb-4">Cliquez ci-dessous pour générer et télécharger un dump SQL complet de la base <strong><?php echo htmlspecialchars(DB_NAME); ?></strong>.</p>
                <a href="backup.php?download=1" class="btn btn-primary">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    Télécharger le dump SQL
                </a>
            </div>
        </div>
    </div>
</main>

<?php
$content = ob_get_clean();
include 'layout.php';
?>
