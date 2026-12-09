# API Maintenance

API REST (Laravel) pour signaler les problemes d'equipements, organiser les interventions techniques et suivre l'historique des reparations. Projet realise dans le cadre de la session 15 (Projet API).

## Description

Le domaine modelise la maintenance d'equipements d'entreprise :
- **User** (proprietaire) : un technicien/agent qui declare et gere ses interventions.
- **Equipment** (ressource parente) : l'equipement concerne (climatiseur, compresseur, etc.), identifie par un `slug`.
- **Intervention** (ressource principale) : le signalement / ticket de maintenance.
- **Tag** (etiquette N:N) : mots-cles (Electrique, Preventif, Securite, etc.).

## Fonctionnalites

- Authentification par jeton (Laravel Sanctum) : `POST /api/login`, `POST /api/logout`.
- Lecture publique paginee des interventions, avec filtre par equipement : `GET /api/interventions?equipment=<slug>`.
- Detail d'une intervention avec son proprietaire, son equipement et ses tags.
- Creation d'une intervention (authentifie) avec attachement de tags.
- Modification / suppression reservees au proprietaire (Policy).
- Lecture publique des equipements (`index`, `show`) avec compteur d'interventions.
- Validation via Form Requests, reponses JSON via API Resources, `preventLazyLoading()` active hors production.

## Modele de donnees

| Role | Modele | Details |
|---|---|---|
| Proprietaire | `User` | `hasMany` Intervention |
| Ressource principale | `Intervention` | `belongsTo` User, `belongsTo` Equipment, `belongsToMany` Tag |
| Ressource parente | `Equipment` | `hasMany` Intervention, `slug` unique |
| Etiquette | `Tag` | `belongsToMany` Intervention, table pivot `intervention_tag` (unique + timestamps) |

Colonnes metier de `Intervention` (>= 5, hors cles etrangeres/timestamps) : `title`, `description`, `priority`, `status`, `estimated_cost` (entier, min 0), `reported_at` (date), `resolved_at` (date nullable), `is_urgent` (booleen). Casts : `reported_at`/`resolved_at` => `date`, `is_urgent` => `boolean`, `estimated_cost` => `integer`.

## Installation

### Bash

```bash
git clone https://github.com/VOTRE-COMPTE/api-maintenance.git
cd api-maintenance
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve
```

### PowerShell

```powershell
git clone https://github.com/VOTRE-COMPTE/api-maintenance.git
cd api-maintenance
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve
```

L'API est disponible sur `http://localhost:8000`.

## Comptes de test

Apres `php artisan migrate:fresh --seed` :

| Role | Email | Mot de passe |
|---|---|---|
| Admin/agent | `admin@example.com` | `password` |
| Technicien | `tech@example.com` | `password` |

Le seeder cree 2 utilisateurs, 4 equipements, 6 tags et ~21 interventions.

## API

### Endpoints

| # | Methode | URI | Acces | Description |
|---|---|---|---|---|
| 1 | POST | `/api/login` | public | Connexion, renvoie un jeton Bearer |
| 2 | POST | `/api/logout` | jeton | Revoque le jeton courant |
| 3 | GET | `/api/interventions` | public | Liste paginee (`?equipment=<slug>`, `?per_page=1..50`) |
| 4 | GET | `/api/interventions/{id}` | public | Detail d'une intervention |
| 5 | POST | `/api/interventions` | jeton | Cree une intervention (owner = utilisateur connecte), sync tags |
| 6 | PUT/PATCH | `/api/interventions/{id}` | jeton + Policy | Modifie (proprietaire uniquement) |
| 7 | DELETE | `/api/interventions/{id}` | jeton + Policy | Supprime (proprietaire uniquement) |
| 8 | GET | `/api/equipment` | public | Liste des equipements + `interventions_count` |
| 9 | GET | `/api/equipment/{id}` | public | Detail d'un equipement |

### Authentification par jeton

1. `POST /api/login` avec `email` et `password` (JSON) -> reponse `201` contenant `token`.
2. Envoyer `Authorization: Bearer <token>` sur les routes protegees.
3. `POST /api/logout` revoque le jeton courant (`204`).

Corps de connexion :

```json
{ "email": "admin@example.com", "password": "password" }
```

### Codes d'erreur

| Code | Signification |
|---|---|
| 200 | Succes (lecture / mise a jour) |
| 201 | Ressource creee / jeton cree |
| 204 | Suppression / revocation sans corps |
| 401 | Non authentifie (jeton absent ou invalide) |
| 403 | Authentifie mais non autorise (pas proprietaire) |
| 404 | Ressource introuvable |
| 422 | Donnees invalides (validation) |

### Exemple curl.exe

```bash
curl.exe -X POST -H "Accept: application/json" -H "Authorization: Bearer VOTRE_JETON" http://localhost:8000/api/logout
```

Renvoie `204 No Content` si le jeton est valide. (Remplacez `VOTRE_JETON` par un jeton obtenu via `/api/login`.)

## Captures d'ecran

![API Maintenance - Postman](screenshots/api.png)

## Tests

```bash
php artisan test
```

Les tests couvrent : liste publique, filtre `?equipment=`, detail + 404, creation (201) + 401 + 422, mise a jour proprietaire / 403 non proprietaire, suppression proprietaire / 403, login (201 + token), login invalide (422), logout (204) et logout invite (401).

## Choix d'architecture

### Pourquoi les ecritures de l'API passent par InterventionPolicy

La regle "seul le proprietaire peut modifier/supprimer son intervention" est centralisee dans `InterventionPolicy` et appliquee via `Gate::authorize()` / la Form Request de mise a jour. Ainsi une seule source de verite decide des droits : si on ajoute plus tard un role admin, on ne change que la policy.

### Pourquoi preventLazyLoading est active

`Model::preventLazyLoading(! app()->isProduction())` est active dans `AppServiceProvider`. En dev/test, tout acces paresseux a une relation leve une exception, ce qui force a charger explicitement (`with`, `load`, `withCount`) et evite les requetes N+1. En production, l'option est desactivee pour ne pas casser une reponse.

### Pourquoi l'API utilise des jetons et non la session

L'API est consommee par des clients non-navigateurs (Postman, scripts, applis). Sanctum fournit des jetons personnels envoyes en `Authorization: Bearer ...` a chaque requete, sans cookie ni CSRF. Chaque jeton est revocable individuellement au logout, sans invalider les autres sessions/appareils.

## Notes

- Remplacez `VOTRE-COMPTE` dans les commandes d'installation par votre nom d'utilisateur GitHub.
- Projet sans frontend : `php artisan serve` suffit (pas de `npm`/Vite).
