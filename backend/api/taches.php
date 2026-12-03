<?php
// API simple : lit et écrit les tâches dans data/taches.json
header('Content-Type: application/json; charset=utf-8');

$fichier = __DIR__ . '/../data/taches.json';

function lire($fichier) {
    if (!file_exists($fichier)) return [];
    return json_decode(file_get_contents($fichier), true) ?: [];
}

function ecrire($fichier, $taches) {
    file_put_contents($fichier, json_encode($taches, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
}

$taches  = lire($fichier);
$methode = $_SERVER['REQUEST_METHOD'];
$entree  = json_decode(file_get_contents('php://input'), true) ?: [];

if ($methode === 'GET') {
    echo json_encode($taches);

} elseif ($methode === 'POST') {            // Ajouter
    $titre = trim($entree['titre'] ?? '');
    if ($titre === '') { http_response_code(400); echo json_encode(['erreur' => 'Titre vide']); exit; }
    $taches[] = ['id' => uniqid(), 'titre' => mb_substr($titre, 0, 100), 'fait' => false];
    ecrire($fichier, $taches);
    echo json_encode(['ok' => true]);

} elseif ($methode === 'PATCH') {           // Cocher / décocher
    foreach ($taches as &$t) {
        if ($t['id'] === ($entree['id'] ?? '')) $t['fait'] = !$t['fait'];
    }
    unset($t);
    ecrire($fichier, $taches);
    echo json_encode(['ok' => true]);

} elseif ($methode === 'DELETE') {          // Supprimer
    $taches = array_values(array_filter($taches, fn($t) => $t['id'] !== ($entree['id'] ?? '')));
    ecrire($fichier, $taches);
    echo json_encode(['ok' => true]);

} else {
    http_response_code(405);
    echo json_encode(['erreur' => 'Méthode non autorisée']);
}
