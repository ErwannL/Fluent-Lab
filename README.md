# Fluent Lab

Site vitrine d'une professeure d'anglais qui donne des cours en ligne.

Site statique sans build, servi par GitHub Pages depuis la branche `main`.

- `index.html` : la page. Elle lit tout son contenu dans `content.json`.
- `content.json` : tous les textes, prix, offres, créneaux, couleurs. À modifier depuis l'admin, pas à la main.
- `admin/` : l'espace d'administration (adresse du site + `/admin/`).
- `images/` : les photos envoyées depuis l'admin.

## L'admin

L'admin permet de tout modifier sans toucher au code, avec un aperçu en direct (ordinateur et téléphone), puis de publier en un clic. Il sait aussi revenir à une ancienne version, changer le mot de passe et télécharger une sauvegarde.

Comment ça marche : l'admin publie en écrivant `content.json` dans ce dépôt via l'API GitHub. GitHub Pages remet le site à jour en une à deux minutes.

### Installation (une seule fois)

1. Créer un jeton GitHub « fine-grained » : https://github.com/settings/personal-access-tokens/new
   - Repository access : *Only select repositories* → `ErwannL/Fluent-Lab`
   - Permissions → Repository → **Contents : Read and write** (rien d'autre)
2. Ouvrir `https://<adresse du site>/admin/`, cliquer sur « Première installation », coller le jeton et choisir le mot de passe de l'admin (12 caractères minimum).
3. Donner l'adresse et le mot de passe à la prof.

Le jeton est chiffré dans le navigateur avec le mot de passe (PBKDF2-SHA256, 600 000 itérations, AES-256-GCM) et seul ce bloc chiffré est enregistré dans `admin/cle.json`. Sans le mot de passe, il est inutilisable. Choisir un mot de passe long, puisque le dépôt est public.

Quand le jeton expire, refaire l'étape 2 avec un nouveau jeton (le lien « clé à renouveler » sous la connexion).

## En local

`content.json` est chargé par `fetch`, il faut donc un petit serveur : `python3 -m http.server`, puis http://localhost:8000.

Les signatures du pied de page (Orqea, Erwann Laplante) sont dans `index.html` et ne sont pas modifiables depuis l'admin.
