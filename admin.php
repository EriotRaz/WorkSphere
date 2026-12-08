<?php
require_once 'config.php';

$requireRole = 'admin';
require 'templates/auth_guard.php';

$db = Database::getInstance();

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sub_action = $_POST['sub_action'] ?? '';
    
    // Ajouter un utilisateur
    if ($sub_action === 'add_user') {
        $username = trim($_POST['username'] ?? '');
        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'user';
        
        $allowed_roles = ['user', 'moderator', 'admin'];
        
        if (strtolower($username) === 'admin') {
            $error = "Ce nom d'utilisateur n'est pas disponible.";
        } elseif (empty($username) || empty($full_name) || empty($email) || empty($password)) {
            $error = 'Tous les champs sont requis.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "L'adresse email n'est pas valide.";
        } elseif (mb_strlen($username) < 3 || mb_strlen($username) > 50) {
            $error = "Le nom d'utilisateur doit faire entre 3 et 50 caractères.";
        } elseif (mb_strlen($full_name) < 2 || mb_strlen($full_name) > 100) {
            $error = "Le nom complet doit faire entre 2 et 100 caractères.";
        } elseif (mb_strlen($password) < 8) {
            $error = 'Le mot de passe doit contenir au moins 8 caractères.';
        } elseif (!in_array($role, $allowed_roles, true)) {
            $error = 'Rôle invalide.';
        } else {
            $stmt = $db->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
            $stmt->execute([$email, $username]);
            if ($stmt->fetch()) {
                $error = 'Un compte existe déjà avec cet email ou ce nom d\'utilisateur.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("INSERT INTO users (username, email, password, full_name, avatar, role, created_at) VALUES (?, ?, ?, ?, NULL, ?, NOW())");
                $stmt->execute([$username, $email, $hash, $full_name, $role]);
                
                $success = "Utilisateur créé.";
                audit_log('ADMIN_USER_CREATE', "User créé: $email rôle: $role");
            }
        }
    }
    
    // Modifier un utilisateur
    if ($sub_action === 'edit_user') {
        $id = intval($_POST['id'] ?? 0);
        $username = trim($_POST['username'] ?? '');
        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'user';
        
        if ($id === 1) {
            $error = "Le compte principal ne peut pas être modifié.";
        } elseif (empty($username) || empty($full_name) || empty($email)) {
            $error = 'Tous les champs sont requis.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "L'adresse email n'est pas valide.";
        } else {
            if (!empty($password)) {
                if (mb_strlen($password) < 8) {
                    $error = 'Le mot de passe doit contenir au moins 8 caractères.';
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $db->prepare("UPDATE users SET username = ?, full_name = ?, email = ?, password = ?, role = ? WHERE id = ?");
                    $stmt->execute([$username, $full_name, $email, $hash, $role, $id]);
                }
            } else {
                $stmt = $db->prepare("UPDATE users SET username = ?, full_name = ?, email = ?, role = ? WHERE id = ?");
                $stmt->execute([$username, $full_name, $email, $role, $id]);
            }
            
            if (empty($error)) {
                $success = "Utilisateur modifié.";
                audit_log('ADMIN_USER_EDIT', "User #$id modifié: $username rôle: $role");
            }
        }
    }
    
    // Supprimer un utilisateur
    if ($sub_action === 'delete_user') {
        $id = intval($_POST['id'] ?? 0);
        
        if ($id === 1) {
            $error = "Le compte principal ne peut pas être supprimé.";
        } elseif ($id === $_SESSION['user_id']) {
            $error = "Vous ne pouvez pas supprimer votre propre compte.";
        } else {
            $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$id]);
            $success = "Utilisateur supprimé.";
            audit_log('ADMIN_USER_DELETE', "User #$id supprimé");
        }
    }
}

// Récupérer la liste des utilisateurs
$users = $db->query('SELECT id, username, full_name, email, role, is_online, created_at FROM users ORDER BY created_at DESC')->fetchAll();

$pageTitle = 'Administration';
$inlineCss = '<link rel="stylesheet" href="css/admin.css">';
require 'templates/header.php';

?>
    <div class="container">
        <div class="header">
            <h1> Administration</h1>
            <a href="index.php" class="btn btn-ghost">← Retour à l'accueil</a>
        </div>
        
        <?php if ($error): ?><div class="alert alert-error"><?= escape($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?= escape($success) ?></div><?php endif; ?>
        
        <!-- Ajouter utilisateur -->
        <div class="section">
            <h2 class="section-title"> Nouvel utilisateur</h2>
            <form method="POST" class="add-form">
                <?= csrf_field() ?>
                <input type="hidden" name="sub_action" value="add_user">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="username">Identifiant *</label>
                        <input type="text" id="username" name="username" required minlength="3" maxlength="50" autocomplete="username" placeholder="prenom.nom">
                    </div>
                    <div class="form-group">
                        <label for="full_name">Nom complet *</label>
                        <input type="text" id="full_name" name="full_name" required minlength="2" maxlength="100" autocomplete="name" placeholder="Prénom Nom">
                    </div>
                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" required autocomplete="email" placeholder="user@entreprise.com">
                    </div>
                    <div class="form-group">
                        <label for="password">Mot de passe *</label>
                        <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password" placeholder="••••••••">
                    </div>
                    <div class="form-group">
                        <label for="role">Rôle</label>
                        <select id="role" name="role">
                            <option value="user">Utilisateur</option>
                            <option value="moderator">Modérateur</option>
                            <option value="admin">Administrateur</option>
                        </select>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary">Créer le compte</button>
            </form>
        </div>
        
        <!-- Liste utilisateurs -->
        <div class="section">
            <h2 class="section-title"> Utilisateurs (<?= count($users) ?>)</h2>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Identifiant</th>
                            <th>Nom complet</th>
                            <th>Email</th>
                            <th>Rôle</th>
                            <th>Statut</th>
                            <th>Inscrit le</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                        <tr>
                            <td><?= (int)$u['id'] ?></td>
                            <td><?= escape($u['username']) ?></td>
                            <td><?= escape($u['full_name']) ?></td>
                            <td><?= escape($u['email']) ?></td>
                            <td>
                                <span class="badge badge-<?= escape($u['role']) ?>">
                                    <?= escape(ucfirst($u['role'])) ?>
                                </span>
                            </td>
                            <td>
                                <span class="<?= $u['is_online'] ? 'status-online' : 'status-offline' ?>">
                                    <?= $u['is_online'] ? ' En ligne' : ' Hors ligne' ?>
                                </span>
                            </td>
                            <td><?= date('d/m/Y H:i', strtotime($u['created_at'])) ?></td>
                            <td>
                                <div class="actions">
                                    <?php if ((int)$u['id'] !== 1): ?>
                                    <button type="button" class="btn btn-sm btn-ghost" onclick="toggleEdit(<?= (int)$u['id'] ?>)">Modifier</button>
                                    <form method="POST" style="display:inline" onsubmit="return confirm('Supprimer cet utilisateur ? Cette action est définitive.');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="sub_action" value="delete_user">
                                        <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Supprimer</button>
                                    </form>
                                    <?php else: ?>
                                    <span class="badge badge-user" style="cursor:default" title="Compte protégé">Protégé</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        
                        <!-- Ligne d'édition (cachée par défaut) -->
                        <?php if ((int)$u['id'] !== 1): ?>
                        <tr id="edit-<?= (int)$u['id'] ?>" class="edit-row">
                            <td colspan="8">
                                <form method="POST" class="edit-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="sub_action" value="edit_user">
                                    <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                    
                                    <input type="text" name="username" value="<?= escape($u['username']) ?>" required minlength="3" maxlength="50" placeholder="Identifiant">
                                    <input type="text" name="full_name" value="<?= escape($u['full_name']) ?>" required minlength="2" maxlength="100" placeholder="Nom complet">
                                    <input type="email" name="email" value="<?= escape($u['email']) ?>" required placeholder="Email">
                                    <input type="password" name="password" placeholder="Nouveau mot de passe (laisser vide pour ne pas changer)" minlength="8" autocomplete="new-password">
                                    
                                    <select name="role">
                                        <option value="user" <?= $u['role'] === 'user' ? 'selected' : '' ?>>Utilisateur</option>
                                        <option value="moderator" <?= $u['role'] === 'moderator' ? 'selected' : '' ?>>Modérateur</option>
                                        <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Administrateur</option>
                                    </select>
                                    
                                    <button type="submit" class="btn btn-primary btn-sm">Enregistrer</button>
                                    <button type="button" class="btn btn-ghost btn-sm" onclick="toggleEdit(<?= (int)$u['id'] ?>)">Annuler</button>
                                </form>
                            </td>
                        </tr>
                        <?php endif; ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <script>
        function toggleEdit(id) {
            const row = document.getElementById('edit-' + id);
            if (row) {
                row.classList.toggle('open');
            }
        }
        
        // Fermer autres lignes d'édition quand on en ouvre une
        document.querySelectorAll('.btn-ghost').forEach(btn => {
            btn.addEventListener('click', function() {
                const onclick = this.getAttribute('onclick');
                if (onclick && onclick.includes('toggleEdit')) {
                    const match = onclick.match(/toggleEdit\((\d+)\)/);
                    if (match) {
                        const currentId = match[1];
                        document.querySelectorAll('.edit-row.open').forEach(r => {
                            if (r.id !== 'edit-' + currentId) r.classList.remove('open');
                        });
                    }
                }
            });
        });
    </script>
<?php require 'templates/footer.php'; ?>
