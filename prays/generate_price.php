<?php
/**
 * Generates a branded Excel price list (/prays/price_metall.xlsx)
 * from active products in catalog iblock 40, grouped by section hierarchy.
 *
 * Run from the site root (CLI only, e.g. daily via cron):
 *   php -d short_open_tag=1 prays/generate_price.php
 */

if (PHP_SAPI !== 'cli') {
	http_response_code(403);
	die();
}

$_SERVER['DOCUMENT_ROOT'] = realpath(__DIR__ . '/..');

// FastPanel: /var/www/<user>/data/logs/; locally: prays/generate_price.log
$priceLogCandidates = array(
	dirname(dirname($_SERVER['DOCUMENT_ROOT'])) . '/logs/price_generate.log',
	__DIR__ . '/generate_price.log',
);
$priceLogPath = $priceLogCandidates[1];
foreach ($priceLogCandidates as $candidate) {
	$dir = dirname($candidate);
	if (is_dir($dir) && is_writable($dir)) {
		$priceLogPath = $candidate;
		break;
	}
}
// Truncate on every run so the log stays short (FastPanel also redirects stdout to /dev/null).
@file_put_contents($priceLogPath, '');
$priceLog = static function ($message) use ($priceLogPath) {
	$line = '[' . date('Y-m-d H:i:s') . '] ' . rtrim((string)$message) . "\n";
	@file_put_contents($priceLogPath, $line, FILE_APPEND | LOCK_EX);
	fwrite(STDOUT, $line);
};

if (!class_exists('ZipArchive')) {
	$priceLog('ERROR: PHP zip extension (ZipArchive) is required');
	exit(1);
}

define('NO_KEEP_STATISTIC', true);
define('NOT_CHECK_PERMISSIONS', true);
define('BX_NO_ACCELERATOR_RESET', true);

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';

if (!CModule::IncludeModule('iblock') || !CModule::IncludeModule('catalog')) {
	$priceLog('ERROR: Bitrix iblock/catalog modules are not available');
	exit(1);
}

const PRICE_IBLOCK_ID = 40;
const PRICE_GROUP_RETAIL = 16;
const PRICE_GROUP_OPT = 17;

$outputPath = __DIR__ . '/price_metall.xlsx';
$tmpPath = $outputPath . '.tmp';

// 1. Load measures
$measureMap = array(
	1 => 'м',
	2 => 'л',
	3 => 'г',
	4 => 'кг',
	5 => 'шт',
	6 => 'м³',
	7 => 'м²',
	8 => 'т',
	9 => 'ед',
);
$rsMeasures = CCatalogMeasure::getList(array(), array());
while ($m = $rsMeasures->Fetch()) {
	$sym = trim((string)$m['SYMBOL_RUS']);
	if ($sym !== '') {
		$measureMap[(int)$m['ID']] = $sym;
	}
}

// 2. Load active sections in tree order (LEFT_MARGIN)
$sections = array();
$rsSec = CIBlockSection::GetList(
	array('LEFT_MARGIN' => 'ASC'),
	array('IBLOCK_ID' => PRICE_IBLOCK_ID, 'ACTIVE' => 'Y', 'GLOBAL_ACTIVE' => 'Y'),
	false,
	array('ID', 'NAME', 'DEPTH_LEVEL', 'IBLOCK_SECTION_ID', 'LEFT_MARGIN', 'RIGHT_MARGIN')
);
while ($sec = $rsSec->Fetch()) {
	$id = (int)$sec['ID'];
	$sections[$id] = array(
		'ID' => $id,
		'NAME' => trim((string)$sec['NAME']),
		'DEPTH' => (int)$sec['DEPTH_LEVEL'],
		'PARENT' => (int)$sec['IBLOCK_SECTION_ID'],
		'LEFT' => (int)$sec['LEFT_MARGIN'],
		'RIGHT' => (int)$sec['RIGHT_MARGIN'],
		'ITEMS' => array(),
	);
}

// 3. Load active products with prices & catalog info
$conn = \Bitrix\Main\Application::getConnection();
$sql = "
	SELECT
		e.ID,
		e.NAME,
		e.IBLOCK_SECTION_ID,
		p.QUANTITY,
		p.MEASURE,
		pr_r.PRICE AS PRICE_RETAIL,
		pr_o.PRICE AS PRICE_OPT
	FROM b_iblock_element e
	LEFT JOIN b_catalog_product p ON p.ID = e.ID
	LEFT JOIN b_catalog_price pr_r ON pr_r.PRODUCT_ID = e.ID AND pr_r.CATALOG_GROUP_ID = " . PRICE_GROUP_RETAIL . "
	LEFT JOIN b_catalog_price pr_o ON pr_o.PRODUCT_ID = e.ID AND pr_o.CATALOG_GROUP_ID = " . PRICE_GROUP_OPT . "
	WHERE e.IBLOCK_ID = " . PRICE_IBLOCK_ID . "
	  AND e.ACTIVE = 'Y'
	ORDER BY e.SORT ASC, e.NAME ASC
";
$res = $conn->query($sql);

$unassigned = array();
$totalProducts = 0;
while ($row = $res->fetch()) {
	$secId = (int)$row['IBLOCK_SECTION_ID'];
	$item = array(
		'NAME' => html_entity_decode(trim((string)$row['NAME']), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
		'MEASURE' => isset($measureMap[(int)$row['MEASURE']]) ? $measureMap[(int)$row['MEASURE']] : 'шт',
		'RETAIL' => (float)$row['PRICE_RETAIL'],
		'OPT' => (float)$row['PRICE_OPT'],
		'IN_STOCK' => ((float)$row['QUANTITY']) > 0,
	);
	if ($secId > 0 && isset($sections[$secId])) {
		$sections[$secId]['ITEMS'][] = $item;
		$totalProducts++;
	} else {
		$unassigned[] = $item;
		$totalProducts++;
	}
}

// Mark sections that have items directly or in any descendant
$hasContent = array();
foreach ($sections as $id => $sec) {
	if (!empty($sec['ITEMS'])) {
		$hasContent[$id] = true;
		$parentId = $sec['PARENT'];
		while ($parentId > 0 && isset($sections[$parentId])) {
			$hasContent[$parentId] = true;
			$parentId = $sections[$parentId]['PARENT'];
		}
	}
}

// 4. Build XLSX using pure PHP ZipArchive + OOXML
function xlsxEsc($str) {
	// Strip invalid XML 1.0 control chars
	$str = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string)$str);
	return htmlspecialchars($str, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function xlsxStrCell($ref, $val, $style) {
	return '<c r="' . $ref . '" t="inlineStr" s="' . $style . '"><is><t>' . xlsxEsc($val) . '</t></is></c>';
}

function xlsxNumCell($ref, $val, $style) {
	return '<c r="' . $ref . '" s="' . $style . '"><v>' . $val . '</v></c>';
}

$dateStr = date('d.m.Y');
$rowsXml = array();
$merges = array();
$r = 1;

// Header block (rows 1..4)
$rowsXml[] = '<row r="1" ht="30" customHeight="1">'
	. xlsxStrCell('A1', 'ООО «МЕТАЛЛИНВЕСТ ИНОКС» — ПРАЙС-ЛИСТ', 1)
	. '<c r="B1" s="1"/><c r="C1" s="1"/><c r="D1" s="1"/><c r="E1" s="1"/><c r="F1" s="1"/></row>';
$merges[] = 'A1:F1';

$rowsXml[] = '<row r="2" ht="20" customHeight="1">'
	. xlsxStrCell('A2', 'Нержавеющий и цветной металлопрокат · Поставки со склада в Воронеже и Москве', 2)
	. '<c r="B2" s="2"/><c r="C2" s="2"/><c r="D2" s="2"/><c r="E2" s="2"/><c r="F2" s="2"/></row>';
$merges[] = 'A2:F2';

$rowsXml[] = '<row r="3" ht="20" customHeight="1">'
	. xlsxStrCell('A3', 'Воронеж: +7 (473) 247-55-55   |   Москва: +7 (495) 114-01-02   |   zakaz@miinox.ru   |   miinox.ru', 3)
	. '<c r="B3" s="3"/><c r="C3" s="3"/><c r="D3" s="3"/><c r="E3" s="3"/><c r="F3" s="3"/></row>';
$merges[] = 'A3:F3';

$rowsXml[] = '<row r="4" ht="18" customHeight="1">'
	. xlsxStrCell('A4', 'Актуально на ' . $dateStr . ' · Цены указаны в рублях (₽) с НДС · Позиций в прайсе: ' . $totalProducts, 4)
	. '<c r="B4" s="4"/><c r="C4" s="4"/><c r="D4" s="4"/><c r="E4" s="4"/><c r="F4" s="4"/></row>';
$merges[] = 'A4:F4';

// Spacer row 5
$rowsXml[] = '<row r="5" ht="8" customHeight="1"/>';

// Table header row 6
$rowsXml[] = '<row r="6" ht="26" customHeight="1">'
	. xlsxStrCell('A6', '№', 5)
	. xlsxStrCell('B6', 'Наименование', 6)
	. xlsxStrCell('C6', 'Ед. изм.', 5)
	. xlsxStrCell('D6', 'Цена розница, ₽', 5)
	. xlsxStrCell('E6', 'Цена опт, ₽', 5)
	. xlsxStrCell('F6', 'Наличие', 5)
	. '</row>';

$r = 7;
$num = 0;

$appendItems = function ($items) use (&$rowsXml, &$r, &$num) {
	foreach ($items as $item) {
		$num++;
		$zebra = ($num % 2 === 0);
		$sNum = $zebra ? 15 : 10;
		$sName = $zebra ? 16 : 11;
		$sPrice = $zebra ? 17 : 12;
		$sAsk = $zebra ? 18 : 13;
		$sStock = $item['IN_STOCK'] ? ($zebra ? 19 : 14) : ($zebra ? 21 : 20);

		$cD = $item['RETAIL'] > 0
			? xlsxNumCell('D' . $r, round($item['RETAIL'], 2), $sPrice)
			: xlsxStrCell('D' . $r, 'По запросу', $sAsk);
		$cE = $item['OPT'] > 0
			? xlsxNumCell('E' . $r, round($item['OPT'], 2), $sPrice)
			: xlsxStrCell('E' . $r, 'По запросу', $sAsk);
		$cF = xlsxStrCell('F' . $r, $item['IN_STOCK'] ? 'В наличии' : 'Под заказ', $sStock);

		$rowsXml[] = '<row r="' . $r . '" ht="19" customHeight="1">'
			. xlsxNumCell('A' . $r, $num, $sNum)
			. xlsxStrCell('B' . $r, $item['NAME'], $sName)
			. xlsxStrCell('C' . $r, $item['MEASURE'], $sNum)
			. $cD . $cE . $cF
			. '</row>';
		$r++;
	}
};

foreach ($sections as $id => $sec) {
	if (empty($hasContent[$id])) {
		continue;
	}
	if ($sec['DEPTH'] === 1) {
		$isColored = mb_stripos($sec['NAME'], 'цветн') !== false;
		$st = $isColored ? 22 : 7;
		$ht = 28;
		$label = mb_strtoupper($sec['NAME'], 'UTF-8');
	} elseif ($sec['DEPTH'] === 2) {
		$st = 8;
		$ht = 23;
		$label = $sec['NAME'];
	} else {
		$st = 9;
		$ht = 20;
		$label = '  ' . $sec['NAME'];
	}

	$rowsXml[] = '<row r="' . $r . '" ht="' . $ht . '" customHeight="1">'
		. xlsxStrCell('A' . $r, $label, $st)
		. '<c r="B' . $r . '" s="' . $st . '"/><c r="C' . $r . '" s="' . $st . '"/>'
		. '<c r="D' . $r . '" s="' . $st . '"/><c r="E' . $r . '" s="' . $st . '"/>'
		. '<c r="F' . $r . '" s="' . $st . '"/></row>';
	$merges[] = 'A' . $r . ':F' . $r;
	$r++;

	if (!empty($sec['ITEMS'])) {
		$appendItems($sec['ITEMS']);
	}
}

if (!empty($unassigned)) {
	$rowsXml[] = '<row r="' . $r . '" ht="23" customHeight="1">'
		. xlsxStrCell('A' . $r, 'Прочие товары', 8)
		. '<c r="B' . $r . '" s="8"/><c r="C' . $r . '" s="8"/>'
		. '<c r="D' . $r . '" s="8"/><c r="E' . $r . '" s="8"/>'
		. '<c r="F' . $r . '" s="8"/></row>';
	$merges[] = 'A' . $r . ':F' . $r;
	$r++;
	$appendItems($unassigned);
}

$lastRow = $r - 1;

// Stylesheet (styles.xml)
// Fonts:
// 0: Calibri 10 dark #122834
// 1: Calibri 15 bold white (title)
// 2: Calibri 10 white (subtitle)
// 3: Calibri 10 bold #122834 (contacts)
// 4: Calibri 9 italic #4A6572 (meta)
// 5: Calibri 10 bold white (table header)
// 6: Calibri 12 bold white (depth 1)
// 7: Calibri 11 bold #122834 (depth 2)
// 8: Calibri 10 bold #206380 (depth 3)
// 9: Calibri 9 italic #7A8B94 ("По запросу")
// 10: Calibri 10 bold #1B6B3A ("В наличии")
// 11: Calibri 10 #6B7C85 ("Под заказ")
$stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <numFmts count="1">
    <numFmt numFmtId="164" formatCode="#,##0.00"/>
  </numFmts>
  <fonts count="12">
    <font><sz val="10"/><color rgb="FF122834"/><name val="Calibri"/></font>
    <font><b/><sz val="15"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>
    <font><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>
    <font><b/><sz val="10"/><color rgb="FF122834"/><name val="Calibri"/></font>
    <font><i/><sz val="9"/><color rgb="FF4A6572"/><name val="Calibri"/></font>
    <font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>
    <font><b/><sz val="12"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>
    <font><b/><sz val="11"/><color rgb="FF122834"/><name val="Calibri"/></font>
    <font><b/><sz val="10"/><color rgb="FF206380"/><name val="Calibri"/></font>
    <font><i/><sz val="9"/><color rgb="FF7A8B94"/><name val="Calibri"/></font>
    <font><b/><sz val="10"/><color rgb="FF1B6B3A"/><name val="Calibri"/></font>
    <font><sz val="10"/><color rgb="FF6B7C85"/><name val="Calibri"/></font>
  </fonts>
  <fills count="10">
    <fill><patternFill patternType="none"/></fill>
    <fill><patternFill patternType="gray125"/></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FF122834"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FF206380"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFE8F1F5"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFF4F8FA"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFD6E6EE"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFEEF5F8"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFF8FBFD"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FF5C3B28"/></patternFill></fill>
  </fills>
  <borders count="3">
    <border><left/><right/><top/><bottom/><diagonal/></border>
    <border>
      <left style="thin"><color rgb="FFD9E4EA"/></left>
      <right style="thin"><color rgb="FFD9E4EA"/></right>
      <top style="thin"><color rgb="FFD9E4EA"/></top>
      <bottom style="thin"><color rgb="FFD9E4EA"/></bottom>
    </border>
    <border>
      <left style="thin"><color rgb="FFB8CDD8"/></left>
      <right style="thin"><color rgb="FFB8CDD8"/></right>
      <top style="thin"><color rgb="FFB8CDD8"/></top>
      <bottom style="medium"><color rgb="FF206380"/></bottom>
    </border>
  </borders>
  <cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
  <cellXfs count="23">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
    <xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>
    <xf numFmtId="0" fontId="2" fillId="3" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>
    <xf numFmtId="0" fontId="3" fillId="4" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>
    <xf numFmtId="0" fontId="4" fillId="5" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>
    <xf numFmtId="0" fontId="5" fillId="3" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="5" fillId="3" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>
    <xf numFmtId="0" fontId="6" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>
    <xf numFmtId="0" fontId="7" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>
    <xf numFmtId="0" fontId="8" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>
    <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
    <xf numFmtId="0" fontId="9" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
    <xf numFmtId="0" fontId="10" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="0" fillId="8" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="0" fillId="8" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="164" fontId="0" fillId="8" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
    <xf numFmtId="0" fontId="9" fillId="8" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
    <xf numFmtId="0" fontId="10" fillId="8" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="11" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="11" fillId="8" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="6" fillId="9" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>
  </cellXfs>
</styleSheet>';

$mergeXml = '<mergeCells count="' . count($merges) . '">';
foreach ($merges as $m) {
	$mergeXml .= '<mergeCell ref="' . $m . '"/>';
}
$mergeXml .= '</mergeCells>';

$sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>
  <dimension ref="A1:F' . $lastRow . '"/>
  <sheetViews>
    <sheetView workbookViewId="0">
      <pane ySplit="6" topLeftCell="A7" activePane="bottomLeft" state="frozen"/>
    </sheetView>
  </sheetViews>
  <sheetFormatPr defaultRowHeight="18"/>
  <cols>
    <col min="1" max="1" width="7" customWidth="1"/>
    <col min="2" max="2" width="66" customWidth="1"/>
    <col min="3" max="3" width="10" customWidth="1"/>
    <col min="4" max="4" width="18" customWidth="1"/>
    <col min="5" max="5" width="18" customWidth="1"/>
    <col min="6" max="6" width="14" customWidth="1"/>
  </cols>
  <sheetData>' . implode('', $rowsXml) . '</sheetData>
  ' . $mergeXml . '
  <pageMargins left="0.4" right="0.4" top="0.5" bottom="0.5" header="0.2" footer="0.2"/>
  <pageSetup orientation="landscape" fitToWidth="1" fitToHeight="0"/>
</worksheet>';

$contentTypesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
  <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
</Types>';

$relsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>';

$workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets><sheet name="Прайс-лист" sheetId="1" r:id="rId1"/></sheets>
  <definedNames>
    <definedName name="_xlnm.Print_Titles" localSheetId="0">\'Прайс-лист\'!$6:$6</definedName>
  </definedNames>
</workbook>';

$workbookRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>';

$zip = new ZipArchive();
if ($zip->open($tmpPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
	$priceLog("ERROR: Failed to create {$tmpPath}");
	exit(1);
}
$zip->addFromString('[Content_Types].xml', $contentTypesXml);
$zip->addFromString('_rels/.rels', $relsXml);
$zip->addFromString('xl/workbook.xml', $workbookXml);
$zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRelsXml);
$zip->addFromString('xl/styles.xml', $stylesXml);
$zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
$zip->close();

if (!@rename($tmpPath, $outputPath)) {
	$priceLog("ERROR: Failed to move {$tmpPath} to {$outputPath}");
	exit(1);
}

$priceLog("OK: {$outputPath} ({$totalProducts} products, " . filesize($outputPath) . " bytes)");
