# Règles de Développement du Projet

## 1. Exécution des Commandes dans le Conteneur Docker

- **Toujours exécuter les commandes PHP / Symfony / Composer à l'intérieur du conteneur Docker** (service `php`).
- Ne jamais exécuter `php`, `composer` ou `bin/console` directement sur la machine hôte.
- Utiliser la syntaxe :
  ```bash
  docker compose exec php <commande>
  ```
  Exemples :
  - `docker compose exec php bin/console <commande>`
  - `docker compose exec php composer <commande>`

---

## 2. Utilisation Systématique de Symfony Maker (`make:*`)

- Toujours utiliser les commandes du Maker Bundle pour générer ou modifier la structure du code :
  - `docker compose exec php bin/console make:entity` pour créer/modifier des entités
  - `docker compose exec php bin/console make:controller` pour les contrôleurs
  - `docker compose exec php bin/console make:crud` pour les opérations CRUD
  - `docker compose exec php bin/console make:form` pour les formulaires
  - `docker compose exec php bin/console make:migration` pour générer une migration
- Ne pas créer manuellement de classes ou de squelettes qui peuvent être générés par `make:*`.

---

## 3. Utilisation Systématique de Doctrine

- Toujours utiliser **Doctrine** pour la gestion de la base de données :
  - Les modèles et relations doivent être gérés via les entités Doctrine et leurs attributs (`#[ORM\...]`).
  - Utiliser les repositories Doctrine pour les requêtes (QueryBuilder / DQL), pas de requêtes SQL brutes non sécurisées ou en dehors de la couche repository.
  - Toujours utiliser les migrations Doctrine pour faire évoluer le schéma de base de données :
    ```bash
    docker compose exec php bin/console make:migration
    docker compose exec php bin/console doctrine:migrations:migrate
    ```
  - Pour les fixtures et jeux de données de test :
    ```bash
    docker compose exec php bin/console doctrine:fixtures:load
    ```
