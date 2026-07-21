<?php
ob_start();
require_once 'config.php'; // charge getDBConnection() + protections de session

// Page meta
$pageTitle = 'Modifier une personne';
$pageDescription = 'Modifier les informations d\'une personne';

// Récupère et valide l'ID passé en GET
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: personnes.php');
    exit;
}

$personneId = intval($_GET['id']);
if ($personneId <= 0) {
    header('Location: personnes.php');
    exit;
}

$pdo = getDBConnection();

// Récupérer les données de la personne
$stmt = $pdo->prepare("SELECT * FROM personnes WHERE id = ?");
$stmt->execute([$personneId]);
$personne = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$personne) {
    header('Location: personnes.php');
    exit;
}

// Gestion des messages de succès/erreur
$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';
?>
<main class="main-content">
    <div class="container">
        <!-- Toolbar -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="header-title">Modifier une personne</h1>
                <p class="header-subtitle">Modifier les informations </p>
            </div>
            <div>
                <a href="personnes.php" class="btn btn-outline">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Retour
                </a>
            </div>
        </div>

        <!-- Messages -->
        <?php if (!empty($success)): ?>
            <div class="alert alert-success mb-4">
                <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger mb-4">
                <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div>
                    <?php
                    // si plusieurs erreurs concaténées avec | on les affiche proprement
                    $errors = explode('|', $error);
                    foreach ($errors as $err) {
                        if (trim($err) === '') continue;
                        echo '<p style="margin:0 0 6px 0;">' . htmlspecialchars($err) . '</p>';
                    }
                    ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Formulaire de modification -->
        <div class="card">
            <div class="card-body">
                <div class="form-container">
                    <!-- Le formulaire POST va vers process_update_person.php -->
                    <form method="POST" action="process_update_person.php" enctype="multipart/form-data" class="form-body" novalidate>
                        <input type="hidden" name="personne_id" value="<?php echo (int)$personne['id']; ?>">
                        <input type="hidden" name="csrf_token" value="<?php echo getCsrfToken(); ?>">

                        <!-- Section Photo de profil -->
                        <div class="form-group">
                            <label class="form-label">Photo de profil</label>
                            <div class="photo-upload-container">
                                <div class="photo-preview">
                                    <?php if (!empty($personne['photo']) && file_exists($personne['photo'])): ?>
                                        <img id="photo-preview" src="<?php echo htmlspecialchars($personne['photo']); ?>" alt="Photo actuelle" class="photo-img">
                                    <?php else: ?>
                                        <div id="photo-preview" class="photo-placeholder">
                                            <svg width="48" height="48" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                            </svg>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="photo-upload">
                                    <input type="file" id="photo" name="photo" accept="image/*" class="photo-input">
                                    <label for="photo" class="btn btn-outline photo-btn">
                                        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                        Changer la photo
                                    </label>
                                    <p class="photo-hint">Formats acceptés : JPG, PNG, GIF (max 2MB)</p>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="name">Nom complet</label>
                            <input id="name" type="text" name="name" value="<?php echo htmlspecialchars($personne['name']); ?>" placeholder="Ex: Marie Dubois" class="form-input" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="email">Email</label>
                            <input id="email" type="email" name="email" value="<?php echo htmlspecialchars($personne['email']); ?>" placeholder="exemple@email.com" class="form-input" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="phone">Téléphone</label>
                            <input id="phone" type="tel" name="phone" value="<?php echo htmlspecialchars($personne['phone']); ?>" placeholder="+243 9x xxx xxxx" class="form-input">
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="role">Rôle</label>
                            <input id="role" type="text" name="role" value="<?php echo htmlspecialchars($personne['role']); ?>" placeholder="Ex: Client, Fournisseur..." class="form-input" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="type_personne">Type</label>
                            <select id="type_personne" name="type_personne" class="form-select" required>
                                <option value="client" <?php echo ($personne['type_personne'] ?? 'client') === 'client' ? 'selected' : ''; ?>>Client</option>
                                <option value="fournisseur" <?php echo ($personne['type_personne'] ?? '') === 'fournisseur' ? 'selected' : ''; ?>>Fournisseur</option>
                                <option value="autre" <?php echo ($personne['type_personne'] ?? '') === 'autre' ? 'selected' : ''; ?>>Autre</option>
                            </select>
                        </div>

                        <div class="form-buttons">
                            <button type="submit" class="btn btn-primary">
                                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                                Enregistrer les modifications
                            </button>

                            <a href="personnes.php" class="btn btn-secondary">Annuler</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<?php
// injecte le contenu dans layout (assure-toi que layout.php utilise $content)
$content = ob_get_clean();
include 'layout.php';
?>

<script>
// Aperçu de la photo sélectionnée
document.getElementById('photo').addEventListener('change', function(event) {
    const file = event.target.files[0];
    const preview = document.getElementById('photo-preview');

    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.innerHTML = '<img src="' + e.target.result + '" alt="Aperçu" class="photo-img">';
        };
        reader.readAsDataURL(file);
    } else {
        // Remettre le placeholder ou l'image actuelle
        <?php if (!empty($personne['photo']) && file_exists($personne['photo'])): ?>
            preview.innerHTML = '<img src="<?php echo htmlspecialchars($personne['photo']); ?>" alt="Photo actuelle" class="photo-img">';
        <?php else: ?>
            preview.innerHTML = '<svg width="48" height="48" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>';
        <?php endif; ?>
    }
});
</script>

<style>
    /* Styles pour l'upload de photo */
    .photo-upload-container {
        display: flex;
        align-items: center;
        gap: 20px;
    }

    .photo-preview {
        width: 100px;
        height: 100px;
        border-radius: 50%;
        overflow: hidden;
        border: 3px solid var(--primary);
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--bg);
    }

    .photo-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .photo-placeholder {
        color: var(--muted);
    }

    .photo-upload {
        flex: 1;
    }

    .photo-input {
        display: none;
    }

    .photo-btn {
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 8px;
    }

    .photo-hint {
        font-size: 0.85rem;
        color: var(--muted);
        margin: 0;
    }

    /* Améliorations générales du design */
    .form-container {
        display: grid;
        grid-template-columns: 1fr;
        gap: 24px;
    }

    .form-group {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .form-label {
        font-weight: 600;
        color: black; /* Thème clair */
        font-size: 0.95rem;
    }

    .text-muted {
        color: #6b7280; /* Thème clair */
    }

    .card-title {
        color: black; /* Thème clair */
    }

    /* Mode sombre */
    @media (prefers-color-scheme: dark) {
        .form-label {
            color: var(--text-primary);
        }

        .text-muted {
            color:  var(--text-primary) !important;
        }

    }

    .form-input {
        padding: 12px 16px;
        border-radius: 8px;
        border: 2px solid var(--border-color);
        background: var(--bg-primary);
        transition: all 0.2s ease;
        font-size: 1rem;
        color: var(--text-primary);
    }

    .form-input:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        background:var(--bg-primary);
    }

    .form-buttons {
        display: flex;
        gap: 12px;
        justify-content: flex-end;
        margin-top: 32px;
        padding-top: 24px;
        border-top: 1px solid #e5e7eb;
    }

    .btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 0.95rem;
        padding: 12px 20px;
        border-radius: 8px;
        cursor: pointer;
        text-decoration: none;
        transition: all 0.2s ease;
        font-weight: 500;
    }

    .btn-primary {
        background: var(--primary);
        color: white;
        border: none;
    }

    .btn-primary:hover {
        background: var(--primary-dark);
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
    }

    .btn-outline {
        background: transparent;
        color: var(--primary);
        border: 2px solid var(--primary);
    }

    .btn-outline:hover {
        background: var(--primary);
        color: white;
    }

    .btn-secondary {
        background: #6b7280;
        color: white;
        border: none;
    }

    .btn-secondary:hover {
        background: #4b5563;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .photo-upload-container {
            flex-direction: column;
            text-align: center;
        }

        .form-buttons {
            flex-direction: column;
        }

        .btn {
            width: 100%;
            justify-content: center;
        }
    }
</style>
