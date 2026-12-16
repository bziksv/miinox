function MiinoxTitleSearch(arParams)
{
	var _this = this;

	this.arParams = {
		'AJAX_PAGE': arParams.AJAX_PAGE || '/ajax/title-search.php',
		'CONTAINER_ID': arParams.CONTAINER_ID,
		'INPUT_ID': arParams.INPUT_ID,
		'MIN_QUERY_LEN': parseInt(arParams.MIN_QUERY_LEN, 10) || 2
	};

	this.cache = {};
	this.timer = null;
	this.xhr = null;
	this.requestId = 0;
	this.RESULT = null;
	this.CONTAINER = null;
	this.INPUT = null;
	this.visible = false;

	this.Init = function()
	{
		this.CONTAINER = document.getElementById(this.arParams.CONTAINER_ID);
		this.INPUT = document.getElementById(this.arParams.INPUT_ID);
		if (!this.CONTAINER || !this.INPUT)
			return;

		this.RESULT = document.createElement('div');
		this.RESULT.className = 'title-search-result mi-title-search-result';
		this.RESULT.style.display = 'none';
		document.body.appendChild(this.RESULT);

		BX.bind(this.INPUT, 'focus', function()
		{
			if (_this.INPUT.value.replace(/^\s+|\s+$/g, '').length >= _this.arParams.MIN_QUERY_LEN)
				_this.ShowResult();
		});

		BX.bind(this.INPUT, 'keyup', function(e)
		{
			var key = e.keyCode || e.which;
			if (key === 27)
			{
				_this.HideResult();
				return;
			}
			if (key === 13 || key === 37 || key === 38 || key === 39 || key === 40)
				return;
			_this.ScheduleSearch();
		});

		BX.bind(this.INPUT, 'input', function()
		{
			_this.ScheduleSearch();
		});

		BX.bind(document, 'click', function(e)
		{
			var node = e.target;
			while (node)
			{
				if (node === _this.RESULT || node === _this.CONTAINER)
					return;
				node = node.parentNode;
			}
			_this.HideResult();
		});

		var reposition = function()
		{
			if (_this.visible)
				_this.PositionResult();
		};
		if (BX.throttle)
		{
			reposition = BX.throttle(reposition, 100);
		}
		BX.bind(window, 'resize', reposition);
		BX.bind(window, 'scroll', reposition);
	};

	this.ScheduleSearch = function()
	{
		clearTimeout(this.timer);
		var q = this.INPUT.value.replace(/^\s+|\s+$/g, '');
		if (q.length < this.arParams.MIN_QUERY_LEN)
		{
			this.HideResult();
			return;
		}
		this.timer = setTimeout(function()
		{
			_this.Search();
		}, 220);
	};

	this.Search = function()
	{
		var q = this.INPUT.value.replace(/^\s+|\s+$/g, '');
		if (q.length < this.arParams.MIN_QUERY_LEN)
		{
			this.HideResult();
			return;
		}

		if (this.cache[q])
		{
			this.RESULT.innerHTML = this.cache[q];
			this.ShowResult();
			return;
		}

		if (this.xhr)
		{
			try { this.xhr.abort(); } catch (e) {}
		}

		var rid = ++this.requestId;
		this.CONTAINER.classList.add('is-searching');

		this.xhr = BX.ajax({
			url: this.arParams.AJAX_PAGE,
			method: 'POST',
			dataType: 'html',
			timeout: 8,
			data: {
				q: q,
				INPUT_ID: this.arParams.INPUT_ID
			},
			onsuccess: function(html)
			{
				if (rid !== _this.requestId)
					return;
				_this.CONTAINER.classList.remove('is-searching');
				_this.cache[q] = html || '';
				_this.RESULT.innerHTML = html || '';
				if (html && html.replace(/^\s+|\s+$/g, '') !== '')
					_this.ShowResult();
				else
					_this.HideResult();
			},
			onfailure: function()
			{
				if (rid !== _this.requestId)
					return;
				_this.CONTAINER.classList.remove('is-searching');
			}
		});
	};

	this.PositionResult = function()
	{
		if (!this.INPUT || !this.RESULT)
			return;

		var rect = this.INPUT.getBoundingClientRect();
		var scrollX = window.pageXOffset || document.documentElement.scrollLeft;
		var scrollY = window.pageYOffset || document.documentElement.scrollTop;
		var viewport = document.documentElement.clientWidth;
		var pad = 12;
		// Wider than the input; keep right edge aligned to the search field.
		var preferred = Math.max(rect.width * 1.85, 720);
		var width = Math.min(preferred, Math.max(viewport - pad * 2, 280), 860);
		var right = rect.right + scrollX;
		var left = right - width;
		var minLeft = scrollX + pad;
		var maxRight = scrollX + viewport - pad;
		if (left < minLeft)
			left = minLeft;
		if (left + width > maxRight)
			width = Math.max(280, maxRight - left);

		this.RESULT.style.position = 'absolute';
		this.RESULT.style.zIndex = '1200';
		this.RESULT.style.left = left + 'px';
		this.RESULT.style.top = (rect.bottom + scrollY + 6) + 'px';
		this.RESULT.style.width = width + 'px';
		this.RESULT.style.minWidth = '';
		this.RESULT.style.maxWidth = '';
	};

	this.ShowResult = function()
	{
		if (!this.RESULT || !this.RESULT.innerHTML)
			return;
		this.PositionResult();
		this.RESULT.style.display = 'block';
		this.visible = true;
	};

	this.HideResult = function()
	{
		if (!this.RESULT)
			return;
		this.RESULT.style.display = 'none';
		this.visible = false;
	};

	BX.ready(BX.delegate(this.Init, this));
}
