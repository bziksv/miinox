<?php
/**
 * Contacts (iblock 18): Voronezh +7 (473) 247-55-55, Moscow +7 (495) 114-01-02,
 * Liski and Stary Oskol switched off, the "21-23 февраля" holiday line removed from WORK,
 * zakaz@miinox.ru as the single contact email.
 *
 * Run from the site root as the site user:
 *   php -d short_open_tag=1 docs/migrations/2026-12-10-contacts-phones.php
 */

if (PHP_SAPI !== 'cli') {
	die();
}

$_SERVER['DOCUMENT_ROOT'] = realpath(__DIR__.'/../..');
define('NO_KEEP_STATISTIC', true);
define('NOT_CHECK_PERMISSIONS', true);
define('BX_NO_ACCELERATOR_RESET', true);
require $_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php';

if (!CModule::IncludeModule('iblock')) {
	fwrite(STDERR, "iblock module is not available\n");
	exit(1);
}

const CONTACTS_IBLOCK = 18;

$phoneLi = function ($tel, $label) {
	return '<li><a href="tel:'.$tel.'"><span class="glipf-call-answer"></span>'.$label.'</a></li>';
};
$mailLi = '<li><a href="mailto:zakaz@miinox.ru" class="mi-contact-mail"><span class="glipf-email"></span>zakaz@miinox.ru</a></li>';

$cities = array(
	'Воронеж' => array('tel' => '+74732475555', 'label' => '+7 (473) 247-55-55', 'active' => true),
	'Москва' => array('tel' => '+74951140102', 'label' => '+7 (495) 114-01-02', 'active' => true),
	'Лиски' => array('active' => false),
	'Старый Оскол' => array('active' => false),
);

$sections = array();
$rs = CIBlockSection::GetList(array(), array('IBLOCK_ID' => CONTACTS_IBLOCK), false, array('ID', 'NAME', 'ACTIVE'));
while ($row = $rs->Fetch()) {
	foreach ($cities as $city => $cfg) {
		if (mb_stripos($row['NAME'], $city) !== false) {
			$sections[$city] = $row;
		}
	}
}

$bs = new CIBlockSection();
$be = new CIBlockElement();

foreach ($cities as $city => $cfg) {
	if (empty($sections[$city])) {
		echo "skip: no section for {$city}\n";
		continue;
	}
	$sectionId = (int)$sections[$city]['ID'];

	if (!$cfg['active']) {
		$bs->Update($sectionId, array('ACTIVE' => 'N'), false, false);
		$rsEl = CIBlockElement::GetList(array(), array('IBLOCK_ID' => CONTACTS_IBLOCK, 'SECTION_ID' => $sectionId, 'ACTIVE' => 'Y'), false, false, array('ID', 'NAME'));
		while ($el = $rsEl->Fetch()) {
			$be->Update($el['ID'], array('ACTIVE' => 'N'));
			echo "off: {$el['NAME']}\n";
		}
		echo "off: section {$sections[$city]['NAME']}\n";
		continue;
	}

	$rsEl = CIBlockElement::GetList(array('SORT' => 'ASC'), array('IBLOCK_ID' => CONTACTS_IBLOCK, 'SECTION_ID' => $sectionId, 'ACTIVE' => 'Y'), false, false, array('ID', 'NAME'));
	while ($el = $rsEl->Fetch()) {
		$withMail = $city === 'Москва' || mb_stripos($el['NAME'], 'Центральный офис') !== false;
		$manager = $phoneLi($cfg['tel'], $cfg['label']).($withMail ? $mailLi : '');
		CIBlockElement::SetPropertyValuesEx($el['ID'], CONTACTS_IBLOCK, array(
			'PHONE_MAIN' => $cfg['label'],
			'MAIL_MAIN' => 'zakaz@miinox.ru',
			'MANAGER' => array(array('VALUE' => $manager, 'DESCRIPTION' => 'Отдел продаж')),
		));
		echo "phone {$cfg['label']}: {$el['NAME']}\n";
	}
}

$rsEl = CIBlockElement::GetList(array(), array('IBLOCK_ID' => CONTACTS_IBLOCK), false, false, array('ID', 'NAME'));
while ($el = $rsEl->Fetch()) {
	$work = array();
	$dropped = false;
	$rsProp = CIBlockElement::GetProperty(CONTACTS_IBLOCK, $el['ID'], array('sort' => 'asc'), array('CODE' => 'WORK'));
	while ($prop = $rsProp->Fetch()) {
		if ((string)$prop['VALUE'] === '') {
			continue;
		}
		if (mb_stripos($prop['VALUE'], 'февраля') !== false) {
			$dropped = true;
			continue;
		}
		$work[] = array('VALUE' => $prop['VALUE'], 'DESCRIPTION' => $prop['DESCRIPTION']);
	}
	if ($dropped) {
		CIBlockElement::SetPropertyValuesEx($el['ID'], CONTACTS_IBLOCK, array('WORK' => $work ?: false));
		echo "work hours cleaned: {$el['NAME']}\n";
	}
	CIBlockElement::SetPropertyValuesEx($el['ID'], CONTACTS_IBLOCK, array('MAIL_MAIN' => 'zakaz@miinox.ru'));
}

CIBlock::clearIblockTagCache(CONTACTS_IBLOCK);
BXClearCache(true);
echo "done\n";
