# Fluent Lab

Site vitrine d'une professeure d'anglais qui donne des cours en ligne, avec un espace admin pour tout modifier sans toucher au code.

## Ce qu'il y a dans le dépôt

- `index.html` : la page publique. Elle lit son contenu sur le serveur (`api/index.php?a=content`).
- `admin/` : l'espace d'administration, à l'adresse du site + `/admin/`.
- `api/` : le petit serveur PHP (connexion, contenu, photos, historique).
- `config.php` : les réglages du serveur (code d'installation, dossier de la base).
- `content.json` : le contenu de départ. Il remplit la base au premier lancement, et sert de secours si le serveur ne répond pas.
- `data/` : la base de données SQLite (créée toute seule, jamais servie au navigateur).
- `uploads/` : les photos envoyées depuis l'admin.

## Hébergement

N'importe quel hébergement **PHP 8 + Apache ou LiteSpeed** (hébergement mutualisé classique : o2switch, Hostinger, OVH, etc.), avec les extensions `pdo_sqlite` et `fileinfo`, présentes presque partout. Pas de base MySQL à créer : la base SQLite est un simple fichier dans `data/`.

GitHub Pages ne sait pas exécuter de PHP : le site s'y affiche avec `content.json`, mais l'admin n'y fonctionne pas.

## Mise en ligne (une seule fois)

1. Dans `config.php`, remplace `change-moi` par un code d'installation à toi.
2. Envoie tous les fichiers du dépôt sur l'hébergement (FTP ou gestionnaire de fichiers), y compris les fichiers `.htaccess`. Les dossiers `data/` et `uploads/` doivent être accessibles en écriture par PHP.
3. Ouvre `https://<adresse du site>/admin/`, tape le code d'installation et choisis le mot de passe de l'admin (12 caractères minimum).
4. Donne l'adresse `/admin/` et le mot de passe à la prof.

Sur un serveur nginx (qui ignore les `.htaccess`), règle `data_dir` dans `config.php` sur un dossier hors du dossier public.

## Ce que fait l'admin

Tout le contenu se modifie avec un aperçu en direct (ordinateur et téléphone) : textes, prix, offres solo et duo, thèmes, curseur de confiance, méthode, créneaux, coordonnées, photo, couleurs, parties affichées ou masquées. « Publier » met le site à jour immédiatement. Les « Réglages » permettent de revenir à une ancienne version (les 100 dernières sont gardées), de changer le mot de passe et de télécharger une sauvegarde.

Sécurité : mot de passe haché (bcrypt) en base, session en cookie `HttpOnly` + `SameSite=Strict`, jeton anti-CSRF sur chaque écriture, 8 essais ratés maximum par quart d'heure, photos vérifiées et renommées par le serveur.

### Mot de passe oublié

Supprimer la ligne `password` de la table `settings` dans `data/site.sqlite` (par exemple avec `sqlite3 data/site.sqlite "DELETE FROM settings WHERE k='password'"`), puis refaire l'étape 3 avec le code d'installation.

## En local

```
php -S localhost:8000
```

puis http://localhost:8000 et http://localhost:8000/admin/.

Les signatures du pied de page (Orqea, Erwann Laplante) sont dans `index.html` et ne sont pas modifiables depuis l'admin.
