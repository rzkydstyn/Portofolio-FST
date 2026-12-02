<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$lang = strtolower(query_param('lang'));
$next = query_param('next');

if (set_language($lang)) {
    $GLOBALS['_lang_strings'] = null;
    lang_strings();
}

redirect_to_path($next, '');
