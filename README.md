# Mini-CMS

Mini-CMS est le projet fil rouge de l'Atelier Framework Côté Serveur (3e année MDW, ISET Sidi Bouzid). Il combine un site public, un back-office et une API REST JSON protégée par jetons Sanctum.

## Description

Le projet permet de publier des articles classés par catégorie et par tags. Les visiteurs consultent le site et l'API en lecture seule. Les utilisateurs connectés gèrent les articles selon leur rôle (auteur / administrateur), et l'API permet de créer, modifier et supprimer des articles avec un jeton Bearer.

## Fonctionnalités

- Site public : liste paginée des articles publiés, détail d'un article, archives par année, filtrage par catégorie et par tag.
- Back-office : CRUD des articles, catégories et tags, publication/dépublication, messages flash, validation en français.
- Authentification web par session : connexion/déconnexion, rôles `author` et `admin`.
- Autorisations : `PostPolicy` (auteur propriétaire ou administrateur), Gates `manage-categories` / `manage-tags`, middleware `admin`.
- API REST JSON : lecture publique des articles, catégories et tags ; écritures protégées par jeton Sanctum.
- Qualité : `Model::preventLazyLoading()` en développement, factories/seeders, tests Pest.

## Installation

### Bash

```bash
git clone https://github.com/khilaahlem/mini-cms.git
cd mini-cms
composer install
npm install
npm run build
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve
```

### PowerShell

```powershell
git clone https://github.com/khilaahlem/mini-cms.git
cd mini-cms
composer install
npm install
npm run build
copy .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve
```

Le site est disponible sur `http://localhost:8000` (ou `http://127.0.0.1:8000`).

## Comptes de test

Après `php artisan migrate:fresh --seed` :

| Rôle | Email | Mot de passe |
|---|---|---|
| Administrateur | `test@example.com` | `password` |
| Auteur | utilisateur généré par la factory (voir la base) | `password` |

Le seeder crée 1 administrateur (`test@example.com`), 2 auteurs, 3 catégories, 5 tags et 12 articles (dont 3 brouillons).

## API

### Endpoints

| Méthode | URI | Auth | Description |
|---|---|---|---|
| POST | `/api/login` | publique | Connexion, renvoie un jeton Bearer |
| POST | `/api/logout` | jeton | Révoque le jeton courant |
| GET | `/api/user` | jeton | Retourne l'utilisateur connecté |
| GET | `/api/posts` | publique | Liste paginée des articles publiés (`?category=slug`, `?tag=slug`, `?per_page=1..50`) |
| POST | `/api/posts` | jeton | Crée un article pour l'utilisateur connecté |
| GET | `/api/posts/{post}` | publique | Détail d'un article (403 si brouillon non autorisé) |
| PUT/PATCH | `/api/posts/{post}` | jeton + Policy | Modifie un article (propriétaire ou admin) |
| DELETE | `/api/posts/{post}` | jeton + Policy | Supprime un article (propriétaire ou admin) |
| GET | `/api/categories` | publique | Liste des catégories avec `posts_count` (articles publiés) |
| GET | `/api/categories/{category}` | publique | Détail d'une catégorie avec ses articles publiés |
| GET | `/api/tags` | publique | Liste des tags avec `posts_count` (articles publiés) |
| GET | `/api/tags/{tag}` | publique | Détail d'un tag avec ses articles publiés |

Les routes en lecture utilisent `apiResource(...)->only(['index', 'show'])`. Les écritures sont dans un groupe `auth:sanctum`.

### Authentification par jeton

1. Envoyer une requête `POST /api/login` avec `email` et `password` (JSON).
2. Récupérer le champ `token` de la réponse.
3. Envoyer ce jeton sur les routes protégées dans l'en-tête `Authorization: Bearer <token>`.
4. `POST /api/logout` supprime le jeton courant en base (`personal_access_tokens`).

Exemple de corps de connexion :

```json
{
  "email": "test@example.com",
  "password": "password"
}
```

### Codes d'erreur

| Code | Signification | Exemple |
|---|---|---|
| 200 | Succès (lecture / mise à jour) | `GET /api/posts` |
| 201 | Ressource créée / jeton créé | `POST /api/login`, `POST /api/posts` |
| 204 | Suppression/révocation sans corps | `DELETE /api/posts/{id}`, `POST /api/logout` |
| 401 | Non authentifié (jeton absent/invalide) | écriture sans `Authorization` |
| 403 | Authentifié mais non autorisé | modifier l'article d'un autre auteur |
| 404 | Ressource introuvable | `/api/posts/999999` |
| 422 | Données invalides | champ manquant, slug de catégorie inconnu |

### Exemple curl.exe

```bash
curl.exe -X POST -H "Accept: application/json" -H "Authorization: Bearer VOTRE_JETON" http://localhost:8000/api/logout
```

La commande renvoie une réponse vide avec le statut `204 No Content` quand le jeton est valide.

## Captures d'écran

### Session 02
![Page À propos](screenshots/s02/s02-a-propos.png)

### Session 05
![Liste paginée des articles](screenshots/s05-articles.png)
![Formulaire avec erreurs de validation](screenshots/s05-formulaire.png)

### Session 06
![Formulaire de modification prérempli](screenshots/s06-modification.png)
![Confirmation de suppression](screenshots/s06-suppression.png)

### Session 07
![Liste des articles avec leur catégorie, leur auteur et leurs tags](screenshots/s07-liste-relations.png)
![Page d'un article avec ses tags et les articles de la même catégorie](screenshots/s07-detail-tags.png)

### Session 08
![Formulaire de modification avec la catégorie et les tags](screenshots/s08-formulaire-relations.png)
![Page des articles d'une catégorie](screenshots/s08-page-categorie.png)

### Session 09
![Page d'un article avec le message flash « Article créé. »](screenshots/s09-message-flash.png)
![Page Article introuvable pour un identifiant inexistant](screenshots/s09-article-introuvable.png)

### Session 10
Captures de la session 10 à ajouter dans `screenshots/` (formulaire de catégorie avec erreurs en français, page 404 du site).

## Choix d'architecture

### Pourquoi les écritures de l'API passent par PostPolicy

J'utilise la même `PostPolicy` pour le web et pour l'API parce que la règle métier est la même : seul le propriétaire de l'article ou un administrateur peut modifier ou supprimer. En passant par `authorize()` / `Gate::authorize()` dans les deux contrôleurs, je n'ai qu'un seul endroit à maintenir. Si la règle change (par exemple ajouter un rôle éditeur), le comportement sera mis à jour partout en même temps, et l'API ne pourra pas contourner les droits déjà appliqués côté site.

### Pourquoi preventLazyLoading est activé

`Model::preventLazyLoading(! app()->isProduction())` est activé dans `AppServiceProvider`. En développement et en test, cela transforme un chargement paresseux oublié en erreur visible immédiatement. Ça m'oblige à utiliser `with()`, `load()` ou `withCount()` au bon endroit, ce qui évite les requêtes N+1 (une requête par article pour récupérer sa catégorie, ses tags, etc.). En production, l'option reste désactivée pour ne pas casser l'application sur un oubli mineur, mais le problème aura normalement été détecté avant.

### Pourquoi l'API utilise des jetons et non la session

Les routes API ne partagent pas l'état de session du navigateur : un client mobile, un script ou Postman n'a pas de cookie de session Laravel par défaut. Sanctum fournit des jetons personnels simples : le client en reçoit un à la connexion, puis l'envoie dans l'en-tête `Authorization: Bearer ...` à chaque requête. Ce jeton peut être révoqué individuellement à la déconnexion (`currentAccessToken()->delete()`), sans déconnecter les autres appareils ni dépendre d'un cookie CSRF.
### session 15 api 
 Description (sujet de l’API de maintenance)
- Fonctionnalités
- Modèle de données (les 4 rôles : User, Equipment, Intervention, Tag)
- Installation (commandes Bash et PowerShell)
- Comptes de test (admin@example.com / tech@example.com, mot de passe password)
- API : tableau des 9 endpoints, authentification par jeton Bearer, codes d’erreur (200/201/204/401/403/404/422), exemple curl.exe
- Captures d’écran (![API Maintenance - Postman]("C:\dev\ahlem-khila\mini-cms\api-maintenance\screenshots\Screenshot 2026-12-09 233637.png"))
- Captures d’écran (![API Maintenance - Postman]("C:\dev\ahlem-khila\mini-cms\api-maintenance\screenshots\Screenshot 2026-12-09 233645.png"))
- Captures d’écran (![API Maintenance - Postman]("C:\dev\ahlem-khila\mini-cms\api-maintenance\screenshots\Screenshot 2026-12-09 233658.png"))
- Captures d’écran (![API Maintenance - Postman]("C:\dev\ahlem-khila\mini-cms\api-maintenance\screenshots\Screenshot 2026-12-09 233705.png"))
- Choix d’architecture (3 paragraphes : Policy, preventLazyLoading, jetons Sanctum)
