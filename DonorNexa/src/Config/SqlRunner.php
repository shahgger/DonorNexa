<?php
namespace App\Config;

use PDO;
use PDOException;
use App\Exceptions\DatabaseException;

/**
 * SqlRunner
 * Runs a .sql file ONE statement at a time, so that if any statement
 * fails we get a clear error (instead of MySQL silently skipping the rest).
 * Understands BEGIN ... END blocks used by the trigger in schema.sql.
 */
class SqlRunner
{
    /** Splits an SQL script into individual statements. */
    public static function splitStatements(string $sql): array
    {
        $statements = [];
        $current = '';
        $blockDepth = 0;

        foreach (preg_split('/\R/', $sql) as $line) {
            $trimmed = trim($line);

            // skip blank lines and "-- comment" lines
            if ($trimmed === '' || strpos($trimmed, '--') === 0) {
                continue;
            }

            if (preg_match('/^BEGIN\b/i', $trimmed)) {
                $blockDepth++;
            }
            if ($blockDepth > 0 && preg_match('/^END\s*;?$/i', $trimmed)) {
                $blockDepth--;
            }

            $current .= $line . "\n";

            // a statement ends with ";" when we are not inside BEGIN ... END
            if ($blockDepth === 0 && substr($trimmed, -1) === ';') {
                $statements[] = trim($current);
                $current = '';
            }
        }

        if (trim($current) !== '') {
            $statements[] = trim($current);
        }
        return $statements;
    }

    /** Executes every statement in the file; throws on the first failure. */
    public static function runFile(PDO $pdo, string $file): int
    {
        if (!file_exists($file)) {
            throw new DatabaseException("SQL file not found: {$file}");
        }

        $count = 0;
        foreach (self::splitStatements(file_get_contents($file)) as $statement) {
            try {
                $pdo->exec($statement);
                $count++;
            } catch (PDOException $e) {
                $preview = substr(preg_replace('/\s+/', ' ', $statement), 0, 120);
                throw new DatabaseException(
                    "Error in " . basename($file) . " (statement #" . ($count + 1) . "): "
                    . $e->getMessage() . " -- near: {$preview}..."
                );
            }
        }
        return $count;
    }
}
