<?php
declare(strict_types=1);

// api.php - API des taches d'equipe (Dev C : PHP)
//
// GET    api.php          liste des taches
// GET    api.php?id=...   une tache
// POST   api.php          creer une tache      {"titre": "..."}
// PATCH  api.php?id=...   cocher / decocher    (l'id peut aussi etre envoye dans le corps : {"id": "..."})
// DELETE api.php?id=...   supprimer une tache  (idem pour l'id dans le corps)
//
// Une tache : {"id", "titre", "fait", "creeLe"}
// id et creeLe sont generes par le serveur, "fait" vaut false a la creation.
// En cas d'erreur : {"error": "message"} avec le code HTTP correspondant.

ini_set('display_errors', '0');
error_reporting(E_ALL);
date_default_timezone_set('Africa/Abidjan');

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

const DATA_DIR    = __DIR__ . '/data';
const DATA_FILE   = DATA_DIR . '/taches.json';
const MAX_TITRE   = 100;
const MAX_BODY    = 65536;

function respond(int $status, $payload): void
{
    http_response_code($status);
    echo json_encode(
        $payload,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

function fail(int $status, string $message): void
{
    respond($status, ['error' => $message]);
}

set_error_handler(function (int $severity, string $message, string $file, int $line) {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

set_exception_handler(function (Throwable $e) {
    error_log('[api.php] ' . $e->getMessage() . ' (' . $e->getFile() . ':' . $e->getLine() . ')');
    fail(500, 'Erreur interne du serveur.');
});

function textLength(string $s): int
{
    return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
}

// cree data/ et taches.json s'ils n'existent pas
function initStorage(): void
{
    if (!is_dir(DATA_DIR) && !mkdir(DATA_DIR, 0775, true) && !is_dir(DATA_DIR)) {
        throw new RuntimeException('Impossible de creer le dossier data/.');
    }
    if (!file_exists(DATA_FILE)) {
        file_put_contents(DATA_FILE, '[]', LOCK_EX);
    }
}

// lit, modifie et ecrit taches.json avec un seul verrou
// $fn recoit les taches et retourne [code HTTP, reponse, sauvegarder ou non]
function withTaches(bool $write, callable $fn): void
{
    $fh = fopen(DATA_FILE, 'c+');
    if ($fh === false) {
        throw new RuntimeException('Ouverture de taches.json impossible.');
    }

    try {
        if (!flock($fh, $write ? LOCK_EX : LOCK_SH)) {
            throw new RuntimeException('Verrouillage de taches.json impossible.');
        }

        $raw     = trim((string) stream_get_contents($fh));
        $taches  = $raw === '' ? [] : json_decode($raw, true);
        if (!is_array($taches)) {
            throw new RuntimeException('taches.json est corrompu.');
        }
        $taches = array_values($taches);

        [$status, $payload, $save] = $fn($taches);

        if ($write && $save) {
            $json = json_encode(
                array_values($taches),
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            if ($json === false) {
                throw new RuntimeException('Encodage JSON impossible.');
            }
            rewind($fh);
            ftruncate($fh, 0);
            if (fwrite($fh, $json) !== strlen($json)) {
                throw new RuntimeException('Ecriture incomplete de taches.json.');
            }
            fflush($fh);
        }
    } finally {
        flock($fh, LOCK_UN);
        fclose($fh);
    }

    respond($status, $payload);
}

// lit le corps JSON de la requete ; retourne un tableau (vide si le corps est facultatif et absent)
function readBody(bool $required): array
{
    $raw = file_get_contents('php://input', false, null, 0, MAX_BODY + 1);
    if ($raw === false || $raw === '') {
        if ($required) {
            fail(400, 'Corps de requete vide.');
        }
        return [];
    }
    if (strlen($raw) > MAX_BODY) {
        fail(413, 'Requete trop volumineuse.');
    }

    $data = json_decode($raw, true);
    if (!is_array($data)) {
        fail(400, 'Corps JSON invalide.');
    }
    return $data;
}

// valide le titre recu dans le corps de la requete
function readTitre(): string
{
    $data  = readBody(true);
    $titre = $data['titre'] ?? null;
    if (!is_string($titre)) {
        fail(422, 'Le champ "titre" doit etre du texte.');
    }

    $titre = trim($titre);
    if ($titre === '') {
        fail(422, 'Le titre est obligatoire.');
    }
    if (textLength($titre) > MAX_TITRE) {
        fail(422, 'Le titre depasse ' . MAX_TITRE . ' caracteres.');
    }
    return $titre;
}

function validId($id): bool
{
    return is_string($id) && preg_match('/^[A-Za-z0-9_-]{1,64}$/', $id) === 1;
}

function findIndex(array $taches, string $id): ?int
{
    foreach ($taches as $i => $tache) {
        if (isset($tache['id']) && $tache['id'] === $id) {
            return $i;
        }
    }
    return null;
}

initStorage();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// l'id vient de l'URL (?id=...) ; pour PATCH et DELETE il peut aussi venir du corps {"id": "..."}
$id = null;
if (isset($_GET['id'])) {
    if (!validId($_GET['id'])) {
        fail(400, 'Identifiant invalide.');
    }
    $id = $_GET['id'];
} elseif ($method === 'PATCH' || $method === 'DELETE') {
    $body = readBody(false);
    if (isset($body['id'])) {
        if (!validId($body['id'])) {
            fail(400, 'Identifiant invalide.');
        }
        $id = $body['id'];
    }
}

switch ($method) {
    case 'GET':
        withTaches(false, function (array &$taches) use ($id) {
            if ($id === null) {
                return [200, $taches, false];
            }
            $i = findIndex($taches, $id);
            return $i === null
                ? [404, ['error' => 'Tache introuvable.'], false]
                : [200, $taches[$i], false];
        });
        break;

    case 'POST':
        if ($id !== null) {
            fail(400, 'POST ne prend pas d\'identifiant.');
        }
        $titre = readTitre();
        withTaches(true, function (array &$taches) use ($titre) {
            $tache = [
                'id'     => 'tache_' . time() . '_' . bin2hex(random_bytes(3)),
                'titre'  => $titre,
                'fait'   => false,
                'creeLe' => date('Y-m-d H:i'),
            ];
            $taches[] = $tache;
            return [201, $tache, true];
        });
        break;

    case 'PATCH':
        if ($id === null) {
            fail(400, 'Identifiant manquant (api.php?id=...).');
        }
        withTaches(true, function (array &$taches) use ($id) {
            $i = findIndex($taches, $id);
            if ($i === null) {
                return [404, ['error' => 'Tache introuvable.'], false];
            }
            $taches[$i]['fait'] = empty($taches[$i]['fait']);
            return [200, $taches[$i], true];
        });
        break;

    case 'DELETE':
        if ($id === null) {
            fail(400, 'Identifiant manquant (api.php?id=...).');
        }
        withTaches(true, function (array &$taches) use ($id) {
            $i = findIndex($taches, $id);
            if ($i === null) {
                return [404, ['error' => 'Tache introuvable.'], false];
            }
            array_splice($taches, $i, 1);
            return [200, ['success' => true, 'id' => $id], true];
        });
        break;

    default:
        header('Allow: GET, POST, PATCH, DELETE');
        fail(405, 'Methode non autorisee.');
}
