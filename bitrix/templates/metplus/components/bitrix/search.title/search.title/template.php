<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();
/** @var array $arParams */
/** @var array $arResult */
/** @global CMain $APPLICATION */
/** @var CBitrixComponentTemplate $this */
/** @var CBitrixComponent $component */
$this->setFrameMode(true);

$INPUT_ID = trim($arParams["~INPUT_ID"]);
if ($INPUT_ID === '')
	$INPUT_ID = "title-search-input";
$INPUT_ID = CUtil::JSEscape($INPUT_ID);

$CONTAINER_ID = trim($arParams["~CONTAINER_ID"]);
if ($CONTAINER_ID === '')
	$CONTAINER_ID = "title-search";
$CONTAINER_ID = CUtil::JSEscape($CONTAINER_ID);

$queryValue = isset($_REQUEST['q']) ? htmlspecialcharsbx((string)$_REQUEST['q']) : '';

if ($arParams["SHOW_INPUT"] !== "N"):?>
	<div id="<?=$CONTAINER_ID?>" class="mi-head_form-search mi-mobile-hidden">
		<form action="<?=$arResult["FORM_ACTION"]?>" class="head_form-search_form" method="get" role="search">
			<input type="text"
				id="<?=$INPUT_ID?>"
				name="q"
				class="mi-head_form-search_input"
				value="<?=$queryValue?>"
				autocomplete="off"
				placeholder="Введите ваш запрос"
				maxlength="255">
			<div class="mi-wrapper_submit-btn">
				<span class="glipf-search" aria-hidden="true"></span>
				<input type="submit" name="s" class="mi-form-search_submit-btn" value="" title="Найти" aria-label="Найти">
			</div>
		</form>
	</div>
<?endif?>
<script>
	BX.ready(function(){
		new MiinoxTitleSearch({
			'AJAX_PAGE': '/ajax/title-search.php',
			'CONTAINER_ID': '<?=$CONTAINER_ID?>',
			'INPUT_ID': '<?=$INPUT_ID?>',
			'MIN_QUERY_LEN': 2
		});
	});
</script>
