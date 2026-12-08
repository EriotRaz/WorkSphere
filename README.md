# WorkSphere

Plateforme collaborative de communication d'entreprise.

## Stack

- PHP 7.4+ (vanilla, pas de framework)
- MySQL 5.7+ / MariaDB 10.2+ (InnoDB, utf8mb4)
- CSS vanilla (design system dans `style.css`)
- JavaScript vanilla (`js/form-handler.js`)

## Installation

1. Importer la base de données :
   ```bash
   mysql -u root -p < intranet_db_v2.sql
   ```

2. Configurer l'environnement :
   ```bash
   cp .env.example .env
   # Éditer .env avec vos paramètres DB
   ```

3. Placer les fichiers dans votre dossier web (XAMPP, Nginx, etc.)

4. Démarrer Apache et MySQL

5. Accéder à `http://localhost/worksphere/login.php`

## Comptes de démo

| Email | Rôle | Mot de passe |
|-------|------|-------------|
| admin@entreprise.mg | admin | password |
| laura@entreprise.mg | moderator | password |
| sary@entreprise.mg | user | password |
| marie@entreprise.mg | user | password |
| jean@entreprise.mg | user | password |
| amin@entreprise.mg | user | password |

## Structure

```
WorkSphere/
├── config.php              # Config centrale (env, DB, CSRF, rate limit, headers)
├── .env                    # Variables d'environnement (secrets)
├── .env.example            # Template .env
├── intranet_db_v2.sql      # Schéma base de données
├── style.css               # Design system (couleurs, spacing, composants)
├── css/
│   ├── app.css             # Layout index.php (sidebar, panels)
│   └── admin.css           # Styles page admin
├── js/
│   └── form-handler.js     # Double-submit, offline queue, validation client
├── img/
│   └── logo.svg            # Logo WorkSphere
├── templates/
│   ├── header.php          # HTML head + body opening + offline indicator
│   ├── footer.php          # Scripts + closing tags
│   ├── alert.php           # Composant alerte réutilisable
│   └── auth_guard.php      # Vérification auth centralisée
├── login.php               # Connexion
├── register.php            # Inscription
├── forgot_password.php     # Mot de passe oublié
├── reset_password.php      # Réinitialisation mot de passe
├── index.php               # Accueil (messages, équipes, événements)
├── profile.php             # Profil utilisateur
├── dashboard.php           # Tableau de bord
├── teams.php               # Gestion équipes
├── search.php              # Recherche globale
├── admin.php               # Administration (admin only)
├── actions.php             # Traitement des actions POST
├── logout.php              # Déconnexion
└── test.php                # Diagnostic (DEBUG_MODE ou DIAGNOSTIC_KEY)
```

## Pages

| Page | URL | Accès |
|------|-----|-------|
| Connexion | `/login.php` | Public |
| Inscription | `/register.php` | Public |
| Mot de passe oublié | `/forgot_password.php` | Public |
| Réinitialiser | `/reset_password.php` | Token |
| Accueil | `/index.php` | Connecté |
| Profil | `/profile.php` | Connecté |
| Tableau de bord | `/dashboard.php` | Connecté |
| Équipes | `/teams.php` | Connecté |
| Recherche | `/search.php` | Connecté |
| Admin | `/admin.php` | Admin |
| Diagnostic | `/test.php` | DEBUG_MODE |

## Sécurité

- Hachage bcrypt (`PASSWORD_DEFAULT`)
- Requêtes préparées (anti-SQL injection)
- Échappement HTML (anti-XSS)
- CSRF tokens sur tous les formulaires POST
- Rate limiting (login, register, forgot_password)
- Sessions sécurisées (HttpOnly, SameSite, rotation)
- Headers HTTP (CSP, HSTS, X-Frame-Options, etc.)
- Audit logs (`audit_logs` table)
- Compte admin principal protégé (non modifiable/supprimable)

## Design

- Palette : vert forêt `#1a6b54` + crème `#faf8f4`
- Logo SVG custom (sphère + nœuds orbitaux)
- Motion : fadeInUp au chargement, hover lift sur cards, press feedback sur boutons
- Responsive (mobile-first)
- `prefers-reduced-motion` respecté

## Robustesse réseau

- Double-submit prevention (WeakSet)
- File d'attente hors ligne (localStorage)
- Validation client en temps réel
- États de chargement sur boutons
- Toasts de notification
- Indicateur de déconnexion

## Diagnostic

```bash
# Via navigateur (DEBUG_MODE=true dans .env)
http://localhost/worksphere/test.php

# Ou avec token
http://localhost/worksphere/test.php?key=VOTRE_DIAGSITIC_KEY
```