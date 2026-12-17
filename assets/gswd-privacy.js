/*!
 * GSWD Privacy 1.0.0 by Gulf Shore Web Design
 * Cookie consent banner and Privacy Settings.
 *
 * Saved choice: first-party cookie holding {"v":2,"a":0|1,"m":0|1,"s":source,"t":time}.
 * A v1 cookie from an older hand-built GSWD banner ({"v":1,"m":0|1}) is read as
 * both categories, since that banner's one switch covered Google Analytics.
 *
 * Other scripts can wait for consent by being added as
 *   <script type="text/plain" data-gswd-consent="analytics|marketing" ...>
 * and iframes as
 *   <iframe data-gswd-consent="marketing" data-src="..."></iframe>
 */
(function () {
	'use strict';

	var cfg = window.gswdPrivacyConfig;
	var root = document.getElementById('gswd-privacy');
	if (!cfg || !root || root.getAttribute('data-ready') === '1') {
		return;
	}
	root.setAttribute('data-ready', '1');

	var w = window;
	var d = document;
	var NAME = cfg.cookie;
	var CATS = cfg.cats || {};
	var GOOGLE = cfg.google || [];
	var G_IDS = GOOGLE.filter(function (id) { return id.indexOf('G-') === 0; });

	var banner = root.querySelector('.gswdp-banner');
	var dlg = root.querySelector('.gswdp-dialog');
	var ov = root.querySelector('.gswdp-overlay');
	var fab = root.querySelector('.gswdp-fab');
	var toggles = {
		analytics: root.querySelector('.gswdp-toggle[data-cat="analytics"]'),
		marketing: root.querySelector('.gswdp-toggle[data-cat="marketing"]')
	};

	var lastFocus = null;
	var current = null;
	var loaded = { gtag: false, configured: {}, pixel: false };

	w.dataLayer = w.dataLayer || [];
	if (typeof w.gtag !== 'function') {
		w.gtag = function () { w.dataLayer.push(arguments); };
	}

	/* ---------- the saved choice ---------- */

	function read() {
		var m = d.cookie.match(new RegExp('(?:^|; )' + NAME + '=([^;]*)'));
		if (!m) { return null; }
		try {
			var o = JSON.parse(decodeURIComponent(m[1]));
			if (o && o.v === 2) { return { a: o.a === 1, m: o.m === 1, s: o.s, t: o.t }; }
			if (o && o.v === 1) { return { a: o.m === 1, m: o.m === 1, s: o.s, t: o.t }; }
		} catch (e) {}
		return null;
	}

	function write(a, m, src) {
		var o = { v: 2, a: a ? 1 : 0, m: m ? 1 : 0, s: src, t: Date.now() };
		var exp = new Date(Date.now() + cfg.days * 864e5).toUTCString();
		d.cookie = NAME + '=' + encodeURIComponent(JSON.stringify(o)) + '; expires=' + exp + '; path=/; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
		return { a: !!a, m: !!m, s: src, t: o.t };
	}

	/* ---------- tags ---------- */

	function externalGoogleTag() {
		// A Google tag placed by something else, such as Site Kit.
		var scripts = d.querySelectorAll('script[src*="googletagmanager.com/gtag/js"]');
		for (var i = 0; i < scripts.length; i++) {
			if (scripts[i].getAttribute('data-gswdp') !== '1') { return true; }
		}
		return false;
	}

	function loadGtag(firstId) {
		if (loaded.gtag) { return; }
		loaded.gtag = true;
		w.gtag('js', new Date());
		var s = d.createElement('script');
		s.async = true;
		s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(firstId);
		s.setAttribute('data-gswdp', '1');
		d.head.appendChild(s);
	}

	function configure(id) {
		if (loaded.configured[id]) { return; }
		loaded.configured[id] = true;
		w.gtag('config', id);
	}

	function loadGoogle(state, fresh) {
		var ids = [];
		if (state.a) { ids = ids.concat(GOOGLE); }
		if (state.m && cfg.ads) { ids.push(cfg.ads); }
		if (!ids.length) { return; }

		if (externalGoogleTag() && !loaded.gtag) {
			// Another plugin (such as Site Kit) already loads the Google tag
			// and configures its own IDs, so do not load it twice. On a page
			// where the visitor has just said yes, re-send the GA config so
			// this page view still counts. On later pages the other plugin's
			// own config counts it, so sending it again would double count.
			if (fresh && state.a) { G_IDS.forEach(configure); }
			if (state.m && cfg.ads) { configure(cfg.ads); }
			return;
		}
		loadGtag(ids[0]);
		ids.forEach(configure);
	}

	function loadPixel() {
		if (loaded.pixel || !cfg.pixel) { return; }
		loaded.pixel = true;
		/* Meta Pixel base code */
		!function (f, b, e, v, n, t, s) {
			if (f.fbq) { return; }
			n = f.fbq = function () { n.callMethod ? n.callMethod.apply(n, arguments) : n.queue.push(arguments); };
			if (!f._fbq) { f._fbq = n; }
			n.push = n; n.loaded = !0; n.version = '2.0'; n.queue = [];
			t = b.createElement(e); t.async = !0; t.src = v;
			s = b.getElementsByTagName(e)[0]; s.parentNode.insertBefore(t, s);
		}(w, d, 'script', 'https://connect.facebook.net/en_US/fbevents.js');
		w.fbq('init', cfg.pixel);
		w.fbq('track', 'PageView');
	}

	function unblock(state) {
		var els = d.querySelectorAll('[data-gswd-consent]');
		for (var i = 0; i < els.length; i++) {
			var el = els[i];
			var cat = el.getAttribute('data-gswd-consent');
			var ok = (cat === 'analytics' && state.a) || (cat === 'marketing' && state.m);
			if (!ok || el.getAttribute('data-gswd-done') === '1') { continue; }
			el.setAttribute('data-gswd-done', '1');
			if (el.tagName === 'SCRIPT') {
				var s = d.createElement('script');
				for (var j = 0; j < el.attributes.length; j++) {
					var at = el.attributes[j];
					if (at.name !== 'type' && at.name !== 'data-gswd-consent' && at.name !== 'data-gswd-done' && at.name !== 'data-type') {
						s.setAttribute(at.name, at.value);
					}
				}
				var type = el.getAttribute('data-type');
				if (type) { s.setAttribute('type', type); }
				if (!el.src) { s.text = el.text; }
				el.parentNode.replaceChild(s, el);
			} else if (el.getAttribute('data-src')) {
				el.setAttribute('src', el.getAttribute('data-src'));
			}
		}
	}

	function clearCookies() {
		var host = location.hostname;
		var parts = host.split('.');
		var domains = ['', host, '.' + host];
		for (var i = 1; i < parts.length - 1; i++) {
			var dm = parts.slice(i).join('.');
			domains.push(dm, '.' + dm);
		}
		d.cookie.split(';').forEach(function (c) {
			var n = c.split('=')[0].trim();
			if (/^(_ga|_gid|_gat|_gcl_|_fbp|_fbc)/.test(n)) {
				domains.forEach(function (dm) {
					d.cookie = n + '=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/' + (dm ? '; domain=' + dm : '');
				});
			}
		});
	}

	function signal(state) {
		G_IDS.forEach(function (id) { w['ga-disable-' + id] = !state.a; });
		if (cfg.consentMode) {
			var A = state.a ? 'granted' : 'denied';
			var M = state.m ? 'granted' : 'denied';
			w.gtag('consent', 'update', { analytics_storage: A, ad_storage: M, ad_user_data: M, ad_personalization: M });
		}
	}

	function apply(state, prev, fresh) {
		var revoked = prev && ((prev.a && !state.a) || (prev.m && !state.m));
		current = state;
		signal(state);
		if (revoked) {
			// Scripts that already ran cannot be unloaded. Clear their
			// cookies and reload so the page starts clean.
			clearCookies();
			emit(state);
			location.reload();
			return;
		}
		if (!state.a || !state.m) { clearCookies(); }
		loadGoogle(state, fresh);
		if (state.m) { loadPixel(); }
		unblock(state);
		emit(state);
	}

	function emit(state) {
		try {
			w.dispatchEvent(new CustomEvent('gswdprivacy:change', { detail: { analytics: !!state.a, marketing: !!state.m } }));
		} catch (e) {}
	}

	/* ---------- banner and dialog ---------- */

	function showBanner() { banner.hidden = false; if (fab) { fab.hidden = true; } }
	function settled() { banner.hidden = true; if (fab) { fab.hidden = false; } }

	function focusables() {
		return Array.prototype.filter.call(dlg.querySelectorAll('button,a[href],input'), function (x) { return x.offsetParent !== null; });
	}

	function onKey(e) {
		if (e.key === 'Escape') { closeDlg(); return; }
		if (e.key !== 'Tab') { return; }
		var f = focusables();
		if (!f.length) { return; }
		var first = f[0];
		var last = f[f.length - 1];
		if (e.shiftKey && d.activeElement === first) { e.preventDefault(); last.focus(); }
		else if (!e.shiftKey && d.activeElement === last) { e.preventDefault(); first.focus(); }
	}

	function openDlg() {
		var o = read();
		if (toggles.analytics) { toggles.analytics.checked = !!(o && o.a); }
		if (toggles.marketing) { toggles.marketing.checked = !!(o && o.m); }
		lastFocus = d.activeElement;
		banner.hidden = true;
		if (fab) { fab.hidden = true; }
		ov.hidden = false;
		dlg.hidden = false;
		d.addEventListener('keydown', onKey);
		var x = dlg.querySelector('.gswdp-x');
		if (x) { x.focus(); }
		var body = dlg.querySelector('.gswdp-body');
		if (body) { body.scrollTop = 0; }
	}

	function hideDlg() {
		ov.hidden = true;
		dlg.hidden = true;
		d.removeEventListener('keydown', onKey);
		if (lastFocus && lastFocus.focus && d.contains(lastFocus) && !root.contains(lastFocus)) { lastFocus.focus(); }
	}

	function closeDlg() {
		hideDlg();
		if (read()) { settled(); } else { showBanner(); }
	}

	function decide(a, m, src) {
		var prev = current;
		var state = write(a && !!CATS.analytics, m && !!CATS.marketing, src);
		hideDlg();
		settled();
		apply(state, prev, true);
	}

	root.addEventListener('click', function (e) {
		var b = e.target.closest ? e.target.closest('[data-gswdp]') : null;
		if (!b || !root.contains(b)) { return; }
		var act = b.getAttribute('data-gswdp');
		if (act === 'accept') { decide(true, true, 'accept'); }
		else if (act === 'deny') { decide(false, false, 'deny'); }
		else if (act === 'save') {
			decide(!!(toggles.analytics && toggles.analytics.checked), !!(toggles.marketing && toggles.marketing.checked), 'settings');
		}
		else if (act === 'settings') { openDlg(); }
		else if (act === 'close') { closeDlg(); }
		else if (act === 'expand' || act === 'showmore') {
			var target = d.getElementById(b.getAttribute('aria-controls'));
			var open = b.getAttribute('aria-expanded') !== 'true';
			b.setAttribute('aria-expanded', open ? 'true' : 'false');
			if (target) { target.hidden = !open; }
			if (act === 'showmore') { b.hidden = true; }
		}
	});

	// Any link to #privacy-settings (footer menus, the shortcode) opens the dialog.
	d.addEventListener('click', function (e) {
		if (!e.target.closest) { return; }
		var a = e.target.closest('a[href$="#privacy-settings"],[data-privacy-settings],[data-gswd-privacy-settings]');
		if (a && !root.contains(a)) { e.preventDefault(); openDlg(); }
	});

	w.gswdPrivacy = {
		open: openDlg,
		get: function () {
			var o = read();
			return o ? { analytics: o.a, marketing: o.m } : null;
		}
	};
	// Name used by older hand-built GSWD banners, kept so old links still work.
	if (!w.privacySettings) { w.privacySettings = { open: openDlg, get: read }; }

	/* ---------- start ---------- */

	var saved = read();
	if (saved) {
		settled();
		apply(saved, null);
	} else if (cfg.gpc && navigator.globalPrivacyControl === true) {
		settled();
		apply(write(false, false, 'gpc'), null);
	} else {
		current = { a: false, m: false };
		showBanner();
	}
	if (location.hash === '#privacy-settings') { openDlg(); }
})();
