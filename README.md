# 📺 Bambey Sérère TV

Site web officiel de Bambey Sérère TV — La chaîne culturelle de la communauté Sérère.

---

## 🚀 Mise en ligne (workflow GitHub)

### 1. Cloner le projet

```bash
git clone https://github.com/TON_PSEUDO/bambey-serere-tv.git
cd bambey-serere-tv
```

### 2. Configurer la base de données

```bash
cp config/database.example.php config/database.php
```

Puis éditer `config/database.php` avec tes vraies informations.

### 3. Importer la base de données

```sql
mysql -u root -p < database.sql
```

### 4. Initialiser le mot de passe admin

```
https://ton-site.com/setup.php?cle=BAMBEY2024_SETUP
```

⚠️ Supprimer `setup.php` après usage !

---

## 🔄 Ajouter une nouvelle fonctionnalité

```bash
# 1. Modifier le code
# 2. Tester en local
git add .
git commit -m "Ajout : description de la fonctionnalité"
git push
# 3. Le site se met à jour automatiquement (si déploiement auto configuré)
```

---

## 📁 Structure du projet

```
bambey-serere-tv/
├── admin/
│   ├── login.php          → Connexion admin
│   ├── dashboard.php      → Tableau de bord
│   ├── videos.php         → Gestion vidéos
│   ├── actualites.php     → Gestion actualités
│   ├── evenements.php     → Gestion événements
│   └── messages.php       → Messages de contact
├── assets/
│   ├── css/style.css      → Styles globaux
│   └── images/            → Images (logo, miniatures)
├── config/
│   ├── database.php       → ⚠️ NON sur GitHub (dans .gitignore)
│   └── database.example.php → Modèle de configuration
├── includes/
│   └── auth.php           → Protection pages admin
├── public/
│   ├── index.php          → Accueil
│   ├── videos.php         → Vidéos publiques
│   ├── actualites.php     → Actualités
│   ├── evenements.php     → Événements
│   ├── about.php          → À propos
│   └── contact.php        → Contact
├── uploads/               → Fichiers uploadés (dans .gitignore)
├── database.sql           → ⚠️ NON sur GitHub (dans .gitignore)
└── .htaccess              → Sécurité Apache
```

---

## 🛠️ Technologies

- **PHP 8+** — Backend
- **MySQL / MariaDB** — Base de données
- **Bootstrap 5.3** — Interface
- **Bootstrap Icons** — Icônes
- **YouTube API** — Lecteur vidéo

---

## 🔐 Connexion Admin

- URL : `/admin/login.php`
- Email : `admin@bambeyserere.tv`
- Mot de passe par défaut : `password` *(à changer !)*

---

## 📋 Prochaines fonctionnalités prévues

- [ ] Recherche globale sur le site
- [ ] Système de commentaires sur les vidéos
- [ ] Newsletter par email
- [ ] Statistiques de visites dans le dashboard
- [ ] Application mobile (PWA)
- [ ] Multilangue (Français / Sérère)

