<?php

// CLI-only data transfer into an already migrated, empty MariaDB/MySQL schema.
if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__).'/vendor/autoload.php';
$root = dirname(__DIR__);
Dotenv\Dotenv::createImmutable($root)->safeLoad();
$directory = $root.'/storage/app/private/migration-backups';
if (! is_dir($directory)) {
    mkdir($directory, 0700, true);
}
$stamp = gmdate('Ymd-His').'-'.bin2hex(random_bytes(3));
$backup = $directory.'/sqlite-'.$stamp.'.sqlite';
$source = new PDO('sqlite:'.$root.'/database/database.sqlite', options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$source->exec('VACUUM INTO '.$source->quote($backup));
copy($root.'/.env', $directory.'/env-'.$stamp.'.backup');
$source = new PDO('sqlite:'.$backup, options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$target = new PDO(
    'mysql:host='.($_ENV['DB_HOST'] ?? '127.0.0.1').';port='.($_ENV['DB_PORT'] ?? '3306').';dbname=SCGence;charset=utf8mb4',
    $_ENV['DB_USERNAME'] ?? 'root', $_ENV['DB_PASSWORD'] ?? '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false],
);
$identifier = static function (string $name): string {
    if (! preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $name)) {
        throw new RuntimeException('Unsupported database identifier.');
    }

    return '`'.$name.'`';
};
$tables = $source->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' AND name != 'migrations' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
foreach ($tables as $table) {
    if ((int) $target->query('SELECT COUNT(*) FROM '.$identifier($table))->fetchColumn() !== 0) {
        throw new RuntimeException('Destination table is not empty: '.$table.'. No existing records were overwritten.');
    }
}
$report = ['database' => 'SCGence', 'backup' => basename($backup), 'tables' => [], 'total_rows' => 0];
$target->exec('SET FOREIGN_KEY_CHECKS=0');
$target->beginTransaction();
try {
    foreach ($tables as $table) {
        $name = $identifier($table);
        $schema = $source->query('PRAGMA table_info('.$name.')')->fetchAll(PDO::FETCH_ASSOC);
        $columns = array_column($schema, 'name');
        $keys = array_filter($schema, static fn ($column) => $column['pk'] > 0);
        usort($keys, static fn ($a, $b) => $a['pk'] <=> $b['pk']);
        $sort = array_column($keys, 'name') ?: $columns;
        $order = ' ORDER BY '.implode(', ', array_map($identifier, $sort));
        $columnSql = implode(', ', array_map($identifier, $columns));
        $types = array_column($target->query('SHOW COLUMNS FROM '.$name)->fetchAll(PDO::FETCH_ASSOC), 'Type', 'Field');
        $normalize = static function (array $row) use ($types): array {
            foreach ($row as $column => &$value) {
                if ($value === null) {
                    continue;
                }
                $value = (string) $value;
                if ($types[$column] === 'date') {
                    $value = substr($value, 0, 10);
                }
            }

            return $row;
        };
        $rows = array_map($normalize, $source->query('SELECT '.$columnSql.' FROM '.$name.$order)->fetchAll(PDO::FETCH_ASSOC));
        $insert = $target->prepare('INSERT INTO '.$name.' ('.$columnSql.') VALUES ('.implode(',', array_fill(0, count($columns), '?')).')');
        foreach ($rows as $row) {
            $insert->execute(array_values($row));
        }
        $copied = array_map($normalize, $target->query('SELECT '.$columnSql.' FROM '.$name.$order)->fetchAll(PDO::FETCH_ASSOC));
        $hash = hash('sha256', serialize($rows));
        if ($hash !== hash('sha256', serialize($copied))) {
            throw new RuntimeException('Copied records failed verification: '.$table);
        }
        $report['tables'][$table] = ['rows' => count($rows), 'sha256' => $hash];
        $report['total_rows'] += count($rows);
    }
    $foreignKeys = $target->query('SELECT TABLE_NAME,COLUMN_NAME,REFERENCED_TABLE_NAME,REFERENCED_COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL')->fetchAll(PDO::FETCH_ASSOC);
    foreach ($foreignKeys as $key) {
        $child = $identifier($key['TABLE_NAME']);
        $parent = $identifier($key['REFERENCED_TABLE_NAME']);
        $column = $identifier($key['COLUMN_NAME']);
        $parentColumn = $identifier($key['REFERENCED_COLUMN_NAME']);
        $missing = $target->query("SELECT COUNT(*) FROM $child c LEFT JOIN $parent p ON c.$column=p.$parentColumn WHERE c.$column IS NOT NULL AND p.$parentColumn IS NULL")->fetchColumn();
        if ($missing > 0) {
            throw new RuntimeException('Foreign key verification failed: '.$key['TABLE_NAME']);
        }
    }
    $target->commit();
} catch (Throwable $error) {
    if ($target->inTransaction()) {
        $target->rollBack();
    }
    throw $error;
} finally {
    $target->exec('SET FOREIGN_KEY_CHECKS=1');
}
foreach ($source->query('SELECT name,seq FROM sqlite_sequence')->fetchAll(PDO::FETCH_ASSOC) as $sequence) {
    if (in_array($sequence['name'], $tables, true)) {
        $target->exec('ALTER TABLE '.$identifier($sequence['name']).' AUTO_INCREMENT = '.((int) $sequence['seq'] + 1));
    }
}
file_put_contents($directory.'/copy-'.$stamp.'.json', json_encode($report, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
echo 'Verified '.$report['total_rows'].' records across '.count($tables).' tables. Backup/report: '.$directory.PHP_EOL;
