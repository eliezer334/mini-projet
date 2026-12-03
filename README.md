# Tâches d'équipe

Petit projet en HTML, CSS, JavaScript et PHP : une liste de tâches partagée.
Le projet est divisé en deux parties, une par personne.

## Structure

    mini-projet/
    ├── frontend/            <- PERSONNE A (partie visible)
    │   ├── index.html
    │   ├── css/style.css
    │   └── js/app.js
    ├── backend/             <- PERSONNE B (partie serveur)
    │   ├── api/taches.php
    │   └── data/taches.json
    ├── index.php            (redirige vers le frontend)
    └── README.md

## Qui fait quoi
- **Personne A (frontend)** : l'apparence de la page, les boutons, les messages, l'adaptation au téléphone.
- **Personne B (backend)** : l'API PHP (ajouter, lister, cocher, supprimer), la validation, la sauvegarde.

Ce que A envoie à B (via `fetch`) :
- GET : récupérer la liste
- POST `{ "titre": "..." }` : ajouter
- PATCH `{ "id": "..." }` : cocher ou décocher
- DELETE `{ "id": "..." }` : supprimer

Tant que vous gardez ces échanges, chacun peut modifier son dossier sans gêner l'autre.

## Lancer le projet
Il faut PHP installé. À la racine du projet (dossier mini-projet) :

    php -S localhost:8000

Puis ouvre http://localhost:8000 dans le navigateur.

## Travailler à deux avec GitHub

Le premier crée un dépôt vide "mini-projet" sur github.com, puis :

    git init
    git add .
    git commit -m "Premier commit"
    git branch -M main
    git remote add origin https://github.com/TON-PSEUDO/mini-projet.git
    git push -u origin main

Sur GitHub : Settings > Collaborators > Add people, pour inviter ton collègue.

Le collègue récupère le projet :

    git clone https://github.com/TON-PSEUDO/mini-projet.git

Chacun travaille sur sa branche :

    git checkout -b frontend      (Personne A)
    git checkout -b backend       (Personne B)
    git add .
    git commit -m "Description du changement"
    git push -u origin NOM-DE-LA-BRANCHE

Puis sur GitHub : "Compare & pull request". L'autre relit et clique sur "Merge".

Avant de commencer à travailler, toujours récupérer les changements :

    git checkout main
    git pull
