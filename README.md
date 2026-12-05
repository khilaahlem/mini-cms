# Mini-CMS

Mini-CMS est le projet fil rouge de l'Atelier Framework Côté Serveur, MDW, ISET Sidi Bouzid.

## État actuel (tag lab-04)

- Modèles `Category` et `Tag` reliés à `Post` : un article a une catégorie et un auteur (1:N) et plusieurs tags (N:N, table pivot `post_tag`).
- Fabriques `PostFactory` (état `published()`), `CategoryFactory`, `TagFactory` et seeders pour un jeu de données réaliste.
- Chargement anticipé avec `with()` ; `Model::preventLazyLoading()` signale tout problème N+1 hors production.
- Tests Pest : `PostPagesTest`, `PostWriteTest` et `PostRelationsTest`.

## Données de démonstration

Après un clone, reconstruire la base avec `php artisan migrate:fresh --seed`. Attention : cette commande vide la base avant de la remplir.

## Routes disponibles

| Méthode | URI | Nom | Action |
|---|---|---|---|
| GET | `/` | `home` | `PageController@home` |
| GET | `/a-propos` | `about` | `PageController@about` |
| GET | `/heure` | `time` | `PageController@time` |
| GET | `/posts` | `posts.index` | `PostController@index` |
| GET | `/posts/archive/{year}` | `posts.archive` | `PostController@archive` |
| GET | `/posts/create` | `posts.create` | `PostController@create` |
| POST | `/posts` | `posts.store` | `PostController@store` |
| GET | `/posts/{post}` | `posts.show` | `PostController@show` |
| GET | `/posts/{post}/edit` | `posts.edit` | `PostController@edit` |
| PUT | `/posts/{post}` | `posts.update` | `PostController@update` |
| DELETE | `/posts/{post}` | `posts.destroy` | `PostController@destroy` |
| PATCH | `/posts/{post}/publication` | `posts.publication` | `PostController@togglePublication` |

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
## État actuel (tag lab-05b)

- Back-office des catégories et des tags sous `/admin` (`CategoryController`, `TagController`), protégé par le middleware `writable`, avec Form Requests et messages flash.
- Messages de validation en français (`lang/fr/validation.php`, `APP_LOCALE=fr`), avec des noms de champs lisibles et un message propre au slug des catégories.
- Pages 404 et 503 affichées dans le layout du site (`resources/views/errors`).
- Tests Pest : `PostPagesTest`, `PostWriteTest`, `PostRelationsTest`, `PostTaxonomyTest`, `PostFeedbackTest`, `CategoryAdminTest` et `ErrorPagesTest`.

## Routes disponibles

| Méthode | URI | Nom | Action |
|---|---|---|---|
| GET | `/` | `home` | `PageController@home` |
| GET | `/a-propos` | `about` | `PageController@about` |
| GET | `/heure` | `time` | `PageController@time` |
| GET | `/posts` | `posts.index` | `PostController@index` |
| GET | `/posts/archive/{year}` | `posts.archive` | `PostController@archive` |
| GET | `/posts/categorie/{category:slug}` | `posts.category` | `PostController@byCategory` |
| GET | `/posts/tag/{tag:slug}` | `posts.tag` | `PostController@byTag` |
| GET | `/posts/create` | `posts.create` | `PostController@create` |
| POST | `/posts` | `posts.store` | `PostController@store` |
| GET | `/posts/{post}` | `posts.show` | `PostController@show` |
| GET | `/posts/{post}/edit` | `posts.edit` | `PostController@edit` |
| PUT | `/posts/{post}` | `posts.update` | `PostController@update` |
| DELETE | `/posts/{post}` | `posts.destroy` | `PostController@destroy` |
| PATCH | `/posts/{post}/publication` | `posts.publication` | `PostController@togglePublication` |
| GET | `/admin/categories` | `admin.categories.index` | `CategoryController@index` |
| GET | `/admin/categories/create` | `admin.categories.create` | `CategoryController@create` |
| POST | `/admin/categories` | `admin.categories.store` | `CategoryController@store` |
| GET | `/admin/categories/{category}/edit` | `admin.categories.edit` | `CategoryController@edit` |
| PUT | `/admin/categories/{category}` | `admin.categories.update` | `CategoryController@update` |
| DELETE | `/admin/categories/{category}` | `admin.categories.destroy` | `CategoryController@destroy` |
| GET | `/admin/tags` | `admin.tags.index` | `TagController@index` |
| GET | `/admin/tags/create` | `admin.tags.create` | `TagController@create` |
| POST | `/admin/tags` | `admin.tags.store` | `TagController@store` |
| GET | `/admin/tags/{tag}/edit` | `admin.tags.edit` | `TagController@edit` |
| PUT | `/admin/tags/{tag}` | `admin.tags.update` | `TagController@update` |
| DELETE | `/admin/tags/{tag}` | `admin.tags.destroy` | `TagController@destroy` |
### Session 10

Back-office des catégories et des tags, messages de validation en français, pages 404 et 503 dans le layout du site.

![Formulaire de catégorie envoyé vide, avec les messages de validation en français](screenshots/s10-validation.png)

![Page 404 du site pour une adresse inconnue](screenshots/s10-404.png)

## État actuel (session 11)

- Colonne `role` sur `users` : `author` par défaut, `admin` pour les comptes nommés par le seeder. La fabrique propose les états `admin()` et `author()`.
- Authentification manuelle : page `/connexion`, `Auth::attempt()`, régénération de la session à la connexion et invalidation à la déconnexion (`/deconnexion`).
- Écriture des articles réservée aux utilisateurs connectés ; un auteur ne peut modifier, publier ou supprimer que ses propres articles, tandis qu'un administrateur peut gérer tous les articles.
- Gates `manage-categories` et `manage-tags` réservés aux administrateurs ; `PostPolicy` protège les actions sur un article.
- Les boutons d'action sont filtrés avec `@auth` et `@can`, mais le contrôleur et la policy refusent aussi les requêtes forgées.
- Tests Pest : `AuthenticationTest` et `AuthorizationTest`, en plus des tests des sessions précédentes.

## Routes d'authentification (session 11)

| Méthode | URI | Nom | Action |
|---|---|---|---|
| GET | `/connexion` | `login` | `LoginController@create` |
| POST | `/connexion` | `login.store` | `LoginController@store` |
| POST | `/deconnexion` | `logout` | `LoginController@destroy` |

Les routes `posts.create`, `posts.store`, `posts.edit`, `posts.update`, `posts.destroy`, `posts.publication` et tout le préfixe `/admin` exigent une connexion. Les routes `/admin` exigent en plus un compte administrateur.

## État actuel (session 12)

- Middleware `admin` (`App\Http\Middleware\EnsureUserIsAdmin`) enregistré dans `bootstrap/app.php` et appliqué à tout le préfixe `/admin` : un visiteur est redirigé vers `/connexion`, un auteur reçoit une réponse `403`.
- `PostPolicy` couvre désormais chaque action : `viewAny`, `view`, `create`, `update`, `delete` et `publish`.
  - `viewAny` et la lecture d'un article publié restent publics.
  - Un brouillon n'est visible que par son auteur et par les administrateurs.
  - La liste `/posts` n'affiche que les articles publiés et, pour un auteur connecté, ses propres brouillons (scope `Post::visibleTo()`).
- Le Gate `manage-tags` est vérifié dans `TagController`, dans les Form Requests `StoreTagRequest`/`UpdateTagRequest` et dans le menu ; `manage-categories` suit le même chemin pour les catégories.
- Les Form Requests des articles (`StorePostRequest`, `UpdatePostRequest`) autorisent l'action via la policy, en plus du contrôleur.
- Tests Pest : 46 tests, dont `AuthenticationTest` et `AuthorizationTest` qui couvrent visiteur, auteur et administrateur (`actingAs`, `assertForbidden`, `assertRedirect(route('login'))`).

## Comparaison avec le starter kit Livewire

Le starter kit officiel `laravel new --livewire` fournit une authentification complète et prête à l'emploi. Mini-CMS a été construit à la main pour comprendre les mêmes mécanismes.

| Point | Starter kit Livewire | Mini-CMS (session 12) |
|---|---|---|
| Support | Laravel + Livewire/Volt + Flux UI | Laravel + contrôleurs et vues Blade classiques |
| Inscription | Page `/register` fournie | Absente : les comptes viennent du seeder |
| Connexion | Composant Livewire, `Auth::attempt()` | `LoginController` + `LoginRequest`, `Auth::attempt()` |
| Déconnexion | Action Livewire | `POST /deconnexion` avec invalidation de session |
| Réinitialisation du mot de passe | Fournie (`password.request`, e-mail, jeton) | Absente |
| Vérification de l'e-mail | Fournie | Absente |
| Double authentification / passkeys | Fournie | Absente |
| Gestion du profil | Page profil et suppression de compte | Absente |
| Hachage des mots de passe | `Hash` / cast `hashed` | Cast `hashed` du modèle `User` |
| Protection des routes | Middleware `auth`, `verified`, `password.confirm` | Middleware `auth`, `writable`, `admin` maison |
| Rôles et permissions | Non fournis par défaut | Colonne `role`, Gates et `PostPolicy` |
| Vérification CSRF | Fournie par le middleware web | Fournie par le middleware web |

En résumé, le starter kit privilégie l'exhaustivité (inscription, vérification, réinitialisation, 2FA, profil) et l'interface Livewire, tandis que Mini-CMS se concentre sur une authentification par session minimale et sur l'autorisation métier (rôles, Gates, policies), avec un contrôle explicite dans les contrôleurs et les Form Requests.

## État actuel (session 13) : API REST en lecture seule

`php artisan install:api` a ajouté l'infrastructure suivante :

- `routes/api.php`, chargé automatiquement avec le préfixe `/api` et le groupe de middlewares `api` par `bootstrap/app.php` (`api: __DIR__.'/../routes/api.php'`).
- **Laravel Sanctum** (`laravel/sanctum`) et son fichier `config/sanctum.php`, la migration `create_personal_access_tokens_table` et le trait `Laravel\Sanctum\HasApiTokens` sur le modèle `User`. Sanctum n'est pas utilisé par les routes en lecture seule, mais il est prêt pour une authentification par jeton.
- La route d'exemple `GET /api/user` (`auth:sanctum`) a été remplacée par les ressources en lecture seule ci-dessous.

L'API expose uniquement des articles publiés au public. Un auteur connecté voit aussi ses propres brouillons, et un administrateur voit tout, grâce au scope `Post::visibleTo()` et à `PostPolicy@view`.

### Routes de l'API

| Méthode | URI | Nom | Action |
|---|---|---|---|
| GET | `/api/posts` | `api.posts.index` | `Api\PostController@index` |
| GET | `/api/posts/{post}` | `api.posts.show` | `Api\PostController@show` |
| GET | `/api/categories` | `api.categories.index` | `Api\CategoryController@index` |
| GET | `/api/categories/{category}` | `api.categories.show` | `Api\CategoryController@show` |

Les routes sont déclarées avec `Route::apiResource(...)->only(['index', 'show'])` dans un groupe `Route::name('api.')`, ce qui évite les collisions avec les noms des routes web (`posts.show`, `categories.show`, etc.).

### Mise en forme des réponses

- `App\Http\Resources\PostResource` : `id`, `title`, `slug`, `excerpt`, `body`, `is_published`, dates ISO 8601, auteur, catégorie et tags.
- `App\Http\Resources\CategoryResource` : `id`, `name`, `slug`, `posts_count`, dates ISO 8601 et `posts` lorsque la relation est chargée.
- Les relations utilisent `whenLoaded()` : elles n'apparaissent que si le contrôleur les a chargées avec `with()` / `load()`.
- Les dates sont converties avec `toIso8601String()` (`2026-11-19T13:56:03+00:00`).
- Les listes utilisent `paginate(10)` et `PostResource::collection()` / `CategoryResource::collection()` : la réponse contient `data`, `links` et `meta`.
- Le paramètre de requête `per_page` (entier de 1 à 50) permet d'ajuster la pagination ; une valeur invalide renvoie `422`.

### Appeler l'API avec curl.exe (Windows)

Dans PowerShell, `curl` est un alias de `Invoke-WebRequest`. Il faut donc appeler explicitement `curl.exe` et envoyer `Accept: application/json`.

```powershell
# Liste paginée des articles publiés
curl.exe -s -H "Accept: application/json" http://127.0.0.1:8000/api/posts

# Un article précis
curl.exe -s -H "Accept: application/json" http://127.0.0.1:8000/api/posts/1

# Liste des catégories
curl.exe -s -H "Accept: application/json" http://127.0.0.1:8000/api/categories
```

Codes d'erreur JSON à observer :

| Situation | Statut | Corps |
|---|---|---|
| Article inconnu (`/api/posts/999999`) | `404` | `{"message":"No query results for model ..."}` |
| Brouillon demandé par un visiteur (`/api/posts/{brouillon}`) | `403` | `{"message":"This action is unauthorized."}` |
| `per_page` invalide (`/api/posts?per_page=abc`) | `422` | `{"message":"...","errors":{"per_page":[...]}}` |

### Appeler l'API avec Postman

1. Créer une collection « Mini-CMS — API ».
2. Ajouter une requête `GET http://127.0.0.1:8000/api/posts`.
3. Dans l'onglet **Headers**, ajouter `Accept` = `application/json`.
4. Envoyer, puis vérifier la réponse paginée (`data`, `links`, `meta`).
5. Dupliquer la requête pour `/api/posts/1`, `/api/posts/999999`, `/api/posts?per_page=abc`, `/api/categories` et `/api/categories/1`.

### Tests de l'API

`tests/Feature/ApiTest.php` couvre les réponses paginées, les relations `whenLoaded`, les dates ISO 8601, les brouillons (`403`), les ressources inconnues (`404`) et la validation `per_page` (`422`). L'ensemble de la suite compte **55 tests**.

## État actuel (session 14) : filtres, jetons Sanctum et écritures

L'API devient complète : les lectures sont filtrables et les écritures sont protégées par des jetons Sanctum.

### Filtres de lecture

`GET /api/posts` accepte désormais :

| Paramètre | Exemple | Effet |
|---|---|---|
| `category` | `?category=laravel` | articles dont la catégorie a ce slug |
| `tag` | `?tag=securite` | articles liés au tag de ce slug |
| `per_page` | `?per_page=5` | taille de page entre 1 et 50 |

Les filtres `category` et `tag` se combinent. Un slug inconnu renvoie `200` avec une collection vide.

```powershell
curl.exe -s -H "Accept: application/json" "http://127.0.0.1:8000/api/posts?category=laravel"
curl.exe -s -H "Accept: application/json" "http://127.0.0.1:8000/api/posts?tag=securite"
curl.exe -s -H "Accept: application/json" "http://127.0.0.1:8000/api/posts?category=laravel&tag=securite"
```

### Routes complètes de l'API

| Méthode | URI | Nom | Protection | Action |
|---|---|---|---|---|
| POST | `/api/login` | `api.login` | publique | `Api\AuthController@login` |
| POST | `/api/logout` | `api.logout` | `auth:sanctum` | `Api\AuthController@logout` |
| GET | `/api/posts` | `api.posts.index` | publique | `Api\PostController@index` |
| POST | `/api/posts` | `api.posts.store` | `auth:sanctum` | `Api\PostController@store` |
| GET | `/api/posts/{post}` | `api.posts.show` | publique | `Api\PostController@show` |
| PUT/PATCH | `/api/posts/{post}` | `api.posts.update` | `auth:sanctum` | `Api\PostController@update` |
| DELETE | `/api/posts/{post}` | `api.posts.destroy` | `auth:sanctum` | `Api\PostController@destroy` |
| GET | `/api/categories` | `api.categories.index` | publique | `Api\CategoryController@index` |
| GET | `/api/categories/{category}` | `api.categories.show` | publique | `Api\CategoryController@show` |

### Jetons Sanctum

1. `POST /api/login` valide les identifiants avec `ApiLoginRequest`, crée un jeton et renvoie :

```json
{
  "message": "Connexion réussie.",
  "token": "1|...",
  "token_type": "Bearer",
  "user": { "id": 1, "name": "Test User", "email": "test@example.com", "role": "admin" }
}
```

2. Le client envoie ensuite l'en-tête `Authorization: Bearer <token>`.
3. `POST /api/logout` supprime le jeton courant de `personal_access_tokens` ; il ne peut plus servir.

Avec `curl.exe`, on peut écrire le corps JSON dans un fichier pour éviter les problèmes de guillemets de PowerShell :

```powershell
# login.json contient {"email":"test@example.com","password":"password"}
$login = curl.exe -s -H "Accept: application/json" -H "Content-Type: application/json" `
    --data-binary "@login.json" http://127.0.0.1:8000/api/login | ConvertFrom-Json
$token = $login.token

curl.exe -s -H "Accept: application/json" -H "Authorization: Bearer $token" `
    http://127.0.0.1:8000/api/posts
```

Avec Postman :

1. Créer une requête `POST /api/login`, onglet **Body → raw → JSON**, avec `email` et `password`.
2. Dans l'onglet **Tests** de cette requête : `pm.collectionVariables.set("token", pm.response.json().token);`.
3. Sur les requêtes d'écriture, choisir **Authorization → Bearer Token** et saisir `{{token}}`.
4. Tester `POST /api/posts`, `PUT /api/posts/{id}` puis `DELETE /api/posts/{id}`.

### Écritures et autorisations

- `POST /api/posts` crée un article pour l'utilisateur du jeton (`user_id` automatique) et renvoie `201`.
- `PUT/PATCH /api/posts/{post}` et `DELETE /api/posts/{post}` réutilisent `UpdatePostRequest` et `PostPolicy`.
- Un auteur ne peut modifier ou supprimer que ses propres articles ; un administrateur peut gérer tous les articles.

| Situation | Statut | Exemple |
|---|---|---|
| Aucun jeton sur une route protégée | `401` | `{"message":"Unauthenticated."}` |
| Auteur qui vise l'article d'un autre | `403` | `{"message":"This action is unauthorized."}` |
| Titre, slug ou corps invalide | `422` | `{"message":"...","errors":{...}}` |
| Identifiants de connexion invalides | `422` | `{"errors":{"email":["Ces identifiants ne correspondent pas..."]}}` |

### Tests de la session 14

- `tests/Feature/ApiTest.php` : lectures, relations, dates, filtres `category`/`tag`, erreurs `404`/`422`.
- `tests/Feature/ApiWriteTest.php` : jetons à la connexion, révocation à la déconnexion, `Sanctum::actingAs`, `401`, `403`, `422`, création, modification et suppression.
- Suite complète : **71 tests**.
