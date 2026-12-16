<?php
/**
 * Title search: categories + products for the header dropdown.
 */

if (!function_exists('miinoxTitleSearchNormalizeQuery')) {
	function miinoxTitleSearchNormalizeQuery($query)
	{
		return trim(preg_replace('/\s+/u', ' ', (string)$query));
	}

	/**
	 * Split query into search tokens (polimer-style partial phrase matching).
	 * "труба круг" → ["труба", "круг"] so names like "Труба … круглая" match.
	 *
	 * @return string[]
	 */
	function miinoxTitleSearchTokens($query)
	{
		$query = miinoxTitleSearchNormalizeQuery($query);
		if ($query === '') {
			return array();
		}
		$parts = preg_split('/[\s,;|\/+]+/u', $query);
		$tokens = array();
		foreach ($parts as $part) {
			$part = trim((string)$part);
			if ($part === '' || mb_strlen($part) < 2) {
				continue;
			}
			$low = mb_strtolower($part);
			if (isset($tokens[$low])) {
				continue;
			}
			$tokens[$low] = $part;
		}
		return array_values($tokens);
	}

	/**
	 * Bitrix filter fragment: every token must appear in NAME (AND + %NAME).
	 * Works for elements; sections often ignore nested AND — post-filter with
	 * miinoxTitleSearchNameMatches() as well.
	 *
	 * @param string[] $tokens
	 * @return array
	 */
	function miinoxTitleSearchNameFilter(array $tokens)
	{
		if (!$tokens) {
			return array();
		}
		if (count($tokens) === 1) {
			return array('%NAME' => $tokens[0]);
		}
		$and = array('LOGIC' => 'AND');
		foreach ($tokens as $token) {
			$and[] = array('%NAME' => $token);
		}
		return array($and);
	}

	/**
	 * Primary %NAME token for broad SQL fetch (longest token = more selective).
	 */
	function miinoxTitleSearchPrimaryToken(array $tokens)
	{
		$best = '';
		foreach ($tokens as $token) {
			if (mb_strlen($token) > mb_strlen($best)) {
				$best = $token;
			}
		}
		return $best;
	}

	function miinoxTitleSearchNameMatches($name, array $tokens)
	{
		$name = mb_strtolower((string)$name);
		if ($name === '' || !$tokens) {
			return false;
		}
		foreach ($tokens as $token) {
			$token = mb_strtolower(trim((string)$token));
			if ($token === '' || mb_strpos($name, $token) === false) {
				return false;
			}
		}
		return true;
	}

	function miinoxTitleSearchTemplatePath()
	{
		if (defined('SITE_TEMPLATE_PATH') && SITE_TEMPLATE_PATH !== '') {
			return SITE_TEMPLATE_PATH;
		}
		return '/bitrix/templates/metplus';
	}

	function miinoxTitleSearchHighlight($name, $query)
	{
		$name = (string)$name;
		$query = trim((string)$query);
		$safe = htmlspecialcharsbx($name);
		if ($query === '' || mb_strlen($query) < 2) {
			return $safe;
		}
		$parts = preg_split('/\s+/u', $query);
		foreach ($parts as $part) {
			$part = trim($part);
			if (mb_strlen($part) < 2) {
				continue;
			}
			$safe = preg_replace(
				'/('.preg_quote($part, '/').')/iu',
				'<b>$1</b>',
				$safe
			);
		}
		return $safe;
	}

	function miinoxTitleSearchFileSrc($fileId, $w = 80, $h = 80)
	{
		$fileId = (int)$fileId;
		if ($fileId <= 0) {
			return '';
		}
		$resize = CFile::ResizeImageGet(
			$fileId,
			array('width' => $w, 'height' => $h),
			BX_RESIZE_IMAGE_PROPORTIONAL,
			true
		);
		if (!empty($resize['src'])) {
			return (string)$resize['src'];
		}
		$path = CFile::GetPath($fileId);
		return $path ? (string)$path : '';
	}

	function miinoxTitleSearchSectionUrl($code)
	{
		$code = trim((string)$code);
		if ($code === '') {
			return '/catalog/';
		}
		return '/catalog/'.rawurlencode($code).'/';
	}

	function miinoxTitleSearchProductUrl($sectionCode, $elementCode)
	{
		$sectionCode = trim((string)$sectionCode);
		$elementCode = trim((string)$elementCode);
		if ($elementCode === '') {
			return miinoxTitleSearchSectionUrl($sectionCode);
		}
		if ($sectionCode === '') {
			return '/catalog/'.$elementCode.'/';
		}
		return '/catalog/'.rawurlencode($sectionCode).'/'.rawurlencode($elementCode).'/';
	}

	function miinoxTitleSearchSectionPicture(array $section)
	{
		$src = miinoxTitleSearchFileSrc((int)($section['PICTURE'] ?? 0), 72, 72);
		if ($src !== '') {
			return $src;
		}
		$tpl = $_SERVER['DOCUMENT_ROOT'].miinoxTitleSearchTemplatePath().'/include/catalog_icons.php';
		if (!function_exists('miinoxResolveSubcategoryImageSrc') && is_file($tpl)) {
			require_once $tpl;
		}
		if (function_exists('miinoxResolveSubcategoryImageSrc')) {
			$resolved = miinoxResolveSubcategoryImageSrc(
				(string)($section['CODE'] ?? ''),
				(string)($section['NAME'] ?? ''),
				(string)($section['URL'] ?? '')
			);
			if ($resolved !== '') {
				return $resolved;
			}
		}
		return miinoxTitleSearchTemplatePath().'/img/static/product-ph-1.svg';
	}

	function miinoxTitleSearchLoadSectionCodes(array $sectionIds)
	{
		$map = array();
		$sectionIds = array_values(array_unique(array_filter(array_map('intval', $sectionIds))));
		if (!$sectionIds) {
			return $map;
		}
		$rs = CIBlockSection::GetList(
			array(),
			array('ID' => $sectionIds, 'IBLOCK_ID' => 40),
			false,
			array('ID', 'CODE')
		);
		while ($row = $rs->Fetch()) {
			$map[(int)$row['ID']] = (string)$row['CODE'];
		}
		return $map;
	}

	function miinoxTitleSearchScoreName($name, $query)
	{
		$name = mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string)$name)));
		$query = mb_strtolower(trim((string)$query));
		if ($name === '' || $query === '') {
			return 0;
		}
		$tokens = miinoxTitleSearchTokens($query);
		$score = 0;
		if ($name === $query) {
			$score = 1000;
		} elseif (mb_strpos($name, $query) === 0) {
			$score = 800;
		} elseif (mb_strpos($name, $query) !== false) {
			$score = 500;
		}

		$matched = 0;
		foreach ($tokens as $token) {
			$token = mb_strtolower($token);
			if ($token === '') {
				continue;
			}
			if (mb_strpos($name, $token) === 0) {
				$score += 180;
				$matched++;
			} elseif (preg_match('/(?:^|[\s\-_,.\/(+])'.preg_quote($token, '/').'/u', $name)) {
				$score += 140;
				$matched++;
			} elseif (mb_strpos($name, $token) !== false) {
				$score += 90;
				$matched++;
			}
		}
		if ($tokens && $matched === count($tokens)) {
			$score += 80;
		}

		// Brand focus: stainless listings first when the query does not name another metal.
		$mentionsOtherMetal = (bool)preg_match('/алюмин|медн|латун|бронз|титан/u', $query);
		if (!$mentionsOtherMetal && preg_match('/нержавеющ|aisi/u', $name)) {
			$score += 120;
		}
		if (preg_match('/под заказ|ду\s*\d/u', $name)) {
			$score -= 40;
		}
		return $score;
	}

	/**
	 * @return array{sections:array,products:array,query:string,total_products:int}
	 */
	function miinoxTitleSearchFind($query, $iblockId = 40, $sectionLimit = 8, $productLimit = 12)
	{
		$result = array(
			'sections' => array(),
			'products' => array(),
			'query' => miinoxTitleSearchNormalizeQuery($query),
			'total_products' => 0,
		);
		$query = $result['query'];
		if ($query === '' || mb_strlen($query) < 2 || !CModule::IncludeModule('iblock')) {
			return $result;
		}

		$iblockId = (int)$iblockId;
		$sectionLimit = max(1, (int)$sectionLimit);
		$productLimit = max(1, (int)$productLimit);
		$ph = miinoxTitleSearchTemplatePath().'/img/static/product-ph-1.svg';
		$tokens = miinoxTitleSearchTokens($query);
		if (!$tokens) {
			return $result;
		}
		$nameFilter = miinoxTitleSearchNameFilter($tokens);

		$sectionsRaw = array();
		$primaryToken = miinoxTitleSearchPrimaryToken($tokens);
		$sectionFilter = array(
			'IBLOCK_ID' => $iblockId,
			'ACTIVE' => 'Y',
			'GLOBAL_ACTIVE' => 'Y',
			'%NAME' => $primaryToken !== '' ? $primaryToken : $tokens[0],
		);
		$rsSec = CIBlockSection::GetList(
			array('DEPTH_LEVEL' => 'ASC', 'NAME' => 'ASC'),
			$sectionFilter,
			true,
			array('ID', 'NAME', 'CODE', 'PICTURE', 'DEPTH_LEVEL'),
			array('nTopCount' => 80)
		);
		while ($sec = $rsSec->GetNext()) {
			$secName = (string)$sec['~NAME'];
			if (!miinoxTitleSearchNameMatches($secName, $tokens)) {
				continue;
			}
			$url = miinoxTitleSearchSectionUrl($sec['CODE']);
			$secRow = array(
				'ID' => (int)$sec['ID'],
				'NAME' => $secName,
				'CODE' => (string)$sec['CODE'],
				'URL' => $url,
				'COUNT' => (int)$sec['ELEMENT_CNT'],
				'PICTURE' => 0,
				'DEPTH' => (int)$sec['DEPTH_LEVEL'],
				'_SCORE' => miinoxTitleSearchScoreName($secName, $query),
			);
			$secRow['PICTURE'] = miinoxTitleSearchSectionPicture(array(
				'PICTURE' => $sec['PICTURE'],
				'CODE' => $sec['CODE'],
				'NAME' => $secName,
				'URL' => $url,
			));
			$secRow['NAME_HTML'] = miinoxTitleSearchHighlight($secRow['NAME'], $query);
			$sectionsRaw[] = $secRow;
		}
		usort($sectionsRaw, function ($a, $b) {
			if ($a['_SCORE'] !== $b['_SCORE']) {
				return $b['_SCORE'] <=> $a['_SCORE'];
			}
			if ($a['COUNT'] !== $b['COUNT']) {
				return $b['COUNT'] <=> $a['COUNT'];
			}
			if ($a['DEPTH'] !== $b['DEPTH']) {
				return $a['DEPTH'] <=> $b['DEPTH'];
			}
			return strcasecmp($a['NAME'], $b['NAME']);
		});
		foreach (array_slice($sectionsRaw, 0, $sectionLimit) as $secRow) {
			unset($secRow['_SCORE']);
			$result['sections'][] = $secRow;
		}

		$filter = array_merge(
			array(
				'IBLOCK_ID' => $iblockId,
				'ACTIVE' => 'Y',
			),
			$nameFilter
		);
		$result['total_products'] = (int)CIBlockElement::GetList(array(), $filter, array());

		$productIds = array();
		$sectionIds = array();
		$products = array();
		$select = array(
			'ID',
			'NAME',
			'CODE',
			'PREVIEW_PICTURE',
			'DETAIL_PICTURE',
			'IBLOCK_SECTION_ID',
		);

		$appendProducts = function ($rs) use (&$products, &$productIds, &$sectionIds, $query, $ph, $tokens) {
			while ($el = $rs->GetNext()) {
				$id = (int)$el['ID'];
				if (isset($products[$id])) {
					continue;
				}
				$elName = (string)$el['~NAME'];
				if (!miinoxTitleSearchNameMatches($elName, $tokens)) {
					continue;
				}
				$sid = (int)$el['IBLOCK_SECTION_ID'];
				$productIds[] = $id;
				if ($sid > 0) {
					$sectionIds[] = $sid;
				}
				$pic = miinoxTitleSearchFileSrc((int)$el['DETAIL_PICTURE'], 96, 96);
				if ($pic === '') {
					$pic = miinoxTitleSearchFileSrc((int)$el['PREVIEW_PICTURE'], 96, 96);
				}
				if ($pic === '') {
					$pic = $ph;
				}
				$products[$id] = array(
					'ID' => $id,
					'NAME' => $elName,
					'NAME_HTML' => miinoxTitleSearchHighlight($elName, $query),
					'CODE' => (string)$el['CODE'],
					'SECTION_ID' => $sid,
					'URL' => '',
					'PICTURE' => $pic,
					'PRICE' => '',
					'IN_STOCK' => false,
					'_HAS_PRICE' => 0,
					'_SCORE' => miinoxTitleSearchScoreName($elName, $query),
				);
			}
		};

		$fetchLimit = max($productLimit * 15, 120);
		$mentionsOtherMetal = (bool)preg_match('/алюмин|медн|латун|бронз|титан/ui', $query);
		if (!$mentionsOtherMetal) {
			$preferredFilter = array_merge(
				array(
					'IBLOCK_ID' => $iblockId,
					'ACTIVE' => 'Y',
				),
				$nameFilter,
				array(
					array(
						'LOGIC' => 'OR',
						array('%NAME' => 'нержавеющ'),
						array('%NAME' => 'AISI'),
					),
				)
			);
			$rsPreferred = CIBlockElement::GetList(
				array('NAME' => 'ASC'),
				$preferredFilter,
				false,
				array('nTopCount' => $fetchLimit),
				$select
			);
			$appendProducts($rsPreferred);
		}

		$rsEl = CIBlockElement::GetList(
			array('NAME' => 'ASC'),
			$filter,
			false,
			array('nTopCount' => $fetchLimit),
			$select
		);
		$appendProducts($rsEl);

		$sectionCodes = miinoxTitleSearchLoadSectionCodes($sectionIds);
		foreach ($products as $id => &$item) {
			$secCode = isset($sectionCodes[$item['SECTION_ID']]) ? $sectionCodes[$item['SECTION_ID']] : '';
			$item['URL'] = miinoxTitleSearchProductUrl($secCode, $item['CODE']);
		}
		unset($item);

		if ($productIds && CModule::IncludeModule('catalog')) {
			global $USER;
			$userGroups = is_object($USER) ? $USER->GetUserGroupArray() : array(2);
			foreach ($productIds as $id) {
				if (!isset($products[$id])) {
					continue;
				}
				$product = CCatalogProduct::GetByID($id);
				$qty = $product ? (float)$product['QUANTITY'] : 0.0;
				$available = $product && (
					(isset($product['AVAILABLE']) && $product['AVAILABLE'] === 'Y')
					|| $qty > 0
				);
				$products[$id]['IN_STOCK'] = $available;

				$priceValue = 0.0;
				$currency = 'RUB';
				$opt = CCatalogProduct::GetOptimalPrice($id, 1, $userGroups, 'N');
				if (is_array($opt)) {
					if (!empty($opt['RESULT_PRICE']['DISCOUNT_PRICE'])) {
						$priceValue = (float)$opt['RESULT_PRICE']['DISCOUNT_PRICE'];
						$currency = (string)($opt['RESULT_PRICE']['CURRENCY'] ?: 'RUB');
					} elseif (!empty($opt['PRICE']['PRICE'])) {
						$priceValue = (float)$opt['PRICE']['PRICE'];
						$currency = (string)($opt['PRICE']['CURRENCY'] ?: 'RUB');
					}
				}
				if ($priceValue <= 0) {
					$price = CPrice::GetBasePrice($id);
					if (!$price || (float)$price['PRICE'] <= 0) {
						$price = CPrice::GetList(array(), array('PRODUCT_ID' => $id, 'CATALOG_GROUP_ID' => 16))->Fetch();
					}
					if ($price && (float)$price['PRICE'] > 0) {
						$priceValue = (float)$price['PRICE'];
						$currency = !empty($price['CURRENCY']) ? (string)$price['CURRENCY'] : 'RUB';
					}
				}
				if ($priceValue > 0) {
					$products[$id]['_HAS_PRICE'] = 1;
					if (CModule::IncludeModule('currency')) {
						$products[$id]['PRICE'] = CCurrencyLang::CurrencyFormat($priceValue, $currency);
					} else {
						$products[$id]['PRICE'] = number_format($priceValue, 2, '.', ' ').' ₽';
					}
				} else {
					$products[$id]['_HAS_PRICE'] = 0;
				}
			}
		}

		$products = array_values($products);
		usort($products, function ($a, $b) {
			$pa = !empty($a['_HAS_PRICE']) ? 1 : 0;
			$pb = !empty($b['_HAS_PRICE']) ? 1 : 0;
			if ($pa !== $pb) {
				return $pb <=> $pa;
			}
			$sa = !empty($a['IN_STOCK']) ? 1 : 0;
			$sb = !empty($b['IN_STOCK']) ? 1 : 0;
			if ($sa !== $sb) {
				return $sb <=> $sa;
			}
			if ($a['_SCORE'] !== $b['_SCORE']) {
				return $b['_SCORE'] <=> $a['_SCORE'];
			}
			return strcasecmp($a['NAME'], $b['NAME']);
		});
		$products = array_slice($products, 0, $productLimit);
		foreach ($products as &$item) {
			unset($item['_SCORE'], $item['_HAS_PRICE']);
		}
		unset($item);
		$result['products'] = $products;
		return $result;
	}

	function miinoxTitleSearchRenderDropdown(array $data)
	{
		$query = htmlspecialcharsbx($data['query'] ?? '');
		$sections = $data['sections'] ?? array();
		$products = $data['products'] ?? array();
		$totalProducts = (int)($data['total_products'] ?? count($products));
		$hasSections = !empty($sections);
		$hasProducts = !empty($products);
		$searchAllUrl = '/search/?q='.rawurlencode((string)($data['query'] ?? '')).'&s='.rawurlencode('Поиск');

		ob_start();
		if (!$hasSections && !$hasProducts) {
			?>
			<div class="mi-search-dropdown mi-search-dropdown--empty" data-query="<?=$query?>">
				<div class="mi-search-dropdown__empty">По запросу «<?=$query?>» ничего не найдено</div>
			</div>
			<?php
			return ob_get_clean();
		}
		$colsClass = (!$hasSections || !$hasProducts) ? ' mi-search-dropdown__cols--single' : '';
		?>
		<div class="mi-search-dropdown" data-query="<?=$query?>" data-total="<?=$totalProducts?>">
			<div class="mi-search-dropdown__cols<?=$colsClass?>">
				<?php if ($hasSections): ?>
				<div class="mi-search-dropdown__col mi-search-dropdown__col--sections">
					<div class="mi-search-dropdown__heading">Категории</div>
					<ul class="mi-search-dropdown__list">
						<?php foreach ($sections as $sec): ?>
						<li>
							<a class="mi-search-dropdown__item" href="<?=htmlspecialcharsbx($sec['URL'])?>">
								<span class="mi-search-dropdown__thumb">
									<img src="<?=htmlspecialcharsbx($sec['PICTURE'])?>" alt="" width="40" height="40" loading="lazy">
								</span>
								<span class="mi-search-dropdown__info">
									<span class="mi-search-dropdown__name"><?=$sec['NAME_HTML']?></span>
									<span class="mi-search-dropdown__meta"><?=(int)$sec['COUNT']?> поз.</span>
								</span>
							</a>
						</li>
						<?php endforeach; ?>
					</ul>
				</div>
				<?php endif; ?>

				<?php if ($hasProducts): ?>
				<div class="mi-search-dropdown__col mi-search-dropdown__col--products">
					<div class="mi-search-dropdown__heading">
						Товары
						<span class="mi-search-dropdown__count"><?=$totalProducts?></span>
					</div>
					<ul class="mi-search-dropdown__list">
						<?php foreach ($products as $item): ?>
						<li class="mi-search-dropdown__product">
							<a class="mi-search-dropdown__item" href="<?=htmlspecialcharsbx($item['URL'])?>">
								<span class="mi-search-dropdown__thumb mi-search-dropdown__thumb--lg">
									<img src="<?=htmlspecialcharsbx($item['PICTURE'])?>" alt="" width="48" height="48" loading="lazy">
								</span>
								<span class="mi-search-dropdown__info">
									<span class="mi-search-dropdown__name"><?=$item['NAME_HTML']?></span>
									<span class="mi-search-dropdown__meta-row">
										<?php if ($item['PRICE'] !== ''): ?>
										<span class="mi-search-dropdown__price"><?=$item['PRICE']?></span>
										<?php endif; ?>
										<span class="mi-search-dropdown__stock<?=$item['IN_STOCK'] ? ' is-in' : ' is-out'?>">
											<?=$item['IN_STOCK'] ? 'В наличии' : 'Под заказ'?>
										</span>
									</span>
								</span>
							</a>
							<button type="button"
								class="mi-search-dropdown__cart mi-product-item_cart-btn"
								id="<?=(int)$item['ID']?>"
								title="В корзину"
								aria-label="В корзину">
								<span class="glipf-cart" aria-hidden="true"></span>
							</button>
						</li>
						<?php endforeach; ?>
					</ul>
				</div>
				<?php endif; ?>
			</div>
			<a class="mi-search-dropdown__all" href="<?=htmlspecialcharsbx($searchAllUrl)?>" data-total="<?=$totalProducts?>">
				Все результаты<?=$totalProducts > 0 ? ' ('.$totalProducts.')' : ''?>
			</a>
		</div>
		<?php
		return ob_get_clean();
	}
}
