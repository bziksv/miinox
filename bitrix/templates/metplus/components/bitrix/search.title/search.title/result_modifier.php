<?if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true) die();

// Dropdown results are rendered by /ajax/title-search.php (categories + products).
// Keep stock component result intact for non-AJAX edge cases.
$arResult['USER_PROPERTY'] = array(
	"UF_DEPARTMENT",
);
