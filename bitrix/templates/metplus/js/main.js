function is_mobile() {
  return (/Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent))
}
jQuery(document).ready(function($) {
  var $loader = $('.mi-wrapper-loader');
  if (!is_mobile()) {
    $loader.stop(true, true).fadeOut(300, function () {
      $(this).hide();
    });
  } else {
    $loader.hide();
  }
  // fallback: jQuery fade can stall under rAF throttling
  setTimeout(function () {
    $loader.hide();
  }, 500);
  if (!is_mobile()) {
    $('.mi-dropdown-content').addClass('mi-is-animation');
  }
  function setUiHeaderHeightVar() {
    var $mh = $('.ui-header .mi-main-head').first();
    var h = Math.round(($mh.outerHeight() || $('.ui-header').outerHeight() || 64));
    document.documentElement.style.setProperty('--ui-header-h', h + 'px');
  }

  function closeMobileNav() {
    $('.ui-header').removeClass('is-nav-open');
    $(".hamburger").removeClass('is-active');
    $('html').removeClass('mi-is-hidden');
    $('.mi-head-nav').removeAttr('style');
  }

  function toggleMobileNav($btn) {
    var open = !$('.ui-header').hasClass('is-nav-open');
    $(".hamburger").toggleClass('is-active', open);
    if (open) {
      setUiHeaderHeightVar();
      $('.ui-header').addClass('is-nav-open');
      $('html').addClass('mi-is-hidden');
      // без inline height от старого slideToggle
      $('.mi-head-nav').stop(true, true).removeAttr('style').show();
    } else {
      closeMobileNav();
    }
  }

  $(".mi-fixed-menu_hamburger, .mi-tablet-hamburger").on("click", function() {
    toggleMobileNav($(this));
  });
  $(window).resize(function() {
    if ($(window).width() > 991) {
      closeMobileNav();
      $('.mi-catalog-menu').removeAttr('style');
      $('.mi-catalog_sidebar-title').removeClass('mi-is-active');
    } else if ($('.ui-header').hasClass('is-nav-open')) {
      setUiHeaderHeightVar();
    }
  });
  function persistCity(city) {
    try {
      localStorage.setItem('miCity', city);
    } catch (e) {}
    document.cookie = 'miCity=' + encodeURIComponent(city) + ';path=/;max-age=31536000;SameSite=Lax';
  }

  function applyCity($item) {
    var city = $.trim($item.text());
    $('.mi-select-city_field').text(city);
    var phone = $item.data('phone');
    var tel = $item.data('tel');
    if (phone && tel) {
      $('.mi-head_phone-number').attr('href', 'tel:' + tel).text(phone);
    }
    persistCity(city);
    syncContactCity(city);
  }

  function syncContactCity(city) {
    city = $.trim(city || $('.mi-select-city_field').first().text());
    if (!city) return;
    var $tabs = $('.mi-contact-section .mi-tab-names .tab');
    if (!$tabs.length) return;
    var $match = $tabs.filter(function() {
      return $.trim($(this).text()).indexOf(city) !== -1;
    }).first();
    if ($match.length && !$match.hasClass('active')) {
      $match.trigger('click');
    }
  }

  $('.mi-modal-city_list-unstyled li').on('click', function() {
    applyCity($(this));
    $('#citySelect').modal('hide');
  });

  (function restoreCity() {
    var saved = null;
    try {
      saved = localStorage.getItem('miCity');
    } catch (e) {}
    if (!saved) {
      var match = document.cookie.match(/(?:^|; )miCity=([^;]*)/);
      if (match) saved = decodeURIComponent(match[1]);
    }
    if (!saved) return;
    $('.mi-modal-city_list-unstyled li').each(function() {
      if ($.trim($(this).text()) === saved) applyCity($(this));
    });
  })();
  (function initTextSectionParallax() {
    var section = document.querySelector('.mi-text-section');
    if (!section) return;

    var ticking = false;

    var update = function() {
      ticking = false;
      var scrollTop = window.pageYOffset || document.documentElement.scrollTop || 0;
      var rect = section.getBoundingClientRect();
      var offsetTop = rect.top + scrollTop;
      var height = section.offsetHeight;
      var winH = window.innerHeight || document.documentElement.clientHeight;
      if (scrollTop + winH < offsetTop || scrollTop > offsetTop + height) {
        return;
      }
      // слой ::before выше секции (~35%) — сдвиг не открывает #184c61
      var maxShift = Math.round(height * 0.32);
      var shift = Math.round((scrollTop - offsetTop) * 0.4);
      if (shift > maxShift) shift = maxShift;
      if (shift < -maxShift) shift = -maxShift;
      section.style.setProperty('--parallax-y', shift + 'px');
    };

    var onScroll = function() {
      if (!ticking) {
        ticking = true;
        window.requestAnimationFrame(update);
      }
    };

    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll, { passive: true });
    update();
  })();
  if (is_mobile()) {
    $('.mi-head-menu_catalog-item > a').on('click', function() {
      if ($(this).siblings('.mi-dropdown-content').length) {
        $(this).closest('.mi-head-menu_catalog-item').toggleClass('mi-is-active');
        return false;
      }
    });
    $('.mi-dropdown-menu_item >a').on('click', function() {
      if ($(this).closest('.mi-dropdown-menu_item').find('.mi-dropdown-submenu').length) {
        var active = false;
        if ($(this).closest('.mi-dropdown-menu_item').hasClass('mi-is-active')) active = true;
        $('.mi-dropdown-menu_item').removeClass('mi-is-active');
        if (!active) $(this).closest('.mi-dropdown-menu_item').toggleClass('mi-is-active');
        return false;
      }
    });
    $('.mi-fixed-panel_catalog-btn').on('click', function() {
      if ($(this).siblings('.mi-dropdown-content').length) {
        $(this).closest('.mi-fixed-menu_catalog').toggleClass('mi-is-active');
        $('html').toggleClass('mi-is-hidden');
        return false;
      }
    });
  }
  if (!is_mobile()) {
    // Hover-intent: держим меню при промахе курсора (L2↔L3 и кнопка↔панель)
    var MENU_CLOSE_DELAY = 450;

    function menuClearTimer($el) {
      var t = $el.data('menuCloseTimer');
      if (t) {
        clearTimeout(t);
        $el.removeData('menuCloseTimer');
      }
    }

    function menuScheduleClose($el, fn) {
      menuClearTimer($el);
      $el.data('menuCloseTimer', setTimeout(fn, MENU_CLOSE_DELAY));
    }

    function menuRoot($from) {
      return $from.closest('.mi-head-menu_catalog-item, .mi-fixed-menu_catalog, .mi-head-menu_item');
    }

    /** L2: не уезжать левее отступа шапки; влево только если L3 не влезает справа */
    function menuAlignCatalogPanel($wrap) {
      var $root = $wrap.children('.mi-dropdown-content');
      if (!$root.length) {
        return;
      }
      $root[0].style.setProperty('--menu-nudge-x', '0px');
      requestAnimationFrame(function() {
        var pad = 28;
        var l3Reserve = 280;
        var maxNudge = 80;
        var rootEl = $root[0];
        var rootRect = rootEl.getBoundingClientRect();
        var nudge = 0;

        if (rootRect.left < pad) {
          nudge += pad - rootRect.left;
        }

        var overflowRight = rootRect.right + nudge + l3Reserve - (window.innerWidth - pad);
        if (overflowRight > 0) {
          var maxLeft = Math.max(0, rootRect.left + nudge - pad);
          nudge -= Math.min(overflowRight, maxLeft, maxNudge);
        }

        rootEl.style.setProperty('--menu-nudge-x', Math.round(nudge) + 'px');
      });
    }

    /** L3 справа; если не влазит — сдвигаем L2 влево. Влево flip только если экран совсем узкий */
    function menuPlaceSubmenu($item) {
      var $panel = $item.children('.mi-dropdown-submenu-content');
      if (!$panel.length) {
        return;
      }
      $panel.removeClass('is-flip-left');
      var $root = $item.closest('.mi-dropdown-content');
      if (!$root.length) {
        return;
      }
      requestAnimationFrame(function() {
        var rootEl = $root[0];
        var rootRect = rootEl.getBoundingClientRect();
        var panelW = $panel.outerWidth() || 280;
        var gap = 12;
        var spaceRight = window.innerWidth - rootRect.right - gap;
        if (spaceRight >= panelW) {
          return;
        }
        var need = panelW - spaceRight;
        var current = parseFloat(getComputedStyle(rootEl).getPropertyValue('--menu-nudge-x')) || 0;
        var roomLeft = Math.min(80, Math.max(0, rootRect.left - gap));
        if (need <= roomLeft) {
          rootEl.style.setProperty('--menu-nudge-x', Math.round(current - need) + 'px');
          return;
        }
        // совсем узко — fallback влево
        if (rootRect.left - gap > spaceRight) {
          $panel.addClass('is-flip-left');
        }
      });
    }

    $(document).on('mouseenter', '.mi-head-menu_catalog-item, .mi-fixed-menu_catalog, .mi-head-menu_item', function() {
      var $wrap = $(this);
      // после клика «КАТАЛОГ» → #katalog не открывать выпадашку поверх dual-блока
      if (($wrap.hasClass('mi-fixed-menu_catalog') || $wrap.hasClass('mi-head-menu_catalog-item'))
          && window.miinoxSuppressCatalogHoverUntil
          && Date.now() < window.miinoxSuppressCatalogHoverUntil) {
        $wrap.removeClass('is-hover mi-is-active');
        return;
      }
      menuClearTimer($wrap);
      $wrap.addClass('is-hover');
      if ($wrap.hasClass('mi-head-menu_catalog-item') || $wrap.hasClass('mi-fixed-menu_catalog')) {
        menuAlignCatalogPanel($wrap);
      }
    });

    $(document).on('mouseleave', '.mi-head-menu_catalog-item, .mi-fixed-menu_catalog, .mi-head-menu_item', function(e) {
      var $wrap = $(this);
      var to = e.relatedTarget;
      // остаёмся внутри того же корня — не закрываем
      if (to && $wrap[0].contains(to)) {
        return;
      }
      // ушли с кнопки — снова можно открывать по hover
      if ($wrap.hasClass('mi-fixed-menu_catalog') || $wrap.hasClass('mi-head-menu_catalog-item')) {
        window.miinoxSuppressCatalogHoverUntil = 0;
      }
      menuScheduleClose($wrap, function() {
        $wrap.removeClass('is-hover');
        $wrap.find('.mi-dropdown-menu_item').removeClass('is-hover');
      });
    });

    // Любое движение внутри панели отменяет закрытие корня
    $(document).on('mouseenter', '.mi-dropdown-content, .mi-dropdown-submenu-content', function() {
      var $wrap = menuRoot($(this));
      if ($wrap.length) {
        menuClearTimer($wrap);
        $wrap.addClass('is-hover');
      }
    });

    // Любой пункт L2 (в т.ч. без детей): сразу гасим чужой is-hover,
    // иначе leaf + предыдущий has-submenu светятся оба (как «Заказные» + «Запорная»).
    $(document).on('mouseenter', '.mi-dropdown-menu_item:not(.dropdown-menu_item--label)', function() {
      var $item = $(this);
      var $wrap = menuRoot($item);
      if ($wrap.length) {
        menuClearTimer($wrap);
        $wrap.addClass('is-hover');
      }
      $item.siblings('.mi-dropdown-menu_item').each(function() {
        var $sib = $(this);
        menuClearTimer($sib);
        $sib.removeClass('is-hover');
      });
      if ($item.hasClass('has-submenu')) {
        menuClearTimer($item);
        $item.addClass('is-hover');
        menuPlaceSubmenu($item);
      }
    });

    $(document).on('mouseleave', '.mi-dropdown-menu_item.has-submenu', function(e) {
      var $item = $(this);
      var to = e.relatedTarget;
      // уход в свой L3 — не гасим
      if (to && $item[0].contains(to)) {
        return;
      }
      // уход на соседний L2 — mouseenter соседа уже снимет is-hover
      if (to && $(to).closest('.mi-dropdown-menu_item').parent()[0] === $item.parent()[0]) {
        return;
      }
      menuScheduleClose($item, function() {
        if (!$item.hasClass('is-hover')) return;
        if ($item.siblings('.mi-dropdown-menu_item.is-hover').length) {
          $item.removeClass('is-hover');
          return;
        }
        var $wrap = menuRoot($item);
        if ($wrap.hasClass('is-hover') || $wrap.is(':hover')) {
          return;
        }
        $item.removeClass('is-hover');
      });
    });
  }

  $('.mi-product-table').on('click', '.mi-product-item_buy-btn', function () {
    $(this).closest('tr').find('.mi-product-item_cart-btn').trigger('click');
  });
  function miinoxAddToCart($btn, qty) {
    $btn.clone().css({
      'position': 'absolute',
      'z-index': '1000',
      'width': '57px',
      top: $btn.offset().top,
      left: $btn.offset().left
    }).appendTo("body").animate({
      opacity: 0.05,
      left: $(".mi-head-cart").offset()['left'],
      top: $(".mi-head-cart").offset()['top'],
      width: 20
    }, 700, function() {
      $(this).remove();
    });

    $.get("/ajax/", { component: "add_cart", id: $btn.attr('id'), quantity: qty }).done(function() {
      $.get("/ajax/", { component: "cart_small" }).done(function(cart) {
        var count = $('<div>').html(cart).find('.mi-head-cart_number').first().text();
        if ($.trim(count) !== '') {
          $('.mi-head-cart_number').text($.trim(count));
        }
      });
    });

    return false;
  }
  $(".mi-product-table").on("click", ".mi-product-item_cart-btn", function() {
    var $btn = $(this);
    var $qty = $btn.closest('tr').find('.product-table-input[name="pieces"]');
    var qty = 1;
    if ($qty.length) {
      qty = parseFloat(String($qty.val()).replace(',', '.'));
      if (!isFinite(qty) || qty <= 0) {
        qty = 1;
      }
    }
    miinoxAddToCart($btn, qty);
    return false;
  });
  $(document).on("click", ".mi-search-dropdown__cart", function(e) {
    e.preventDefault();
    e.stopPropagation();
    miinoxAddToCart($(this), 1);
    return false;
  });
  $(document).on("click", ".product-card__add", function() {
    var $btn = $(this);
    var $qty = $btn.closest(".product-card").find("[name='pieces']");
    var qty = 1;
    if ($qty.length) {
      qty = parseFloat(String($qty.val()).replace(',', '.'));
      if (!isFinite(qty) || qty <= 0) {
        qty = 1;
      }
    }
    miinoxAddToCart($btn, qty);
    return false;
  });
  $(".mi-product-item_buy-btn").on("click", function() {
    $(this).clone().css({
      'position': 'absolute',
      'z-index': '1000',
      'width': '120px',
      'minWidth': 'auto',
      top: $(this).offset().top,
      left: $(this).offset().left
    }).appendTo("body").animate({
      opacity: 0.05,
      left: $(".mi-head-cart").offset()['left'],
      top: $(".mi-head-cart").offset()['top'],
      width: 20
    }, 700, function() {
      $(this).remove();
    });
    return false;
  });

  $('.mi-services-detailed_hide-table').on('click', function(){
   if ($(this).html() == 'Скрыть таблицу') {
      $('.mi-services-detailed_table').slideUp(150);
      $(this).text('Показать таблицу');
    } else {
      $('.mi-services-detailed_table').slideDown(150);
      $(this).text('Скрыть таблицу');
    }
    $(this).toggleClass('mi-is-active');
  });

  function lazyLoad($content) {
    $content.find('img[data-src], source[data-src], audio[data-src], iframe[data-src]').each(function() {
      $(this).attr('src', $(this).data('src'));
      $(this).removeAttr('data-src');
      if ($(this).is('source')) {
        $(this).closest('video').get(0).load();
      }
    });
  }
  lazyLoad($('body'));
  $('.mi-our-partners_slider').slick({
    slidesToShow: 5,
    slidesToScroll: 1,
    focusOnSelect: true,
    dots: true,
    responsive: [{
      breakpoint: 1200,
      settings: {
        slidesToShow: 4,
        slidesToScroll: 1,
      }
    }, {
      breakpoint: 992,
      settings: {
        slidesToShow: 3,
        slidesToScroll: 1,
      }
    }, {
      breakpoint: 767,
      settings: {
        slidesToShow: 2,
        slidesToScroll: 1,
      }
    }, {
      breakpoint: 400,
      settings: {
        slidesToShow: 1,
        slidesToScroll: 1,
        autoplay: true,
        autoplaySpeed: 6000,
      }
    }, ]
  });
  $('.mi-advantages-slider').slick({
    slidesToShow: 1,
    slidesToScroll: 1,
    arrows: false,
    dots: true,
    appendDots: $('.js-dots'),
    autoplay: true,
    autoplaySpeed: 6000
  });
  $('.mi-main-slider').slick({
    slidesToShow: 1,
    slidesToScroll: 1,
    arrows: false,
    dots: true,
    autoplay: true,
    autoplaySpeed: 6000
  });
  // Старый слайдер (фон + текст): меняем background секции
  $('.mi-main-slider:not(.main-slider--picture)').on('beforeChange', function(event, slick, currentSlide, nextSlide){
    var currentSlide = $(slick.$slides.get(nextSlide));
    var currentImage = currentSlide.find('.main-slide').data('background');
    if (currentImage) {
      currentSlide.closest('.mi-main-section').css('background','url('+ currentImage +') no-repeat center top');
    }
  });
  // Картиночный слайдер: пересчёт ширины после загрузки/resize (без «пляски»)
  var $pictureSlider = $('.main-slider--picture');
  if ($pictureSlider.length) {
    var refreshPictureSlider = function() {
      $pictureSlider.slick('setPosition');
    };
    $pictureSlider.find('img').on('load', refreshPictureSlider);
    $(window).on('resize orientationchange', refreshPictureSlider);
  }
  $('.mi-review_mobile-slider').slick({
    dots: true,
    infinite: false,
    responsive: [{
      breakpoint: 9999,
      settings: "unslick"
    }, {
      breakpoint: 767,
      settings: {
        slidesToShow: 3,
        slidesToScroll: 3,
        autoplay: true,
        autoplaySpeed: 7000,
      }
    }, {
      breakpoint: 575,
      settings: {
        slidesToShow: 2,
        slidesToScroll: 2,
      }
    }, {
      breakpoint: 400,
      settings: {
        slidesToShow: 1,
        slidesToScroll: 1,
      }
    }, ]
  });
  $('.mi-wrapper_partner-item').slick({
    dots: true,
    responsive: [{
      breakpoint: 9999,
      settings: "unslick"
    }, {
      breakpoint: 767,
      settings: {
        slidesToShow: 2,
        slidesToScroll: 2,
        autoplay: true,
        autoplaySpeed: 7000,
      }
    }, {
      breakpoint: 575,
      settings: {
        slidesToShow: 2,
        slidesToScroll: 2,
      }
    }, {
      breakpoint: 400,
      settings: {
        slidesToShow: 1,
        slidesToScroll: 1,
      }
    }, ]
  });
  $(".mi-wrapper_select-office .js-select").on("change", function() {
    var number = $(this).find('option:selected').index();

    $(this).closest('.mi-tab-item').find('.mi-contact-section-desc').removeClass('mi-is-active').eq(number).addClass('mi-is-active');
    $(this).closest('.container').find('.mi-contact_right-column .mi-contact-img.mi-is-visible .mi-contact-section-desc').removeClass('mi-is-active').eq(number).addClass('mi-is-active');
  });

  $(".mi-map-contact_box .js-select").on("change", function() {
    var number = $(this).find('option:selected').val();
    $(this).closest('.mi-map-contact_box').find('.mi-map-contact_list').fadeOut(1);
    $(this).closest('.mi-map-contact_box').find('[data-id=' + number + ']').fadeIn(1);
  });

  if (!is_mobile()) {
    if ($('.mi-digit-list').length) {
      var show = true;
      $(window).on("scroll load resize", function() {
        if (!show) return false;
        var w_top = $(window).scrollTop();
        var e_top = $('.mi-digit-section').offset().top;
        if (w_top + 400 >= e_top) {
          $('.digit-list_item').each(function(index){
             var jthis = $(this);
             setInterval(function(){
               jthis.removeClass('fadein');
             },700*index);
           });
           $('.mi-digit-item_circle').each(function(index){
            var jthis = $(this);
            setTimeout(function() {
               setInterval(function(){
                 jthis.addClass('mi-anim-digit');
               },700*index);
            }, 3000);
              setInterval(function(){
                 jthis.spincrement({
                  from: 0,
                  // to:false,
                  decimalPlaces: 0,
                  decimalPoint:'.',
                  thousandSeparator:',',
                  duration: 3000,// ms; TOTAL length animation
                  leeway: 50,// percent of duraion
                  easing:'spincrementEasing',
                  // fade:true,
                  complete: true
                  });
               },700*index);
            setInterval(function(){
               jthis.addClass('fade');
             },700*index);
          });
           setTimeout(function() {
           $('.mi-digit-list').removeClass('off');
            }, 3000);
          show = false;

      }
    });
  }
}
  if (is_mobile()) {
    $('.digit-list_item').removeClass('fadein')
  }
  $('.history-company_slider').slick({
    slidesToShow: 1,
    slidesToScroll: 1,
    arrows: false,
    // autoplay: true,
    autoplaySpeed: 10000
  });
  $('.history-company_slider').on('afterChange', function(event, slick, i) {
    var item = $('.history-company_slider').slick('slickCurrentSlide')
    $(".mi-year-slider li").removeClass('mi-is-active');
    $(".mi-year-slider li").eq(item).addClass('mi-is-active');
  });
  $(".mi-year-slider li").click(function(e) {
    $(".mi-year-slider li").removeClass('mi-is-active');
    $(this).addClass('mi-is-active');
    var slide = $(this).data('type');
    $('.history-company_slider').slick('slickGoTo', slide);
  });
  $('.mi-history-company_slide-nav .slide-next').on('click', function() {
    $('.history-company_slider').slick("slickNext")
  });
  $('.mi-history-company_slide-nav .slide-prev').on('click', function() {
    $('.history-company_slider').slick("slickPrev")
  });
  /*******COUNTER*********/
  $('.mi-wrapper-counter-btn').each(function() {
    $(this).find('.mi-product-count').on('input', function() {
      var rep = (/^0/);
      var value = $(this).val();
      if (rep.test(value)) {
        value = value.replace(rep, '');
        $(this).val(value);
      }
      var value2 = $(this).val();
      var rep2 = /[a-zA-Zа-яА-Я]/;
      if (rep2.test(value)) {
        value2 = value2.replace(rep, '');
        $(this).val(value2);
      }
      if ($(this).val() == '') {
        $(this).val(0);
      }
      var msg = $(this).val();
    });
  });
  $('.mi-wrapper-counter-btn').each(function() {
    $(this).find('.mi-counter-back').on("click", function(e) {
      var valPlus = $(this).siblings('.mi-product-count').val();
      var result = parseInt(valPlus) - 1;
      if (result >= 1) {
        $(this).siblings('.mi-product-count').val(result);
      }
      return false;
    });
  });
  $('.mi-wrapper-counter-btn').each(function() {
    $(this).find('.mi-counter-forward').on("click", function(e) {
      var valPlus = $(this).siblings('.mi-product-count').val();
      var result = parseInt(valPlus) + 1;
      if (result >= 1) {
        $(this).siblings('.mi-product-count').val(result);
      }
      return false;
    });
  });
  $(".fancybox").fancybox({
    afterLoad: function(instance, current) {
      if (!is_mobile()) {
        $('.mi-fixed-menu').addClass('mi-is-overflow');
        $('.mi-scroll-to-top').addClass('mi-is-hidden');
      }
    },
    afterClose: function(instance, current) {
      if (!is_mobile()) {
        $('.mi-fixed-menu').removeClass('mi-is-overflow');
        $('.mi-scroll-to-top').removeClass('mi-is-hidden');
      }
    }
  });

  function miinoxCartPath() {
    return (window.location.pathname || '/').replace(/\/+$/, '') || '/';
  }

  function miinoxIsCartPath(path) {
    path = path || miinoxCartPath();
    return path === '/cart' || path.indexOf('/cart/s/') === 0;
  }

  window.miinoxSplitCart = function () {
    if (window.miinoxSplitCart.lock) return;
    var table = document.getElementById('basket-item-table');
    if (!table) return;
    window.miinoxSplitCart.lock = true;
    try {
      var page = document.getElementById('miinox-cart-page');
      var shareIds = page ? String(page.getAttribute('data-share-ids') || '').split(',').filter(Boolean) : [];
      var rows = Array.prototype.slice.call(table.querySelectorAll('tr[data-entity="basket-item"]'));
      Array.prototype.slice.call(table.querySelectorAll('.cart-split')).forEach(function (row) {
        row.remove();
      });
      if (!rows.length) return;
      var hasFlag = rows.some(function (row) { return row.getAttribute('data-from-share') === 'Y'; });
      var own = [];
      var share = [];
      rows.forEach(function (row) {
        var flagged = row.getAttribute('data-from-share') === 'Y';
        var productId = row.getAttribute('data-product-id') || '';
        var fromShare = flagged || (!hasFlag && shareIds.indexOf(productId) !== -1);
        (fromShare ? share : own).push(row);
      });
      if (!share.length) return;
      var header = table.querySelector('tr');
      var splitRow = function (extraClass, text) {
        var tr = document.createElement('tr');
        tr.className = 'cart-split' + (extraClass ? ' ' + extraClass : '');
        var td = document.createElement('td');
        td.colSpan = 6;
        td.textContent = text;
        tr.appendChild(td);
        return tr;
      };
      var cursor = header;
      if (own.length) {
        var ownHead = splitRow('', 'Ваши товары');
        cursor.after(ownHead);
        cursor = ownHead;
        own.forEach(function (row) {
          cursor.after(row);
          cursor = row;
        });
      }
      var shareHead = splitRow('cart-split--share', 'Добавлено по ссылке');
      cursor.after(shareHead);
      cursor = shareHead;
      share.forEach(function (row) {
        cursor.after(row);
        cursor = row;
      });
    } finally {
      window.miinoxSplitCart.lock = false;
    }
  };

  function miinoxShowShareNotice() {
    var $page = $('#miinox-cart-page');
    if (!$page.length) return;
    var text = $.trim($page.attr('data-share-notice') || '');
    if (!text) return;
    var $body = $('.cart-content_first .mi-cart-content_body').first();
    if (!$body.length || $body.find('.cart-share-notice').length) return;
    $('<p class="cart-share-notice"></p>').text(text).prependTo($body);
    if (window.miinoxSplitCart) {
      window.miinoxSplitCart();
    }
  }

  function miinoxOpenCart(options) {
    options = options || {};
    var $root = $('.mi-cart-content');
    var filled = $.trim($root.children('.cart-content_first').text()) !== '';
    if (!options.force && $root.hasClass('mi-is-open') && filled) {
      if (options.push && !miinoxIsCartPath()) {
        history.pushState({ miinoxCart: true }, '', '/cart/');
      }
      return;
    }
    $root.addClass('mi-is-open');
    if (!is_mobile()) {
      $('html').addClass('mi-is-hidden');
    }
    $.get('/ajax/', { component: 'cart' }).done(function(data) {
      $root.children('.cart-content_first').html(data);
      if (!$root.hasClass('mi-is-open')) return;
      miinoxShowShareNotice();
      if (options.push && !miinoxIsCartPath()) {
        history.pushState({ miinoxCart: true }, '', '/cart/');
      }
    });
  }

  function miinoxCloseCart(fromPop) {
    $('.mi-cart-content, .mi-cart-content_second, .mi-cart-content_third').removeClass('mi-is-open');
    $('html').removeClass('mi-is-hidden');
    if (fromPop) return;
    if (history.state && history.state.miinoxCart) {
      history.back();
      return;
    }
    if (miinoxIsCartPath() && $('#miinox-cart-page').length) {
      window.location.href = '/';
    }
  }

  $('.mi-head-cart').on('click', 'a', function() {
    miinoxOpenCart({ push: true });
    return false;
  });

  if (miinoxIsCartPath() || $('#miinox-cart-page').length) {
    miinoxOpenCart({ push: false });
  }

  window.addEventListener('popstate', function() {
    if (miinoxIsCartPath()) {
      miinoxOpenCart({ push: false, force: true });
    } else {
      miinoxCloseCart(true);
    }
  });

  $('.mi-cart-content').on('click', '.js-checkout', function() {
    var comment = $(this).closest('.container').find('.mi-cart-table_textarea').val();
    $.get("/ajax/", { component: "order" }).done(function(data) {
      $('.mi-cart-content > .mi-cart-content_second').html(data);
      $('.mi-cart-content > .mi-cart-content_second').find('textarea[name="COMMENT"]').val(comment);
      $('.mi-cart-content_second').addClass('mi-is-open');
    });
    return false;
  });


  $('.mi-cart-content').on('click', '.mi-cart-content_second .js_back-site', function() {
    $('.mi-cart-content_second').removeClass('mi-is-open');
    $('.cart-content_first').addClass('mi-is-open');
    return false;
  });

  $('.mi-cart-content').on('click', '.mi-cart-close', function () {
    miinoxCloseCart(false);
  });

  $('.mi-cart-content').on('click', '.js_back-site', function () {
    if ($(this).closest('.mi-cart-content_second, .mi-cart-content_third').length) {
      return;
    }
    miinoxCloseCart(false);
    return false;
  });

  $('.mi-cart-content').on('click', '.cart-share__btn', function () {
    var $box = $(this).closest('.cart-share');
    var $status = $box.find('.cart-share__status');
    $box.addClass('is-ready');
    $status.text('Сохраняем набор…');
    $.post('/ajax/cart_share.php', { sessid: $(this).attr('data-sessid') }).done(function (data) {
      if (typeof data === 'string') {
        try { data = JSON.parse(data); } catch (e) { data = null; }
      }
      if (!data || !data.url) {
        $status.text((data && data.error) || 'Не удалось создать ссылку.');
        return;
      }
      $box.find('.cart-share__url').val(data.url);
      $status.text('Ссылка готова. Чужие товары не удалятся, набор добавится к ним.');
    }).fail(function () {
      $status.text('Не удалось создать ссылку.');
    });
    return false;
  });

  $('.mi-cart-content').on('click', '.cart-share__copy', function () {
    var $box = $(this).closest('.cart-share');
    var input = $box.find('.cart-share__url').get(0);
    if (!input || !input.value) return false;
    var done = function () {
      $box.find('.cart-share__status').text('Ссылка скопирована.');
    };
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(input.value).then(done).catch(function () {
        input.focus();
        input.select();
        document.execCommand('copy');
        done();
      });
    } else {
      input.focus();
      input.select();
      document.execCommand('copy');
      done();
    }
    return false;
  });

  $('.js-back-site_2').on('click', function() {
    miinoxCloseCart(false);
    return false;
  });
  if ($(window).width() < 575) {
    $('.mi-category-item_other').on('click', function() {
      if ($(this).find('.mi-category-item_other-list').length) {
        $(this).toggleClass('mi-is-active');
        $(this).find('.mi-category-item_other-list').slideToggle(150);
      }
    });
    $('.mi-category-item_other-title').on('click', function() {
      if ($(this).closest('.mi-category-item_other').find('.mi-category-item_other-list').length) {
        $(this).closest('.mi-category-item_other').toggleClass('mi-is-active');
        $(this).closest('.mi-category-item_other').find('.mi-category-item_other-list').slideToggle(150);
        return false;
      }
    });
  }
  var catalogPath = window.location.pathname.replace(/\/+$/, '') + '/';
  var sidebarActive = {};
  (($('.mi-sidebar-catalog').attr('data-active-ids') || '').split(',')).forEach(function(id) {
    id = $.trim(id);
    if (id) sidebarActive[id] = true;
  });
  $('.mi-catalog-menu_item').each(function() {
    var $item = $(this);
    var inSidebar = $item.closest('.mi-sidebar-catalog').length > 0;
    var open = inSidebar;
    $item.find('a').each(function() {
      var href = (this.pathname || '').replace(/\/+$/, '') + '/';
      var id = $(this).attr('data-id') || '';
      if ((href.length > 1 && href === catalogPath) || (id && sidebarActive[id])) {
        open = true;
        $(this).addClass('is-current');
      }
    });
    if (inSidebar && $item.find('.mi-catalog-submenu a.is-current').length) {
      $item.children('a').removeClass('is-current');
    }
    if (open && $item.find('.mi-catalog-submenu').length) {
      $item.addClass('mi-is-open');
      $item.children('a').addClass('mi-is-active');
      $item.children('.mi-catalog-submenu').show();
    }
  });
  $('.mi-catalog-menu_item').on('click', function(e) {
    if ($(this).closest('.mi-sidebar-catalog').length) {
      return;
    }
    if ($(e.target).closest('.mi-catalog-submenu').length) {
      return;
    }
    if ($(this).find('.mi-catalog-submenu').length) {
      $(this).children('a').toggleClass('mi-is-active');
      $(this).find('.mi-catalog-submenu').slideToggle(150);
    }
  });
  $('.mi-catalog-menu_item > a').on('click', function() {
    if ($(this).closest('.mi-sidebar-catalog').length) {
      return;
    }
    if ($(this).closest('.mi-catalog-menu_item').find('.mi-catalog-submenu').length) {
      $(this).toggleClass('mi-is-active');
      $(this).closest('.mi-catalog-menu_item').find('.mi-catalog-submenu').slideToggle(150);
      return false;
    }
  });
  $('.mi-filter-box_title').on('click', function() {
    $('.filter-box_content').slideToggle(150);
    $(this).toggleClass('mi-is-active');
  });
  if (is_mobile()) {
    $('.mi-product-table').on('click', '.mi-product-table_first-cell', function(e) {
      $(this).closest('tr').siblings('tr').find('.mi-product-item_popup').fadeOut(100);
      if ($(e.target).closest(".mi-product-item_popup").length == 0) $(this).find('.mi-product-item_popup').fadeIn(100);
    });
    $('.mi-product-table').on('click', '.mi-product-item_popup-close', function() {
      $(this).closest('.mi-product-item_popup').fadeOut(100);
    });
  }
  $('.mi-catalog_sidebar-title').on('click', function(e) {
    $(this).toggleClass('mi-is-active');
    $('.mi-catalog-menu').slideToggle(150);
  });
  $('.mi-vacancy-item_more-details').on('click', function(e) {
    if ($(this).html() == 'Свернуть') {
      $(this).closest('.mi-vacancy-item').find('.mi-vacancy-item_hidden').slideUp(150);
      $(this).text('Подробнее');
    } else {
      $(this).closest('.mi-vacancy-item').find('.mi-vacancy-item_hidden').slideDown(150);
      $(this).text('Свернуть');
    }
    $(this).toggleClass('mi-is-active');
  });
  if (!is_mobile()) {
    $('.js-modal').on('show.bs.modal', function(event) {
      $('.mi-fixed-menu').addClass('mi-is-overflow');
      $('.mi-scroll-to-top').addClass('mi-is-hidden');
    });
    $('.js-modal').on('hidden.bs.modal', function(event) {
      $('.mi-fixed-menu').removeClass('mi-is-overflow');
      $('.mi-scroll-to-top').removeClass('mi-is-hidden');
    });
  }
  $('.js-select').selectric({
    maxHeight: 200,
    disableOnMobile: false,
    nativeOnMobile: false,
  });
  $('.tab-container').on('click', '.tab:not(.active)', function() {
    $(this).addClass('active').siblings().removeClass('active')
    $(this).closest('.tab-container').find('.mi-tab-item').removeClass('mi-is-visible').eq($(this).index()).addClass('mi-is-visible');
    $(this).closest('.container').find('.mi-contact_right-column .mi-tab-item').removeClass('mi-is-visible').eq($(this).index()).addClass('mi-is-visible');

    $(this).closest('.tab-container').find('.mi-tab-item').eq($(this).index()).find('.js-select').trigger('change');
  });
  syncContactCity();
  var heightTopHead = $('.ui-header').outerHeight() || 120;
  function updateStickyHeader() {
    // открытое мобильное меню — не трогаем sticky (иначе пляшет от scroll-lock / address bar)
    if ($('.ui-header').hasClass('is-nav-open')) {
      return;
    }
    var narrow = window.matchMedia('(max-width: 575px)').matches;
    // пересчёт до fixed: компенсация = высота шапки в потоке, не запас 165px
    if (!$('.ui-header').hasClass('mi-fixed-menu')) {
      heightTopHead = $('.ui-header').outerHeight() || heightTopHead;
    }
    // на телефоне шапка и так position:fixed — без translate −100px
    if (narrow || $(window).scrollTop() > Math.max(heightTopHead - 8, 40)) {
      document.documentElement.style.setProperty('--header-static-h', heightTopHead + 'px');
      $('.ui-header').addClass('mi-fixed-menu mi-scroll-transform');
      $('.mi-global-wrapper').addClass('mi-global-pad');
    } else {
      $('.ui-header').removeClass('mi-fixed-menu');
      $('.ui-header').removeClass('mi-scroll-transform');
      $('.mi-global-wrapper').removeClass('mi-global-pad');
    }
  }
  jQuery(window).on("scroll load resize", function() {
    updateStickyHeader();
    if ($(window).scrollTop() > $(window).height()) {
      $('.mi-scroll-to-top').addClass('mi-scroll-to-top-visible');
    } else {
      $('.mi-scroll-to-top').removeClass('mi-scroll-to-top-visible');
    }
  });
  // Якорь #katalog: нативный scroll (+ scroll-margin 140) оставляет серую полоску
  // под sticky-шапкой (~64px). Доскролл вплотную к низу fixed-меню.
  (function fixKatalogHashScroll() {
    var HASH = '#katalog';
    function headerOffset() {
      var $h = $('.ui-header');
      // sticky-высота = .mi-main-head; полный хедер до sticky выше и даёт «полоску»
      var $mh = $h.find('.mi-main-head').first();
      var stickyH = ($mh.outerHeight() || $h.outerHeight() || 64);
      return Math.round(stickyH);
    }
    function closeCatalogDropdown() {
      var $wrap = $('.mi-fixed-menu_catalog, .mi-head-menu_catalog-item');
      $wrap.removeClass('is-hover mi-is-active');
      $wrap.find('.mi-dropdown-menu_item').removeClass('is-hover mi-is-active');
      $wrap.each(function() {
        var t = $(this).data('menuCloseTimer');
        if (t) {
          clearTimeout(t);
          $(this).removeData('menuCloseTimer');
        }
      });
      // не открывать снова, пока курсор просто «лежит» на кнопке после клика
      window.miinoxSuppressCatalogHoverUntil = Date.now() + 800;
    }
    function scrollToKatalog(force) {
      if (location.hash !== HASH && !force) {
        return;
      }
      var el = document.getElementById('katalog');
      if (!el) {
        return;
      }
      closeCatalogDropdown();
      // заранее включаем sticky, чтобы offset = реальной шапке, не Math.max(...,140)
      if ($(window).scrollTop() > 40 || force) {
        var padH = $('.ui-header').hasClass('mi-fixed-menu')
          ? heightTopHead
          : ($('.ui-header').outerHeight() || heightTopHead);
        document.documentElement.style.setProperty('--header-static-h', padH + 'px');
        $('.ui-header').addClass('mi-fixed-menu mi-scroll-transform');
        $('.mi-global-wrapper').addClass('mi-global-pad');
      }
      var top = el.getBoundingClientRect().top + window.pageYOffset - headerOffset();
      window.scrollTo(0, Math.max(0, Math.round(top)));
      updateStickyHeader();
      var el2 = document.getElementById('katalog');
      if (!el2) {
        return;
      }
      var top2 = el2.getBoundingClientRect().top + window.pageYOffset - headerOffset();
      if (Math.abs(window.pageYOffset - top2) > 1) {
        window.scrollTo(0, Math.max(0, Math.round(top2)));
      }
      closeCatalogDropdown();
    }
    function scheduleKatalogScroll() {
      scrollToKatalog(true);
      setTimeout(function() { scrollToKatalog(true); }, 50);
      setTimeout(function() { scrollToKatalog(true); }, 200);
      setTimeout(function() { scrollToKatalog(true); }, 500);
      setTimeout(function() { scrollToKatalog(true); }, 1000);
    }
    if (location.hash === HASH) {
      if ('scrollRestoration' in history) {
        history.scrollRestoration = 'manual';
      }
      scheduleKatalogScroll();
      // load мог уже пройти к моменту ready — не полагаемся только на событие
      if (document.readyState === 'complete') {
        scheduleKatalogScroll();
      } else {
        $(window).on('load', scheduleKatalogScroll);
      }
    }
    $(document).on('click', 'a[href="/#katalog"], a[href="#katalog"]', function(e) {
      var path = location.pathname.replace(/\/+$/, '') || '/';
      if (path !== '/' && path !== '') {
        return;
      }
      e.preventDefault();
      e.stopPropagation();
      if (location.hash !== HASH) {
        history.pushState(null, '', HASH);
      }
      scrollToKatalog(true);
    });
    $(window).on('hashchange', function() {
      if (location.hash === HASH) {
        scrollToKatalog(true);
      }
    });
  })();
  $('.mi-scroll-to-top').on('click', function() {
    $('html, body').animate({
      scrollTop: 0
    }, 800);
    return false;
  });
  $('input[type="tel"]').inputmask("+7 (999) 999 99 99", {
    "clearIncomplete": true,
    showMaskOnHover: false,
  });

  $("#product-table").fancyTable({
    nColumns: Math.max($("#product-table thead tr:first-child th").length, 1),
    sortColumn: 1,
    sortable: false,
    searchable: false,
    globalSearch: true,
    pagination: false,
  });

  /**
   * Умный поиск над таблицей: фильтр по названию / марке / размерам (все строки раздела).
   */
  (function initProductTableSmartSearch() {
    var $table = $('#mi-product-table');
    var $wrap = $('[data-product-table-search]');
    if (!$table.length || !$wrap.length) {
      return;
    }
    var $input = $wrap.find('.product-table-smart-search__input');
    var $clear = $wrap.find('.product-table-smart-search__clear');
    var $meta = $wrap.find('.product-table-smart-search__meta');
    var $btn = $wrap.find('.product-table-filter-btn');
    var $panel = $wrap.find('.product-table-filters');
    var $ms = $panel.find('.product-table-ms');
    var $reset = $panel.find('.product-table-filters__reset');
    var $count = $btn.find('.product-table-filter-btn__count');
    var timer = null;

    function normalize(str) {
      return String(str || '')
        .toLowerCase()
        .replace(/ё/g, 'е')
        .replace(/[х×⁎﹡]/g, 'x')
        .replace(/,/g, '.')
        .replace(/\s+/g, ' ')
        .trim();
    }

    function getRows() {
      return $table.find('tbody tr');
    }

    function rowHaystack($row) {
      var cached = $row.data('searchText');
      if (typeof cached === 'string') {
        return cached;
      }
      var clone = $row.clone();
      clone.find('.mi-product-item_popup, script, style, .product-availability-marker__tip, .mi-product-availability').remove();
      var extra = '';
      var props = rowProps($row);
      Object.keys(props).forEach(function(code) {
        var value = props[code];
        extra += ' ' + (Array.isArray(value) ? value.join(' ') : value);
      });
      cached = normalize(clone.text() + extra);
      $row.data('searchText', cached);
      return cached;
    }

    function rowProps($row) {
      var cached = $row.data('parsedProps');
      if (cached) {
        return cached;
      }
      var raw = $row.attr('data-props');
      try {
        cached = raw ? JSON.parse(raw) : {};
      } catch (e) {
        cached = {};
      }
      $row.data('parsedProps', cached);
      return cached;
    }

    function closeMenus(except) {
      var $open = except ? $ms.not(except) : $ms;
      $open.removeClass('mi-is-open');
      $open.find('.product-table-ms__menu').prop('hidden', true);
      $open.find('.product-table-ms__toggle').attr('aria-expanded', 'false');
      $panel.toggleClass('has-menu', $ms.filter('.mi-is-open').length > 0);
    }

    function selectedValues($box) {
      return $box.find('input:checked').map(function() {
        return this.value;
      }).get();
    }

    function summary(values) {
      if (!values.length) {
        return 'Все';
      }
      if (values.length === 1) {
        return values[0];
      }
      var joined = values.join(', ');
      return joined.length <= 22 ? joined : (values.length + ' выбрано');
    }

    function activeFilters() {
      var filters = {};
      var count = 0;
      $ms.each(function() {
        var $box = $(this);
        var values = selectedValues($box);
        $box.toggleClass('is-set', values.length > 0);
        $box.find('.product-table-ms__value').text(summary(values));
        if (values.length) {
          filters[$box.data('filterCode')] = values;
          count += values.length;
        }
      });
      return { map: filters, count: count };
    }

    function rowMatchesProps($row, filters) {
      var codes = Object.keys(filters);
      if (!codes.length) {
        return true;
      }
      var props = rowProps($row);
      return codes.every(function(code) {
        var current = props[code];
        var list = Array.isArray(current) ? current.map(String) : [String(current || '')];
        return filters[code].some(function(value) {
          return list.indexOf(String(value)) !== -1;
        });
      });
    }

    function applyFilter() {
      var $rows = getRows();
      var total = $rows.length;
      var q = normalize($input.val());
      var active = activeFilters();
      var filters = active.map;
      var filterCount = active.count;
      $clear.prop('hidden', !q);
      $reset.prop('hidden', filterCount === 0);
      $btn.toggleClass('has-value', filterCount > 0);
      if (filterCount > 0) {
        $count.text(filterCount).prop('hidden', false);
      } else {
        $count.prop('hidden', true);
      }
      var tokens = q ? q.split(' ').filter(Boolean) : [];
      var filtering = tokens.length > 0 || filterCount > 0;
      var visible = 0;
      $rows.each(function() {
        var $row = $(this);
        var ok = rowMatchesProps($row, filters);
        if (ok && tokens.length) {
          var hay = rowHaystack($row);
          ok = tokens.every(function(token) {
            return hay.indexOf(token) !== -1;
          });
        }
        $row.toggle(ok);
        $row.removeClass('is-row-alt');
        if (ok) {
          if (filtering && visible % 2 === 0) {
            $row.addClass('is-row-alt');
          }
          visible++;
        }
      });
      $table.find('tbody').toggleClass('is-filtered', filtering);
      if (!q && filterCount === 0) {
        $meta.text('');
      } else if (visible === 0) {
        $meta.text('Ничего не найдено');
      } else {
        $meta.text('Найдено: ' + visible + ' из ' + total);
      }
    }

    $input.on('input search', function() {
      clearTimeout(timer);
      timer = setTimeout(applyFilter, 120);
    });
    $input.on('keydown', function(e) {
      if (e.key === 'Enter') {
        e.preventDefault();
        clearTimeout(timer);
        applyFilter();
      }
    });
    $clear.on('click', function() {
      $input.val('').trigger('input').focus();
    });
    $btn.on('click', function() {
      var open = !$panel.hasClass('mi-is-open');
      $panel.toggleClass('mi-is-open', open);
      $btn.toggleClass('mi-is-open', open).attr('aria-expanded', open ? 'true' : 'false');
      if (!open) {
        closeMenus();
      }
    });
    $ms.on('click', '.product-table-ms__toggle', function(e) {
      e.preventDefault();
      e.stopPropagation();
      var $box = $(this).closest('.product-table-ms');
      var open = !$box.hasClass('mi-is-open');
      closeMenus($box);
      $box.toggleClass('mi-is-open', open);
      $box.find('.product-table-ms__menu').prop('hidden', !open);
      $(this).attr('aria-expanded', open ? 'true' : 'false');
      $panel.toggleClass('has-menu', open);
    });
    $ms.on('change', 'input', function(e) {
      e.stopPropagation();
      applyFilter();
    });
    $ms.on('click', '.product-table-ms__menu', function(e) {
      e.stopPropagation();
    });
    $(document).on('click', function(e) {
      if (!$(e.target).closest('.product-table-ms').length) {
        closeMenus();
      }
    });
    $reset.on('click', function() {
      $ms.find('input').prop('checked', false);
      closeMenus();
      applyFilter();
    });
    $(document).on('keydown', function(e) {
      if (e.key !== 'Escape') {
        return;
      }
      if ($ms.filter('.mi-is-open').length) {
        closeMenus();
        return;
      }
      if ($panel.hasClass('mi-is-open')) {
        $panel.removeClass('mi-is-open');
        $btn.removeClass('mi-is-open').attr('aria-expanded', 'false').focus();
      }
    });
  })();

  $('#success_msg').modal('show');

  $(".to_order-main").stick_in_parent({
    offset_top: 150
  });

  $('#inStockCat').click(function(e){
    e.preventDefault();

    let self = $(this);
	self.css('cursor', 'no-drop');
    $.cookie(`in_stock_${self.data('cat_id')}`, true, { expires: 30, path: '/' });
	$.get("/ajax/cache.php");
	  
	 setTimeout(() => { window.location.reload(); }, 1000);
  });

  $('[data-text]').each(function(i, el){
    let self = $(el);
    self.html(self.data('text'));
  });

  $('.tag-slider').slick({
    dots: false,
    arrows: false,
    infinite: true,
    autoplay: true,
    variableWidth: true,
    centerMode: true,
    slidesToShow: 3,
    responsive: [
      {
        breakpoint: 767,
        settings: {
          slidesToShow: 1,
          slidesToScroll: 1
        }
      }
    ]
  });

  $(".subcategories .open").click(function(){
    let tags = $(this).closest('.tags-list');

    $(this).hide();
    tags.find(".subcategories .close").show();
    tags.find(".subcategories .sub-links-2").addClass("open");
    tags.find('.tag-slider').slick('unslick');
  });
  $(".subcategories .close").click(function(){
    let tags = $(this).closest('.tags-list');
    $(this).hide();
    tags.find(".subcategories .open").show();
    tags.find(".subcategories .sub-links-2").removeClass("open");
    tags.find('.tag-slider').slick({
      dots: false,
      arrows: false,
      infinite: true,
      autoplay: true,
      variableWidth: true,
      centerMode: true,
      slidesToShow: 3,
    });
  });

  $( "#accordion" ).accordion({
	active: false,
    collapsible: true,
    heightStyle: "content",
    icons: {
      "header": "none",
      "activeHeader": "none"
    }
  });

});
if ($('.mi-map-container').length) {
  YaMapsShown = false;
  $(window).on("scroll load resize", function() {
    if (!YaMapsShown) {
      if ($(window).scrollTop() + $(window).height() > $('.mi-map-container').offset().top - 500) {
        showYaMaps();
        YaMapsShown = true;
      }
    }
  });

  function showYaMaps() {
    var script = document.createElement("script");
    script.type = "text/javascript";
    script.src = "https://api-maps.yandex.ru/2.1/?lang=ru_RU";
    document.getElementById("map").appendChild(script);
    script.onload = function() {
      ymaps.ready(init);
      var myMap,
        myPlacemark;

      function init() {

        // Создание экземпляра карты.
        var myMap = new ymaps.Map('map', {
              center: (
                $('.mi-tab-item.mi-is-visible .js-select option:selected').data('center')
                || $('.mi-map-contact_box .js-select option:selected').data('center')
                || $($('.js-select option').get(0)).data('center')
              ).toString().split(','),
              zoom: 18,
              behaviors: ['default', 'scrollZoom'],
            }, {
              searchControlProvider: 'yandex#search'
            });
            myMap.behaviors.disable('scrollZoom');

        collection = new ymaps.GeoObjectCollection(null, { preset: "islands#redIcon" }),
        myMap.geoObjects.add(collection)

        var arPlacemark = [];
        $(".js-select option").each(function(indx, element){

          if($(element).data('center')){
            placemark = new ymaps.Placemark($(element).data('center').split(','), {
              balloonContent: $(element).text()
            }, {
              balloonAutoPan: false
            });
            collection.add(placemark)
            arPlacemark[$(element).val()] = placemark;
          }
        });

        $('.js-select').bind('change', function () {
          var id = $(this).find('option:selected').val();
          if(arPlacemark[id]){
            if (!arPlacemark[id].balloon.isOpen()) {
              arPlacemark[id].balloon.open();
              myMap.setCenter($(this).find('option:selected').data('center').split(','), 18);
            } else {
              arPlacemark[id].balloon.close();
            }
          }
          return false;
        });

}
  }
}
}

(function () {
  var KEY = 'miinox_cat_style_default2';
  var root = document.querySelector('.mi-category-section[data-cat-style]');
  if (!root) return;
  var buttons = root.querySelectorAll('.category-style-switch_btn');
  if (!buttons.length) return;

  function applyStyle(n) {
    var style = String(Math.max(1, Math.min(7, parseInt(n, 10) || 2)));
    root.setAttribute('data-cat-style', style);
    try { localStorage.setItem(KEY, style); } catch (e) {}
    for (var i = 0; i < buttons.length; i++) {
      var btn = buttons[i];
      var on = btn.getAttribute('data-cat-style') === style;
      if (on) btn.classList.add('mi-is-active');
      else btn.classList.remove('mi-is-active');
      btn.setAttribute('aria-pressed', on ? 'true' : 'false');
    }
  }

  var saved = null;
  try { saved = localStorage.getItem(KEY); } catch (e) {}
  applyStyle(saved || '2');

  for (var j = 0; j < buttons.length; j++) {
    buttons[j].addEventListener('click', function (e) {
      e.preventDefault();
      applyStyle(this.getAttribute('data-cat-style'));
    });
  }
})();
