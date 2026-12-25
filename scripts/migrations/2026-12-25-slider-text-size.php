<?php
/**
 * Слайдер главной (IBLOCK 5): списки «Размер заголовка» / «Размер подзаголовка».
 * Запуск: php scripts/migrations/2026-12-25-slider-text-size.php /path/to/site
 */

$_SERVER['DOCUMENT_ROOT'] = rtrim($argv[1] ?? dirname(__DIR__, 2), '/');
define('NO_KEEP_STATISTIC', true);
define('NOT_CHECK_PERMISSIONS', true);
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';
\Bitrix\Main\Loader::includeModule('iblock');

$iblockId = 5;
$values = [
    ['XML_ID' => 's', 'VALUE' => 'S — меньше', 'SORT' => 10, 'DEF' => 'N'],
    ['XML_ID' => 'm', 'VALUE' => 'M — обычный', 'SORT' => 20, 'DEF' => 'Y'],
    ['XML_ID' => 'l', 'VALUE' => 'L — крупнее', 'SORT' => 30, 'DEF' => 'N'],
    ['XML_ID' => 'xl', 'VALUE' => 'XL — самый крупный', 'SORT' => 40, 'DEF' => 'N'],
];
$props = [
    'TITLE_SIZE' => ['NAME' => 'Размер заголовка', 'SORT' => 610],
    'SUBTITLE_SIZE' => ['NAME' => 'Размер подзаголовка', 'SORT' => 620],
];

$prop = new CIBlockProperty();
foreach ($props as $code => $def) {
    $exists = CIBlockProperty::GetList([], ['IBLOCK_ID' => $iblockId, 'CODE' => $code])->Fetch();
    if ($exists) {
        echo "$code: уже есть (ID {$exists['ID']})\n";
        continue;
    }
    $id = $prop->Add([
        'IBLOCK_ID' => $iblockId,
        'CODE' => $code,
        'NAME' => $def['NAME'],
        'SORT' => $def['SORT'],
        'ACTIVE' => 'Y',
        'PROPERTY_TYPE' => 'L',
        'LIST_TYPE' => 'L',
        'MULTIPLE' => 'N',
        'IS_REQUIRED' => 'N',
        'VALUES' => $values,
    ]);
    echo $id ? "$code: создано (ID $id)\n" : "$code: ошибка — {$prop->LAST_ERROR}\n";
}

\Bitrix\Main\Application::getInstance()->getTaggedCache()->clearByTag('iblock_id_' . $iblockId);
