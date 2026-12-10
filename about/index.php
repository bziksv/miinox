<?
require($_SERVER["DOCUMENT_ROOT"]."/bitrix/header.php");
$APPLICATION->SetPageProperty("description", "ООО «Металлинвест Инокс» — поставщик нержавеющего и цветного металлопроката: история компании, направления, склады в Воронеже и Московской области, доставка по регионам.");
$APPLICATION->SetPageProperty("title", "О компании «Металлинвест Инокс»");
$APPLICATION->SetTitle("О компании");
$APPLICATION->SetAdditionalCSS(SITE_TEMPLATE_PATH."/css/about.css");

$aboutImg = SITE_TEMPLATE_PATH."/img/static/about";
$subImg = SITE_TEMPLATE_PATH."/img/static/subcategory";

$aboutIcon = function ($name) {
	static $paths = array(
		'certificate' => '<path d="M6 3h9l3 3v8"/><path d="M6 3v18h7"/><path d="M9 8h6M9 11.5h6M9 15h3"/><circle cx="17.5" cy="17" r="2.5"/><path d="M16.2 19.2 15.5 22l2-1 2 1-.7-2.8"/>',
		'truck' => '<path d="M2.5 6h11v10h-11z"/><path d="M13.5 9.5h4l3 3.2V16h-7"/><circle cx="6.5" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/>',
		'edo' => '<path d="M4 4h8l3 3v6"/><path d="M4 4v14h6"/><path d="M7 9h5M7 12h4"/><path d="M14 17h7m0 0-2.5-2.5M21 17l-2.5 2.5"/>',
		'wallet' => '<path d="M3.5 7.5h15a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2h-15z"/><path d="M3.5 7.5V6a2 2 0 0 1 2-2h10v3.5"/><path d="M16 13.5h4.5"/><circle cx="16.5" cy="13.5" r=".6" fill="currentColor"/>',
		'cycle' => '<path d="M20 12a8 8 0 0 1-13.7 5.6"/><path d="M4 12A8 8 0 0 1 17.7 6.4"/><path d="M18 2.8v3.8h-3.8"/><path d="M6 21.2v-3.8h3.8"/>',
		'warehouse' => '<path d="M3 10.5 12 5l9 5.5V20H3z"/><path d="M7.5 20v-6h9v6"/><path d="M7.5 17h9"/>',
		'route' => '<circle cx="6" cy="18" r="2.5"/><circle cx="18" cy="6" r="2.5"/><path d="M8.5 18H16a3 3 0 0 0 0-6H8a3 3 0 0 1 0-6h7.5"/>',
		'arrow' => '<path d="M5 12h14m0 0-5-5m5 5-5 5"/>',
		'phone' => '<path d="M5 4h3.5l1.7 4.3-2.2 1.4a11 11 0 0 0 6.3 6.3l1.4-2.2L20 15.5V19a1 1 0 0 1-1 1A16 16 0 0 1 4 5a1 1 0 0 1 1-1z"/>',
		'mail' => '<path d="M3.5 6h17v12h-17z"/><path d="m3.5 6.5 8.5 6.5 8.5-6.5"/>',
	);
	return '<svg class="mi-about-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$paths[$name].'</svg>';
};

$history = array(
	array('year' => '2018', 'title' => 'Начало работы', 'img' => 'history-1.jpg', 'alt' => 'Офис отдела продаж',
		'text' => '9 апреля в структуре ООО «Корпорация Металлинвест» был открыт отдел нержавеющего металлопроката. Это стало отправной точкой развития специализированного направления, ориентированного на поставки нержавеющей стали.'),
	array('year' => '2020', 'title' => 'Расширение географии', 'img' => 'history-2.jpg', 'alt' => 'Московский филиал: офис и склад',
		'text' => 'Открыт московский филиал, включающий офис и склад. Это позволило расширить географию работы и приблизить складские запасы к клиентам столичного региона.'),
	array('year' => '2021', 'title' => 'Новое направление', 'img' => 'history-3.jpg', 'alt' => 'Листы и трубы цветного металлопроката',
		'text' => 'Ассортимент расширен за счёт цветного металлопроката. В работу добавлены алюминий, медь, латунь и бронза. Компания стала развивать сразу два направления — нержавеющий и цветной металлопрокат.'),
	array('year' => '2023', 'title' => 'Развитие онлайн-продаж', 'img' => 'history-4.jpg', 'alt' => 'Заказ с маркетплейса',
		'text' => 'Открыт собственный магазин на маркетплейсе Ozon. Началось развитие нового канала продаж, сделавшего металлопрокат доступнее для частных покупателей и небольших заказов.'),
	array('year' => '2025', 'title' => 'Новый этап развития', 'img' => 'history-5.jpg', 'alt' => 'Склад металлопроката',
		'text' => 'Создано самостоятельное юридическое лицо — ООО «Металлинвест Инокс». Накопленный опыт, сформированные направления и наработанные процессы получили основу для дальнейшего самостоятельного развития компании.'),
);

$directions = array(
	array('world' => 'steel', 'title' => 'Нержавеющий металлопрокат', 'img' => $subImg.'/1_nerzhaveyushchaya_stal.png',
		'text' => 'Листовой и сортовой прокат из нержавеющей стали: листы, круглые и профильные трубы, круг, полоса, уголок, проволока, запорная и соединительная арматура.',
		'links' => array(array('/catalog/nerzhaveyushchaya_stal/', 'Каталог нержавейки'))),
	array('world' => 'copper', 'title' => 'Цветной металлопрокат', 'img' => $subImg.'/2_tsvetnye_metally.png',
		'text' => 'Алюминий, медь, латунь и бронза — материалы, востребованные в промышленности, строительстве, производстве оборудования и различных технических проектах.',
		'links' => array(array('/catalog/tsvetnye_metally/', 'Каталог цветных металлов'))),
	array('world' => 'parts', 'title' => 'Комплектующие и готовые решения', 'img' => $subImg.'/komplektuyushchie_dlya_peril_iz_nerzhaveyushchey_stali.png',
		'text' => 'Медные трубы и готовые комплекты для монтажа кондиционеров, комплектующие для изготовления и установки перил и поручней из нержавеющей стали, а также другие сопутствующие изделия и наборы.',
		'links' => array(
			array('/catalog/komplektuyushchie_dlya_montazha_konditsionerov/', 'Для кондиционеров'),
			array('/catalog/komplektuyushchie_dlya_peril_iz_nerzhaveyushchey_stali/', 'Для перил'),
		)),
);

$regions = array('Воронеж', 'Москва и Московская область', 'Липецк', 'Курск', 'Белгород', 'Тамбов', 'Тула', 'Калуга', 'Рязань');

$shipping = array(
	array('icon' => 'warehouse', 'title' => 'Самовывоз', 'text' => 'Со складов в Воронеже и Московской области.'),
	array('icon' => 'truck', 'title' => 'Собственная доставка', 'text' => 'Своим автотранспортом с контролем отгрузки.'),
	array('icon' => 'route', 'title' => 'Транспортные компании', 'text' => 'Отправка в другие регионы России.'),
);

$industries = array(
	'Производители перил и ограждений',
	'Производители ёмкостного и пищевого оборудования',
	'Вентиляционные и климатические системы',
	'Машиностроительные предприятия',
	'Производственные мастерские',
	'Строительные и монтажные организации',
);

$principles = array(
	array('icon' => 'certificate', 'title' => 'Проверенные поставщики и документы качества',
		'text' => 'Мы работаем с проверенными поставщиками и уделяем внимание происхождению продукции. На реализуемый металлопрокат предоставляются сертификаты заводов-производителей. Это позволяет клиентам получать информацию о характеристиках и качестве приобретаемого материала.'),
	array('icon' => 'truck', 'title' => 'Собственный транспорт и контроль доставки',
		'text' => 'Используем собственный автомобильный транспорт для доставки заказов. Это позволяет самостоятельно организовывать перевозку, контролировать процесс отгрузки и снижать зависимость от привлечения сторонних перевозчиков.'),
	array('icon' => 'edo', 'title' => 'Современный электронный документооборот',
		'text' => 'Работаем с электронным документооборотом (ЭДО) и электронными транспортными накладными (ЭТрН). Это упрощает обмен документами, помогает ускорить оформление поставок и делает взаимодействие с клиентами удобнее.'),
	array('icon' => 'wallet', 'title' => 'Гибкие финансовые условия',
		'text' => 'Рассматриваем возможность предоставления отсрочки платежа для клиентов. Условия определяются индивидуально с учётом истории сотрудничества, объёмов закупок и договорённостей сторон.'),
	array('icon' => 'cycle', 'title' => 'Долгосрочное сотрудничество',
		'text' => 'Мы заинтересованы не в разовых сделках, а в продолжительных и взаимовыгодных отношениях. Следим за деловой репутацией компании, соблюдаем принятые обязательства и стремимся выстраивать сотрудничество, основанное на доверии и предсказуемости.'),
);
?><main class="mi-main-content mi-about">
<div class="mi-inner-page_title-section">
	<div class="container">
		<?$APPLICATION->IncludeComponent(
	"bitrix:breadcrumb",
	"breadcrumb",
	Array(
		"SITE_ID" => SITE_ID
	)
);?>
		<h1>О компании</h1>
	</div>
</div>

<section class="mi-about-intro">
	<div class="container">
		<p class="mi-about-intro__lead">
			ООО «Металлинвест Инокс» — поставщик нержавеющего и цветного металлопроката. Мы предлагаем листовой и сортовой прокат из нержавеющей стали, алюминий, медь, латунь и бронзу.
		</p>
		<div class="mi-about-intro__grid">
			<div class="mi-about-intro__text">
				<p>Работаем с предприятиями и частными клиентами: поставляем металл оптом и в розницу, от отдельных позиций до комплексных заказов. Подбираем продукцию под технические требования и организуем поставки со складов или под заказ.</p>
				<p>Потребности покупателей в металлопрокате различаются: одним необходимы небольшие объёмы для частных проектов, другим — широкий ассортимент материалов для производства, строительства или регулярного снабжения предприятия.</p>
				<p>Мы работаем как с промышленными предприятиями и организациями, для которых важны стабильность поставок, соответствие техническим требованиям и надёжность партнёра, так и с частными покупателями, которым необходим подходящий материал для конкретных задач.</p>
			</div>
			<aside class="mi-about-intro__approach">
				<h2 class="mi-about-intro__approach-title">Наш подход</h2>
				<p>Наш подход заключается не просто в продаже металлопроката, а в подборе решения с учётом потребностей клиента. Мы стремимся предложить подходящий материал, помочь с выбором, обеспечить точность комплектации заказа и организовать удобное получение продукции.</p>
				<p>Независимо от объёма покупки — несколько прутков, отдельные позиции или крупная партия для предприятия — мы стремимся сделать процесс приобретения металлопроката понятным, удобным и эффективным.</p>
			</aside>
		</div>
	</div>
</section>

<section class="mi-about-history" aria-labelledby="about-history-title">
	<img class="mi-about-history__decor" src="<?=$aboutImg?>/pipes.jpg" alt="" width="426" height="320" loading="lazy">
	<div class="container">
		<div class="mi-about-head">
			<h2 class="mi-about-title" id="about-history-title">От отдела продаж — к&nbsp;самостоятельной компании</h2>
			<p class="mi-about-lead">История направления нержавеющего и цветного металлопроката началась в 2018 году. За это время мы прошли путь от отдела продаж в структуре крупной торговой компании до самостоятельного бизнеса с несколькими направлениями, складской инфраструктурой и собственным присутствием на маркетплейсах.</p>
		</div>
		<ol class="mi-about-timeline" data-about-timeline>
			<?foreach ($history as $i => $item):?>
			<li class="mi-about-timeline__item<?=($i === count($history) - 1) ? ' mi-about-timeline__item_now' : ''?>" style="--i: <?=$i?>">
				<span class="mi-about-timeline__dot" aria-hidden="true"></span>
				<div class="mi-about-timeline__year"><?=$item['year']?></div>
				<div class="mi-about-timeline__photo">
					<img src="<?=$aboutImg?>/<?=$item['img']?>" alt="<?=htmlspecialcharsbx($item['alt'])?>" width="236" height="176" loading="lazy">
				</div>
				<h3 class="mi-about-timeline__title"><?=$item['title']?></h3>
				<p class="mi-about-timeline__text"><?=$item['text']?></p>
			</li>
			<?endforeach;?>
		</ol>
	</div>
</section>

<section class="mi-about-dirs" aria-labelledby="about-dirs-title">
	<div class="container">
		<div class="mi-about-head">
			<h2 class="mi-about-title" id="about-dirs-title">Два направления металлопроката и&nbsp;готовые решения</h2>
			<p class="mi-about-lead">В основе нашего ассортимента — нержавеющий и цветной металлопрокат. Мы предлагаем материалы и готовые комплектующие для производственных, строительных, монтажных и частных задач.</p>
		</div>
		<div class="mi-about-dirs__grid">
			<?foreach ($directions as $dir):?>
			<article class="mi-about-dir mi-about-dir_<?=$dir['world']?>">
				<div class="mi-about-dir__media">
					<img src="<?=$dir['img']?>" alt="" width="800" height="800" loading="lazy">
				</div>
				<h3 class="mi-about-dir__title"><?=$dir['title']?></h3>
				<p class="mi-about-dir__text"><?=$dir['text']?></p>
				<div class="mi-about-dir__links">
					<?foreach ($dir['links'] as $link):?>
					<a class="mi-about-dir__link" href="<?=$link[0]?>"><?=$link[1]?><?=$aboutIcon('arrow')?></a>
					<?endforeach;?>
				</div>
			</article>
			<?endforeach;?>
		</div>
		<p class="mi-about-note">Ассортимент включает различные виды и типоразмеры продукции, что позволяет подобрать необходимые материалы и комплектующие под конкретные требования и задачи.</p>
	</div>
</section>

<section class="mi-about-stock" aria-labelledby="about-stock-title">
	<div class="container">
		<div class="mi-about-stock__grid">
			<div class="mi-about-stock__text">
				<h2 class="mi-about-title" id="about-stock-title">Металлопрокат со&nbsp;склада и&nbsp;под&nbsp;заказ</h2>
				<p>Мы предлагаем металлопрокат из складского наличия, а также организуем поставки под заказ. Такой подход позволяет работать как с клиентами, которым необходим металл в ближайшее время, так и с предприятиями, закупающими определённые марки, размеры и объёмы продукции под свои производственные задачи.</p>
				<p>На наших складах в Воронеже и Московской области поддерживается ассортимент нержавеющего и цветного металлопроката. Актуальное наличие, характеристики и стоимость продукции можно уточнить у менеджеров компании.</p>
				<p>Мы стремимся обеспечить клиентам удобный доступ к необходимой продукции — от отдельных позиций и небольших партий до комплексных заказов для предприятий.</p>
				<ul class="mi-about-stock__places">
					<li><?=$aboutIcon('warehouse')?>Склад в Воронеже</li>
					<li><?=$aboutIcon('warehouse')?>Склад в Московской области</li>
				</ul>
			</div>
			<div class="mi-about-order">
				<h3 class="mi-about-order__title">Нужной позиции нет в наличии?</h3>
				<p>Мы готовы рассмотреть возможность её поставки под заказ. Для этого достаточно сообщить:</p>
				<ul class="mi-about-order__list">
					<li>вид металлопроката</li>
					<li>марку материала</li>
					<li>требуемые размеры</li>
					<li>количество</li>
				</ul>
				<p>Менеджер поможет уточнить возможности поставки и подобрать подходящий вариант.</p>
				<a href="#callback" data-toggle="modal" class="mi-about-btn">Заказать звонок</a>
			</div>
		</div>
	</div>
</section>

<section class="mi-about-geo" aria-labelledby="about-geo-title">
	<div class="container">
		<div class="mi-about-head">
			<h2 class="mi-about-title" id="about-geo-title">Работаем с клиентами в разных регионах</h2>
		</div>
		<ul class="mi-about-geo__regions">
			<?foreach ($regions as $region):?>
			<li><?=$region?></li>
			<?endforeach;?>
			<li class="mi-about-geo__regions-more">и другие регионы</li>
		</ul>
		<div class="mi-about-geo__grid">
			<div class="mi-about-geo__ship">
				<p class="mi-about-geo__ship-lead">Организуем получение заказов несколькими способами. Формат отгрузки подбирается с учётом местоположения клиента, объёма заказа и удобства получения продукции.</p>
				<ul class="mi-about-geo__ways">
					<?foreach ($shipping as $way):?>
					<li class="mi-about-way">
						<span class="mi-about-way__ico"><?=$aboutIcon($way['icon'])?></span>
						<span class="mi-about-way__title"><?=$way['title']?></span>
						<span class="mi-about-way__text"><?=$way['text']?></span>
					</li>
					<?endforeach;?>
				</ul>
				<a class="mi-about-more" href="/services/dostavka/">Подробнее о доставке<?=$aboutIcon('arrow')?></a>
			</div>
			<div class="mi-about-geo__ozon">
				<div class="mi-about-geo__ozon-title">Маркетплейс Ozon</div>
				<p>Помимо прямых оптовых и розничных поставок, мы развиваем продажи через маркетплейс Ozon. Этот канал позволяет приобретать нашу продукцию покупателям из разных регионов России и стран ЕАЭС.</p>
			</div>
		</div>
	</div>
</section>

<section class="mi-about-clients" aria-labelledby="about-clients-title">
	<div class="container">
		<div class="mi-about-head">
			<h2 class="mi-about-title" id="about-clients-title">Для производственных предприятий, специалистов и&nbsp;частных покупателей</h2>
			<p class="mi-about-lead">Наша продукция востребована в различных сферах производства, строительства и монтажа. Среди наших потенциальных и профильных клиентов:</p>
		</div>
		<ul class="mi-about-clients__list">
			<?foreach ($industries as $industry):?>
			<li><?=$industry?></li>
			<?endforeach;?>
		</ul>
		<div class="mi-about-clients__grid">
			<p class="mi-about-clients__b2b">Мы также работаем с предприятиями, использующими нержавеющий и цветной металлопрокат для изготовления деталей, конструкций, оборудования и комплектующих.</p>
			<div class="mi-about-clients__private">
				<h3 class="mi-about-clients__private-title">Частным покупателям, мастерам и монтажникам</h3>
				<p>Помимо металлопроката, мы предлагаем готовые изделия и комплекты для конкретных задач: комплекты медных труб для монтажа кондиционеров, настенные поручни и комплектующие для их установки. Эти товары доступны в том числе через маркетплейс Ozon.</p>
				<a class="mi-about-more" href="/catalog/komplekty_dlya_montazha_konditsionera/">Комплекты для кондиционеров<?=$aboutIcon('arrow')?></a>
			</div>
		</div>
	</div>
</section>

<section class="mi-about-trust" aria-labelledby="about-trust-title">
	<div class="container">
		<div class="mi-about-head">
			<h2 class="mi-about-title" id="about-trust-title">Ответственный подход к каждой поставке</h2>
		</div>
		<ul class="mi-about-trust__list">
			<?foreach ($principles as $principle):?>
			<li class="mi-about-principle">
				<span class="mi-about-principle__ico"><?=$aboutIcon($principle['icon'])?></span>
				<div>
					<h3 class="mi-about-principle__title"><?=$principle['title']?></h3>
					<p class="mi-about-principle__text"><?=$principle['text']?></p>
				</div>
			</li>
			<?endforeach;?>
		</ul>
	</div>
</section>

<section class="mi-about-cta" aria-labelledby="about-cta-title">
	<div class="container">
		<div class="mi-about-cta__box">
			<div class="mi-about-cta__main">
				<h2 class="mi-about-cta__title" id="about-cta-title">Металлопрокат для ваших задач</h2>
				<p class="mi-about-cta__question">Нужен металл для частного проекта, производства или регулярных поставок?</p>
				<p>Выбирайте подходящую продукцию в нашем каталоге или обращайтесь к менеджерам компании. Поможем уточнить характеристики материала, подобрать необходимые позиции и рассчитать стоимость заказа.</p>
				<p>Работаем с розничными и оптовыми покупателями — от небольших заказов до комплексных поставок для предприятий.</p>
				<div class="mi-about-cta__actions">
					<a href="/catalog/" class="mi-about-btn mi-about-btn_light">Перейти в каталог</a>
					<a href="#callback" data-toggle="modal" class="mi-about-btn mi-about-btn_ghost">Заказать звонок</a>
				</div>
			</div>
			<div class="mi-about-cta__side">
				<img class="mi-about-cta__logo" src="<?=SITE_TEMPLATE_PATH?>/img/static/logo-white.svg" alt="Металлинвест Инокс" width="220" loading="lazy">
				<ul class="mi-about-cta__contacts">
					<li><?=$aboutIcon('phone')?><a href="tel:+74732475555">+7 (473) 247-55-55</a></li>
					<li><?=$aboutIcon('mail')?><a href="mailto:zakaz@miinox.ru">zakaz@miinox.ru</a></li>
				</ul>
				<a class="mi-about-cta__all" href="/contact/">Все контакты и адреса складов<?=$aboutIcon('arrow')?></a>
				<p class="mi-about-cta__sign">Металлинвест Инокс — металлопрокат для конкретных задач и проектов.</p>
			</div>
		</div>
	</div>
</section>
</main>
<script>
(function () {
	var tl = document.querySelector('[data-about-timeline]');
	if (!tl || !('IntersectionObserver' in window)) return;
	if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
	tl.classList.add('is-armed');
	var io = new IntersectionObserver(function (entries) {
		entries.forEach(function (e) {
			if (e.isIntersecting) {
				tl.classList.add('is-in');
				io.disconnect();
			}
		});
	}, { threshold: 0.25 });
	io.observe(tl);
})();
</script>
<?require($_SERVER["DOCUMENT_ROOT"]."/bitrix/footer.php");?>
