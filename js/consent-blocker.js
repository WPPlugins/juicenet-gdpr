/* JuiceNet GDPR: blocco dei servizi prima del consenso, lato browser, per singolo servizio.
   - gli script presenti nella pagina li riattiva la libreria del banner (marcati dal server con data-category/data-service)
   - qui: iframe bloccati dal server (include/blocker.php) e script/iframe aggiunti dopo da altri script (es. Google Tag Manager),
     che la libreria non vede perché raccoglie gli script una sola volta all'avvio
   - invia i segnali di Google Consent Mode v2 (statistiche → analytics_storage, marketing → ad_*)
   - invia ogni scelta al registro dei consensi (include/consent-log.php)
   Il banner è vanilla-cookieconsent (include/banner.php), che chiama apply() e record().
   Va caricato nel <head>, prima degli altri script. Configurazione: window.juicenetGdprBlockerConfig */
(function () {
	'use strict';
	var cfg = window.juicenetGdprBlockerConfig || {};
	var services = cfg.services || {};
	var serviceCat = cfg.serviceCat || {};
	var JS_TYPES = { '': 1, 'text/javascript': 1, 'application/javascript': 1, 'text/ecmascript': 1, 'application/ecmascript': 1, 'module': 1 };
	var IFRAME_ATTRS = ['src', 'data-src', 'data-lazy-src'];
	var accepted = {};   // servizi accettati: id => true
	var active = {};     // servizi già riattivati in questa pagina
	var hideStyle = null;

	function toArray(list) { return Array.prototype.slice.call(list); }
	function has(o, k) { return Object.prototype.hasOwnProperty.call(o, k); }

	/* ---------- consenso salvato dal banner (cookie della libreria, JSON) ---------- */
	function savedServices() {
		var m = document.cookie.match(new RegExp('(?:^|;\\s*)' + (cfg.cookieName || 'cc_cookie') + '=([^;]*)'));
		if (!m) { return {}; }
		var v;
		try { v = JSON.parse(decodeURIComponent(m[1])); } catch (e) { return {}; }
		if (!v || v.revision !== cfg.revision || !v.services) { return {}; }
		return fromCategories(v.categories || [], v.services);
	}
	/* servizi accettati a partire da categorie e servizi del banner, solo quelli configurati */
	function fromCategories(categories, byCat) {
		var out = {};
		categories.forEach(function (cat) {
			(byCat[cat] || []).forEach(function (id) { if (serviceCat[id] === cat) { out[id] = true; } });
		});
		return out;
	}
	function categoryAccepted(cat) {
		for (var id in accepted) { if (has(accepted, id) && serviceCat[id] === cat) { return true; } }
		return false;
	}

	/* ---------- Google Consent Mode v2 ---------- */
	window.dataLayer = window.dataLayer || [];
	function consentSignal(action) {
		var a = categoryAccepted('analytics') ? 'granted' : 'denied';
		var m = categoryAccepted('marketing') ? 'granted' : 'denied';
		var state = { ad_storage: m, ad_user_data: m, ad_personalization: m, analytics_storage: a };
		if (action === 'default' && (a === 'denied' || m === 'denied')) { state.wait_for_update = 500; }
		(function () { window.dataLayer.push(arguments); })('consent', action, state);
	}

	/* I riquadri dei servizi già accettati restano nascosti mentre la pagina si carica */
	function hidePlaceholders() {
		var rules = Object.keys(accepted).map(function (id) { return '[data-jg-placeholder="' + id.replace(/[^a-z0-9_]/g, '') + '"]{display:none}'; });
		if (!hideStyle) {
			hideStyle = document.createElement('style');
			hideStyle.setAttribute('data-jg-keep', '');
			(document.head || document.documentElement).appendChild(hideStyle);
		}
		hideStyle.textContent = rules.join('');
	}

	/* ---------- riconoscimento (stesse regole di include/blocker.php) ---------- */
	function urlParts(url) {
		try {
			var u = new URL(String(url).replace(/\\\//g, '/'), location.href);
			return { host: u.hostname.toLowerCase(), rest: (u.pathname + u.search).toLowerCase(), web: /^https?:$/.test(u.protocol) };
		} catch (e) { return null; }
	}
	function urlMatches(url, rules) {
		var p = urlParts(url);
		if (!p || !rules || !rules.length) { return false; }
		for (var i = 0; i < rules.length; i++) {
			var rule = String(rules[i]).toLowerCase();
			var slash = rule.indexOf('/');
			var rhost = slash === -1 ? rule : rule.slice(0, slash);
			var rpath = slash === -1 ? '' : rule.slice(slash);
			if (p.host !== rhost && p.host.slice(-(rhost.length + 1)) !== '.' + rhost) { continue; }
			if (!rpath || p.rest.indexOf(rpath) === 0) { return true; }
		}
		return false;
	}
	function isExternal(url) {
		var p = urlParts(url);
		return !!p && p.web && p.host !== cfg.siteHost && !urlMatches(url, cfg.exceptions || []);
	}
	/* Script inline che usa lo script del servizio appena lo trova (regola 'after'): id del servizio, oppure '' */
	function afterService(text) {
		var t = String(text || '').replace(/\\\//g, '/').toLowerCase();
		if (!t.trim()) { return ''; }
		for (var id in services) {
			if (!has(services, id)) { continue; }
			var r = services[id].after || [];
			for (var k = 0; k < r.length; k++) {
				if (t.indexOf(String(r[k]).toLowerCase()) !== -1) { return id; }
			}
		}
		return '';
	}
	function scriptService(src, text) {
		for (var id in services) {
			if (!has(services, id)) { continue; }
			var r = services[id];
			if (src) {
				if (urlMatches(src, r.scripts)) { return id; }
				var p = urlParts(src);
				var file = p ? p.rest.split('?')[0].split('/').pop() : '';
				if (file && (r.files || []).indexOf(file) !== -1) { return id; }
			} else if (text) {
				var t = text.replace(/\\\//g, '/').toLowerCase();
				for (var k = 0; k < (r.inline || []).length; k++) {
					if (t.indexOf(String(r.inline[k]).toLowerCase()) !== -1) { return id; }
				}
			}
		}
		return '';
	}
	function iframeService(urls) {
		var id, i;
		for (i = 0; i < urls.length; i++) {
			var p = urlParts(urls[i]);
			var file = p ? p.rest.split('?')[0].split('/').pop() : '';
			for (id in services) {
				if (!has(services, id)) { continue; }
				if (urlMatches(urls[i], services[id].iframes)) { return id; }
				if (file && (services[id].files || []).indexOf(file) !== -1) { return id; }
			}
		}
		if (cfg.allIframes) {
			for (i = 0; i < urls.length; i++) { if (isExternal(urls[i])) { return 'external'; } }
		}
		return '';
	}

	/* ---------- blocco degli elementi aggiunti dinamicamente ---------- */
	function placeholder(id, frame) {
		var d = document.createElement('div');
		d.className = 'jg-blocked';
		d.setAttribute('data-jg-placeholder', id);
		['width', 'height'].forEach(function (dim) {
			var v = String(frame.getAttribute(dim) || '');
			if (/^\d{1,4}(%|px)?$/.test(v)) { d.style[dim] = /\d$/.test(v) ? v + 'px' : v; }
		});
		var p = document.createElement('p');
		p.textContent = cfg.placeholder || '';
		d.appendChild(p);
		return d;
	}
	function neuterScript(s) {
		if (s.hasAttribute('data-jg-blocked') || s.hasAttribute('data-jg-keep') || s.hasAttribute('data-category')) { return; }
		var type = s.getAttribute('type') || '';
		if (!JS_TYPES[type.toLowerCase().trim()]) { return; }
		var src = s.getAttribute('src');
		var after = src ? '' : afterService(s.text);
		var id = after || scriptService(src, src ? '' : s.text);
		if (!id || accepted[id]) { return; }
		if (after) { s.setAttribute('data-jg-after', ''); }
		s.setAttribute('data-jg-blocked', id);
		s.setAttribute('data-jg-dynamic', '');
		if (type) { s.setAttribute('data-jg-type', type); }
		s.setAttribute('type', 'text/plain');
		if (src !== null) { s.setAttribute('data-jg-src', src); s.removeAttribute('src'); }
	}
	/* Restituisce il riquadro da inserire prima dell'iframe, oppure null */
	function neuterIframe(f) {
		if (f.hasAttribute('data-jg-blocked')) { return null; }
		var urls = IFRAME_ATTRS.map(function (a) { return f.getAttribute(a); }).filter(function (v) { return v && v.trim(); });
		var id = urls.length ? iframeService(urls) : '';
		if (!id || accepted[id]) { return null; }
		IFRAME_ATTRS.forEach(function (a) {
			var v = f.getAttribute(a);
			if (v !== null) { f.setAttribute('data-jg-' + a, v); f.removeAttribute(a); }
		});
		f.setAttribute('data-jg-blocked', id);
		return placeholder(id, f);
	}
	/* Prepara un nodo prima dell'inserimento; restituisce l'eventuale riquadro da inserire prima */
	function guard(node) {
		if (!node || (node.nodeType !== 1 && node.nodeType !== 11)) { return null; }
		if (node.nodeType === 11) {
			toArray(node.querySelectorAll('script')).forEach(neuterScript);
			toArray(node.querySelectorAll('iframe')).forEach(function (f) {
				var ph = neuterIframe(f);
				if (ph) { f.parentNode.insertBefore(ph, f); }
			});
			return null;
		}
		if (node.nodeName === 'SCRIPT') { neuterScript(node); return null; }
		if (node.nodeName === 'IFRAME') { return neuterIframe(node); }
		return null;
	}

	var orig = {
		appendChild: Node.prototype.appendChild,
		insertBefore: Node.prototype.insertBefore,
		replaceChild: Node.prototype.replaceChild,
		append: Element.prototype.append,
		prepend: Element.prototype.prepend,
		setAttribute: Element.prototype.setAttribute
	};
	Node.prototype.appendChild = function (n) {
		var ph = guard(n);
		if (ph) { orig.appendChild.call(this, ph); }
		return orig.appendChild.call(this, n);
	};
	Node.prototype.insertBefore = function (n, ref) {
		var ph = guard(n);
		if (ph) { orig.insertBefore.call(this, ph, ref === undefined ? null : ref); }
		return orig.insertBefore.call(this, n, ref === undefined ? null : ref);
	};
	Node.prototype.replaceChild = function (n, old) {
		var ph = guard(n);
		if (ph) { orig.insertBefore.call(this, ph, old); }
		return orig.replaceChild.call(this, n, old);
	};
	function wrapMany(fn) {
		return function () {
			var args = [];
			toArray(arguments).forEach(function (n) {
				var ph = (typeof n === 'object') ? guard(n) : null;
				if (ph) { args.push(ph); }
				args.push(n);
			});
			return fn.apply(this, args);
		};
	}
	if (orig.append) { Element.prototype.append = wrapMany(orig.append); }
	if (orig.prepend) { Element.prototype.prepend = wrapMany(orig.prepend); }

	/* Indirizzo impostato su un iframe già presente nella pagina (src o setAttribute) */
	function iframeSrcBlocked(f, value) {
		if (!f.isConnected) { return false; }
		var id = iframeService([value]);
		if (!id || accepted[id]) { return false; }
		orig.setAttribute.call(f, 'data-jg-src', value);
		if (!f.hasAttribute('data-jg-blocked')) {
			orig.setAttribute.call(f, 'data-jg-blocked', id);
			orig.insertBefore.call(f.parentNode, placeholder(id, f), f);
		}
		return true;
	}
	var srcDesc = Object.getOwnPropertyDescriptor(HTMLIFrameElement.prototype, 'src');
	if (srcDesc && srcDesc.set) {
		Object.defineProperty(HTMLIFrameElement.prototype, 'src', {
			configurable: true, enumerable: srcDesc.enumerable, get: srcDesc.get,
			set: function (v) { if (!iframeSrcBlocked(this, String(v))) { srcDesc.set.call(this, v); } }
		});
	}
	Element.prototype.setAttribute = function (name, value) {
		if (this.nodeName === 'IFRAME' && String(name).toLowerCase() === 'src' && iframeSrcBlocked(this, String(value))) { return; }
		return orig.setAttribute.call(this, name, value);
	};

	/* ---------- riattivazione dei servizi accettati ---------- */
	function selector(tag, ids) {
		return ids.map(function (id) { return tag + '[data-jg-blocked="' + id.replace(/[^a-z0-9_]/g, '') + '"]'; }).join(',');
	}
	function restoreIframes(ids) {
		toArray(document.querySelectorAll(selector('iframe', ids))).forEach(function (f) {
			var ph = f.previousElementSibling;
			if (ph && ph.hasAttribute('data-jg-placeholder')) { ph.parentNode.removeChild(ph); }
			f.removeAttribute('data-jg-blocked');
			IFRAME_ATTRS.forEach(function (a) {
				var v = f.getAttribute('data-jg-' + a);
				if (v !== null) { f.removeAttribute('data-jg-' + a); f.setAttribute(a, v); }
			});
			// con un plugin di lazy-load l'indirizzo vero è in data-src: lo si carica direttamente
			var src = f.getAttribute('src') || '';
			if (!src || src === 'about:blank' || src.indexOf('data:') === 0) {
				var real = f.getAttribute('data-src') || f.getAttribute('data-lazy-src');
				if (real) { f.setAttribute('src', real); }
			}
		});
		toArray(document.querySelectorAll(ids.map(function (id) { return '[data-jg-placeholder="' + id.replace(/[^a-z0-9_]/g, '') + '"]'; }).join(','))).forEach(function (ph) {
			ph.parentNode.removeChild(ph);
		});
		toArray(document.querySelectorAll(ids.map(function (id) { return '[data-jg-cover="' + id.replace(/[^a-z0-9_]/g, '') + '"]'; }).join(','))).forEach(function (el) {
			el.removeAttribute('data-jg-cover');
		});
	}

	/* Riattiva gli script aggiunti dinamicamente e fermati qui, uno alla volta nell'ordine del documento
	   (gli esterni vengono attesi): si reinserisce lo stesso elemento, così restano i suoi gestori (onload, ...) */
	function restoreScripts(ids, after) {
		var list = toArray(document.querySelectorAll(selector('script', ids))).filter(function (s) { return s.hasAttribute('data-jg-after') === !!after; });
		var i = 0;
		function next() {
			if (i >= list.length) { return; }
			var s = list[i++];
			var parent = s.parentNode;
			if (!parent) { next(); return; }
			var src = s.getAttribute('data-jg-src');
			var type = s.getAttribute('data-jg-type');
			var after = s.nextSibling;
			parent.removeChild(s);
			['data-jg-blocked', 'data-jg-dynamic', 'data-jg-type', 'data-jg-src', 'data-jg-after'].forEach(function (a) { s.removeAttribute(a); });
			if (type) { s.setAttribute('type', type); } else { s.removeAttribute('type'); }
			if (src !== null) {
				var done = false;
				var go = function () { if (!done) { done = true; next(); } };
				s.addEventListener('load', go);
				s.addEventListener('error', go);
				s.setAttribute('src', src);
			}
			orig.insertBefore.call(parent, s, after);
			if (src === null) { next(); }
		}
		next();
	}

	function activate(ids) {
		ids = ids.filter(function (id) { return !active[id]; });
		if (!ids.length) { return; }
		ids.forEach(function (id) { active[id] = true; });
		if (ids.indexOf('google_analytics') !== -1 && typeof window.juicenetGdprLoadGA === 'function') { window.juicenetGdprLoadGA(); }
		restoreIframes(ids);
		restoreScripts(ids);
		ids.forEach(function (id) {
			if (!has(REINIT, id)) { return; }
			afterLoad(function () {
				whenReady(REINIT[id].ready, function () {
					restoreScripts([id], true);
					REINIT[id].run();
				});
			});
		});
	}

	/* ---------- moduli dei temi disegnati da uno script del servizio (non da un iframe) ---------- */
	/* Prima del consenso: riquadro del contenuto bloccato sopra i contenitori indicati nel catalogo ('containers') */
	function coverContainers() {
		Object.keys(services).forEach(function (id) {
			if (accepted[id] || !(services[id].containers || []).length) { return; }
			toArray(document.querySelectorAll(services[id].containers.join(','))).forEach(function (el) {
				if (el.hasAttribute('data-jg-cover')) { return; }
				el.setAttribute('data-jg-cover', id);
				var ph = placeholder(id, el);
				ph.className += ' jg-blocked-cover';
				el.insertBefore(ph, el.firstChild);
			});
		});
	}
	/* Dopo il consenso: i temi che avviano il modulo una sola volta, al caricamento, lo hanno saltato perché lo script
	   del servizio era bloccato. Appena lo script è pronto, il modulo viene avviato di nuovo e vengono eseguiti
	   gli script inline della regola 'after' (es. una mappa scritta a mano in un modulo Codice). */
	var REINIT = {
		gmaps: {
			ready: function () { return !!(window.google && window.google.maps && window.google.maps.Map); },
			run: function () {
				// Divi, modulo Mappa: solo le mappe non ancora disegnate (Divi salva la mappa in .data('map'))
				var $ = window.jQuery;
				if (!$ || typeof window.et_pb_map_init !== 'function') { return; }
				$('.et_pb_map_container').each(function () {
					if (!$(this).data('map')) { window.et_pb_map_init($(this)); }
				});
			}
		}
	};
	function afterLoad(fn) {
		if (document.readyState === 'complete') { fn(); } else { window.addEventListener('load', fn); }
	}
	/* Esegue fn quando test() è vero: controlla ogni 150 ms, per al massimo 15 secondi */
	function whenReady(test, fn) {
		var n = 0;
		(function tick() {
			if (test()) { fn(); return; }
			if (++n < 100) { setTimeout(tick, 150); }
		})();
	}

	/* ---------- scelte dal banner ---------- */
	/* Applica le preferenze del banner (CookieConsent.getUserPreferences()): riattiva i servizi accettati e,
	   se uno di quelli rifiutati era già attivo in questa pagina, la ricarica per fermarlo.
	   I cookie dei servizi rifiutati li cancella la libreria (autoClear) prima di chiamare onChange. */
	function apply(prefs) {
		var now = fromCategories((prefs && prefs.acceptedCategories) || [], (prefs && prefs.acceptedServices) || {});
		var reload = false;
		Object.keys(active).forEach(function (id) { if (!now[id]) { reload = true; } });
		accepted = now;
		hidePlaceholders();
		consentSignal('update');
		if (cfg.gaId && !accepted.google_analytics) { window['ga-disable-' + cfg.gaId] = true; }
		if (reload) { location.reload(); return; }
		activate(Object.keys(accepted));
	}

	/* ---------- registro dei consensi ---------- */
	/* Invia la scelta: sendBeacon arriva anche se la pagina viene ricaricata subito dopo */
	function record(choice, prefs, consentId) {
		if (!cfg.logUrl || ['allow', 'deny', 'custom'].indexOf(choice) === -1 || !consentId) { return; }
		var data = new URLSearchParams();
		data.append('action', 'juicenet_gdpr_consent');
		data.append('consent_id', consentId);
		data.append('choice', choice);
		data.append('accepted', Object.keys(fromCategories(prefs.acceptedCategories || [], prefs.acceptedServices || {})).join(','));
		data.append('page', location.pathname);
		try {
			if (navigator.sendBeacon && navigator.sendBeacon(cfg.logUrl, data)) { return; }
		} catch (e) { /* si prova con fetch */ }
		if (window.fetch) {
			fetch(cfg.logUrl, { method: 'POST', body: data, credentials: 'same-origin', keepalive: true }).catch(function () {});
		}
	}

	/* ---------- avvio ---------- */
	accepted = savedServices();
	consentSignal('default');
	hidePlaceholders();
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', coverContainers); } else { coverContainers(); }
	// cookie del vecchio banner (Osano), non più usato
	document.cookie = 'cookieconsent_status=; expires=Thu, 01 Jan 1970 00:00:00 GMT; max-age=0; path=/';
	/* Chi ha già scelto: riattivazione appena la pagina è pronta, senza aspettare il banner */
	if (Object.keys(accepted).length) {
		if (document.readyState === 'loading') {
			document.addEventListener('DOMContentLoaded', function () { activate(Object.keys(accepted)); });
		} else {
			activate(Object.keys(accepted));
		}
	}

	window.juicenetGdprConsent = { apply: apply, record: record, activate: activate };
})();
