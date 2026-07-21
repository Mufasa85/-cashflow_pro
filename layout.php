<?php
// Layout de base pour CashFlow Pro
$pageTitle = $pageTitle ?? 'TrunCash Pro - Gestion de Caisse';
$pageDescription = $pageDescription ?? 'Application professionnelle de gestion de caisse';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($pageDescription); ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="app/globals.css?v=<?php echo filemtime('app/globals.css'); ?>">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="js/theme.js"></script>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Cpath fill='%23007BFF' d='M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z'/%3E%3C/svg%3E">
</head>
<body>
    <div class="app-container">
        <?php include 'components/sidebar.php'; ?>
        <?php include 'components/header.php'; ?>

        <?php echo $content ?? ''; ?>

    <!-- Messages d'alerte -->
    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success animate-fade-in" style="position: fixed; top: 100px; right: 20px; z-index: 1000; max-width: 400px;">
            <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
            <?php echo htmlspecialchars($_SESSION['success_message']); ?>
        </div>
        <?php unset($_SESSION['success_message']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="alert alert-danger animate-fade-in" style="position: fixed; top: 100px; right: 20px; z-index: 1000; max-width: 400px;">
            <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <?php echo htmlspecialchars($_SESSION['error_message']); ?>
        </div>
        <?php unset($_SESSION['error_message']); ?>
    <?php endif; ?>

    <script>
        // Auto-masquer les messages d'alerte
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.style.opacity = '0';
                    alert.style.transform = 'translateX(100%)';
                    setTimeout(() => alert.remove(), 300);
                }, 5000);
            });
        });

        // Gestion du menu mobile
        function toggleMobileSidebar() {
            const sidebar = document.querySelector('.sidebar');
            const overlay = document.getElementById('mobileOverlay');
            
            sidebar.classList.toggle('open');
            if (overlay) {
                overlay.classList.toggle('d-none');
            }
        }

        // Fermer les alertes en cliquant dessus
        document.addEventListener('click', function(e) {
            if (e.target.closest('.alert')) {
                e.target.closest('.alert').remove();
            }
        });

        // Tri cliquable sur les colonnes de tableaux
        document.querySelectorAll('table.table thead th').forEach((th, index) => {
            if (th.classList.contains('no-sort')) return;
            th.style.cursor = 'pointer';
            th.setAttribute('title', 'Trier');
            th.addEventListener('click', function() {
                const table = th.closest('table');
                const tbody = table.querySelector('tbody');
                if (!tbody) return;
                const rows = Array.from(tbody.querySelectorAll('tr'));
                const dir = th.dataset.sortDir === 'asc' ? 'desc' : 'asc';
                table.querySelectorAll('thead th').forEach(header => delete header.dataset.sortDir);
                th.dataset.sortDir = dir;

                rows.sort((a, b) => {
                    const aVal = a.children[index]?.textContent.trim() || '';
                    const bVal = b.children[index]?.textContent.trim() || '';
                    const aNum = parseFloat(aVal.replace(/\s/g, '').replace(/[^0-9.-]/g, '').replace(',', '.'));
                    const bNum = parseFloat(bVal.replace(/\s/g, '').replace(/[^0-9.-]/g, '').replace(',', '.'));

                    if (!isNaN(aNum) && !isNaN(bNum) && aVal.match(/[0-9]/) && bVal.match(/[0-9]/)) {
                        return dir === 'asc' ? aNum - bNum : bNum - aNum;
                    }
                    return dir === 'asc' ? aVal.localeCompare(bVal) : bVal.localeCompare(aVal);
                });

                rows.forEach(row => tbody.appendChild(row));
            });
        });
    </script>
</body>
</html>
