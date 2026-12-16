<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
	die();
}

if (!function_exists('miinoxTitleSearchProductUrl')) {
	$path = $_SERVER['DOCUMENT_ROOT'].'/bitrix/php_interface/include/miinox_title_search.php';
	if (is_file($path)) {
		require_once $path;
	}
}

$thresholdsPath = $_SERVER['DOCUMENT_ROOT'].SITE_TEMPLATE_PATH.'/include/stock_thresholds.php';
$stockThresholds = is_file($thresholdsPath) ? include $thresholdsPath : array();
$defaultStockLimit = 1000;

if (empty($arResult['SEARCH']) || !is_array($arResult['SEARCH'])) {
	$arResult['SEARCH_PRODUCTS'] = array();
	$arResult['SEARCH_SECTIONS'] = array();
	return;
}

CModule::IncludeModule('iblock');
CModule::IncludeModule('catalog');

$productIds = array();
$sectionIds = array();
$rows = array();

foreach ($arResult['SEARCH'] as $arItem) {
	$rawId = (string)$arItem['ITEM_ID'];
	$isSection = ($rawId !== '' && ($rawId[0] === 'S' || $rawId[0] === 's'));
	$id = (int)preg_replace('/\D+/', '', $rawId);
	if ($id <= 0) {
		continue;
	}
	if ($isSection) {
		$sectionIds[] = $id;
		$rows[] = array(
			'TYPE' => 'section',
			'ID' => $id,
			'TITLE' => (string)$arItem['TITLE'],
			'URL' => (string)$arItem['URL'],
		);
		continue;
	}
	$productIds[] = $id;
	$rows[] = array(
		'TYPE' => 'product',
		'ID' => $id,
		'TITLE' => (string)$arItem['TITLE'],
		'URL' => (string)$arItem['URL'],
	);
}

$products = array();
if ($productIds) {
	$productIds = array_values(array_unique($productIds));
	$sectionCodeById = array();
	$rs = CIBlockElement::GetList(
		array(),
		array(
			'IBLOCK_ID' => 40,
			'ID' => $productIds,
			'ACTIVE' => 'Y',
		),
		false,
		false,
		array(
			'ID',
			'NAME',
			'CODE',
			'IBLOCK_SECTION_ID',
			'CATALOG_QUANTITY',
			'PROPERTY_MARKA_STALI_SPLAVA_AKH',
			'PROPERTY_SEO_NAME',
		)
	);
	while ($el = $rs->GetNext()) {
		$pid = (int)$el['ID'];
		$sid = (int)$el['IBLOCK_SECTION_ID'];
		if ($sid > 0) {
			$sectionIds[] = $sid;
		}
		$name = trim((string)($el['PROPERTY_SEO_NAME_VALUE'] ?: $el['~NAME']));
		$products[$pid] = array(
			'ID' => $pid,
			'NAME' => $name,
			'CODE' => (string)$el['CODE'],
			'SECTION_ID' => $sid,
			'URL' => '',
			'MARKA' => trim((string)$el['PROPERTY_MARKA_STALI_SPLAVA_AKH_VALUE']),
			'QUANTITY' => (float)$el['CATALOG_QUANTITY'],
			'PRICE_RETAIL' => '',
			'PRICE_OPT' => '',
			'IN_STOCK' => ((float)$el['CATALOG_QUANTITY']) > 0,
			'STOCK_LIMITED' => false,
		);
	}

	if (function_exists('miinoxTitleSearchLoadSectionCodes')) {
		$sectionCodeById = miinoxTitleSearchLoadSectionCodes($sectionIds);
	} else {
		$sectionCodeById = array();
		$sectionIds = array_values(array_unique(array_filter(array_map('intval', $sectionIds))));
		if ($sectionIds) {
			$rsSec = CIBlockSection::GetList(array(), array('ID' => $sectionIds, 'IBLOCK_ID' => 40), false, array('ID', 'CODE'));
			while ($sec = $rsSec->Fetch()) {
				$sectionCodeById[(int)$sec['ID']] = (string)$sec['CODE'];
			}
		}
	}

	foreach ($products as $pid => &$product) {
		$secCode = $sectionCodeById[$product['SECTION_ID']] ?? '';
		if (function_exists('miinoxTitleSearchProductUrl')) {
			$product['URL'] = miinoxTitleSearchProductUrl($secCode, $product['CODE']);
		} elseif ($secCode !== '' && $product['CODE'] !== '') {
			$product['URL'] = '/catalog/'.$secCode.'/'.$product['CODE'].'/';
		}
		$stockLimit = (float)($stockThresholds[$secCode] ?? $defaultStockLimit);
		$product['STOCK_LIMITED'] = $product['QUANTITY'] <= $stockLimit;
		if (function_exists('getGroupPriceForProduct')) {
			$product['PRICE_RETAIL'] = (string)(getGroupPriceForProduct(16, $pid) ?: '');
			$product['PRICE_OPT'] = (string)(getGroupPriceForProduct(17, $pid) ?: '');
		}
	}
	unset($product);
}

$sections = array();
$sectionIds = array_values(array_unique(array_filter(array_map('intval', $sectionIds))));
if ($sectionIds) {
	$rsSec = CIBlockSection::GetList(
		array(),
		array('IBLOCK_ID' => 40, 'ID' => $sectionIds, 'ACTIVE' => 'Y'),
		false,
		array('ID', 'NAME', 'CODE', 'SECTION_PAGE_URL')
	);
	while ($sec = $rsSec->GetNext()) {
		$sid = (int)$sec['ID'];
		$url = (string)$sec['SECTION_PAGE_URL'];
		if ($url === '' && function_exists('miinoxTitleSearchSectionUrl')) {
			$url = miinoxTitleSearchSectionUrl($sec['CODE']);
		} elseif ($url === '' && $sec['CODE'] !== '') {
			$url = '/catalog/'.$sec['CODE'].'/';
		}
		$sections[$sid] = array(
			'ID' => $sid,
			'NAME' => (string)$sec['~NAME'],
			'URL' => $url,
		);
	}
}

$arResult['SEARCH_PRODUCTS'] = array();
$arResult['SEARCH_SECTIONS'] = array();
foreach ($rows as $row) {
	if ($row['TYPE'] === 'section') {
		if (!empty($sections[$row['ID']])) {
			$arResult['SEARCH_SECTIONS'][] = $sections[$row['ID']];
		}
		continue;
	}
	if (!empty($products[$row['ID']])) {
		$arResult['SEARCH_PRODUCTS'][] = $products[$row['ID']];
	}
}
