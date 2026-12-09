# Plateforme de suivi de jeux & succès

> **Note :** Ce dépôt est un **projet universitaire** réalisé avec **Symfony** (basé sur le template [Symfony Docker](https://github.com/dunglas/symfony-docker)).

## Présentation du projet

Application web permettant aux joueurs de centraliser leur bibliothèque de jeux, de suivre leurs succès (trophées/achievements) et de visualiser leur progression en temps réel, avec un système de contribution communautaire et de modération.

### Fonctionnalités principales

- **Authentification & Profil** : inscription, connexion et gestion des rôles (`Utilisateur` et `Administrateur`).
- **Bibliothèque personnelle** : consultation du catalogue global des jeux validés, ajout et retrait de jeux dans sa collection.
- **Suivi des succès & Complétion** : fiche détaillée par jeu, validation des succès avec horodatage (`unlocked_at`) et barre de complétion dynamique.
- **Contribution communautaire** : soumission de propositions de nouveaux jeux (titre, description et lien de référence) soumises au vote avec suivi du statut (`En attente`, `Validé`, `Refusé`).
- **Back-office & Modération** : espace d'administration (EasyAdmin) pour valider, modifier ou rejeter les propositions de la communauté.
- **Recherche** : barre de recherche sur le titre des jeux du catalogue.

Pour plus de détails sur les spécifications et la base de données, voir [MVP-NTH.md](MVP-NTH.md) et [SchemaBDD.md](SchemaBDD.md).

## Démarrage rapide (Docker)

1. Installer [Docker Compose](https://docs.docker.com/compose/install/) (v2.10+).
2. Construire les images :
   ```bash
   docker compose build --pull --no-cache
   ```
3. Démarrer les conteneurs (les migrations Doctrine sont exécutées automatiquement au démarrage par `frankenphp/docker-entrypoint.sh`) :
   ```bash
   docker compose up --wait
   ```
4. *(Optionnel)* Charger les fixtures de démonstration dans le conteneur `php` :
   ```bash
   docker compose exec php bin/console doctrine:fixtures:load
   ```
5. Ouvrir `https://localhost` dans votre navigateur (et accepter le certificat TLS auto-signé).
6. Pour arrêter les conteneurs :
   ```bash
   docker compose down --remove-orphans
   ```

> **Production :** ne jamais réutiliser les valeurs de développement de `.env.dev` en production. Définir un `APP_SECRET` aléatoire propre au serveur ainsi que des identifiants MySQL et Mercure dédiés via les variables d'environnement de l'hôte (ou un fichier `.env.local` non versionné).

## Fixtures & Comptes de test

Le projet inclut des fixtures Doctrine (`src/DataFixtures/`) permettant de peupler la base de données avec des utilisateurs, un catalogue de jeux et leurs succès, des bibliothèques personnelles ainsi que des demandes d'ajout de jeux (`UserFixtures`, `GameFixtures`, `LibraryFixtures`, `GameRequestFixtures`).

Pour charger les fixtures :

```bash
docker compose exec php bin/console doctrine:fixtures:load
```

### Compte administrateur

| Rôle | Email | Mot de passe |
| --- | --- | --- |
| Administrateur (`ROLE_ADMIN`) | `admin@trophytracker.test` | `Admin123!` |

Des comptes joueurs de test (`ROLE_USER`) sont également créés (ex. `player1@trophytracker.test`, `player2@trophytracker.test`, `player3@trophytracker.test` avec le mot de passe `Password123!`).

## Commandes utiles

Toutes les commandes PHP, Symfony et Composer doivent être exécutées dans le conteneur `php` :

```bash
docker compose exec php bin/console <commande>
docker compose exec php composer <commande>
```

## Documentation Symfony Docker

La documentation technique de l'environnement Docker d'origine reste disponible dans le dossier [docs/](docs/) :

- [Options disponibles](docs/options.md)
- [Services supplémentaires](docs/extra-services.md)
- [Débogage avec Xdebug](docs/xdebug.md)
- [Certificats TLS](docs/tls.md)
- [Dépannage](docs/troubleshooting.md)

## Licence & Crédits

- Base technique : [Symfony Docker](https://github.com/dunglas/symfony-docker) sous licence MIT, créé par [Kévin Dunglas](https://dunglas.dev), co-maintenu par [Maxime Helias](https://twitter.com/maxhelias) et sponsorisé par [Les-Tilleuls.coop](https://les-tilleuls.coop).
