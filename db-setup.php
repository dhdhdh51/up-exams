<?php
/**
 * UP Exams – Database Setup Script
 * Run this ONCE to create all tables, then DELETE it immediately.
 *
 * Usage: Visit https://yourdomain.com/db-setup.php in browser
 *        OR run: php db-setup.php  (CLI)
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

// ── Load config ──────────────────────────────────────────────
$configFile = __DIR__ . '/config.php';
if (!file_exists($configFile)) {
    die('<h2>config.php not found.</h2><p>Edit config.php with your database credentials first.</p>');
}
require_once $configFile;

$isCLI = php_sapi_name() === 'cli';
function out(string $msg, string $type = 'info'): void {
    global $isCLI;
    if ($isCLI) {
        $prefix = ['info'=>'[·]','ok'=>'[✓]','error'=>'[✗]','warn'=>'[!]'][$type] ?? '[·]';
        echo "$prefix $msg\n";
    } else {
        $cls = ['info'=>'#0ea5e9','ok'=>'#22c55e','error'=>'#ef4444','warn'=>'#f59e0b'][$type] ?? '#94a3b8';
        echo "<p style='margin:.3rem 0;color:{$cls};font-family:monospace'>" . htmlspecialchars($msg) . "</p>\n";
        if (ob_get_level()) ob_flush();
        flush();
    }
}

if (!$isCLI) {
    echo <<<HTML
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>UP Exams – DB Setup</title>
<style>
  *{box-sizing:border-box}
  body{background:#0f172a;color:#e2e8f0;font-family:system-ui,sans-serif;padding:2rem;margin:0}
  .card{max-width:720px;margin:0 auto;background:#1e293b;border-radius:12px;padding:2rem;box-shadow:0 20px 60px rgba(0,0,0,.5)}
  h1{color:#a78bfa;margin-top:0}
  pre{background:#0f172a;padding:1rem;border-radius:8px;overflow-x:auto;font-size:.85rem}
  .badge{display:inline-block;padding:.2rem .6rem;border-radius:4px;font-size:.75rem;font-weight:700}
  .ok{background:#14532d;color:#86efac}.err{background:#7f1d1d;color:#fca5a5}
  hr{border-color:#334155;margin:1.5rem 0}
  a.btn{display:inline-block;margin-top:1rem;padding:.6rem 1.2rem;background:linear-gradient(135deg,#7c3aed,#4f46e5);color:#fff;border-radius:8px;text-decoration:none;font-weight:600}
</style>
</head><body><div class="card">
<h1>🛠 UP Exams – Database Setup</h1>
HTML;
}

// ── Connect ──────────────────────────────────────────────────
out("Connecting to MySQL: " . DB_HOST . " / " . DB_NAME);
try {
    $dsn = "mysql:host=" . DB_HOST . ";charset=utf8mb4";
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    out("Connected to MySQL server.", 'ok');
} catch (PDOException $e) {
    out("Connection FAILED: " . $e->getMessage(), 'error');
    if (!$isCLI) echo "</div></body></html>";
    exit(1);
}

// ── Create database if needed ─────────────────────────────────
try {
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `" . DB_NAME . "`");
    out("Database `" . DB_NAME . "` ready.", 'ok');
} catch (PDOException $e) {
    out("Database create FAILED: " . $e->getMessage(), 'error');
    exit(1);
}

// ── Load schema.sql ───────────────────────────────────────────
$schemaFile = __DIR__ . '/schema.sql';
if (!file_exists($schemaFile)) {
    out("schema.sql not found at: $schemaFile", 'error');
    exit(1);
}

$sql = file_get_contents($schemaFile);
out("schema.sql loaded (" . number_format(strlen($sql)) . " bytes).", 'ok');

// ── Parse SQL into individual statements robustly ─────────────
// Handles: multi-line statements, string literals with semicolons,
// inline comments, block comments, DELIMITER changes (none used here)
function parseSqlStatements(string $sql): array {
    $statements = [];
    $current    = '';
    $inString   = false;
    $strChar    = '';
    $inBlock    = false;
    $len        = strlen($sql);
    $i          = 0;

    while ($i < $len) {
        $ch = $sql[$i];

        // Inside block comment /* ... */
        if ($inBlock) {
            if ($ch === '*' && isset($sql[$i+1]) && $sql[$i+1] === '/') {
                $i += 2; $inBlock = false; continue;
            }
            $i++; continue;
        }

        // Inside string literal
        if ($inString) {
            if ($ch === '\\') { $current .= $ch . ($sql[$i+1] ?? ''); $i += 2; continue; }
            if ($ch === $strChar) { $inString = false; }
            $current .= $ch; $i++; continue;
        }

        // Block comment start
        if ($ch === '/' && isset($sql[$i+1]) && $sql[$i+1] === '*') {
            $i += 2; $inBlock = true; continue;
        }

        // Line comment  -- or #
        if (($ch === '-' && isset($sql[$i+1]) && $sql[$i+1] === '-') || $ch === '#') {
            while ($i < $len && $sql[$i] !== "\n") $i++;
            continue;
        }

        // String start
        if ($ch === '\'' || $ch === '"' || $ch === '`') {
            $inString = true; $strChar = $ch; $current .= $ch; $i++; continue;
        }

        // Statement terminator
        if ($ch === ';') {
            $stmt = trim($current);
            if ($stmt !== '') $statements[] = $stmt;
            $current = ''; $i++; continue;
        }

        $current .= $ch; $i++;
    }

    $last = trim($current);
    if ($last !== '') $statements[] = $last;

    return $statements;
}

$statements = parseSqlStatements($sql);
out("Parsed " . count($statements) . " SQL statements.", 'info');

// ── Execute statements ────────────────────────────────────────
$pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
$pdo->exec("SET NAMES utf8mb4");

$ok = $skip = $fail = 0;
$errors = [];

foreach ($statements as $idx => $stmt) {
    // Skip empty / pure-comment
    if (empty($stmt) || preg_match('/^(SET\s+FOREIGN_KEY_CHECKS|SET\s+SQL_MODE|SET\s+time_zone)/i', $stmt)) {
        // Still execute SET statements
        try { $pdo->exec($stmt); } catch (PDOException $e) {}
        $skip++; continue;
    }

    try {
        $pdo->exec($stmt);
        $ok++;
    } catch (PDOException $e) {
        // Skip "already exists" errors gracefully
        $errCode = $e->getCode();
        $errMsg  = $e->getMessage();
        if (str_contains($errMsg, 'already exists') || $errCode == '42S01') {
            $skip++;
        } else {
            $fail++;
            $errors[] = "[stmt " . ($idx+1) . "] " . substr($stmt, 0, 80) . "…\n  → " . $errMsg;
        }
    }
}

$pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

out("Executed: {$ok} OK, {$skip} skipped (already exist), {$fail} failed.", $fail > 0 ? 'warn' : 'ok');

if ($errors) {
    out("Errors:", 'error');
    foreach ($errors as $e) out("  " . $e, 'error');
}

// ── Verify key tables exist ───────────────────────────────────
if (!$isCLI) echo "<hr>";
out("Verifying tables...", 'info');

$required = ['users','categories','topics','questions','options','tests','test_questions','attempts','attempt_answers','results','bookmarks','notes','settings'];
$missing  = [];
foreach ($required as $tbl) {
    try {
        $count = $pdo->query("SELECT COUNT(*) FROM `{$tbl}`")->fetchColumn();
        out("  ✓ {$tbl} ({$count} rows)", 'ok');
    } catch (PDOException $e) {
        out("  ✗ {$tbl} – MISSING", 'error');
        $missing[] = $tbl;
    }
}

// ── Final result ──────────────────────────────────────────────
if (!$isCLI) echo "<hr>";
if (empty($missing)) {
    out("All tables verified. Database is ready!", 'ok');
    out("⚠ DELETE this file now: rm db-setup.php", 'warn');
    if (!$isCLI) {
        echo '<a href="index.php" class="btn">→ Go to Site</a> ';
        echo '<a href="admin/index.php" class="btn" style="background:linear-gradient(135deg,#059669,#047857)">→ Admin Panel</a>';
    }
} else {
    out("FAILED – missing tables: " . implode(', ', $missing), 'error');
    out("Check your MySQL user has CREATE TABLE privileges.", 'warn');
}

if (!$isCLI) echo "</div></body></html>";
