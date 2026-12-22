# Kopilot

Application web de gestion de copropriété : immeubles, lots, appels de fonds, dépenses et paiements, avec un espace différent pour l'administrateur, le syndic et chaque copropriétaire.

Projet personnel de démonstration : le syndic, les immeubles et les personnes sont fictifs.

![Tableau de bord du syndic : copropriétaires, lots, dépenses et appels de fonds](docs/tableau-de-bord.jpg)

**Technologies :** PHP, MySQL ou MariaDB, PDO, Tailwind CSS. Sans framework PHP.

## Fonctionnalités

| Espace | Ce qu'il permet |
|---|---|
| Administrateur | Gérer les comptes, les rôles et le rattachement d'un compte à une fiche copropriétaire. Il a aussi accès aux pages du syndic. |
| Syndic | Gérer immeubles, lots et copropriétaires, répartir un appel de fonds, saisir dépenses et paiements, publier des documents, répondre aux réclamations. |
| Copropriétaire | Voir ses lots, ses appels de fonds et ses paiements, imprimer ses quittances, consulter les documents de son immeuble, envoyer une réclamation. |

## Installation

Il faut PHP 8 avec `pdo_mysql`, `mbstring` et `fileinfo`, et MySQL ou MariaDB. XAMPP fournit le tout. L'installation a été testée avec PHP 8.2 et MariaDB 10.4.

1. Récupérer le code :

   ```bash
   git clone https://github.com/Yazid0000/syndic_app.git
   cd syndic_app
   ```

2. Créer la base et ses données d'exemple, puis lancer la migration. L'ordre compte, et la migration ne se lance qu'une fois :

   ```bash
   mysql -u root --default-character-set=utf8mb4 < database.sql
   mysql -u root --default-character-set=utf8mb4 syndic_db < migration-utilisateurs-copro.sql
   ```

   Ces commandes sont prévues pour Bash. PowerShell n'accepte pas `<` : utiliser Git Bash, ou importer les deux fichiers dans phpMyAdmin.

3. Créer la configuration, puis y adapter l'utilisateur et le mot de passe MySQL si besoin :

   ```bash
   cp config/database.exemple.php config/database.php
   ```

4. Démarrer le serveur et ouvrir <http://localhost:8000> :

   ```bash
   php -S localhost:8000
   ```

### Comptes d'exemple

Le mot de passe est `password123` pour les trois. Ces comptes servent uniquement en local : il faut les supprimer avant toute mise en ligne.

| Rôle | Email |
|---|---|
| Administrateur | `admin@test.com` |
| Syndic | `syndic@test.com` |
| Copropriétaire | `proprio@test.com` |

## Choix techniques

**Répartir un appel de fonds.** Le syndic saisit un montant total pour un immeuble. L'application calcule la part de chaque copropriétaire selon ses tantièmes, puis crée tous les avis dans une seule transaction : si un enregistrement échoue, aucun avis n'est créé. Voir [`nouvel-appel.php`](nouvel-appel.php).

**Isoler les données.** Chaque page contrôle le rôle côté serveur. Pour une quittance, la requête SQL filtre aussi sur le copropriétaire connecté : changer l'identifiant dans l'adresse ne donne pas accès à celle d'un voisin. Voir [`includes/auth.php`](includes/auth.php) et [`proprietaire/recu.php`](proprietaire/recu.php).

**Protéger les accès.** Chaque formulaire qui modifie des données porte un jeton CSRF, vérifié par le serveur avant tout traitement. Les valeurs saisies passent par des requêtes préparées, les mots de passe sont hachés avec `password_hash` et l'identifiant de session change à la connexion.

**Contrôler les fichiers.** Le type réel d'une pièce jointe est vérifié, sa taille est limitée à 5 Mo et elle est enregistrée sous un nom aléatoire. Voir [`includes/documents.php`](includes/documents.php).

## Organisation du code

```text
admin/          gestion des comptes
proprietaire/   espace du copropriétaire et quittances
includes/       connexion, contrôle d'accès, fonctions et éléments communs
config/         modèle de configuration de la base
*.php           pages du syndic
database.sql    neuf tables et données d'exemple
```

## Limites et suite prévue

- La déconnexion est un simple lien, sans jeton CSRF : un autre site pourrait déconnecter un utilisateur, sans accéder à ses données.
- Chaque part d'un appel de fonds est arrondie au centime : la somme peut différer légèrement du montant total.
- Il n'y a pas encore de tests automatiques.
- Les paiements sont saisis par le syndic, sans paiement en ligne.
- Tailwind CSS est chargé depuis son CDN, ce qui convient à une démonstration mais pas à une mise en production.
