<?php
/**
 * zakaz@miinox.ru as the single site mailbox: sender address, sale e-mail,
 * admin new-order notification and every feedback form recipient.
 *
 * Run from the site root as the site user:
 *   php -d short_open_tag=1 docs/migrations/2026-12-10-mail-zakaz.php
 */

if (PHP_SAPI !== 'cli') {
	die();
}

$_SERVER['DOCUMENT_ROOT'] = realpath(__DIR__.'/../..');
define('NO_KEEP_STATISTIC', true);
define('NOT_CHECK_PERMISSIONS', true);
define('BX_NO_ACCELERATOR_RESET', true);
require $_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php';

const SITE_MAILBOX = 'zakaz@miinox.ru';

COption::SetOptionString('main', 'email_from', SITE_MAILBOX);
COption::SetOptionString('sale', 'order_email', SITE_MAILBOX);
echo "options: main.email_from, sale.order_email\n";

$rsSite = CSite::GetList('sort', 'asc');
$site = new CSite();
while ($row = $rsSite->Fetch()) {
	$site->Update($row['LID'], array('EMAIL' => SITE_MAILBOX));
	echo "site {$row['LID']}: EMAIL\n";
}

$message = new CEventMessage();
$rsMsg = CEventMessage::GetList('id', 'asc', array());
while ($row = $rsMsg->Fetch()) {
	$fields = array();
	foreach (array('EMAIL_FROM', 'EMAIL_TO', 'BCC') as $key) {
		$value = (string)$row[$key];
		if ($value === '' || mb_strpos($value, '@') === false) {
			continue;
		}
		$fields[$key] = $key === 'BCC' ? '' : SITE_MAILBOX;
	}
	if ($fields && $message->Update($row['ID'], $fields)) {
		echo "event message {$row['ID']} {$row['EVENT_NAME']}: ".implode(', ', array_keys($fields))."\n";
	}
}

BXClearCache(true);
echo "done\n";
