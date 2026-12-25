<?php
/**
 * Слайдер главной (IBLOCK 5): отдельное свойство «Текст кнопки».
 * Раньше текст кнопки брался из NAME. Переносим его в BUTTON_TEXT,
 * а NAME заменяем на заголовок слайда (если он есть).
 * Запуск: php scripts/migrations/2026-12-25-slider-button-text.php /path/to/site
 */

$_SERVER['DOCUMENT_ROOT'] = rtrim($argv[1] ?? dirname(__DIR__, 2), '/');
define('NO_KEEP_STATISTIC', true);
define('NOT_CHECK_PERMISSIONS', true);
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';
\Bitrix\Main\Loader::includeModule('iblock');

$iblockId = 5;

$exists = CIBlockProperty::GetList([], ['IBLOCK_ID' => $iblockId, 'CODE' => 'BUTTON_TEXT'])->Fetch();
if ($exists) {
    echo "BUTTON_TEXT: уже есть (ID {$exists['ID']}), перенос пропущен\n";
    return;
}

$prop = new CIBlockProperty();
$propId = $prop->Add([
    'IBLOCK_ID' => $iblockId,
    'CODE' => 'BUTTON_TEXT',
    'NAME' => 'Текст кнопки',
    'SORT' => 630,
    'ACTIVE' => 'Y',
    'PROPERTY_TYPE' => 'S',
    'MULTIPLE' => 'N',
    'IS_REQUIRED' => 'N',
    'HINT' => 'Например: Подробнее, Открыть, Смотреть график. Кнопка показывается, если заполнены этот текст, «Заголовок» и «Ссылка».',
]);
if (!$propId) {
    echo "BUTTON_TEXT: ошибка — {$prop->LAST_ERROR}\n";
    return;
}
echo "BUTTON_TEXT: создано (ID $propId)\n";

$el = new CIBlockElement();
$rs = CIBlockElement::GetList(['ID' => 'ASC'], ['IBLOCK_ID' => $iblockId], false, false, ['ID', 'IBLOCK_ID', 'NAME', 'PROPERTY_TITLE']);
while ($row = $rs->Fetch()) {
    $id = (int)$row['ID'];
    $oldName = trim((string)$row['NAME']);
    $title = trim((string)($row['PROPERTY_TITLE_VALUE'] ?? ''));

    CIBlockElement::SetPropertyValuesEx($id, $iblockId, ['BUTTON_TEXT' => $oldName]);

    if ($title !== '' && $title !== $oldName) {
        $el->Update($id, ['NAME' => $title], false, false, false, false);
        echo "#$id: кнопка «{$oldName}», название → «{$title}»\n";
    } else {
        echo "#$id: кнопка «{$oldName}»\n";
    }
}

\Bitrix\Main\Application::getInstance()->getTaggedCache()->clearByTag('iblock_id_' . $iblockId);
