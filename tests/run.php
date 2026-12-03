<?php
// Tests unitaires et fonctionnels pour le projet Tache-Ci (taches d'equipe).
// php tests/run.php
// Code de sortie 0 = tout est vert, 1 = au moins un test echoue.

$echecs = 0;
$total = 0;

function verifier(string $nom, bool $condition, string $detail = ''): void
{
    global $echecs, $total;
    $total++;
    if ($condition) {
        echo "[ OK ] $nom\n";
    } else {
        $echecs++;
        echo "[ECHEC] $nom" . ($detail !== '' ? " : $detail" : '') . "\n";
    }
}

$racine = dirname(__DIR__);
$dataDir = "$racine/data";
$exempleFile = "$dataDir/taches.example.json";
$exempleOriginal = file_exists($exempleFile) ? file_get_contents($exempleFile) : '[]';

// Copie api.php dans un dossier temporaire, remplace php://input par php://stdin
// (CLI-compatible) et DATA_DIR par un dossier temporaire.
// Retourne le chemin de la copie et du dossier de donnees.
function preparerApiTest(): array
{
    global $racine;

    $tmp = sys_get_temp_dir() . '/tacheci_test_' . bin2hex(random_bytes(4));
    mkdir($tmp, 0777, true);
    $dataTmp = $tmp . '/data';
    mkdir($dataTmp, 0777, true);

    $src = file_get_contents("$racine/api.php");
    // CLI : php://input n'existe pas, on utilise php://stdin.
    $src = str_replace("file_get_contents('php://input'", "file_get_contents('php://stdin'", $src);
    // Dossier de donnees temporaire.
    $src = str_replace("const DATA_DIR    = __DIR__ . '/data';", "const DATA_DIR    = '" . str_replace('\\', '/', $dataTmp) . "';", $src);

    $dst = "$tmp/api.php";
    file_put_contents($dst, $src);

    return [$dst, $dataTmp, $tmp];
}

// Appelle la copie de api.php dans un sous-processus avec la methode, l'id et le corps donnes.
// Retourne ['code' => int, 'body' => string, 'stderr' => string].
function appelerApi(string $apiPath, string $methode, ?string $id = null, ?array $body = null): array
{
    $wrapper = tempnam(sys_get_temp_dir(), 'tacheci_api_') . '.php';
    $inputFile = null;

    if ($body !== null) {
        $inputFile = tempnam(sys_get_temp_dir(), 'tacheci_input_') . '.json';
        file_put_contents($inputFile, json_encode($body));
    }

    $get = $id !== null ? "['id' => " . var_export($id, true) . "]" : '[]';
    $apiPathEscaped = str_replace('\\', '/', $apiPath);

    $code = '<?php
        $_SERVER["REQUEST_METHOD"] = ' . var_export($methode, true) . ';
        $_SERVER["SERVER_PROTOCOL"] = "HTTP/1.1";
        $_SERVER["CONTENT_TYPE"] = "application/json";
        $_GET = ' . $get . ';
        require ' . var_export($apiPathEscaped, true) . ';
    ';

    file_put_contents($wrapper, $code);

    $descriptors = [
        0 => $inputFile ? ["file", $inputFile, "r"] : ["file", "php://stdin", "r"],
        1 => ["pipe", "w"],
        2 => ["pipe", "w"],
    ];

    $proc = proc_open('"' . PHP_BINARY . '" "' . $wrapper . '"', $descriptors, $pipes);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exitCode = proc_close($proc);

    @unlink($wrapper);
    @unlink($inputFile);

    $result = ['code' => $exitCode, 'stdout' => $stdout, 'stderr' => $stderr];
    $jsonStart = strpos($stdout, "\r\n\r\n");
    if ($jsonStart === false) {
        $jsonStart = strpos($stdout, "\n\n");
    }
    $result['body'] = $jsonStart !== false ? substr($stdout, $jsonStart + 4) : trim($stdout);

    return $result;
}

function extraitJson(string $corps): ?array
{
    $corps = trim($corps);
    if ($corps === '') {
        return null;
    }
    return json_decode($corps, true);
}

// ---------------------------------------------------------------------------
// 1. Structure du projet
// ---------------------------------------------------------------------------

foreach (['api.php', 'index.html', 'taches.html', 'apropos.html', 'assets/css/style.css', 'assets/js/app.js'] as $f) {
    verifier("$f existe", is_file("$racine/$f"));
}
verifier('le dossier data/ existe', is_dir($dataDir));
verifier('taches.example.json existe', is_file($exempleFile));

// ---------------------------------------------------------------------------
// 2. taches.example.json est un JSON valide
// ---------------------------------------------------------------------------

$exemple = json_decode($exempleOriginal, true);
verifier('taches.example.json est un JSON valide', $exemple !== null, json_last_error_msg());
verifier('taches.example.json contient un tableau', is_array($exemple));

if (is_array($exemple)) {
    $valide = true;
    foreach ($exemple as $t) {
        if (!isset($t['id'], $t['titre'], $t['creeLe']) || !array_key_exists('fait', $t) || !is_bool($t['fait'])) {
            $valide = false;
            break;
        }
    }
    verifier('chaque tache a id, titre, fait (booleen), creeLe', $valide);
}

// ---------------------------------------------------------------------------
// 3. Syntaxe de tous les fichiers PHP du projet
// ---------------------------------------------------------------------------

$phpFiles = [];
foreach (glob("$racine/*.php") as $f) {
    $phpFiles[] = $f;
}
if (is_dir("$racine/tests")) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$racine/tests", FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if ($f->getExtension() === 'php') {
            $phpFiles[] = $f->getPathname();
        }
    }
}
foreach ($phpFiles as $fichier) {
    $sortie = [];
    exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($fichier) . ' 2>&1', $sortie, $code);
    $nom = ltrim(str_replace([$racine, '\\'], ['', '/'], $fichier), '/');
    verifier("syntaxe PHP valide : $nom", $code === 0, implode("\n", $sortie));
}

// ---------------------------------------------------------------------------
// 4. Tests fonctionnels de l'API (api.php en sous-processus, donnees temporaires)
// ---------------------------------------------------------------------------

[$apiPath, $dataTmp, $tmpDir] = preparerApiTest();
file_put_contents("$dataTmp/taches.json", $exempleOriginal);
$nbDepart = is_array($exemple) ? count($exemple) : 0;

// 4.1 GET liste
$r = appelerApi($apiPath, 'GET');
$d = extraitJson($r['body']);
verifier('GET liste renvoie un tableau', is_array($d), $r['body']);
if (is_array($d)) {
    verifier("GET liste contient $nbDepart tache(s)", count($d) === $nbDepart);
}

// 4.2 GET tache inexistante
$r = appelerApi($apiPath, 'GET', 'tache_inexistante');
$d = extraitJson($r['body']);
verifier('GET tache inexistante retourne une erreur', is_array($d) && isset($d['error']), $r['body']);

// 4.3 POST creer une tache
$r = appelerApi($apiPath, 'POST', null, ['titre' => 'Tache de test']);
$d = extraitJson($r['body']);
$tache = is_array($d) && !isset($d['error']) ? $d : null;
verifier(
    'POST cree une tache avec id, titre et fait=false',
    $tache !== null && isset($tache['id']) && $tache['titre'] === 'Tache de test' && $tache['fait'] === false,
    $r['body']
);
$idTache = $tache['id'] ?? null;

// 4.4 GET la tache creee
if ($idTache !== null) {
    $r = appelerApi($apiPath, 'GET', $idTache);
    $d = extraitJson($r['body']);
    verifier('GET tache creee retourne la bonne tache', is_array($d) && ($d['id'] ?? null) === $idTache && $d['titre'] === 'Tache de test', $r['body']);
}

// 4.5 PATCH coche puis decoche
if ($idTache !== null) {
    $r = appelerApi($apiPath, 'PATCH', $idTache);
    $d = extraitJson($r['body']);
    verifier('PATCH coche la tache', is_array($d) && ($d['fait'] ?? null) === true, $r['body']);

    $r = appelerApi($apiPath, 'PATCH', $idTache);
    $d = extraitJson($r['body']);
    verifier('PATCH decoche la tache', is_array($d) && ($d['fait'] ?? null) === false, $r['body']);
}

// 4.6 PATCH avec l'id dans le corps (contrat du mini-projet)
if ($idTache !== null) {
    $r = appelerApi($apiPath, 'PATCH', null, ['id' => $idTache]);
    $d = extraitJson($r['body']);
    verifier('PATCH accepte l\'id dans le corps', is_array($d) && ($d['fait'] ?? null) === true, $r['body']);
}

// 4.7 PATCH tache inexistante
$r = appelerApi($apiPath, 'PATCH', 'tache_inexistante');
$d = extraitJson($r['body']);
verifier('PATCH tache inexistante retourne une erreur', is_array($d) && isset($d['error']), $r['body']);

// 4.8 DELETE
if ($idTache !== null) {
    $r = appelerApi($apiPath, 'DELETE', $idTache);
    $d = extraitJson($r['body']);
    verifier('DELETE supprime la tache', is_array($d) && ($d['success'] ?? null) === true, $r['body']);

    $r = appelerApi($apiPath, 'GET', $idTache);
    $d = extraitJson($r['body']);
    verifier('GET tache supprimee retourne une erreur', is_array($d) && isset($d['error']), $r['body']);
}

// 4.9 POST titre vide
$r = appelerApi($apiPath, 'POST', null, ['titre' => '   ']);
$d = extraitJson($r['body']);
verifier('POST titre vide retourne une erreur', is_array($d) && isset($d['error']), $r['body']);

// 4.10 POST titre trop long
$r = appelerApi($apiPath, 'POST', null, ['titre' => str_repeat('a', 101)]);
$d = extraitJson($r['body']);
verifier('POST titre de 101 caracteres retourne une erreur', is_array($d) && isset($d['error']), $r['body']);

// 4.11 GET id invalide
$r = appelerApi($apiPath, 'GET', 'invalide!!');
$d = extraitJson($r['body']);
verifier('GET id invalide retourne une erreur', is_array($d) && isset($d['error']), $r['body']);

// 4.12 la liste est revenue a son etat de depart
$r = appelerApi($apiPath, 'GET');
$d = extraitJson($r['body']);
verifier('la liste finale a le meme nombre de taches qu\'au depart', is_array($d) && count($d) === $nbDepart, $r['body']);

// Nettoyage du dossier temporaire.
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tmpDir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $f) {
    if ($f->isDir()) {
        @rmdir($f->getPathname());
    } else {
        @unlink($f->getPathname());
    }
}
@rmdir($tmpDir);

// ---------------------------------------------------------------------------
echo "----\n";
echo ($total - $echecs) . "/$total tests reussis\n";
exit($echecs > 0 ? 1 : 0);
