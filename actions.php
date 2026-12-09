<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('/login.php');
}

// CSRF protection pour toutes les actions POST
csrf_require();

$db = Database::getInstance();
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'] ?? 'user';

$action = $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'add_message':
            $content = trim($_POST['content'] ?? '');
            if (!empty($content)) {
                $stmt = $db->prepare("INSERT INTO messages (user_id, content) VALUES (?, ?)");
                $stmt->execute([$user_id, $content]);
                // notification pour tous les utilisateurs connectés
                $usersStmt = $db->query("SELECT id FROM users WHERE id != " . (int)$user_id);
                foreach ($usersStmt->fetchAll() as $u) {
                    $n = $db->prepare("INSERT INTO notifications (user_id, type, message, reference_id) VALUES (?, 'message', ?, ?)");
                    $n->execute([$u['id'], 'Nouveau message publié', $db->lastInsertId()]);
                }
                $_SESSION['success'] = 'Message publié.';
                audit_log('MESSAGE_CREATE', "Message créé (longueur: " . mb_strlen($content) . ")");
            }
            break;
        
        case 'edit_message':
            $message_id = intval($_POST['message_id'] ?? 0);
            $content = trim($_POST['content'] ?? '');
            
            $stmt = $db->prepare("SELECT user_id FROM messages WHERE id = ?");
            $stmt->execute([$message_id]);
            $msg = $stmt->fetch();
            
            if ($msg && ($msg['user_id'] === $user_id || $user_role === 'admin')) {
                $stmt = $db->prepare("UPDATE messages SET content = ?, edited_at = NOW() WHERE id = ?");
                $stmt->execute([$content, $message_id]);
                $_SESSION['success'] = 'Message modifié.';
                audit_log('MESSAGE_EDIT', "Message #$message_id modifié");
            } else {
                $_SESSION['error'] = 'Vous ne pouvez pas modifier ce message.';
            }
            break;
        
        case 'delete_message':
            $message_id = intval($_POST['message_id'] ?? 0);
            
            $stmt = $db->prepare("SELECT user_id FROM messages WHERE id = ?");
            $stmt->execute([$message_id]);
            $msg = $stmt->fetch();
            
            if ($msg && ($msg['user_id'] === $user_id || $user_role === 'admin')) {
                $stmt = $db->prepare("DELETE FROM messages WHERE id = ?");
                $stmt->execute([$message_id]);
                $_SESSION['success'] = 'Message supprimé.';
                audit_log('MESSAGE_DELETE', "Message #$message_id supprimé");
            } else {
                $_SESSION['error'] = 'Vous ne pouvez pas supprimer ce message.';
            }
            break;
            
        case 'add_team':
            $name = trim($_POST['name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            if (!empty($name)) {
                $stmt = $db->prepare("INSERT INTO teams (name, description, created_by) VALUES (?, ?, ?)");
                $stmt->execute([$name, $description, $user_id]);
                $_SESSION['success'] = 'Équipe créée.';
                audit_log('TEAM_CREATE', "Équipe créée: $name");
            }
            break;
        
        case 'delete_team':
            $team_id = intval($_POST['team_id'] ?? 0);
            
            $stmt = $db->prepare("SELECT created_by FROM teams WHERE id = ?");
            $stmt->execute([$team_id]);
            $team = $stmt->fetch();
            
            if ($team && ($team['created_by'] === $user_id || $user_role === 'admin')) {
                $stmt = $db->prepare("DELETE FROM teams WHERE id = ?");
                $stmt->execute([$team_id]);
                $_SESSION['success'] = 'Équipe supprimée.';
                audit_log('TEAM_DELETE', "Équipe #$team_id supprimée");
            } else {
                $_SESSION['error'] = 'Vous ne pouvez pas supprimer cette équipe.';
            }
            break;
            
        case 'add_event':
            $title = trim($_POST['title'] ?? '');
            $event_date = $_POST['event_date'] ?? '';
            $event_time = $_POST['event_time'] ?? '00:00:00';
            $location = trim($_POST['location'] ?? '');
            $description = trim($_POST['description'] ?? '');
            
            if (!empty($title) && !empty($event_date)) {
                $stmt = $db->prepare("INSERT INTO events (title, description, event_date, event_time, location, created_by) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$title, $description, $event_date, $event_time, $location, $user_id]);
                $_SESSION['success'] = 'Événement ajouté.';
                audit_log('EVENT_CREATE', "Événement créé: $title");
            }
            break;
        
        case 'rsvp_event':
            $event_id = intval($_POST['event_id'] ?? 0);
            $status = $_POST['status'] ?? 'pending';
            $allowed_status = ['yes', 'no', 'maybe'];
            
            if (!in_array($status, $allowed_status, true)) {
                $_SESSION['error'] = 'Choix invalide.';
                break;
            }
            
            $stmt = $db->prepare("SELECT id FROM event_rsvp WHERE event_id = ? AND user_id = ?");
            $stmt->execute([$event_id, $user_id]);
            
            if ($stmt->fetch()) {
                $stmt = $db->prepare("UPDATE event_rsvp SET status = ? WHERE event_id = ? AND user_id = ?");
                $stmt->execute([$status, $event_id, $user_id]);
            } else {
                $stmt = $db->prepare("INSERT INTO event_rsvp (event_id, user_id, status) VALUES (?, ?, ?)");
                $stmt->execute([$event_id, $user_id, $status]);
            }
            $_SESSION['success'] = 'Votre réponse a été enregistrée.';
            audit_log('EVENT_RSVP', "RSVP event #$event_id: $status");
            break;
        
        case 'upload_document':
            if (!isset($_FILES['document']) || $_FILES['document']['error'] !== UPLOAD_ERR_OK) {
                $_SESSION['error'] = 'Fichier manquant ou erreur d\'upload.';
                break;
            }
            $file = $_FILES['document'];
            $allowed = explode(',', env('ALLOWED_FILE_TYPES', 'jpg,jpeg,png,gif,pdf,doc,docx'));
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed, true)) {
                $_SESSION['error'] = 'Type de fichier non autorisé.';
                break;
            }
            if ($file['size'] > MAX_UPLOAD_SIZE) {
                $_SESSION['error'] = 'Fichier trop volumineux.';
                break;
            }
            $uploadDir = UPLOAD_DIR;
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            $safeName = bin2hex(random_bytes(8)) . '.' . $ext;
            $target = $uploadDir . '/' . $safeName;
            if (move_uploaded_file($file['tmp_name'], $target)) {
                $stmt = $db->prepare("INSERT INTO documents (user_id, filename, original_name, mime_type, size) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$user_id, $safeName, $file['name'], $file['type'], $file['size']]);
                $_SESSION['success'] = 'Document téléversé.';
                audit_log('DOCUMENT_UPLOAD', "Document: {$file['name']}");
            } else {
                $_SESSION['error'] = 'Échec du téléversement.';
            }
            break;

        case 'delete_document':
            $doc_id = intval($_POST['doc_id'] ?? 0);
            $stmt = $db->prepare("SELECT user_id, filename FROM documents WHERE id = ?");
            $stmt->execute([$doc_id]);
            $doc = $stmt->fetch();
            if ($doc && ($doc['user_id'] === $user_id || $user_role === 'admin')) {
                $path = UPLOAD_DIR . '/' . $doc['filename'];
                if (is_file($path)) @unlink($path);
                $stmt = $db->prepare("DELETE FROM documents WHERE id = ?");
                $stmt->execute([$doc_id]);
                $_SESSION['success'] = 'Document supprimé.';
                audit_log('DOCUMENT_DELETE', "Document #$doc_id supprimé");
            } else {
                $_SESSION['error'] = 'Vous ne pouvez pas supprimer ce document.';
            }
            break;

        case 'upload_avatar':
            if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
                $_SESSION['error'] = 'Fichier manquant ou erreur.';
                break;
            }
            $file = $_FILES['avatar'];
            $allowed = ['jpg','jpeg','png','gif'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed, true)) {
                $_SESSION['error'] = 'Type d\'image non autorisé.';
                break;
            }
            if ($file['size'] > 2097152) {
                $_SESSION['error'] = 'Image trop volumineuse (max 2 Mo).';
                break;
            }
            $dir = 'uploads/avatars';
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $safe = bin2hex(random_bytes(8)) . '.' . $ext;
            $target = $dir . '/' . $safe;
            if (move_uploaded_file($file['tmp_name'], $target)) {
                $stmt = $db->prepare("UPDATE users SET avatar = ? WHERE id = ?");
                $stmt->execute([$target, $user_id]);
                $_SESSION['success'] = 'Avatar mis à jour.';
                audit_log('AVATAR_UPDATE', 'Avatar changé');
            } else {
                $_SESSION['error'] = 'Échec du téléversement.';
            }
            break;

        case 'delete_event':
            $event_id = intval($_POST['event_id'] ?? 0);
            $stmt = $db->prepare("SELECT created_by FROM events WHERE id = ?");
            $stmt->execute([$event_id]);
            $ev = $stmt->fetch();
            if ($ev && ($ev['created_by'] === $user_id || $user_role === 'admin')) {
                $stmt = $db->prepare("DELETE FROM events WHERE id = ?");
                $stmt->execute([$event_id]);
                $_SESSION['success'] = 'Événement supprimé.';
                audit_log('EVENT_DELETE', "Event #$event_id supprimé");
            } else {
                $_SESSION['error'] = 'Vous ne pouvez pas supprimer cet événement.';
            }
            break;

        case 'toggle_pin_message':
            if ($user_role !== 'admin') { $_SESSION['error'] = 'Accès refusé.'; break; }
            $message_id = intval($_POST['message_id'] ?? 0);
            $stmt = $db->prepare("UPDATE messages SET is_pinned = NOT is_pinned WHERE id = ?");
            $stmt->execute([$message_id]);
            $_SESSION['success'] = 'Annonce mise à jour.';
            audit_log('MESSAGE_PIN', "Message #$message_id pin toggled");
            break;

        case 'send_private_message':
            $recipient_id = intval($_POST['recipient_id'] ?? 0);
            $content = trim($_POST['content'] ?? '');
            if ($recipient_id && $content) {
                $stmt = $db->prepare("INSERT INTO private_messages (sender_id, recipient_id, content) VALUES (?, ?, ?)");
                $stmt->execute([$user_id, $recipient_id, $content]);
                $n = $db->prepare("INSERT INTO notifications (user_id, type, message, reference_id) VALUES (?, 'chat', ?, ?)");
                $n->execute([$recipient_id, 'Nouveau message privé', $user_id]);
                $_SESSION['success'] = 'Message envoyé.';
            }
            break;

        case 'create_tag':
            if ($user_role !== 'admin' && $user_role !== 'moderator') { $_SESSION['error'] = 'Accès refusé.'; break; }
            $name = trim($_POST['name'] ?? '');
            $color = trim($_POST['color'] ?? '#1a6b54');
            if ($name) {
                $stmt = $db->prepare("INSERT INTO tags (name, color, created_by) VALUES (?, ?, ?)");
                $stmt->execute([$name, $color, $user_id]);
                $_SESSION['success'] = 'Tag créé.';
            }
            break;

        default:
            $_SESSION['error'] = 'Action inconnue.';
    }
} catch (PDOException $e) {
    log_event('ERROR', 'Action DB error', ['action' => $action, 'error' => $e->getMessage()]);
    $_SESSION['error'] = 'Une erreur est survenue. Veuillez réessayer.';
}

redirect('/index.php');