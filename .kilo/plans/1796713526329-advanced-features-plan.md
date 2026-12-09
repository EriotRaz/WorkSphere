# Plan: Fonctionnalités avancées WorkSphere

## Objectif
Implémenter la sélection demandée :
- Notifications temps réel (polling)
- Chat privé entre utilisateurs
- Annonces épinglées par l'admin
- RSVP visuel avec compteur
- Calendrier partagé (mois/semaine)
- Tags et catégories pour messages et documents

## Décisions
- Temps réel via polling toutes les 15s (pas de WebSocket, compatible XAMPP).
- Chat privé stocké dans une table `private_messages` (expéditeur, destinataire, contenu, lu, date).
- Annonces épinglées via colonne `is_pinned` sur `messages` (admin uniquement).
- RSVP réutilise `event_rsvp` existant ; ajouter compteurs par statut.
- Calendrier basé sur les événements existants avec vue mois/semaine en PHP/JS.
- Tags via table `tags` + pivot `message_tags` et `document_tags`.

## Schéma DB (migrations)
- messages: ajouter `is_pinned BOOLEAN DEFAULT FALSE`.
- private_messages(id, sender_id, recipient_id, content, is_read, created_at).
- tags(id, name, color, created_by, created_at).
- message_tags(message_id, tag_id).
- document_tags(document_id, tag_id).

## Tâches
1. Migrations SQL + mise à jour `intranet_db_v2.sql`.
2. Notifications :
   - endpoint `notifications.php` (JSON) pour récupérer non lues et marquer lues.
   - badge dans header + polling JS.
   - création de notifications lors des actions (message, chat, événement, document).
3. Chat privé :
   - page `chat.php` avec liste conversations + fil.
   - actions `send_private_message`, `mark_chat_read`.
   - notifications associées.
4. Annonces épinglées :
   - action admin `toggle_pin_message`.
   - affichage en tête de la liste des messages.
5. RSVP visuel :
   - boutons Oui/Non/Peut-être sur chaque événement.
   - compteurs par statut affichés.
6. Calendrier :
   - page `calendar.php` avec vue mois/semaine et navigation.
7. Tags :
   - CRUD tags (admin/moderator).
   - liaison aux messages/documents lors de création.
   - filtre par tag dans search/index.

## Risques
- Polling peut augmenter la charge DB ; limiter à 15s et index sur `created_at`/`is_read`.
- Chat privé : éviter les doublons de conversations ; indexer sender/recipient.
- Permissions : respecter rôles existants.

## Validation
- php -l sur tous les fichiers modifiés.
- Test manuel : notification après message, chat entre deux comptes, pin admin, RSVP compteurs, calendrier, tags.

## Hors scope
- WebSocket temps réel.
- Upload d'images dans le chat.
