/* NB Video Embed: по клику вставляет iframe youtube(-nocookie). Без jQuery, без запросов до клика. */
(function () {
	var C = window.nbveCfg || {};
	document.addEventListener('click', function (e) {
		var t = e.target;
		var b = t && t.closest ? t.closest('button[data-nbve],button[data-nbve-list]') : null;
		if (!b) { return; }
		var id = b.getAttribute('data-nbve');
		var list = b.getAttribute('data-nbve-list');
		var q = C.q ? [C.q] : [];
		var path;
		if (list) {
			if (!/^[\w-]{10,60}$/.test(list)) { return; }
			path = '/embed/videoseries';
			q.unshift('list=' + list);
		} else {
			if (!/^[\w-]{6,20}$/.test(id || '')) { return; }
			path = '/embed/' + id;
			var st = parseInt(b.getAttribute('data-start'), 10);
			if (st > 0) { q.push('start=' + st); }
		}
		e.preventDefault();
		var box = b.parentNode;
		var f = document.createElement('iframe');
		f.src = 'https://' + (C.host || 'www.youtube-nocookie.com') + path + (q.length ? '?' + q.join('&') : '');
		f.title = b.getAttribute('data-title') || C.label || 'YouTube';
		f.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
		f.setAttribute('allowfullscreen', '');
		f.setAttribute('referrerpolicy', 'strict-origin-when-cross-origin');
		if (C.loading) { f.setAttribute('loading', C.loading); }
		box.textContent = '';
		box.appendChild(f);
		f.focus();
	});
}());
