<?php
declare(strict_types=1);

/** Lit les variables DB_* depuis le fichier .env sans dépendance externe. */
function lireEnv(string $chemin): array
{
    $env = [];
    if (is_file($chemin) && is_readable($chemin)) {
        foreach (file($chemin, FILE_IGNORE_NEW_LINES) as $ligne) {
            $ligne = trim($ligne);
            if ($ligne === '' || str_starts_with($ligne, '#') || !str_contains($ligne, '=')) {
                continue;
            }

            [$cle, $valeur] = explode('=', $ligne, 2);
            $cle = trim($cle);
            $valeur = trim($valeur);
            if ($valeur !== '' && (($valeur[0] === '"' && str_ends_with($valeur, '"')) || ($valeur[0] === "'" && str_ends_with($valeur, "'")))) {
                $valeur = substr($valeur, 1, -1);
            }

            if (in_array($cle, ['DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD'], true)) {
                $env[$cle] = $valeur;
            }
        }
    }

    // En production, les secrets doivent venir des variables d'environnement du service.
    foreach (['DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD'] as $cle) {
        $valeur = getenv($cle);
        if ($valeur !== false) {
            $env[$cle] = $valeur;
        }
    }

    foreach (['DB_HOST', 'DB_DATABASE', 'DB_USERNAME'] as $obligatoire) {
        if (!isset($env[$obligatoire]) || $env[$obligatoire] === '') {
            throw new RuntimeException("La variable {$obligatoire} manque dans le fichier .env.");
        }
    }

    return $env;
}

function connecter(array $env): PDO
{
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $env['DB_HOST'],
        $env['DB_PORT'] ?? '3306',
        $env['DB_DATABASE']
    );

    return new PDO($dsn, $env['DB_USERNAME'], $env['DB_PASSWORD'] ?? '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

function e(mixed $valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$erreur = null;
$version = null;
$tables = [];
$table = null;
$lignes = [];
$nomBase = '';

try {
    $env = lireEnv(__DIR__ . DIRECTORY_SEPARATOR . '.env');
    $nomBase = $env['DB_DATABASE'];
    $pdo = connecter($env);

    $version = $pdo->query('SELECT VERSION()')->fetchColumn();
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

    // Le nom de table vient exclusivement de la liste obtenue auprès de MySQL.
    $demande = $_GET['table'] ?? ($tables[0] ?? null);
    if (is_string($demande) && in_array($demande, $tables, true)) {
        $table = $demande;
        $tableSql = '`' . str_replace('`', '``', $table) . '`';
        $stmt = $pdo->query("SELECT * FROM {$tableSql} LIMIT 20");
        $lignes = $stmt->fetchAll();
    }
} catch (Throwable $ex) {
    error_log('[DB] ' . $ex->getMessage());
    $erreur = 'Connexion impossible. Vérifiez le fichier .env, les identifiants et que MySQL est démarré.';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Connexion MySQL</title>
  <style>
    body{font-family:system-ui,sans-serif;max-width:960px;margin:2rem auto;padding:0 1rem;color:#1b2336}
    .ok{background:#dcfce7;border-left:4px solid #16a34a;padding:.7rem 1rem;border-radius:6px}
    .ko{background:#fee2e2;border-left:4px solid #dc2626;padding:.7rem 1rem;border-radius:6px}
    nav a{display:inline-block;margin:.2rem;padding:.3rem .8rem;border:1px solid #cbd5e1;border-radius:99px;text-decoration:none;color:inherit}
    nav a.on{background:#22c55e;border-color:#22c55e}
    .tw{overflow-x:auto}
    table{border-collapse:collapse;width:100%;font-size:.9rem}
    th,td{border:1px solid #e2e8f0;padding:.4rem .6rem;text-align:left}
    th{background:#f1f5f9}
  </style>
</head>
<body>
  <h1>Connexion à la base <code><?= e($nomBase) ?></code></h1>

  <?php if ($erreur !== null): ?>
    <p class="ko">❌ <?= e($erreur) ?></p>
  <?php else: ?>
    <p class="ok">✅ Connecté — MySQL <?= e($version) ?> · <?= count($tables) ?> table(s)</p>

    <h2>Tables</h2>
    <nav>
      <?php foreach ($tables as $t): ?>
        <a href="?table=<?= e(urlencode((string) $t)) ?>" class="<?= $t === $table ? 'on' : '' ?>"><?= e($t) ?></a>
      <?php endforeach; ?>
    </nav>

    <?php if ($table !== null): ?>
      <h2>Table <code><?= e($table) ?></code> (20 premières lignes)</h2>
      <?php if (!$lignes): ?>
        <p>Aucune donnée.</p>
      <?php else: ?>
        <div class="tw">
          <table>
            <tr><?php foreach (array_keys($lignes[0]) as $col): ?><th><?= e($col) ?></th><?php endforeach; ?></tr>
            <?php foreach ($lignes as $ligne): ?>
              <tr><?php foreach ($ligne as $valeur): ?><td><?= e($valeur ?? 'NULL') ?></td><?php endforeach; ?></tr>
            <?php endforeach; ?>
          </table>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  <?php endif; ?>
</body>
</html>
