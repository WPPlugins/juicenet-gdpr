/* JuiceNet GDPR: avvio del banner (vanilla-cookieconsent, vendor/vanilla-cookieconsent).
   Configurazione (categorie, testi, aspetto) in window.juicenetGdprBannerConfig, scritta da include/banner.php.
   Collega le scelte del visitatore al blocco dei servizi e al registro dei consensi (js/consent-blocker.js). */
(function () {
	var cc = window.CookieConsent, api = window.juicenetGdprConsent, b = window.juicenetGdprBannerConfig;
	if (!cc || !api || !b) { return; }
	/* nomi dei cookie: quelli con * diventano espressioni regolari (es. _ga_* → /^_ga_.*$/) */
	function toItems(names) {
		return (names || []).map(function (n) {
			return { name: n.indexOf('*') === -1 ? n : new RegExp('^' + n.replace(/[.+?^${}()|[\]\\]/g, '\\$&').replace(/\*/g, '.*') + '$') };
		});
	}
	Object.keys(b.categories).forEach(function (cat) {
		var c = b.categories[cat];
		if (c.autoClear) { c.autoClear.cookies = toItems(c.autoClear.cookies); }
		Object.keys(c.services || {}).forEach(function (id) { c.services[id].cookies = toItems(c.services[id].cookies); });
	});
	function prefs() { return cc.getUserPreferences(); }
	/* La libreria (autoClear) cancella i cookie delle categorie appena cambiate; qui, con la sua eraseCookies,
	   anche quelli dei servizi rifiutati da prima (per esempio lasciati da un vecchio script installato senza consenso) */
	function eraseRejected() {
		var r = prefs().rejectedServices || {};
		Object.keys(r).forEach(function (cat) {
			(r[cat] || []).forEach(function (id) {
				var s = b.categories[cat] && b.categories[cat].services && b.categories[cat].services[id];
				(s && s.cookies || []).forEach(function (c) { cc.eraseCookies(c.name); });
			});
		});
	}
	function choice(p) { return p.acceptType === 'all' ? 'allow' : (p.acceptType === 'necessary' ? 'deny' : 'custom'); }
	function record() { if (b.preview) { return; } var p = prefs(); api.record(choice(p), p, cc.getCookie('consentId')); }
	/* Avvio a pagina completa: la libreria raccoglie gli script bloccati (data-category) una sola volta, all'avvio,
	   e quelli stampati nel footer dopo questo file (es. Google Maps del modulo Mappa di Divi) non verrebbero riattivati */
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }
	function start() { cc.run({
		mode: 'opt-in',
		revision: b.revision,
		manageScriptTags: true,
		autoClearCookies: true,
		cookie: { name: b.cookieName, expiresAfterDays: 365, sameSite: 'Lax' },
		guiOptions: b.gui,
		categories: b.categories,
		onFirstConsent: record,
		onConsent: function () { eraseRejected(); api.apply(prefs()); },
		onChange: function () { record(); api.apply(prefs()); },
		/* La libreria mostra la X solo nei layout "box": negli altri (nuvola, barra) la aggiungiamo noi.
		   Chiudere con la X equivale a rifiutare (linee guida del Garante). */
		onModalReady: function (e) {
			var layout = (b.gui && b.gui.consentModal && b.gui.consentModal.layout) || 'box';
			if (e.modalName !== 'consentModal' || layout.split(' ')[0] === 'box' || e.modal.querySelector('.jg-cm-close')) { return; }
			var x = document.createElement('button');
			x.type = 'button';
			x.className = 'jg-cm-close';
			x.setAttribute('aria-label', b.texts.consentModal.closeIconLabel || '');
			x.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M19.5 4.5l-15 15M4.5 4.5l15 15" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/></svg>';
			x.addEventListener('click', function () { cc.acceptCategory([]); cc.hide(); });
			(e.modal.querySelector('.cm__body') || e.modal.querySelector('.cm') || e.modal).appendChild(x);
		},
		language: { default: b.lang, translations: (function () { var t = {}; t[b.lang] = b.texts; return t; })() }
	}).then(function () { if (b.preview) { cc.show(true); } }); }
})();
