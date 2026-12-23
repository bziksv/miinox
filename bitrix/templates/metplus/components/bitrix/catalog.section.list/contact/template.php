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

$strSectionEdit = CIBlock::GetArrayByID($arParams["IBLOCK_ID"], "SECTION_EDIT");
$strSectionDelete = CIBlock::GetArrayByID($arParams["IBLOCK_ID"], "SECTION_DELETE");
$arSectionDeleteParams = array("CONFIRM" => GetMessage('CT_BCSL_ELEMENT_DELETE_CONFIRM'));
?>
<div class="mi-contact-section">
    <div class="container">
        <div class="row">
            <div class="mi-contact_left-column">
                <div class="mi-title-h3"><?=$arResult['BLOCK']['NAME']?></div>
                <div class="tab-container">
                    <ul class="mi-tab-names">
                        <? foreach ($arResult['SECTIONS'] as $key => $arSection):
                        $this->AddEditAction($arSection['ID'], $arSection['EDIT_LINK'], $strSectionEdit);
                        $this->AddDeleteAction($arSection['ID'], $arSection['DELETE_LINK'], $strSectionDelete, $arSectionDeleteParams);
                        ?>
                            <li class="tab <?if($key === $arResult['DEFAULT_CITY_KEY']):?>active<?endif;?>"><span class="mi-tab-text"><?=$arSection['NAME']?></span></li>
                        <?endforeach;?>
                    </ul>
                    <div class="content-tabs">
                        <? foreach ($arResult['SECTIONS'] as $key => $arSection):
                        $this->AddEditAction($arSection['ID'], $arSection['EDIT_LINK'], $strSectionEdit);
                        $this->AddDeleteAction($arSection['ID'], $arSection['DELETE_LINK'], $strSectionDelete, $arSectionDeleteParams);
                        ?>
                        <div class="mi-tab-item <?if($key === $arResult['DEFAULT_CITY_KEY']):?>mi-is-visible<?endif;?>">
                            <div class="mi-wrapper_select-office">
                                <select class="js-select">
                                    <? foreach ($arSection['ITEMS'] as $arItem):?>
                                        <option value="<?=$arItem['ID']?>" data-center="<?=$arItem['PROPERTIES']['CENTER']['VALUE']?>"<?=!empty($arItem['IS']) ? ' selected' : ''?>><?=$arItem['NAME']?></option>
                                    <?endforeach;?>
                                </select>
                            </div>
                            <? foreach ($arSection['ITEMS'] as $k => $arItem):?>
                                <div class="mi-contact-section-desc <?if($arItem['IS']):?>mi-is-active<?endif;?>">
                                <div class="mi-contact-section_subtitle"><?=$arItem['NAME']?></div>
                                <div class="mi-contact-section_adress">
                                    <span class="glipf-place-2"></span><?=$arItem['PROPERTIES']['STREET']['VALUE']?>
                                </div>
                                <div class="mi-contact-section_subtitle"><?=$arItem['PROPERTIES']['WORK']['NAME']?></div>
                                <ul class="mi-contact-section_list mi-contact-section_list_mod">
                                    <? foreach ($arItem['PROPERTIES']['WORK']['VALUE'] as $work):?>
                                    <li>
                                        <span class="mi-contact-icon glipf-clock-2"></span><?=$work?>
                                    </li>
                                    <?endforeach;?>
                                </ul>
                                <div class="row">
                                    <? foreach ($arItem['PROPERTIES']['MANAGER']['~VALUE'] as $m => $man):?>
                                    <div class="col-md-6 col-sm-6">
                                        <div class="mi-contact-section_subtitle"><?=$arItem['PROPERTIES']['MANAGER']['DESCRIPTION'][$m]?></div>
                                        <ul class="mi-contact-section_list">
                                            <?=$man;?>
                                        </ul>
                                    </div>
                                    <?endforeach;?>
                                </div>
                                <div class="row">
                                    <? if($arItem['PROPERTIES']['PRICE']['VALUE']):?>
                                    <div class="col-sm-6">
                                        <a href="<?=CFile::GetPath($arItem['PROPERTIES']['PRICE']['VALUE'])?>" class="mi-driving-directions_btn mi-main-btn" download>
                                            <span class="glipf-download"></span><?=$arItem['PROPERTIES']['PRICE']['NAME']?>
                                        </a>
                                    </div>
                                    <? endif;?>

                                    <? if($arItem['PROPERTIES']['DOC']['VALUE']):?>
                                    <div class="col-sm-6">
                                        <a href="<?=CFile::GetPath($arItem['PROPERTIES']['DOC']['VALUE'])?>" class="mi-download-details_btn" download>
                                            <span class="glipf-pdf"></span>
                                            <?=$arItem['PROPERTIES']['DOC']['NAME']?>
                                        </a>
                                    </div>
                                    <? endif;?>
                                </div>
                            </div>
                            <?endforeach;?>
                        </div>
                        <?endforeach;?>
                    </div>
                </div>
            </div>
            <div class="mi-contact_right-column">
                <? foreach ($arResult['SECTIONS'] as $key => $arSection):
                $this->AddEditAction($arSection['ID'], $arSection['EDIT_LINK'], $strSectionEdit);
                $this->AddDeleteAction($arSection['ID'], $arSection['DELETE_LINK'], $strSectionDelete, $arSectionDeleteParams);
                ?>
                <div class="mi-contact-img mi-tab-item <?if($key === $arResult['DEFAULT_CITY_KEY']):?>mi-is-visible<?endif;?>">
                    <? foreach ($arSection['ITEMS'] as $k => $arItem): ?>
                        <?if($arItem['PREVIEW_PICTURE']):?>
                            <img class="mi-contact-section-desc <?if($arItem['IS']):?>mi-is-active<?endif;?>" data-src="<?=$arItem['PREVIEW_PICTURE']?>" width="1280" height="1152" alt="<?=htmlspecialcharsbx($arItem['NAME'])?>">
                        <?else:?>
                            <div class="mi-contact-placeholder mi-contact-section-desc <?if($arItem['IS']):?>mi-is-active<?endif;?>" aria-hidden="true">
                                <div class="mi-contact-placeholder__mark">
                                    <svg viewBox="0 0 48 48" width="48" height="48" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <rect x="6" y="10" width="36" height="28" rx="3" stroke="currentColor" stroke-width="2"/>
                                        <path d="M6 32l10-9 7 6 6-5 13 12" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                                        <circle cx="17" cy="18" r="3" stroke="currentColor" stroke-width="2"/>
                                    </svg>
                                </div>
                                <div class="mi-contact-placeholder__title">Фото на обновлении</div>
                                <div class="mi-contact-placeholder__text">Скоро здесь появятся актуальные снимки филиала</div>
                            </div>
                        <?endif;?>
                    <?endforeach;?>
                </div>
                <?endforeach;?>
            </div>
        </div>
    </div>
</div>




