<?php
/**
 * Lightweight header title-search AJAX (categories + products).
 */
define('NO_KEEP_STATISTIC', true);
define('STOP_STATISTICS', true);
define('NO_AGENT_STATISTIC', true);
define('NO_AGENT_CHECK', true);
define('DisableEventsCheck', true);
define('BX_SECURITY_SHOW_MESSAGE', true);

require $_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php';

header('Content-Type: text/html; charset=UTF-8');
header('X-Robots-Tag: noindex');

$query = trim((string)($_REQUEST['q'] ?? ''));
if (function_exists('CUtil')) {
	CUtil::decodeURIComponent($query);
}

if (!function_exists('miinoxTitleSearchFind')) {
	require_once $_SERVER['DOCUMENT_ROOT'].'/bitrix/php_interface/include/miinox_title_search.php';
}

$data = miinoxTitleSearchFind($query, 40, 8, 12);
echo miinoxTitleSearchRenderDropdown($data);

require $_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/epilog_after.php';
