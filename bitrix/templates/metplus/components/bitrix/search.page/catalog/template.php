<?if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true) die();
/** @var array $arParams */
/** @var array $arResult */
/** @global CMain $APPLICATION */
/** @var CBitrixComponentTemplate $this */
/** @var CBitrixComponent $component */

$query = trim((string)($arResult['REQUEST']['QUERY'] ?? ''));
$products = $arResult['SEARCH_PRODUCTS'] ?? array();
$sections = $arResult['SEARCH_SECTIONS'] ?? array();
$hasResults = !empty($products) || !empty($sections);
?>
<div class="mi-catalog-section mi-search-page">
	<div class="container">
		<div class="mi-catalog-section-header">
			<div class="mi-catalog-product_text-block">
				<div class="mi-title-h3">
					<? if ($query !== ''): ?>
						Поиск: <?=htmlspecialcharsbx($query)?>
					<? else: ?>
						Поиск
					<? endif; ?>
				</div>
				<? if ($hasResults): ?>
					<div class="mi-search-page__meta">
						Найдено: <?=count($products)?> тов.<?=!empty($sections) ? ', '.count($sections).' кат.' : ''?>
						<span class="mi-search-page__sort">
							<? if (($arResult['REQUEST']['HOW'] ?? '') === 'd'): ?>
								<a href="<?=$arResult['URL']?>&amp;how=r"><?=GetMessage('SEARCH_SORT_BY_RANK')?></a>
								&nbsp;|&nbsp;<b><?=GetMessage('SEARCH_SORTED_BY_DATE')?></b>
							<? else: ?>
								<b><?=GetMessage('SEARCH_SORTED_BY_RANK')?></b>
								&nbsp;|&nbsp;<a href="<?=$arResult['URL']?>&amp;how=d"><?=GetMessage('SEARCH_SORT_BY_DATE')?></a>
							<? endif; ?>
						</span>
					</div>
				<? endif; ?>
			</div>
		</div>

		<? if (!$hasResults): ?>
			<div class="mi-search-page__empty">
				<?=GetMessage('SEARCH_NOTHING_TO_FOUND')?>
			</div>
		<? else: ?>

			<? if (!empty($sections)): ?>
			<div class="mi-search-page__sections">
				<div class="mi-search-page__label">Категории</div>
				<ul class="mi-search-page__section-list">
					<? foreach ($sections as $sec): ?>
					<li>
						<a href="<?=htmlspecialcharsbx($sec['URL'])?>"><?=htmlspecialcharsbx($sec['NAME'])?></a>
					</li>
					<? endforeach; ?>
				</ul>
			</div>
			<? endif; ?>

			<? if (!empty($products)): ?>
			<div class="product-table-wrap">
				<table class="mi-product-table mi-search-page__table" id="mi-search-product-table">
					<thead>
						<tr>
							<th>Наименование</th>
							<th class="product-table_col-price">Цена розница</th>
							<th class="product-table_col-price">Цена опт</th>
							<th class="product-table_col-qty">Кол-во</th>
							<th class="product-table_col-buy">В корзину</th>
						</tr>
					</thead>
					<tbody>
						<? foreach ($products as $item):
							$limited = !empty($item['STOCK_LIMITED']);
							$availTip = $limited
								? 'Количество ограничено, уточняйте у менеджера.'
								: 'В наличии на складе.';
							$priceRetail = $item['PRICE_RETAIL'] !== '' ? $item['PRICE_RETAIL'] : 'по запросу';
							$priceOpt = $item['PRICE_OPT'] !== '' ? $item['PRICE_OPT'] : 'по запросу';
						?>
						<tr>
							<td class="mi-product-table_first-cell">
								<button type="button" class="product-availability-marker<?=$limited ? ' product-availability-marker--limited' : ''?>" aria-label="<?=htmlspecialcharsbx($availTip)?>">
									<span class="product-availability-marker__tip"><?=htmlspecialcharsbx($availTip)?></span>
								</button>
								<span class="mi-product-item_name<?=$limited ? ' product-item_name-mod' : ''?>">
									<a href="<?=htmlspecialcharsbx($item['URL'])?>"><?=htmlspecialcharsbx($item['NAME'])?></a>
								</span>
								<? if ($item['MARKA'] !== ''): ?>
								<span class="mi-search-page__marka"><?=htmlspecialcharsbx($item['MARKA'])?></span>
								<? endif; ?>
								<span class="mi-product-availability">
									<?=$limited
										? '<span class="manager">Количество ограничено, уточняйте у менеджера.</span>'
										: '<span class="instock">В наличии на складе.</span>'
									?>
								</span>
							</td>
							<td class="product-table_cell-price<?=$item['PRICE_RETAIL'] === '' ? ' product-table_cell-price--empty' : ''?>"><?=$priceRetail?></td>
							<td class="product-table_cell-price<?=$item['PRICE_OPT'] === '' ? ' product-table_cell-price--empty' : ''?>"><?=$priceOpt?></td>
							<td class="product-table_cell-qty">
								<div class="product-table_field">
									<input type="number" class="product-table-input" name="pieces" min="1" step="1" value="1" placeholder="0" inputmode="decimal">
									<span class="product-table_field-unit">м</span>
								</div>
							</td>
							<td class="product-table_col-buy">
								<a href="javascript:void(0)" class="add-to-cart-action mi-product-item_cart-btn" id="<?=(int)$item['ID']?>" title="В корзину" aria-label="В корзину"><span class="glipf-cart"></span></a>
							</td>
						</tr>
						<? endforeach; ?>
					</tbody>
				</table>
			</div>

			<div class="row product-table-legend-row">
				<div class="col-md-6">
					<div class="mi-product-availability_text">Наличие товара на складе</div>
					<div class="mi-product-availability_text yellow">Количество ограничено, уточняйте у менеджера</div>
				</div>
				<div class="col-md-6">
					<?=$arResult['NAV_STRING']?>
				</div>
			</div>
			<? endif; ?>

		<? endif; ?>
	</div>
</div>
