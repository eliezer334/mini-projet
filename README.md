# DESCRIPTION :

Tâche-Ci est une application web légère de gestion de tâches d'équipe, conçue sans base de données. Elle est faite en HTML, CSS et JavaScript pur, reliée à un script PHP qui assure la lecture et l'enregistrement des tâches dans un fichier JSON qui nous sert de BD.

Elle reprend la structure de Note-Ci et l'idée du mini-projet « Tâches d'équipe » (ajouter, lister, cocher, supprimer).

L'application se compose de trois pages principales :

- `index.html` : page d'accueil présentant la plateforme et son fonctionnement.
- `taches.html` : espace de travail pour ajouter, cocher, filtrer et supprimer des tâches.
- `apropos.html` : page de présentation du projet et de l'équipe de quatre développeurs travaillant ensemble sous git.

# Structure

    Tache-Ci/
    ├── index.html
    ├── taches.html
    ├── apropos.html
    ├── api.php                    <- API PHP (Dev C)
    ├── assets/
    │   ├── css/style.css          <- design (Dev B)
    │   └── js/app.js              <- logique de la page (Dev A)
    ├── data/taches.example.json   <- exemple ; taches.json est créé automatiquement
    ├── tests/                     <- lint.php et run.php
    ├── Dockerfile / .dockerignore
    └── .github/workflows/         <- ci.yml et build.yml

# Membres de l'équipe :

- **Gohourou Nanondre Arthur Othniel** : Lead-Dev (Chargé de définir les pages HTML et la structure du projet)
- **Kacou Jean Ferez** : Dev A (Gestion du projet niveau JavaScript)
- **Kouame Toussaint Ivan** : Dev B (Gestion du projet niveau CSS Design)
- **Kacou Konin Prince Alexandre** : Dev C (Gestion du projet niveau PHP)

# Contrat entre le JavaScript et l'API

Tant que ces échanges sont respectés, chacun peut modifier son fichier sans gêner les autres.

| Méthode | URL | Corps | Réponse |
|---|---|---|---|
| GET | `api.php` | — | liste des tâches |
| GET | `api.php?id=...` | — | une tâche |
| POST | `api.php` | `{ "titre": "..." }` | la tâche créée (201) |
| PATCH | `api.php?id=...` | — (ou `{ "id": "..." }`) | la tâche cochée / décochée |
| DELETE | `api.php?id=...` | — (ou `{ "id": "..." }`) | `{ "success": true, "id": "..." }` |

Une tâche : `{ "id", "titre", "fait", "creeLe" }`. L'`id` et `creeLe` sont générés par le serveur ; le titre fait 100 caractères maximum. En cas d'erreur : `{ "error": "message" }` avec le code HTTP correspondant.

# Lancer le projet

Il faut PHP installé. À la racine du projet :

    php -S localhost:8000

Puis ouvrir http://localhost:8000/index.html dans le navigateur.

Avec Docker :

    docker build -t tacheci .
    docker run -d -p 8000:80 --name tacheci tacheci

# Tests

    php tests/lint.php     (vérifie la syntaxe PHP)
    php tests/run.php      (tests de structure, de données et de l'API)

La CI GitHub (`ci.yml`) les lance à chaque push et pull request sur `main`. Un tag `v*` déclenche `build.yml` : tests, archive du build, image Docker et release.

# Travailler à quatre avec GitHub

Le Lead crée un dépôt vide « Tache-Ci » sur github.com, puis :

    git init
    git add .
    git commit -m "Premier commit"
    git branch -M main
    git remote add origin https://github.com/TON-PSEUDO/Tache-Ci.git
    git push -u origin main

Sur GitHub : Settings > Collaborators > Add people, pour inviter les autres membres. Chacun récupère le projet avec `git clone`, puis travaille sur sa branche :

    git checkout -b javascript      (Dev A)
    git checkout -b css             (Dev B)
    git checkout -b php             (Dev C)
    git add .
    git commit -m "Description du changement"
    git push -u origin NOM-DE-LA-BRANCHE

Puis sur GitHub : « Compare & pull request ». Un autre membre relit et clique sur « Merge ». Avant de commencer à travailler, toujours récupérer les changements :

    git checkout main
    git pull
