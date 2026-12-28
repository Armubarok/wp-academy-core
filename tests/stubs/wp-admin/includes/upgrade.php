<?php
// Dummy WordPress upgrade.php stub for PHPUnit tests
if (!function_exists('dbDelta')) {
    function dbDelta($queries = '', $execute = true) {
        $GLOBALS['capturedDbDeltaSql'] = (isset($GLOBALS['capturedDbDeltaSql']) ? $GLOBALS['capturedDbDeltaSql'] : '') . $queries;
        return [];
    }
}
