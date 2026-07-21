 <?php
require_once 'db.php';

// 🔹 Démarrer la session si pas déjà démarrée
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 🔹 Rediriger vers login si pas connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// ==============================================================
//  FONCTIONS DE RÉCUPÉRATION DES DONNÉES
// ==============================================================

/**
 * Lit un paramètre dans la table settings.
 * Retourne la valeur ou $default si la clé n'existe pas.
 */
function getSetting(string $cle, string $default = '') {
    static $cache = [];

    if (array_key_exists($cle, $cache)) {
        return $cache[$cle];
    }

    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT valeur FROM settings WHERE cle = ?");
    $stmt->execute([$cle]);
    $row = $stmt->fetch();

    $valeur = $row ? $row['valeur'] : $default;
    $cache[$cle] = $valeur;

    return $valeur;
}

/**
 * Insère ou met à jour un paramètre dans la table settings.
 */
function setSetting(string $cle, string $valeur): void {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("INSERT INTO settings (cle, valeur) VALUES (?, ?) ON DUPLICATE KEY UPDATE valeur = VALUES(valeur)");
    $stmt->execute([$cle, $valeur]);
}

function getStats($groupeId = null) {
    $pdo = getDBConnection();

    $where = '';
    $params = [];
    if ($groupeId !== null && $groupeId !== 'all') {
        $where = 'WHERE groupe_id = :groupe_id';
        $params[':groupe_id'] = (int)$groupeId;
    }

    $stmt = $pdo->prepare("
        SELECT
            SUM(CASE WHEN type = 'Entrée' THEN amount ELSE 0 END) AS total_entrees,
            SUM(CASE WHEN type = 'Sortie' THEN amount ELSE 0 END) AS total_sorties,
            (SUM(CASE WHEN type = 'Entrée' THEN amount ELSE 0 END) - SUM(CASE WHEN type = 'Sortie' THEN amount ELSE 0 END)) AS solde
        FROM transactions
        $where
    ");
    $stmt->execute($params);
    $totals = $stmt->fetch();

    return [
        [
            'title' => 'Total des entrées',
            'value' => number_format($totals['total_entrees'] ?? 0, 0, ',', ' ') . ' fc',
            'icon' => '<svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 11l5-5m0 0l5 5m-5-5v12"/></svg>',
            'color' => 'text-success',
            'bgColor' => 'bg-success/10',
        ],
        [
            'title' => 'Total des sorties',
            'value' => number_format($totals['total_sorties'] ?? 0, 0, ',', ' ') . ' fc',
            'icon' => '<svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 13l-5 5m0 0l-5-5m5 5V6"/></svg>',
            'color' => 'text-destructive',
            'bgColor' => 'bg-destructive/10',
        ],
        [
            'title' => 'Solde actuel',
            'value' => number_format($totals['solde'] ?? 0, 0, ',', ' ') . ' fc',
            'icon' => ' <svg width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>',
            'color' => 'text-primary',
            'bgColor' => 'bg-primary/10',
        ],
    ];
}

function getWeeklyData($groupeId = null) {
    $pdo = getDBConnection();

    $where = "dates >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
    $params = [];
    if ($groupeId !== null && $groupeId !== 'all') {
        $where .= " AND groupe_id = :groupe_id";
        $params[':groupe_id'] = (int)$groupeId;
    }

    $stmt = $pdo->prepare("
        SELECT
            DATE(dates) AS date,
            SUM(CASE WHEN type = 'Entrée' THEN amount ELSE 0 END) AS entrees,
            SUM(CASE WHEN type = 'Sortie' THEN amount ELSE 0 END) AS sorties
        FROM transactions
        WHERE $where
        GROUP BY DATE(dates)
        ORDER BY DATE(dates)
    ");
    $stmt->execute($params);

    $data = $stmt->fetchAll();

    // Générer les 7 derniers jours
    $result = [];
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $dayLabel = date('D', strtotime($date)); 
        $found = false;
        foreach ($data as $row) {
            if ($row['date'] === $date) {
                $result[] = [
                    'day' => $dayLabel,
                    'entrees' => (int)$row['entrees'],
                    'sorties' => (int)$row['sorties']
                ];
                $found = true;
                break;
            }
        }
        if (!$found) {
            $result[] = ['day' => $dayLabel, 'entrees' => 0, 'sorties' => 0];
        }
    }

    return $result;
}

function getMonthlyData($groupeId = null) {
    $pdo = getDBConnection();

    $where = "dates >= DATE_SUB(CURDATE(), INTERVAL 4 MONTH)";
    $params = [];
    if ($groupeId !== null && $groupeId !== 'all') {
        $where .= " AND groupe_id = :groupe_id";
        $params[':groupe_id'] = (int)$groupeId;
    }

    $stmt = $pdo->prepare("
        SELECT
            MAX(DATE_FORMAT(dates, '%b')) AS month,
            SUM(CASE WHEN type = 'Entrée' THEN amount ELSE 0 END) AS entrees,
            SUM(CASE WHEN type = 'Sortie' THEN amount ELSE 0 END) AS sorties
        FROM transactions
        WHERE $where
        GROUP BY YEAR(dates), MONTH(dates)
        ORDER BY YEAR(dates), MONTH(dates)
    ");
    $stmt->execute($params);

    return $stmt->fetchAll();
}

function getPersonnes() {
    $pdo = getDBConnection();

    $stmt = $pdo->query("
        SELECT
            p.*,
            COALESCE(SUM(CASE WHEN t.type = 'Entrée' THEN t.amount ELSE -t.amount END), 0) AS total_amount
        FROM personnes p
        LEFT JOIN transactions t ON p.id = t.personne_id
        GROUP BY p.id
        ORDER BY p.name
    ");

    $personnes = $stmt->fetchAll();

    return array_map(function($personne) {
        return [
            'id' => $personne['id'],
            'name' => $personne['name'],
            'email' => $personne['email'],
            'phone' => $personne['phone'],
            'role' => $personne['role'],
            'photo' => $personne['photo'],
            'totalTransactions' => number_format($personne['total_amount'], 0, ',', ' ') . ' fc',
            'solde' => number_format($personne['total_amount'], 0, ',', ' ') . ' fc',
        ];
    }, $personnes);
}

function getTransactions($groupeId = null) {
    $pdo = getDBConnection();

    $where = '';
    $params = [];
    if ($groupeId !== null && $groupeId !== 'all') {
        $where = 'WHERE t.groupe_id = :groupe_id';
        $params[':groupe_id'] = (int)$groupeId;
    }

    $stmt = $pdo->prepare("
        SELECT
            t.*,
            p.name AS personne_name,
            p.photo AS personne_photo,
            g.nom AS groupe_nom
        FROM transactions t
        JOIN personnes p ON t.personne_id = p.id
        LEFT JOIN groupes g ON t.groupe_id = g.id
        $where
        ORDER BY t.dates DESC, t.id DESC
    ");
    $stmt->execute($params);

    $transactions = $stmt->fetchAll();

    return array_map(function($transaction) {
        return [
            'id' => $transaction['id'],
            'type' => $transaction['type'],
            'personne' => $transaction['personne_name'],
            'photo' => $transaction['personne_photo'],
            'groupe_id' => $transaction['groupe_id'],
            'groupe_nom' => $transaction['groupe_nom'],
            'description' => $transaction['description'],
            'amount' => $transaction['amount'],
            'dates' => date('d M Y', strtotime($transaction['dates'])),
        ];
    }, $transactions);
}

function getPersonneById($personneId) {
    $pdo = getDBConnection();

    // Requête principale : récupère la personne et ses transactions
    $stmt = $pdo->prepare("
        SELECT 
            p.id AS personne_id,
            p.name AS personne_name,
            p.email AS personne_email,
            p.phone AS personne_phone,
            p.role AS personne_role,
            t.id AS transaction_id,
            t.type AS type,
            t.amount AS montant,
            t.description AS description,
            t.dates AS dates
        FROM personnes p
        LEFT JOIN transactions t ON p.id = t.personne_id
        WHERE p.id = :id
        ORDER BY t.dates DESC 
    ");
    $stmt->execute(['id' => $personneId]);
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$result) {
        return null; // Si aucune personne trouvée
    }

    // 🔹 Informations de la personne (tirées de la première ligne)
    $personne = [
        'id'    => $result[0]['personne_id'],
        'name'  => $result[0]['personne_name'],
        'email' => $result[0]['personne_email'],
        'phone' => $result[0]['personne_phone'],
        'role'  => $result[0]['personne_role'],
        'transactions' => []
    ];

    // 🔹 Ajout des transactions (s’il y en a)
    foreach ($result as $row) {
        if (!empty($row['transaction_id'])) {
            $personne['transactions'][] = [
                'id'          => $row['transaction_id'],
                'type'        => $row['type'],
                'montant'     => $row['montant'],
                'description' => $row['description'],
                'dates'       => $row['dates']
            ];
        }
    }

    return $personne;
}


function getHistoriqueTransactions($personneId) {
    $pdo = getDBConnection();

    $stmt = $pdo->prepare("
        SELECT * FROM transactions
        WHERE personne_id = ?
        ORDER BY dates DESC, id DESC LIMIT 11
    ");
    $stmt->execute([$personneId]);

    $transactions = $stmt->fetchAll();

    return array_map(function($transaction) {
        return [
            'id' => $transaction['id'],
            //  Correction ici : la colonne est 'dates', pas 'date'
            'date' => date('d M Y', strtotime($transaction['dates'])),
            'type' => $transaction['type'],
            'montant' => $transaction['amount'],
            'motif' => trim(($transaction['description'] ?? '') . ' - ' . ($transaction['motif'] ?? '')),
        ];
    }, $transactions);
}


/**
 * Récupère l’historique des transactions d’une personne
 */
function getHistorique($personneId) {
    $pdo = getDBConnection();

    $stmt = $pdo->prepare("
        SELECT id, type, description, amount AS montant, dates
        FROM transactions
        WHERE personne_id = ?
        ORDER BY dates DESC, id DESC 
    ");
    $stmt->execute([$personneId]);
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    return $transactions ?: [];
}

// ===============================
//  VARIABLES GLOBALES
// ===============================
$filterGroupDashboard = $_GET['group'] ?? null;
$stats = getStats($filterGroupDashboard);
$weeklyData = getWeeklyData($filterGroupDashboard);
$monthlyData = getMonthlyData($filterGroupDashboard);
$personnes = getPersonnes();
$transactions = getTransactions($filterGroupDashboard);
$historiqueTransactions = [];
?>