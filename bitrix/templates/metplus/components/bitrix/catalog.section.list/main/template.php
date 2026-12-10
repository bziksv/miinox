<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();
/** @var array $arParams */
/** @var array $arResult */
/** @global CMain $APPLICATION */
/** @global CUser $USER */
/** @global CDatabase $DB */
/** @var CBitrixComponentTemplate $this */
/** @var string $templateName */
/** @var string $templateFile */
/** @var string $templateFolder */
/** @var string $componentPath */
/** @var CBitrixComponent $component */
$this->setFrameMode(true);

require_once $_SERVER["DOCUMENT_ROOT"].SITE_TEMPLATE_PATH."/include/catalog_icons.php";

$strSectionEdit = CIBlock::GetArrayByID($arParams["IBLOCK_ID"], "SECTION_EDIT");
$strSectionDelete = CIBlock::GetArrayByID($arParams["IBLOCK_ID"], "SECTION_DELETE");
$arSectionDeleteParams = array("CONFIRM" => GetMessage('CT_BCSL_ELEMENT_DELETE_CONFIRM'));

$promoItems = array(
	array(
		'name' => 'Инженерная сантехника',
		'code' => 'santekhnika',
		'url' => 'https://polimer-vrn.ru/',
	),
	array(
		'name' => 'Кровельные материалы',
		'code' => 'krovlya',
		'url' => 'http://metprof-vrn.ru/',
	),
	array(
		'name' => 'Художественная ковка',
		'code' => 'kovka',
		'url' => 'https://vrn-ehk.ru/',
	),
);
?><div class="mi-category-section" data-cat-style="2">
    <div class="container category-section_inner">
        <aside class="category-style-switch" aria-label="Вариант оформления категорий">
            <span class="category-style-switch_label">Вид</span>
            <? for ($styleN = 1; $styleN <= 7; $styleN++): ?>
                <button type="button"
                    class="category-style-switch_btn<?= $styleN === 2 ? ' mi-is-active' : '' ?>"
                    data-cat-style="<?=$styleN?>"
                    aria-pressed="<?= $styleN === 2 ? 'true' : 'false' ?>"
                    title="Вариант <?=$styleN?>"><?=$styleN?></button>
            <? endfor; ?>
        </aside>
        <ul class="mi-category-list category-list_photo category-list_photo-lg">
            <? foreach ($arResult['SECTIONS'] as &$arSection):
                $this->AddEditAction($arSection['ID'], $arSection['EDIT_LINK'], $strSectionEdit);
                $this->AddDeleteAction($arSection['ID'], $arSection['DELETE_LINK'], $strSectionDelete, $arSectionDeleteParams);
                $pictureSrc = '';
                if (!empty($arSection['PICTURE']['SRC'])) {
                    $pictureSrc = $arSection['PICTURE']['SRC'];
                } else {
                    $pictureSrc = miinoxResolveSubcategoryImageSrc(
                        (string)($arSection['CODE'] ?? ''),
                        (string)($arSection['NAME'] ?? ''),
                        (string)($arSection['SECTION_PAGE_URL'] ?? '')
                    );
                }
                ?>
                <li class="mi-category-item category-item_photo category-item_photo-lg" id="<?=$this->GetEditAreaId($arSection['ID']);?>">
                    <? if($arSection['UF_IN_STOCK']): ?>
                        <div class="badge main">
                            <span class="in-stock" data-text="В наличии"></span>
                        </div>
                    <? endif; ?>
                    <a href="<?=$arSection['SECTION_PAGE_URL']?>">
                        <span class="category-item_img">
                            <? if ($pictureSrc): ?>
                                <img data-src="<?=htmlspecialcharsbx($pictureSrc)?>?v=norm2" alt="<?=htmlspecialcharsbx($arSection['NAME'])?>">
                            <? endif; ?>
                        </span>
                        <span class="category-item_text"><?=$arSection['NAME']?></span>
                        <span class="category-item_cta" aria-hidden="true"></span>
                    </a>
                </li>
            <?endforeach;?>
        </ul>
        <ul class="mi-category-list category-list_mod category-list_mod-photo">
            <? foreach ($promoItems as $promo):
                $promoSrc = miinoxResolveSubcategoryImageSrc($promo['code'], $promo['name'], '');
                ?>
            <li class="mi-category-item_mod category-item_mod-photo">
                <div class="mi-category-item_mod-content">
                    <span class="category-item_mod-img">
                        <? if ($promoSrc): ?>
                            <img data-src="<?=htmlspecialcharsbx($promoSrc)?>" alt="<?=htmlspecialcharsbx($promo['name'])?>">
                        <? endif; ?>
                    </span>
                    <span class="category-item_mod-body">
                        <span class="text"><?=htmlspecialcharsbx($promo['name'])?></span>
                        <a href="<?=htmlspecialcharsbx($promo['url'])?>" class="mi-site-link" target="_blank" rel="noopener">Перейти на сайт</a>
                    </span>
                </div>
            </li>
            <? endforeach; ?>
        </ul>
		<a href="/prays/price_metall.xlsx" class="mi-download-price_btn mi-main-btn"><span class="glipf-download"></span>Скачать прайс</a>
    </div>
</div>
