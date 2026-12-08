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



- Hachage bcrypt (`PASSWORD_DEFAULT`)
- Requêtes préparées (anti-SQL injection)
- Échappement HTML (anti-XSS)
- CSRF tokens sur tous les formulaires POST
- Rate limiting (login, register, forgot_password)
- Sessions sécurisées (HttpOnly, SameSite, rotation)
- Headers HTTP (CSP, HSTS, X-Frame-Options, etc.)
- Audit logs (`audit_logs` table)
- Compte admin principal protégé (non modifiable/supprimable)

```bash
# Via navigateur (DEBUG_MODE=true dans .env)
http://localhost/worksphere/test.php

# Ou avec token
http://localhost/worksphere/test.php?key=VOTRE_DIAGSITIC_KEY
```
