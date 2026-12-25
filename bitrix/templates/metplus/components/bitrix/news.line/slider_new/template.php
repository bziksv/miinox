<?php if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

/** @var array $arResult */
/** @var CBitrixComponentTemplate $this */
/** @global CMain $APPLICATION */

$this->setFrameMode(true);

if (empty($arResult['ITEMS'])) {
    return;
}
?>
<section class="mi-main-section main-section--picture">
    <div class="mi-main-slider main-slider--picture">
        <?php foreach ($arResult['ITEMS'] as $arItem):
            $this->AddEditAction($arItem['ID'], $arItem['EDIT_LINK'], CIBlock::GetArrayByID($arItem['IBLOCK_ID'], 'ELEMENT_EDIT'));
            $this->AddDeleteAction(
                $arItem['ID'],
                $arItem['DELETE_LINK'],
                CIBlock::GetArrayByID($arItem['IBLOCK_ID'], 'ELEMENT_DELETE'),
                ['CONFIRM' => GetMessage('CT_BNL_ELEMENT_DELETE_CONFIRM')]
            );

            $desktopOrig = (string)($arItem['SLIDER_IMAGES_ORIG']['IMG_DESKTOP'] ?? '');
            $tabletOrig = (string)($arItem['SLIDER_IMAGES_ORIG']['IMG_TABLET'] ?? '');
            $mobileOrig = (string)($arItem['SLIDER_IMAGES_ORIG']['IMG_MOBILE'] ?? '');
            $desktop = (string)($arItem['SLIDER_IMAGES']['IMG_DESKTOP'] ?? '');
            $tablet = (string)($arItem['SLIDER_IMAGES']['IMG_TABLET'] ?? '');
            $mobile = (string)($arItem['SLIDER_IMAGES']['IMG_MOBILE'] ?? '');
            if ($desktop === '') {
                $desktop = $desktopOrig;
            }
            if ($tablet === '') {
                $tablet = $tabletOrig !== '' ? $tabletOrig : $desktop;
            }
            if ($mobile === '') {
                $mobile = $mobileOrig !== '' ? $mobileOrig : $tablet;
            }
            if ($desktopOrig === '') {
                $desktopOrig = $desktop;
            }
            if ($tabletOrig === '') {
                $tabletOrig = $tablet;
            }
            if ($mobileOrig === '') {
                $mobileOrig = $mobile;
            }
            $link = $arItem['SLIDER_LINK'] ?? '';
            $showCopy = !empty($arItem['SLIDER_SHOW_COPY']);
            $title = (string)($arItem['SLIDER_TITLE'] ?? '');
            $subtitle = (string)($arItem['SLIDER_SUBTITLE'] ?? '');
            $button = (string)($arItem['SLIDER_BUTTON'] ?? '');
            $alt = htmlspecialcharsbx($showCopy && $title !== '' ? $title : $arItem['NAME']);

            if ($desktop === '' && $desktopOrig === '') {
                continue;
            }
            ?>
            <div class="main-slide main-slide--picture" id="<?=$this->GetEditAreaId($arItem['ID'])?>">
                <?php if ($link !== ''): ?>
                <a class="main-slide__link" href="<?=htmlspecialcharsbx($link)?>">
                <?php endif; ?>

                    <picture class="main-slide__picture">
                        <?php if ($mobile !== '' && $mobile !== $mobileOrig): ?>
                        <source type="image/webp" media="(max-width: 767px)" srcset="<?=htmlspecialcharsbx($mobile)?>">
                        <?php endif; ?>
                        <source media="(max-width: 767px)" srcset="<?=htmlspecialcharsbx($mobileOrig)?>">

                        <?php if ($tablet !== '' && $tablet !== $tabletOrig): ?>
                        <source type="image/webp" media="(max-width: 1199px)" srcset="<?=htmlspecialcharsbx($tablet)?>">
                        <?php endif; ?>
                        <source media="(max-width: 1199px)" srcset="<?=htmlspecialcharsbx($tabletOrig)?>">

                        <?php if ($desktop !== '' && $desktop !== $desktopOrig): ?>
                        <source type="image/webp" srcset="<?=htmlspecialcharsbx($desktop)?>">
                        <?php endif; ?>
                        <img
                            class="main-slide__img"
                            src="<?=htmlspecialcharsbx(($desktop !== '' && $desktop !== $desktopOrig) ? $desktop : $desktopOrig)?>"
                            alt="<?=$alt?>"
                            loading="eager"
                            decoding="async"
                        >
                    </picture>

                    <?php if ($showCopy): ?>
                    <span class="main-slide__copy" style="<?=htmlspecialcharsbx((string)($arItem['SLIDER_COPY_STYLE'] ?? ''))?>">
                        <span class="main-slide__copy-inner">
                            <span class="main-slide__title"><?=htmlspecialcharsbx($title)?></span>
                            <?php if ($subtitle !== ''): ?>
                            <span class="main-slide__subtitle"><?=htmlspecialcharsbx($subtitle)?></span>
                            <?php endif; ?>
                            <?php if ($button !== '' && $link !== ''): ?>
                            <span class="main-slide__open"><?=htmlspecialcharsbx($button)?></span>
                            <?php endif; ?>
                        </span>
                    </span>
                    <?php endif; ?>

                <?php if ($link !== ''): ?>
                </a>
                <?php endif; ?>

                <?php if (($arItem['PROPERTIES']['ADS']['VALUE_XML_ID'] ?? '') === 'Y'): ?>
                <div class="ads-block ads-block--picture">
                    <?php
                    $APPLICATION->IncludeComponent('prime:ads.btn', '', [
                        'SHOW' => 'Y',
                        'DESCRIPTION' => 'ООО «Металлинвест Инокс»',
                        'POSITOPN' => 'tooltip-top-right',
                    ]);
                    ?>
                </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</section>
