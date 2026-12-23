<?php
/**
 * Общие хелперы сайта (портировано из metplus-vrn).
 */

/**
 * Возвращает путь к WebP-версии картинки (кеш в /upload/webp_cache/).
 * Если конвертация невозможна — исходный SRC.
 */
function getImageWebpSrc($src, $quality = 82)
{
    $src = trim((string)$src);
    if ($src === '') {
        return '';
    }

    if (preg_match('/\.webp$/i', $src)) {
        return $src;
    }

    if (!function_exists('imagewebp')) {
        return $src;
    }

    $docRoot = rtrim((string)($_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
    if ($docRoot === '' || $src[0] !== '/') {
        return $src;
    }

    $absSource = $docRoot . $src;
    if (!is_file($absSource) || !is_readable($absSource)) {
        return $src;
    }

    $sourceMtime = (int)@filemtime($absSource);
    $sourceSize = (int)@filesize($absSource);
    $hash = md5($src . '|' . $sourceMtime . '|' . $sourceSize);
    $webpRel = '/upload/webp_cache/' . substr($hash, 0, 2) . '/' . substr($hash, 2, 2) . '/' . $hash . '.webp';
    $absWebp = $docRoot . $webpRel;

    if (is_file($absWebp) && (int)@filemtime($absWebp) >= $sourceMtime) {
        return $webpRel;
    }

    $info = @getimagesize($absSource);
    if (!$info || empty($info[2])) {
        return $src;
    }

    switch ((int)$info[2]) {
        case IMAGETYPE_JPEG:
            $image = @imagecreatefromjpeg($absSource);
            break;
        case IMAGETYPE_PNG:
            $image = @imagecreatefrompng($absSource);
            break;
        case IMAGETYPE_GIF:
            $image = @imagecreatefromgif($absSource);
            break;
        default:
            return $src;
    }

    if (!$image) {
        return $src;
    }

    if (function_exists('imagepalettetotruecolor')) {
        @imagepalettetotruecolor($image);
    }

    if (function_exists('imagealphablending')) {
        imagealphablending($image, true);
        imagesavealpha($image, true);
    }

    $dir = dirname($absWebp);
    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
        imagedestroy($image);
        return $src;
    }

    $tmpWebp = $absWebp . '.tmp.' . getmypid();
    $ok = @imagewebp($image, $tmpWebp, (int)$quality);
    imagedestroy($image);

    if (!$ok || !is_file($tmpWebp)) {
        @unlink($tmpWebp);
        return $src;
    }

    if (!@rename($tmpWebp, $absWebp)) {
        @unlink($tmpWebp);
        return $src;
    }

    @chmod($absWebp, 0664);

    return $webpRel;
}

/**
 * Разрешает добавить товар в корзину, даже если 1С прислала QUANTITY=0
 * и запрет покупки при нулевом остатке (типично для металлопроката «под заказ»).
 */
function ensureCatalogProductOrderable($productId, $iblockId = 39)
{
	$productId = (int)$productId;
	$iblockId = (int)$iblockId;

	if ($productId <= 0 || !CModule::IncludeModule('catalog') || !CModule::IncludeModule('iblock')) {
		return false;
	}

	$element = CIBlockElement::GetList(
		[],
		['ID' => $productId, 'IBLOCK_ID' => $iblockId, 'ACTIVE' => 'Y'],
		false,
		false,
		['ID']
	)->Fetch();

	if (!$element) {
		return false;
	}

	$product = CCatalogProduct::GetByID($productId);
	if (!$product) {
		return false;
	}

	$trace = (string)($product['QUANTITY_TRACE'] ?? 'N');
	$canBuyZero = (string)($product['CAN_BUY_ZERO'] ?? 'N');
	$available = (string)($product['AVAILABLE'] ?? 'N');

	if ($trace === 'N' && $canBuyZero === 'Y' && $available === 'Y') {
		return true;
	}

	return (bool)CCatalogProduct::Update($productId, [
		'QUANTITY_TRACE' => 'N',
		'CAN_BUY_ZERO' => 'Y',
		'AVAILABLE' => 'Y',
	]);
}

/**
 * Числовой реквизит товара. Пусто и 0 считаются отсутствием значения.
 */
function miinoxCatalogPropNumber(array $item, string $code): ?float
{
	$raw = $item['PROPERTIES'][$code]['VALUE'] ?? '';
	if (is_array($raw)) {
		$raw = reset($raw);
	}
	$raw = str_replace(["\xc2\xa0", ' ', ','], ['', '', '.'], trim((string)$raw));
	if ($raw === '' || !is_numeric($raw)) {
		return null;
	}
	$num = (float)$raw;
	return $num == 0.0 ? null : $num;
}

/**
 * Режим сортировки раздела: лист / труба / остальное.
 */
function miinoxCatalogSectionSortMode(array $section): string
{
	$code = mb_strtolower((string)($section['CODE'] ?? ''));
	$name = mb_strtolower((string)($section['NAME'] ?? ''));

	if (strpos($code, 'list') !== false || mb_strpos($name, 'лист') !== false) {
		return 'sheet';
	}
	if (preg_match('/(^|_)trub[ay]/', $code) || preg_match('/(^|[^\p{L}])труб[аы]([^\p{L}]|$)/u', $name)) {
		return 'pipe';
	}

	return 'other';
}

/**
 * Сортировка таблицы каталога по числовым реквизитам 1С.
 * Листы — толщина, трубы — диаметр и толщина, остальное — диаметр.
 * Пустые значения в конец, затем название.
 * На смешанных родительских разделах товары сначала группируются по подразделу.
 */
function miinoxSortCatalogItems(array &$items, int $iblockId, int $fallbackSectionId = 0): void
{
	if (!$items || $iblockId <= 0 || !CModule::IncludeModule('iblock')) {
		return;
	}

	$sections = [];
	$res = CIBlockSection::GetList(
		[],
		['IBLOCK_ID' => $iblockId],
		false,
		['ID', 'IBLOCK_SECTION_ID', 'CODE', 'NAME', 'LEFT_MARGIN']
	);
	while ($row = $res->Fetch()) {
		$sections[(int)$row['ID']] = $row;
	}

	$modeOf = static function (int $sectionId) use (&$sections): string {
		$guard = 0;
		while ($sectionId > 0 && isset($sections[$sectionId]) && $guard < 20) {
			$mode = miinoxCatalogSectionSortMode($sections[$sectionId]);
			if ($mode !== 'other') {
				return $mode;
			}
			$sectionId = (int)$sections[$sectionId]['IBLOCK_SECTION_ID'];
			$guard++;
		}
		return 'other';
	};

	// catalog.section на родительском разделе подставляет ID текущего раздела,
	// а не фактический подраздел товара.
	$itemIds = [];
	foreach ($items as $item) {
		$itemIds[] = (int)$item['ID'];
	}
	$groups = [];
	if ($itemIds && class_exists('\Bitrix\Iblock\SectionElementTable')) {
		$groupRes = \Bitrix\Iblock\SectionElementTable::getList([
			'filter' => ['@IBLOCK_ELEMENT_ID' => $itemIds],
			'select' => ['IBLOCK_ELEMENT_ID', 'IBLOCK_SECTION_ID'],
		]);
		while ($row = $groupRes->fetch()) {
			$groups[(int)$row['IBLOCK_ELEMENT_ID']][] = (int)$row['IBLOCK_SECTION_ID'];
		}
	}

	$isUnderSection = static function (int $sectionId, int $rootId) use (&$sections): bool {
		if ($rootId <= 0) {
			return true;
		}
		$guard = 0;
		while ($sectionId > 0 && $guard < 20) {
			if ($sectionId === $rootId) {
				return true;
			}
			$sectionId = (int)($sections[$sectionId]['IBLOCK_SECTION_ID'] ?? 0);
			$guard++;
		}
		return false;
	};

	$sectionDepth = static function (int $sectionId) use (&$sections): int {
		$depth = 0;
		$guard = 0;
		while ($sectionId > 0 && isset($sections[$sectionId]) && $guard < 20) {
			$depth++;
			$sectionId = (int)$sections[$sectionId]['IBLOCK_SECTION_ID'];
			$guard++;
		}
		return $depth;
	};

	foreach ($items as &$item) {
		$candidates = $groups[(int)$item['ID']] ?? [];
		$picked = 0;
		$pickedDepth = -1;
		foreach ($candidates as $candidateId) {
			if (!isset($sections[$candidateId]) || !$isUnderSection($candidateId, $fallbackSectionId)) {
				continue;
			}
			$depth = $sectionDepth($candidateId);
			if ($depth > $pickedDepth) {
				$picked = $candidateId;
				$pickedDepth = $depth;
			}
		}
		$item['IBLOCK_SECTION_ID'] = $picked ?: ((int)($item['IBLOCK_SECTION_ID'] ?? 0) ?: $fallbackSectionId);
	}
	unset($item);

	$modes = [];
	foreach ($items as $item) {
		$sectionId = (int)($item['IBLOCK_SECTION_ID'] ?? 0);
		if ($sectionId <= 0) {
			$sectionId = $fallbackSectionId;
		}
		$modes[$modeOf($sectionId)] = true;
	}
	$groupBySection = count($modes) > 1;

	usort($items, static function (array $a, array $b) use ($sections, $modeOf, $fallbackSectionId, $groupBySection): int {
		$sectionA = (int)($a['IBLOCK_SECTION_ID'] ?? 0) ?: $fallbackSectionId;
		$sectionB = (int)($b['IBLOCK_SECTION_ID'] ?? 0) ?: $fallbackSectionId;

		if ($groupBySection) {
			$leftA = (int)($sections[$sectionA]['LEFT_MARGIN'] ?? 0);
			$leftB = (int)($sections[$sectionB]['LEFT_MARGIN'] ?? 0);
			if ($leftA !== $leftB) {
				return $leftA <=> $leftB;
			}
		}

		$mode = $modeOf($sectionA);
		$keys = $mode === 'sheet'
			? ['TOLSHCHINA_AKH']
			: ($mode === 'pipe' ? ['DIAMETR_AKH', 'TOLSHCHINA_AKH'] : ['DIAMETR_AKH']);

		foreach ($keys as $code) {
			$numA = miinoxCatalogPropNumber($a, $code);
			$numB = miinoxCatalogPropNumber($b, $code);
			$emptyA = $numA === null;
			$emptyB = $numB === null;
			if ($emptyA !== $emptyB) {
				return $emptyA ? 1 : -1;
			}
			if (!$emptyA && $numA != $numB) {
				return $numA <=> $numB;
			}
		}

		return strnatcasecmp((string)($a['NAME'] ?? ''), (string)($b['NAME'] ?? ''));
	});
}
