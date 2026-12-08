#!/bin/bash
# WorkSphere - Script d'installation
# Usage: bash install.sh

set -e

echo "================================"
echo "   WorkSphere - Installation"
echo "================================"
echo ""

# Vérifier MySQL
echo "🔍 Vérification MySQL..."
if ! command -v mysql &> /dev/null; then
    echo "❌ MySQL non trouvé. Installez MySQL/MariaDB d'abord."
    exit 1
fi
echo "✅ MySQL présent"

# Vérifier PHP
echo "🔍 Vérification PHP..."
if ! command -v php &> /dev/null; then
    echo "❌ PHP non trouvé. Installez PHP 7.4+ d'abord."
    exit 1
fi
PHP_VERSION=$(php -r 'echo PHP_VERSION;')
echo "✅ PHP $PHP_VERSION"

# Vérifier extensions PHP
echo "🔍 Vérification extensions PHP..."
for ext in pdo_mysql session json filter; do
    if ! php -m | grep -q "$ext"; then
        echo "⚠️ Extension $ext manquante"
    fi
done
echo "✅ Extensions vérifiées"

# Créer les dossiers nécessaires
echo ""
echo "📁 Création des dossiers..."
mkdir -p logs uploads
touch logs/.gitkeep uploads/.gitkeep
echo "✅ Dossiers logs/ et uploads/ prêts"

# Configuration .env
echo ""
echo "⚙️ Configuration .env..."
if [ ! -f .env ]; then
    cp .env.example .env
    echo "✅ .env créé depuis .env.example"
    echo "⚠️ Éditez .env avec vos paramètres DB avant de continuer."
else
    echo "✅ .env déjà existant"
fi

# Demander les paramètres DB
echo ""
echo "📝 Configuration base de données..."
echo "Entrez l'utilisateur MySQL (par défaut: root):"
read -p "> " MYSQL_USER
MYSQL_USER=${MYSQL_USER:-root}

echo "Entrez le mot de passe MySQL:"
read -sp "> " MYSQL_PASS
echo ""

DB_NAME=$(grep "^DB_NAME=" .env | cut -d '=' -f2)
DB_NAME=${DB_NAME:-intranet_entreprise}

# Importer la BD
echo ""
echo "⏳ Importation de intranet_db_v2.sql..."
mysql -u "$MYSQL_USER" -p"$MYSQL_PASS" -e "CREATE DATABASE IF NOT EXISTS \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u "$MYSQL_USER" -p"$MYSQL_PASS" "$DB_NAME" < intranet_db_v2.sql

if [ $? -eq 0 ]; then
    echo "✅ Base de données créée avec succès"
else
    echo "❌ Erreur lors de l'import de la base de données"
    exit 1
fi

# Mettre à jour .env avec les paramètres
sed -i "s/^DB_USER=.*/DB_USER=$MYSQL_USER/" .env
sed -i "s/^DB_PASS=.*/DB_PASS=$MYSQL_PASS/" .env
echo "✅ .env mis à jour avec les paramètres DB"

# Afficher les infos finales
echo ""
echo "================================"
echo "   Installation complète! ✅"
echo "================================"
echo ""
echo "📌 Prochaines étapes:"
echo ""
echo "1. Vérifier .env :"
echo "   - DB_HOST: localhost"
echo "   - DB_NAME: $DB_NAME"
echo "   - DB_USER: $MYSQL_USER"
echo "   - BASE_URL: http://localhost/worksphere"
echo ""
echo "2. Placer les fichiers dans votre dossier web :"
echo "   Windows XAMPP: C:\\xampp\\htdocs\\worksphere\\"
echo "   Linux:         /var/www/html/worksphere"
echo "   macOS MAMP:    /Applications/MAMP/htdocs/worksphere"
echo ""
echo "3. Démarrer Apache et MySQL"
echo ""
echo "4. Accéder à :"
echo "   http://localhost/worksphere/test.php (diagnostic)"
echo "   http://localhost/worksphere/login.php (accès)"
echo ""
echo "5. Comptes de démo :"
echo "   admin@entreprise.mg | password (admin)"
echo "   sary@entreprise.mg  | password (user)"
echo ""