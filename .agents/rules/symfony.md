# Règles Symfony & Docker

- **Commandes PHP / Symfony / Composer dans Docker uniquement** :
  Toutes les commandes doivent être exécutées via le conteneur `php` :
  `docker compose exec php bin/console <commande>` ou `docker compose exec php composer <commande>`.
  Ne jamais lancer de commandes PHP directement sur l'hôte.

- **Utilisation systématique des commandes Make (`bin/console make:*`)** :
  Toujours privilégier `make:entity`, `make:controller`, `make:crud`, `make:migration`, `make:form` pour générer le code et maintenir la cohérence de l'architecture Symfony.

- **Utilisation systématique de Doctrine** :
  Toujours manipuler les données via Doctrine (Entités ORM, Repositories, Migrations). Appliquer les changements de schéma via `doctrine:migrations:migrate` et `make:migration`.
