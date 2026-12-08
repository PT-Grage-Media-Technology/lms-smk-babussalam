<?php
/**
 * Legacy mysql_* extension polyfill for PHP 7/8 using mysqli_*.
 * Loaded automatically when ext/mysql is unavailable.
 */
if (!function_exists('mysql_connect')) {
    if (!defined('MYSQL_ASSOC')) {
        define('MYSQL_ASSOC', MYSQLI_ASSOC);
    }
    if (!defined('MYSQL_NUM')) {
        define('MYSQL_NUM', MYSQLI_NUM);
    }
    if (!defined('MYSQL_BOTH')) {
        define('MYSQL_BOTH', MYSQLI_BOTH);
    }

    $GLOBALS['__mysql_polyfill_link'] = null;

    function _mysql_polyfill_get_link($link = null)
    {
        if ($link instanceof mysqli) {
            return $link;
        }
        return isset($GLOBALS['__mysql_polyfill_link']) && ($GLOBALS['__mysql_polyfill_link'] instanceof mysqli)
            ? $GLOBALS['__mysql_polyfill_link']
            : null;
    }

    function mysql_connect($server = null, $username = null, $password = null, $new_link = false, $client_flags = 0)
    {
        mysqli_report(MYSQLI_REPORT_OFF);
        $host = $server !== null ? $server : ini_get('mysqli.default_host');
        $user = $username !== null ? $username : ini_get('mysqli.default_user');
        $pass = $password !== null ? $password : ini_get('mysqli.default_pw');
        $port = null;

        if (is_string($host) && strpos($host, ':') !== false) {
            list($h, $p) = explode(':', $host, 2);
            $host = $h;
            if (is_numeric($p)) {
                $port = (int) $p;
            }
        }

        $link = $port !== null
            ? @mysqli_connect($host, $user, $pass, '', $port)
            : @mysqli_connect($host, $user, $pass);

        if ($link instanceof mysqli) {
            $GLOBALS['__mysql_polyfill_link'] = $link;
            return $link;
        }
        return false;
    }

    function mysql_select_db($database_name, $link_identifier = null)
    {
        $link = _mysql_polyfill_get_link($link_identifier);
        if (!$link) {
            return false;
        }
        return @mysqli_select_db($link, $database_name);
    }

    function mysql_query($query, $link_identifier = null)
    {
        $link = _mysql_polyfill_get_link($link_identifier);
        if (!$link) {
            return false;
        }
        return @mysqli_query($link, $query);
    }

    function mysql_fetch_array($result, $result_type = MYSQL_BOTH)
    {
        if (!($result instanceof mysqli_result)) {
            return false;
        }
        $row = mysqli_fetch_array($result, $result_type);
        return $row === null ? false : $row;
    }

    function mysql_fetch_assoc($result)
    {
        if (!($result instanceof mysqli_result)) {
            return false;
        }
        $row = mysqli_fetch_assoc($result);
        return $row === null ? false : $row;
    }

    function mysql_fetch_row($result)
    {
        if (!($result instanceof mysqli_result)) {
            return false;
        }
        $row = mysqli_fetch_row($result);
        return $row === null ? false : $row;
    }

    function mysql_num_rows($result)
    {
        if (!($result instanceof mysqli_result)) {
            return 0;
        }
        return mysqli_num_rows($result);
    }

    function mysql_data_seek($result, $row_number)
    {
        if (!($result instanceof mysqli_result)) {
            return false;
        }
        return mysqli_data_seek($result, $row_number);
    }

    function mysql_affected_rows($link_identifier = null)
    {
        $link = _mysql_polyfill_get_link($link_identifier);
        return $link ? mysqli_affected_rows($link) : -1;
    }

    function mysql_insert_id($link_identifier = null)
    {
        $link = _mysql_polyfill_get_link($link_identifier);
        return $link ? mysqli_insert_id($link) : 0;
    }

    function mysql_real_escape_string($unescaped_string, $link_identifier = null)
    {
        $link = _mysql_polyfill_get_link($link_identifier);
        if (!$link) {
            return addslashes((string) $unescaped_string);
        }
        return mysqli_real_escape_string($link, (string) $unescaped_string);
    }

    function mysql_error($link_identifier = null)
    {
        $link = _mysql_polyfill_get_link($link_identifier);
        if (!$link) {
            return mysqli_connect_error() ?: '';
        }
        return mysqli_error($link);
    }

    function mysql_close($link_identifier = null)
    {
        $link = _mysql_polyfill_get_link($link_identifier);
        if (!$link) {
            return false;
        }
        $res = @mysqli_close($link);
        if ($GLOBALS['__mysql_polyfill_link'] === $link) {
            $GLOBALS['__mysql_polyfill_link'] = null;
        }
        return $res;
    }
}
