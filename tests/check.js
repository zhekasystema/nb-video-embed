// Сверка регулярных выражений парсера через Node (без PHP).
// Фрагменты F_* читаются из includes/class-nbve-parser.php; сборка и логика replace() повторены вручную.
// Запуск: node tests/check.js
const fs = require('fs');
const path = require('path');
const root = path.join(__dirname, '..');
const php = fs.readFileSync(path.join(root, 'includes/class-nbve-parser.php'), 'utf8');
const C = {};
for (const m of php.matchAll(/const (F_\w+)\s*=\s*'((?:\\.|[^'\\])*)';/g)) {
	C[m[1]] = m[2].replace(/\\(['\\])/g, '$1');
}
const url = C.F_SCHEME + C.F_HOST + C.F_ID + C.F_REST;
const iframe = '<iframe\\b[^>]*?\\ssrc=["\']' + C.F_SCHEME_OPT + C.F_HOST + C.F_ID + C.F_REST + '["\'][^>]*>\\s*</iframe>';
const open = '<(div|span)\\b[^>]*\\sclass=["\'][^"\']*(?:' + C.F_CLASSES + ')[^"\']*["\'][^>]*>\\s*';
const mark = '(?<tok>\\x1ANBVE\\d+\\x1A)';
const P = {
	iframe: new RegExp(iframe, 'gis'),
	iframe_pl: new RegExp('<iframe\\b[^>]*?\\ssrc=["\']' + C.F_SCHEME_OPT + '(?:www\\.)?youtube(?:-nocookie)?\\.com/embed/videoseries\\?[^"\']*?(?<![A-Za-z0-9_-])list=(?<list>[A-Za-z0-9_-]{10,60})(?![A-Za-z0-9_-])[^"\']*["\'][^>]*>\\s*</iframe>', 'gis'),
	iframe_only: new RegExp('^\\s*' + iframe + '\\s*$', 'is'),
	wrap_i: new RegExp(open + iframe + '\\s*</\\1>', 'gis'),
	wrap_t: new RegExp(open + mark + '\\s*</\\1>', 'gis'),
	figure: new RegExp('<figure\\b[^>]*\\sclass=["\'][^"\']*wp-block-embed[^"\']*["\'][^>]*>\\s*<div\\b[^>]*\\sclass=["\']wp-block-embed__wrapper["\'][^>]*>(?<inner>(?:(?!</div>).)*)</div>\\s*(?<cap><figcaption\\b[^>]*>(?:(?!</figcaption>).)*</figcaption>\\s*)?</figure>', 'gis'),
	embed: new RegExp('\\[embed[^\\]]*\\]\\s*' + url + '\\s*\\[/embed\\]', 'gi'),
	para: new RegExp('<p\\b[^>]*>((?:(?!</p>).)*)</p>', 'gis'),
	url_only: new RegExp('^[\\s\\xA0]*' + url + '[\\s\\xA0]*$', 'iu'),
	mark_only: new RegExp('^\\s*(?:<br\\s*/?>\\s*)*(\\x1ANBVE\\d+\\x1A)\\s*(?:<br\\s*/?>\\s*)*$'),
	mark_any: new RegExp('\\x1ANBVE(\\d+)\\x1A', 'g'),
};
// strip_tags / html_entity_decode: упрощённо.
const onlyABr = (s) => !/<(?!\/?(?:a|br)\b)[^>]*>|<!--/i.test(s);
const stripTags = (s) => s.replace(/<[^>]*>/g, '');
const decode = (s) => s.replace(/&amp;/g, '&').replace(/&#0?38;/g, '&').replace(/&nbsp;/g, '\u00a0').replace(/&quot;/g, '"');
function plainId(inner) {
	if (!onlyABr(inner)) return null;
	const m = P.url_only.exec(decode(stripTags(inner)));
	return m ? m.groups.id : null;
}
function iframeTitle(h) {
	const tag = /<iframe\b[^>]*>/i.exec(h); if (!tag) return '';
	const t = /\stitle=(["'])(.*?)\1/is.exec(tag[0]); if (!t) return '';
	return /youtube video player/i.test(t[2]) ? '' : t[2];
}
function single(inner) {
	const m = P.iframe_only.exec(inner);
	if (m) return [m.groups.id, iframeTitle(inner)];
	const id = plainId(inner);
	return id ? [id, ''] : null;
}
function replace(html, render, mode) {
	const marks = [];
	const mk = (id, title, orig) => { marks.push([id, title, orig]); return '\x1ANBVE' + (marks.length - 1) + '\x1A'; };
	html = html.replace(P.iframe_pl, (...a) => mk('list:' + a[a.length - 1].list, '', a[0]));
	if (mode === 'all') {
		html = html.replace(P.figure, (...a) => {
			const g = a[a.length - 1];
			const one = single(g.inner);
			if (!one) return a[0];
			const cap = g.cap ? '<div class="nbve-caption">' + g.cap.replace(/^<figcaption\b[^>]*>|<\/figcaption>\s*$/gi, '').trim() + '</div>' : '';
			return mk(one[0], one[1], a[0]) + cap;
		});
		html = html.replace(P.wrap_i, (...a) => mk(a[a.length - 1].id, iframeTitle(a[0]), a[0]));
		for (let i = 0; i < 3; i++) {
			const n = html.replace(P.wrap_t, (...a) => a[a.length - 1].tok);
			if (n === html) break; html = n;
		}
		html = html.replace(P.embed, (...a) => mk(a[a.length - 1].id, '', a[0]));
	}
	html = html.replace(P.iframe, (...a) => mk(a[a.length - 1].id, iframeTitle(a[0]), a[0]));
	html = html.replace(P.para, (m0, inner) => {
		const t = P.mark_only.exec(inner);
		if (t) return t[1];
		const id = plainId(inner);
		return id ? mk(id, '', m0) : m0;
	});
	return html.replace(P.mark_any, (m0, n) => render(marks[+n][0], marks[+n][1]));
}

const sample = fs.readFileSync(path.join(__dirname, 'sample-content.html'), 'utf8');
const exp = fs.readFileSync(path.join(__dirname, 'expected.txt'), 'utf8').split('\n');
let bad = 0;
for (const mode of ['all', 'basic']) {
	const found = [];
	const out0 = replace(sample, (id, t) => { found.push(id); return '<div class="nbve" data-id="' + id + '"></div>'; }, mode);
	const out = out0.replace(/<!--.*?-->/gs, '');
	console.log('\n=== режим ' + mode + ': подмен ' + found.length + ', уникальных ID ' + new Set(found).size);
	console.log(found.join(' '));
	if (mode === 'all') {
		for (const l of exp) {
			let m;
			if ((m = /^FOUND (\S+)/.exec(l)) && !found.includes(m[1])) { console.log('FAIL не найден ' + m[1]); bad++; }
			if ((m = /^COUNT_ALL (\d+)/.exec(l)) && found.length !== +m[1]) { console.log('FAIL количество ' + found.length + ' != ' + m[1]); bad++; }
			if ((m = /^SKIP (\S+)/.exec(l)) && (found.includes(m[1]) || !out.includes(m[1]))) { console.log('FAIL подменён/потерян ' + m[1]); bad++; }
			if ((m = /^SKIP_TEXT (.+)$/.exec(l)) && !out.includes(m[1])) { console.log('FAIL изменён текст ' + m[1]); bad++; }
		}
		// Внутри плашки не должно быть <p>, а обёртки и <p> вокруг плашки должны исчезнуть.
		if (/<p[^>]*>\s*<div class="nbve"/.test(out)) { console.log('FAIL <p> вокруг плашки'); bad++; }
		if (/video-container|fluid-width|embed-youtube/.test(out)) { console.log('FAIL остались обёртки'); bad++; }
		if (/<iframe[^>]*youtu[^>]*\/embed\/(?!videoseries)/i.test(out)) { console.log('FAIL остался iframe youtube'); bad++; }
		if (!/nbve-caption">Подпись</.test(out)) { console.log('FAIL подпись блока потеряна'); bad++; }
	} else if (/<iframe[^>]*youtu[^>]*\/embed\/(?!videoseries)/i.test(out)) { console.log('FAIL basic: остался iframe youtube'); bad++; }
}
function startFrom(o) {
	const m = /[?&;#](?:t|start)=(\d+h)?(\d+m)?(\d+s?)?(?![A-Za-z0-9])/i.exec(o);
	if (!m) return 0;
	const n = (parseInt(m[1]) || 0) * 3600 + (parseInt(m[2]) || 0) * 60 + (parseInt(m[3]) || 0);
	return n > 0 && n < 86400 ? n : 0;
}
for (const [src, want] of [['https://www.youtube.com/watch?feature=share&amp;v=AAAAAAAAA09&amp;t=30s', 30], ['https://youtu.be/ABCDEFGHIJK?t=1m30s', 90], ['https://youtu.be/ABCDEFGHIJK?t=1h2m3s', 3723], ['https://www.youtube.com/embed/ABCDEFGHIJK?start=45', 45], ['https://www.youtube.com/embed/ABCDEFGHIJK', 0], ['https://youtu.be/ABCDEFGHIJK?si=start', 0]]) {
	if (startFrom(src) !== want) { console.log('FAIL start ' + src + ' -> ' + startFrom(src)); bad++; }
}
console.log(bad ? '\nОШИБОК: ' + bad : '\nOK');
process.exit(bad ? 1 : 0);
