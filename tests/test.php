<?php
// Autograder cv09: 10 kontrol × 10 bodov. Spúšťa sa v GitHub Actions (.github/workflows/classroom.yml) alebo lokálne: php tests/test.php
declare(strict_types=1);

$root = dirname(__DIR__);
$prefix = '/student/test.user/it/cv09';
$port = 8765;
$score = 0;
$results = [];
$cookies = [];

function check(string $name, bool $ok, string $hint = ''): void
{
    global $score, $results;
    $score += $ok ? 10 : 0;
    $results[] = sprintf('%s %s%s', $ok ? '✔' : '✘', $name, $ok || $hint === '' ? '' : "  → $hint");
}

/** HTTP požiadavka na php -S; vráti [stavový kód, telo, hlavičky]. Cookies si pamätá v $cookies (cookie jar ako prehliadač). */
function req(string $method, string $path, array $data = [], bool $withCookies = true): array
{
    global $prefix, $port, $cookies;
    $header = '';
    if ($withCookies && $cookies !== []) {
        $pairs = [];
        foreach ($cookies as $k => $v) {
            $pairs[] = "$k=$v";
        }
        $header .= 'Cookie: ' . implode('; ', $pairs) . "\r\n";
    }
    $opts = ['method' => $method, 'ignore_errors' => true, 'timeout' => 10, 'follow_location' => 0];
    if ($method === 'POST') {
        $header .= "Content-Type: application/x-www-form-urlencoded\r\n";
        $opts['content'] = http_build_query($data);
    }
    $opts['header'] = $header;
    $ctx = stream_context_create(['http' => $opts]);
    $body = @file_get_contents("http://127.0.0.1:$port$prefix$path", false, $ctx);
    $status = 0;
    $headers = [];
    foreach ($http_response_header ?? [] as $h) {
        if (preg_match('#^HTTP/\S+ (\d{3})#', $h, $m)) {
            $status = (int) $m[1];
        } elseif (str_contains($h, ':')) {
            [$k, $v] = explode(':', $h, 2);
            $k = strtolower(trim($k));
            $v = trim($v);
            if ($k === 'set-cookie') {
                if (preg_match('/^([^=]+)=([^;]*)/', $v, $c)) {
                    $cookies[$c[1]] = $c[2];
                }
            } else {
                $headers[$k] = $v;
            }
        }
    }
    return [$status, (string) $body, $headers];
}

function get(string $path): array
{
    return req('GET', $path);
}

function csrf(string $path): string
{
    [, $html] = get($path);
    return preg_match('/name=["\']csrf["\']\s+value=["\']([^"\']+)["\']/', $html, $m) ? $m[1] : '';
}

function isJson(array $headers): bool
{
    return str_contains(strtolower($headers['content-type'] ?? ''), 'application/json');
}

// --- statické kontroly súborov -------------------------------------------------
$lookupCtl = @file_get_contents("$root/src/Controller/LookupController.php") ?: '';
$children  = 0;
foreach (glob("$root/src/Controller/*.php") as $f) {
    if (preg_match('/extends\s+LookupController\b/', (string) file_get_contents($f))) {
        $children++;
    }
}
check('src/Controller/LookupController.php: abstract, store() a delete(); aspoň 2 controllery z neho dedia',
    preg_match('/abstract\s+class\s+LookupController/', $lookupCtl) === 1 && str_contains($lookupCtl, 'function store(') && str_contains($lookupCtl, 'function delete(') && $children >= 2,
    "LookupController s index(), store(), delete(); controller každého číselníka: extends LookupController (nájdených $children) (úloha 10.2)");

$baseModel = @file_get_contents("$root/src/Model/BaseModel.php") ?: '';
$baseCtl   = @file_get_contents("$root/src/Controller/BaseController.php") ?: '';
check('BaseModel: fields() a add(); BaseController: requireAdmin()',
    preg_match('/function\s+fields\s*\(/', $baseModel) === 1 && preg_match('/function\s+add\s*\(/', $baseModel) === 1 && preg_match('/function\s+requireAdmin\s*\(/', $baseCtl) === 1,
    'BaseModel::fields(), BaseModel::add(array $data), BaseController::requireAdmin() (úloha 10.2)');

$list = @file_get_contents("$root/views/list.twig") ?: '';
check('views/list.twig: formulár pre admina (fields) a mazanie (/delete) s csrf_field()',
    str_contains($list, 'fields') && str_contains($list, '/delete') && str_contains($list, 'csrf_field'),
    'formulár z fields a tlačidlo Zmazať (POST …/{id}/delete s {{ csrf_field() }}) len pre admina (úloha 10.3)');

// model main entity = súbor s beginTransaction; musí mať aspoň 2 metódy save…() (pivot bez atribútov + pivot s atribútmi)
$mainModel = '';
foreach (glob("$root/src/Model/*.php") as $f) {
    $c = (string) file_get_contents($f);
    if (str_contains($c, 'beginTransaction')) {
        $mainModel = $c;
        break;
    }
}
preg_match_all('/function\s+save\w+\s*\(/', $mainModel, $mm);
$saves = count($mm[0]);
preg_match_all('/function\s+get\w+\s*\(int\s+\$\w+\)/', $mainModel, $mg);
check('Model main entity: aspoň 2 metódy save…() (obidve pivot table) v transakcii a metóda get…() s JOIN pre pivot s atribútmi',
    $saves >= 2 && preg_match('/JOIN\s+\w+(\s+(AS\s+)?\w+)?\s+ON/i', $mainModel) === 1,
    "nájdených save…(): $saves; get<Pivot>() s JOIN na lookup table a save<Pivot>() s DELETE + INSERT s atribútmi (úlohy 10.4, 10.6)");

$form = @file_get_contents("$root/views/form.twig") ?: '';
preg_match_all('/name=["\'](\w+)\[\]["\']/', $form, $mf);
$arrayFields = array_unique($mf[1]);
check('views/form.twig: riadky pivot table s atribútmi – aspoň 2 rôzne polia name="…[]" (lookup + atribút)',
    count($arrayFields) >= 2,
    'polia <lookup>_id[], <atribút>[] … v každom riadku (nájdené: ' . implode(', ', $arrayFields) . ') (úloha 10.5)');

$readme = @file_get_contents("$root/README.md") ?: '';
$sections = 0;
foreach (['/erDiagram/u', '/API/u', '/spusten|running|install/iu', '/účt|Účt|accounts|account/iu', '/adres|address/iu'] as $re) {
    if (preg_match($re, $readme)) {
        $sections++;
    }
}
check('README.md: dokumentácia aplikácie (ER diagram, spustenie, účty, adresy, API), nie zadanie',
    strlen($readme) > 1500 && $sections >= 4 && !str_contains($readme, 'Úloha 10.1'),
    (str_contains($readme, 'Úloha 10.1') ? 'README.md stále obsahuje text zadania (Úloha 10.1 …) – nahraď celý súbor dokumentáciou svojej aplikácie; ' : '') . "README podľa README-sablona.md: erDiagram, Spustenie, Účty, Adresy, API (nájdené sekcie: $sections/5, dĺžka " . strlen($readme) . ') (úloha 10.9)');

// --- HTTP kontroly cez php -S ----------------------------------------------------
$cmd = sprintf('php -S 127.0.0.1:%d %s > /dev/null 2>&1 & echo $!', $port, escapeshellarg("$root/tests/router.php"));
$pid = (int) trim((string) shell_exec($cmd));
usleep(800000);

$ix = @file_get_contents("$root/index.php") ?: '';
preg_match_all('#->get\(\s*[\'"](/api/[a-z0-9_\-]+)[\'"]#i', $ix, $ma);
$apiPlain = array_values(array_unique($ma[1]));                           // /api/recipes, /api/categories, …
preg_match_all('#->get\(\s*[\'"](/api/[a-z0-9_\-]+)/\{[a-z_]+\}[\'"]#i', $ix, $me);
$entityCandidates = array_values(array_unique($me[1])) ?: ['/api/recipes'];
$entity = $entityCandidates[0];

$lists = 0;                                                               // koľko route /api/X vráti JSON pole záznamov
$why   = [];
foreach ($apiPlain as $p) {
    [$s, $b, $h] = get($p);
    $j = json_decode($b, true);
    if ($s === 200 && isJson($h) && is_array($j) && array_is_list($j)) {
        $lists++;
    } else {
        $why[] = "$p → $s";                                               // vlastný endpoint (napr. /api/stats) môže vrátiť objekt – nepočíta sa, nevadí
    }
}
check("GET /api/<main entity> a GET /api/<lookup>: aspoň 4 route /api/… bez {id} vracajú 200 JSON pole ($lists z " . count($apiPlain) . ')',
    $lists >= 4,
    'route GET /api/<main entity> a GET /api/<lookup> pre každý číselník v index.php; každá vracia Response::json(getAll()) ' . ($why ? '(bez poľa: ' . implode(', ', $why) . ')' : '') . ' (úloha 10.7)');

// main entity = kandidát /api/X/{id}, ktorého detail má aspoň 2 kľúče s poľom (obidve pivot table); inak prvý kandidát
$s = 0; $h = []; $one = null; $arrKeys = 0; $firstId = 1;
foreach ($entityCandidates as $cand) {
    [$s1, $b1] = get($cand);
    $lst = json_decode($b1, true);
    $id = is_array($lst) && isset($lst[0]['id']) ? (int) $lst[0]['id'] : 1;
    [$s2, $b2, $h2] = get("$cand/$id");
    $o = json_decode($b2, true);
    $keys = 0;
    foreach (is_array($o) ? $o : [] as $v) {
        if (is_array($v)) {
            $keys++;
        }
    }
    if ($one === null || $keys >= 2) {
        [$entity, $firstId, $s, $one, $h, $arrKeys] = [$cand, $id, $s2, $o, $h2, $keys];
    }
    if ($keys >= 2) {
        break;
    }
}
check("GET $entity/$firstId → JSON objekt s aspoň 2 kľúčmi s poľom (obidve pivot table)",
    $s === 200 && isJson($h) && is_array($one) && $arrKeys >= 2,
    "stavový kód $s, kľúčov s poľom: $arrKeys; show() v ApiController pridá kľúč pre každú pivot table (úloha 10.7)");

// lookup s POST route: prvá route ->post('/X', [..., 'store'])
preg_match_all('#->post\(\s*[\'"](/[a-z0-9_\-]+)[\'"]\s*,\s*\[[^\]]*[\'"]store[\'"]#i', $ix, $mp);
$lookupRoute = '';
foreach ($mp[1] as $r) {
    if ('/api' . $r !== $entity) {                                        // POST /recipes je store main entity, nie číselník – preskočiť
        $lookupRoute = $r;
        break;
    }
}
$lookupIsLookup = $lookupRoute !== '';
// bez prihlásenia: POST /<lookup>/1/delete → redirect na /login (302)
$tok = csrf('/login');                                                    // token z formulára prihlásenia (zoznam číselníka bez admina formulár nemá)
[$sAnon] = req('POST', "$lookupRoute/1/delete", ['csrf' => $tok]);
check("POST $lookupRoute/1/delete bez prihlásenia → 302 (redirect na /login)",
    $lookupIsLookup && $sAnon === 302,
    $lookupRoute === '' ? 'v index.php chýba route POST /<lookup> → store (úloha 10.3)' : "stavový kód $sAnon; requireAdmin() volá requireLogin() → redirect (úloha 10.3)");

// prihlásený user bez roly admin: POST /<lookup> → 403
// Testovací user sa vloží priamo do databázy (rola user): registrácia cez formulár závisí od vlastných pravidiel hesla v každej aplikácii.
$user = 'tester' . random_int(1000, 9999);
$pass = 'Heslo1234';
$created = false;
try {
    $cfg = require "$root/config.php";
    $pdo = new PDO("mysql:host={$cfg['host']};dbname={$cfg['dbname']};charset=utf8mb4", $cfg['user'], $cfg['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $cols = $pdo->query('SHOW COLUMNS FROM users')->fetchAll(PDO::FETCH_COLUMN);
    $passCol = current(array_filter($cols, fn ($c) => stripos($c, 'pass') !== false)) ?: 'password_hash';
    $nameCol = in_array('username', $cols, true) ? 'username' : (current(array_filter($cols, fn ($c) => preg_match('/name|login|mail/i', $c) === 1)) ?: 'username');
    $data = [$nameCol => $user, $passCol => password_hash($pass, PASSWORD_DEFAULT)];
    if (in_array('role', $cols, true)) {
        $data['role'] = 'user';
    }
    if (in_array('email', $cols, true) && !isset($data['email'])) {
        $data['email'] = "$user@example.com";
    }
    $pdo->prepare('INSERT INTO users (' . implode(', ', array_keys($data)) . ') VALUES (' . implode(', ', array_fill(0, count($data), '?')) . ')')->execute(array_values($data));
    $created = true;
} catch (Throwable $e) {
    $created = false;
}
if (!$created) {                                                          // záloha: registrácia cez formulár
    $t = csrf('/register');
    req('POST', '/register', ['username' => $user, 'password' => $pass, 'password2' => $pass, 'email' => "$user@example.com", 'csrf' => $t]);
}
$t = csrf('/login');
[$sLogin] = req('POST', '/login', ['username' => $user, 'password' => $pass, 'csrf' => $t]);
// platný CSRF token prihláseného usera: z prvej stránky, ktorá má formulár (zoznam číselníka ho pre rolu user nemá, layout má odhlásenie)
$t = '';
foreach (array_filter([$lookupRoute, '/', substr($entity, 4) . '/new', '/login']) as $page) {
    $t = csrf($page);
    if ($t !== '') {
        break;
    }
}
[$sUser, $bUser] = req('POST', $lookupRoute, ['name' => 'test', 'csrf' => $t]);
check("POST $lookupRoute ako prihlásený user (bez roly admin) → 403",
    $lookupIsLookup && $sLogin === 302 && $t !== '' && $sUser === 403,
    ($sLogin !== 302 ? "prihlásenie testovacieho usera vrátilo $sLogin (čaká sa 302); " : '') . ($t === '' ? 'na stránkach prihláseného usera chýba csrf_field(); ' : '') . "POST $sUser; store() v LookupController začína requireAdmin() → 403 pre rolu user (úloha 10.3)");

if ($pid) {
    exec("kill $pid 2>/dev/null");
}

echo implode("\n", $results), "\n\n", "Body: $score / 100\n";
exit($score === 100 ? 0 : 1);
