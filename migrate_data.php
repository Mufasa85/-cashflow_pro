<?php
require_once 'config.php';
require_once 'db.php';

// Fonction pour migrer les données
function migrateData() {
    global $personnes, $transactions, $historiqueTransactions;

    $pdo = getDBConnection();

    try {
        // Commencer une transaction
        $pdo->beginTransaction();

        // Insérer les personnes
        $stmtPersonnes = $pdo->prepare("INSERT INTO personnes (name, email, phone, role, photo) VALUES (?, ?, ?, ?, ?)");

        foreach ($personnes as $personne) {
            $stmtPersonnes->execute([
                $personne['name'],
                $personne['email'],
                $personne['phone'],
                $personne['role'],
                $personne['photo']
            ]);
        }

        // Récupérer les IDs des personnes insérées
        $personnesMap = [];
        $stmt = $pdo->query("SELECT id, name FROM personnes");
        while ($row = $stmt->fetch()) {
            $personnesMap[$row['name']] = $row['id'];
        }

        // Insérer les transactions
        $stmtTransactions = $pdo->prepare("INSERT INTO transactions (type, personne_id, description, amount, date, motif) VALUES (?, ?, ?, ?, ?, ?)");

        foreach ($transactions as $transaction) {
            if (isset($personnesMap[$transaction['personne']])) {
                // Convertir la date du format "15 Oct 2025" en "2025-10-15"
                $dateParts = explode(' ', $transaction['date']);
                $day = $dateParts[0];
                $month = getMonthNumber($dateParts[1]);
                $year = $dateParts[2];
                $formattedDate = sprintf('%04d-%02d-%02d', $year, $month, $day);

                $stmtTransactions->execute([
                    $transaction['type'],
                    $personnesMap[$transaction['personne']],
                    $transaction['description'],
                    $transaction['amount'],
                    $formattedDate,
                    $transaction['motif']
                ]);
            }
        }

        // Insérer les transactions d'historique supplémentaires
        foreach ($historiqueTransactions as $personneId => $personTransactions) {
            foreach ($personTransactions as $transaction) {
                // Convertir la date du format "15 Oct 2025" en "2025-10-15"
                $dateParts = explode(' ', $transaction['date']);
                $day = $dateParts[0];
                $month = getMonthNumber($dateParts[1]);
                $year = $dateParts[2];
                $formattedDate = sprintf('%04d-%02d-%02d', $year, $month, $day);

                $stmtTransactions->execute([
                    $transaction['type'],
                    $personneId,
                    $transaction['motif'], // Utiliser motif comme description
                    $transaction['montant'],
                    $formattedDate,
                    $transaction['motif']
                ]);
            }
        }

        // Valider la transaction
        $pdo->commit();

        echo "Migration des données terminée avec succès !\n";
        echo "Personnes insérées : " . count($personnes) . "\n";
        echo "Transactions insérées : " . (count($transactions) + count($historiqueTransactions[1]) + count($historiqueTransactions[2] ?? []) + count($historiqueTransactions[3] ?? []) + count($historiqueTransactions[4] ?? []) + count($historiqueTransactions[5] ?? []) + count($historiqueTransactions[6] ?? [])) . "\n";

    } catch (Exception $e) {
        // Annuler la transaction en cas d'erreur
        $pdo->rollBack();
        die("Erreur lors de la migration : " . $e->getMessage());
    }
}

// Fonction pour convertir le nom du mois en numéro
function getMonthNumber($monthName) {
    $months = [
        'Jan' => 1, 'Fév' => 2, 'Mar' => 3, 'Avr' => 4, 'Mai' => 5, 'Jun' => 6,
        'Jul' => 7, 'Aoû' => 8, 'Sep' => 9, 'Oct' => 10, 'Nov' => 11, 'Déc' => 12
    ];
    return $months[$monthName] ?? 1;
}

// Exécuter la migration
migrateData();
?>
