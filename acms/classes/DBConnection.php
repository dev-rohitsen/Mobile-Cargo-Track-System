<?php
if (!defined('DB_SERVER')) {
    require_once(__DIR__ . "/../initialize.php");
}

if (!defined('MYSQLI_ASSOC')) define('MYSQLI_ASSOC', 1);
if (!defined('MYSQLI_NUM')) define('MYSQLI_NUM', 2);
if (!defined('MYSQLI_BOTH')) define('MYSQLI_BOTH', 3);

class D1Result {
    private $rows = [];
    private $index = 0;
    public $num_rows = 0;

    public function __construct(array $rows = []) {
        $this->rows = array_values($rows);
        $this->num_rows = count($this->rows);
    }

    public function fetch_assoc() {
        if ($this->index >= $this->num_rows) {
            return null;
        }
        return $this->rows[$this->index++];
    }

    public function fetch_array($mode = MYSQLI_BOTH) {
        $row = $this->fetch_assoc();
        if ($row === null) {
            return null;
        }
        if ($mode === MYSQLI_ASSOC) {
            return $row;
        }
        $num = array_values($row);
        if ($mode === MYSQLI_NUM) {
            return $num;
        }
        return array_merge($row, $num);
    }

    public function fetch_all($mode = MYSQLI_NUM) {
        $out = [];
        while (($row = $this->fetch_array($mode)) !== null) {
            $out[] = $row;
        }
        return $out;
    }

    public function free() {}
    public function free_result() {}
}

class D1Stmt {
    private $conn;
    private $sql;
    private $params = [];
    private $result = null;
    public $error = '';
    public $affected_rows = 0;
    public $insert_id = 0;

    public function __construct(D1MysqliCompat $conn, string $sql) {
        $this->conn = $conn;
        $this->sql = $sql;
    }

    public function bind_param($types, &...$vars) {
        $this->params = [];
        foreach ($vars as $v) {
            $this->params[] = $v;
        }
        return true;
    }

    public function execute() {
        $res = $this->conn->executeQuery($this->sql, $this->params);
        $this->error = $this->conn->error;
        $this->affected_rows = $this->conn->affected_rows;
        $this->insert_id = $this->conn->insert_id;
        if ($res === false) {
            $this->result = null;
            return false;
        }
        if ($res instanceof D1Result) {
            $this->result = $res;
        } else {
            $this->result = new D1Result([]);
        }
        return true;
    }

    public function get_result() {
        return $this->result;
    }

    public function close() {
        return true;
    }
}

class D1MysqliCompat {
    private $accountId;
    private $databaseId;
    private $apiToken;
    public $error = '';
    public $errno = 0;
    public $insert_id = 0;
    public $affected_rows = 0;

    public function __construct(string $accountId, string $databaseId, string $apiToken) {
        $this->accountId = $accountId;
        $this->databaseId = $databaseId;
        $this->apiToken = $apiToken;
    }

    public function real_escape_string($str) {
        $str = (string)$str;
        $str = str_replace("\0", '', $str);
        return str_replace("'", "''", $str);
    }

    public function prepare($sql) {
        return new D1Stmt($this, $sql);
    }

    public function query($sql) {
        return $this->executeQuery($sql, []);
    }

    public function executeQuery(string $sql, array $params = []) {
        $this->error = '';
        $this->errno = 0;
        $this->insert_id = 0;
        $this->affected_rows = 0;

        $translatedSql = $this->translateSql($sql);

        $url = "https://api.cloudflare.com/client/v4/accounts/{$this->accountId}/d1/database/{$this->databaseId}/query";
        $payload = ['sql' => $translatedSql];
        if (!empty($params)) {
            $payload['params'] = array_values($params);
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $this->apiToken,
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_TIMEOUT => 30,
        ]);

        $response = curl_exec($ch);
        $curlErr = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false) {
            $this->error = 'D1 HTTP error: ' . $curlErr;
            $this->errno = 1;
            return false;
        }

        $data = json_decode($response, true);
        if (!is_array($data) || empty($data['success'])) {
            $msg = 'D1 API error (HTTP ' . $httpCode . ')';
            if (!empty($data['errors'][0]['message'])) {
                $msg = $data['errors'][0]['message'];
            }
            $this->error = $msg;
            $this->errno = 1;
            return false;
        }

        $first = $data['result'][0] ?? [];
        if (isset($first['meta'])) {
            $this->insert_id = (int)($first['meta']['last_row_id'] ?? 0);
            $this->affected_rows = (int)($first['meta']['changes'] ?? 0);
        }

        $trimmed = ltrim($translatedSql);
        if (preg_match('/^(SELECT|PRAGMA|WITH|EXPLAIN)\b/i', $trimmed)) {
            $rows = $first['results'] ?? [];
            return new D1Result($rows);
        }

        return true;
    }

    private function translateSql(string $sql): string {
        $sql = trim($sql);

        // 1. Replace unix_timestamp(CURRENT_TIMESTAMP) and unix_timestamp(col)
        $sql = preg_replace(
            '/unix_timestamp\s*\(\s*CURRENT_TIMESTAMP\s*\)/i',
            "CAST(strftime('%s', 'now') AS INTEGER)",
            $sql
        );
        $sql = preg_replace(
            '/unix_timestamp\s*\(\s*([^)]+?)\s*\)/i',
            "CAST(strftime('%s', $1) AS INTEGER)",
            $sql
        );

        // 2. Replace MySQL CONCAT(a, b, ...) with SQLite (COALESCE(a,'') || COALESCE(b,'') || ...)
        $sql = $this->replaceConcat($sql);

        // 3. Convert MySQL "INSERT INTO `table` SET col1 = val1, col2 = val2" to "INSERT INTO `table` (col1, col2) VALUES (val1, val2)"
        if (preg_match('/^INSERT\s+INTO\s+(`?[a-zA-Z0-9_]+`?)\s+SET\s+(.+)$/is', $sql, $m)) {
            $table = $m[1];
            $setClause = trim($m[2]);
            $pairs = $this->splitTopLevelCommas($setClause);
            $cols = [];
            $vals = [];
            foreach ($pairs as $pair) {
                $eqPos = $this->findTopLevelEquals($pair);
                if ($eqPos !== false) {
                    $cols[] = trim(substr($pair, 0, $eqPos));
                    $vals[] = trim(substr($pair, $eqPos + 1));
                }
            }
            if (!empty($cols)) {
                $sql = "INSERT INTO {$table} (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ")";
            }
        }

        return $sql;
    }

    private function replaceConcat(string $sql): string {
        while (preg_match('/\bCONCAT\s*\(/i', $sql, $m, PREG_OFFSET_CAPTURE)) {
            $start = $m[0][1];
            $openParen = strpos($sql, '(', $start);
            $closeParen = $this->findMatchingParen($sql, $openParen);
            if ($closeParen === false) {
                break;
            }
            $inner = substr($sql, $openParen + 1, $closeParen - $openParen - 1);
            $args = $this->splitTopLevelCommas($inner);
            $parts = array_map(function ($a) {
                return "COALESCE(" . trim($a) . ", '')";
            }, $args);
            $replacement = '(' . implode(' || ', $parts) . ')';
            $sql = substr($sql, 0, $start) . $replacement . substr($sql, $closeParen + 1);
        }
        return $sql;
    }

    private function findMatchingParen(string $str, int $openPos) {
        $len = strlen($str);
        $depth = 0;
        $inQuote = false;
        $quoteChar = '';
        for ($i = $openPos; $i < $len; $i++) {
            $ch = $str[$i];
            if ($inQuote) {
                if ($ch === $quoteChar) {
                    if ($i + 1 < $len && $str[$i + 1] === $quoteChar) {
                        $i++;
                    } else {
                        $inQuote = false;
                    }
                }
            } else {
                if ($ch === "'" || $ch === '"') {
                    $inQuote = true;
                    $quoteChar = $ch;
                } elseif ($ch === '(') {
                    $depth++;
                } elseif ($ch === ')') {
                    $depth--;
                    if ($depth === 0) {
                        return $i;
                    }
                }
            }
        }
        return false;
    }

    private function splitTopLevelCommas(string $str): array {
        $parts = [];
        $len = strlen($str);
        $depth = 0;
        $inQuote = false;
        $quoteChar = '';
        $start = 0;
        for ($i = 0; $i < $len; $i++) {
            $ch = $str[$i];
            if ($inQuote) {
                if ($ch === $quoteChar) {
                    if ($i + 1 < $len && $str[$i + 1] === $quoteChar) {
                        $i++;
                    } else {
                        $inQuote = false;
                    }
                }
            } else {
                if ($ch === "'" || $ch === '"') {
                    $inQuote = true;
                    $quoteChar = $ch;
                } elseif ($ch === '(') {
                    $depth++;
                } elseif ($ch === ')') {
                    $depth--;
                } elseif ($ch === ',' && $depth === 0) {
                    $parts[] = substr($str, $start, $i - $start);
                    $start = $i + 1;
                }
            }
        }
        $parts[] = substr($str, $start);
        return $parts;
    }

    private function findTopLevelEquals(string $str) {
        $len = strlen($str);
        $depth = 0;
        $inQuote = false;
        $quoteChar = '';
        for ($i = 0; $i < $len; $i++) {
            $ch = $str[$i];
            if ($inQuote) {
                if ($ch === $quoteChar) {
                    if ($i + 1 < $len && $str[$i + 1] === $quoteChar) {
                        $i++;
                    } else {
                        $inQuote = false;
                    }
                }
            } else {
                if ($ch === "'" || $ch === '"') {
                    $inQuote = true;
                    $quoteChar = $ch;
                } elseif ($ch === '(') {
                    $depth++;
                } elseif ($ch === ')') {
                    $depth--;
                } elseif ($ch === '=' && $depth === 0) {
                    return $i;
                }
            }
        }
        return false;
    }

    public function close() {
        return true;
    }
}

class DBConnection {
    public $conn;

    public function __construct() {
        if (!isset($this->conn)) {
            $accountId = defined('CF_ACCOUNT_ID') ? CF_ACCOUNT_ID : getenv('CF_ACCOUNT_ID');
            $databaseId = defined('CF_DATABASE_ID') ? CF_DATABASE_ID : getenv('CF_DATABASE_ID');
            $apiToken = defined('CF_API_TOKEN') ? CF_API_TOKEN : getenv('CF_API_TOKEN');

            if (empty($accountId) || empty($databaseId) || empty($apiToken)) {
                echo 'Cloudflare D1 credentials are not configured.';
                exit;
            }

            $this->conn = new D1MysqliCompat($accountId, $databaseId, $apiToken);
        }
    }

    public function __destruct() {
        if ($this->conn) {
            $this->conn->close();
        }
    }
}
?>
