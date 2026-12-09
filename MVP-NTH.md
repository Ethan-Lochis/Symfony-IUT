# Spécifications fonctionnelles — Plateforme de suivi de jeux & succès

---

## MVP (Minimum Viable Product)

L'objectif du MVP est de fournir le cœur de l'expérience : centraliser ses jeux, cocher ses succès et suivre sa progression avec un système de modération communautaire.

### 1. Authentification & Profil
* Inscription et connexion (email / mot de passe haché).
* Gestion des sessions utilisateur.
* Rôles : `Utilisateur` et `Administrateur`.

### 2. Bibliothèque personnelle
* Parcourir le catalogue global des jeux validés.
* Ajouter un jeu du catalogue à sa collection personnelle.
* Retirer un jeu de sa collection.

### 3. Gestion des succès & Complétion
* Fiche détaillée d'un jeu listant ses succès prédéfinis (titre, description, icône).
* Case à cocher pour marquer un succès comme obtenu.
* Horodatage automatique lors du déblocage (`unlocked_at`).
* **Barre de complétion dynamique** calculée en temps réel

### 4. Contribution & Soumissions
* Formulaire utilisateur pour proposer un nouveau jeu (titre, justification, lien de référence).
* Système de vote communautaire (upvotes) et quota de demandes en attente par utilisateur.
* Statut des propositions : `En attente`, `Validée`, `Rejetée`.
* Page de suivi des suggestions soumises par la communauté.

### 5. Back-office & Modération (Admin)
* Dashboard réservé au rôle `Administrateur`.
* File d'attente des demandes d'ajout de jeux triée par popularité.
* Actions de modération : validation (pré-remplissage de la fiche jeu pour publication au catalogue), modification ou rejet avec motif.
* Gestion des jeux, DLCs, succès et utilisateurs.

### 6. Navigation essentielle
* Barre de recherche textuelle instantanée sur le titre des jeux du catalogue.

---

## Nice to Have (v2 / Post-MVP)

Fonctionnalités d'enrichissement de l'expérience, d'automatisation et de confort d'usage.

### 1. Gestion des DLC (avec switch d'activation)
* Section dédiée aux extensions sur la fiche du jeu principal.
* **Toggle / switch « Je possède ce DLC »** activable par l'utilisateur :
  * Si actif : débloque la liste des succès de l'extension et les rend cochables.
  * Si inactif : les succès du DLC sont ignorés et n'impactent pas le score de complétion.
* Affichage de barres de complétion distinctes (Jeu de base vs DLC) pour préserver le statut « 100 % » initial.

### 2. Import automatique & Idée créa (Back-office)
* Intégration de l'API externe (**RAWG** ou **IGDB**).
* **Workflow de saisie rapide pour l'admin :**
  * Champ de recherche branché sur l'API externe dans le formulaire de création.
  * Sélection d'un jeu pour pré-remplir automatiquement le titre, la date de sortie, la jaquette et la liste officielle des succès avant validation.

### 3. Jeux tendance (Trending)
* Calcul basé sur l'activité interne : comptabilisation du nombre d'ajouts d'un jeu dans les bibliothèques sur les 7 derniers jours.
* *(Alternative / Complément)* : Récupération des sorties populaires récentes via les métriques de l'API RAWG.
* Carrousel ou section dédiée « Tendances » sur la page d'accueil du catalogue.

### 4. Filtres avancés & Tri
* Tri de la bibliothèque : par ordre alphabétique, date d'ajout, ou pourcentage de complétion (croissant / décroissant).
* Filtres multi-critères : genre, plateforme, statut de jeu.

### 5. Statistiques globales & Profil public
* Dashboard récapitulatif sur la page profil :
  * Total des succès débloqués.
  * Nombre de jeux terminés à 100 %.
  * Temps de jeu cumulé (déclaratif).

### 6. Succès personnalisés
* Possibilité pour un utilisateur de créer des défis secrets personnels sur un jeu donné (ex. contraintes de run, défis rétro) sans altérer la liste officielle du catalogue.

### 7. état du jeu
* Définir un statut par jeu automatiquement ou manuellement (en cours, terminé, abandonné)