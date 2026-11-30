<?php
error_reporting(E_ALL ^ E_NOTICE);
if (function_exists('date_default_timezone_set')) {
    @date_default_timezone_set('Asia/Kolkata');
}

// Database Configuration (WAMP5 Default: root / empty password)
$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'cinemanagari';

$CN_USE_MYSQLI = function_exists('mysqli_connect');
$CN_CONN = null;

if ($CN_USE_MYSQLI) {
    $CN_CONN = @mysqli_connect($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
    if (!$CN_CONN) {
        die("Database Connection Failed: " . mysqli_connect_error());
    }
    @mysqli_set_charset($CN_CONN, "utf8");
} else {
    $CN_CONN = @mysql_connect($DB_HOST, $DB_USER, $DB_PASS);
    if (!$CN_CONN) {
        die("Database Connection Failed: " . mysql_error());
    }
    if (!@mysql_select_db($DB_NAME, $CN_CONN)) {
        die("Database Selection Failed: " . mysql_error());
    }
    @mysql_query("SET NAMES 'utf8'", $CN_CONN);
}

// Universal DB Helper Functions (PHP 5 + PHP 8 Compatible)
function cn_query($sql) {
    global $CN_USE_MYSQLI, $CN_CONN;
    if ($CN_USE_MYSQLI) {
        return mysqli_query($CN_CONN, $sql);
    } else {
        return mysql_query($sql, $CN_CONN);
    }
}

function cn_fetch_assoc($res) {
    global $CN_USE_MYSQLI;
    if (!$res) return false;
    if ($CN_USE_MYSQLI) {
        return mysqli_fetch_assoc($res);
    } else {
        return mysql_fetch_assoc($res);
    }
}

function cn_fetch_row($res) {
    global $CN_USE_MYSQLI;
    if (!$res) return false;
    if ($CN_USE_MYSQLI) {
        return mysqli_fetch_row($res);
    } else {
        return mysql_fetch_row($res);
    }
}

function cn_num_rows($res) {
    global $CN_USE_MYSQLI;
    if (!$res) return 0;
    if ($CN_USE_MYSQLI) {
        return mysqli_num_rows($res);
    } else {
        return mysql_num_rows($res);
    }
}

function cn_affected_rows() {
    global $CN_USE_MYSQLI, $CN_CONN;
    if ($CN_USE_MYSQLI) {
        return mysqli_affected_rows($CN_CONN);
    } else {
        return mysql_affected_rows($CN_CONN);
    }
}

function cn_escape($str) {
    global $CN_USE_MYSQLI, $CN_CONN;
    if ($CN_USE_MYSQLI) {
        return mysqli_real_escape_string($CN_CONN, $str);
    } else {
        return mysql_real_escape_string($str, $CN_CONN);
    }
}

function cn_error() {
    global $CN_USE_MYSQLI, $CN_CONN;
    if ($CN_USE_MYSQLI) {
        return mysqli_error($CN_CONN);
    } else {
        return mysql_error($CN_CONN);
    }
}

// Universal JSON Encoder (Works on PHP 5.1 through PHP 8+)
function cn_json($data) {
    if (function_exists('json_encode')) {
        return json_encode($data);
    }
    if (is_null($data)) return 'null';
    if ($data === false) return 'false';
    if ($data === true) return 'true';
    if (is_scalar($data)) {
        if (is_float($data) || is_int($data)) {
            return (string)$data;
        }
        static $jsonReplaces = array(
            array("\\", "/", "\n", "\t", "\r", "\b", "\f", '"'),
            array('\\\\', '\\/', '\\n', '\\t', '\\r', '\\b', '\\f', '\"')
        );
        return '"' . str_replace($jsonReplaces[0], $jsonReplaces[1], (string)$data) . '"';
    }
    $isList = true;
    for ($i = 0, reset($data); $i < count($data); $i++, next($data)) {
        if (key($data) !== $i) {
            $isList = false;
            break;
        }
    }
    $result = array();
    if ($isList) {
        foreach ($data as $v) {
            $result[] = cn_json($v);
        }
        return '[' . join(',', $result) . ']';
    } else {
        foreach ($data as $k => $v) {
            $result[] = cn_json((string)$k) . ':' . cn_json($v);
        }
        return '{' . join(',', $result) . '}';
    }
}

// Auto-create Traffic Analytics Table
@cn_query("CREATE TABLE IF NOT EXISTS `movie_views` (
    `id` int(11) NOT NULL auto_increment,
    `movie_id` int(11) NOT NULL default '0',
    `view_type` varchar(30) NOT NULL default 'detail',
    `view_date` date NOT NULL,
    `viewed_at` timestamp NOT NULL default CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `movie_id` (`movie_id`),
    KEY `view_date` (`view_date`)
)");

// Auto-create Settings Table for Admin PIN (Default = 3333)
@cn_query("CREATE TABLE IF NOT EXISTS `cn_settings` (
    `setting_key` varchar(50) NOT NULL,
    `setting_val` varchar(255) NOT NULL,
    PRIMARY KEY (`setting_key`)
)");
@cn_query("INSERT IGNORE INTO `cn_settings` (`setting_key`, `setting_val`) VALUES ('admin_pin', '3333')");

function cn_get_pin() {
    $res = cn_query("SELECT setting_val FROM cn_settings WHERE setting_key='admin_pin' LIMIT 1");
    if ($res && ($row = cn_fetch_assoc($res))) {
        return $row['setting_val'];
    }
    return '3333';
}
?>