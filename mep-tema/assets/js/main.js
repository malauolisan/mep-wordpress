/* Tema MEP: comportamento das páginas (sem dependências). */
(function () {
	'use strict';

	var $ = function (sel, ctx) { return (ctx || document).querySelector(sel); };
	var $$ = function (sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); };

	/* Cabeçalho: fica sólido ao rolar; menu do celular. */
	var header = $('[data-mep-header]');
	if (header) {
		var onScroll = function () { header.classList.toggle('is-scrolled', window.scrollY > 20); };
		window.addEventListener('scroll', onScroll, { passive: true });
		onScroll();

		var toggle = $('[data-mep-menu-toggle]', header);
		if (toggle) {
			toggle.addEventListener('click', function () {
				var open = header.classList.toggle('menu-open');
				toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
			});
		}
		$$('[data-mep-submenu-toggle]', header).forEach(function (btn) {
			btn.addEventListener('click', function () {
				btn.closest('.mep-mobile-menu__item').classList.toggle('is-open');
			});
		});
	}

	/* Slider da Home: troca a cada 6 segundos. */
	var slider = $('[data-mep-slider]');
	if (slider) {
		var slides = $$('[data-mep-slide]', slider);
		var dots = $$('[data-mep-dot]', slider);
		var current = 0;
		var timer = null;
		var go = function (i) {
			current = (i + slides.length) % slides.length;
			slides.forEach(function (s, k) { s.classList.toggle('is-active', k === current); });
			dots.forEach(function (d, k) { d.classList.toggle('is-active', k === current); });
		};
		var start = function () {
			if (timer) { clearInterval(timer); }
			if (slides.length > 1) { timer = setInterval(function () { go(current + 1); }, 6000); }
		};
		dots.forEach(function (d) {
			d.addEventListener('click', function () { go(parseInt(d.getAttribute('data-mep-dot'), 10)); start(); });
		});
		start();
	}

	/* Janelas (notícias e eventos). */
	var modal = $('[data-mep-modal]');
	var modalContent = modal ? $('[data-mep-modal-content]', modal) : null;
	var openModal = function (id) {
		var tpl = document.getElementById('mep-modal-' + id);
		if (!modal || !tpl) { return false; }
		modalContent.innerHTML = '';
		modalContent.appendChild(document.importNode(tpl.content, true));
		modal.hidden = false;
		document.body.classList.add('mep-modal-open');
		$('.mep-modal__dialog', modal).scrollTop = 0;
		return true;
	};
	var closeModal = function () {
		if (!modal) { return; }
		modal.hidden = true;
		modalContent.innerHTML = '';
		document.body.classList.remove('mep-modal-open');
	};
	document.addEventListener('click', function (e) {
		var opener = e.target.closest('[data-mep-modal-open]');
		if (opener && !e.metaKey && !e.ctrlKey && !e.shiftKey) {
			if (openModal(opener.getAttribute('data-mep-modal-open'))) { e.preventDefault(); }
			return;
		}
		if (e.target.closest('[data-mep-close]')) { closeModal(); }
	});
	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape') { closeModal(); }
		if ((e.key === 'Enter' || e.key === ' ') && e.target.matches && e.target.matches('[data-mep-modal-open][role="button"]')) {
			e.preventDefault();
			openModal(e.target.getAttribute('data-mep-modal-open'));
		}
	});

	/* Botão Compartilhar: copia o link. */
	$$('[data-mep-share]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var label = $('span', btn);
			var done = function () {
				label.textContent = 'Link Copiado!';
				setTimeout(function () { label.textContent = 'Compartilhar'; }, 2500);
			};
			if (navigator.share && /Mobi|Android/i.test(navigator.userAgent)) {
				navigator.share({ title: document.title, url: window.location.href }).catch(function () {});
			} else if (navigator.clipboard) {
				navigator.clipboard.writeText(window.location.href).then(done);
			}
		});
	});

	/* Instituições: busca, ordem, letra inicial e detalhes. */
	var inst = $('[data-mep-institutions]');
	if (inst) {
		var grid = $('[data-mep-inst-grid]', inst);
		var cards = $$('[data-mep-inst]', inst);
		var search = $('[data-mep-inst-search]', inst);
		var clearBtn = $('[data-mep-inst-clear-search]', inst);
		var state = { q: '', letter: '', sort: 'asc' };
		var norm = function (t) { return (t || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase(); };
		var collator = new Intl.Collator('pt-BR', { sensitivity: 'base' });

		var available = {};
		cards.forEach(function (c) {
			c._name = norm(c.getAttribute('data-name')).trim();
			c._text = norm(c.getAttribute('data-text'));
			var first = c._name.charAt(0).toUpperCase();
			if (first >= 'A' && first <= 'Z') { available[first] = true; }
		});
		$$('[data-mep-letter]', inst).forEach(function (b) {
			var l = b.getAttribute('data-mep-letter');
			if (l && !available[l]) {
				b.disabled = true;
				b.title = 'Nenhuma instituição com a letra ' + l;
			} else if (l) {
				b.title = 'Filtrar por instituições iniciando com ' + l;
			}
		});

		var render = function () {
			var q = norm(state.q.trim());
			var visible = cards.filter(function (c) {
				var okQ = !q || c._name.indexOf(q) !== -1 || c._text.indexOf(q) !== -1;
				var okL = !state.letter || c._name.charAt(0).toUpperCase() === state.letter;
				c.hidden = !(okQ && okL);
				return okQ && okL;
			});
			var sorted = cards.slice();
			if (state.sort === 'asc') {
				sorted.sort(function (a, b) { return collator.compare(a.getAttribute('data-name'), b.getAttribute('data-name')); });
			} else if (state.sort === 'desc') {
				sorted.sort(function (a, b) { return collator.compare(b.getAttribute('data-name'), a.getAttribute('data-name')); });
			} else {
				sorted.sort(function (a, b) { return parseInt(b.getAttribute('data-order'), 10) - parseInt(a.getAttribute('data-order'), 10); });
			}
			sorted.forEach(function (c) { grid.appendChild(c); });

			var active = state.q.trim() !== '' || state.letter !== '' || state.sort !== 'asc';
			$('[data-mep-inst-count]', inst).textContent = visible.length;
			$('[data-mep-inst-word]', inst).textContent = visible.length === 1 ? 'instituição' : 'instituições';
			$('[data-mep-inst-total]', inst).hidden = !active;
			$$('[data-mep-inst-reset]', inst).forEach(function (b) { b.hidden = !active && b.classList.contains('mep-reset'); });
			$('[data-mep-inst-empty]', inst).hidden = visible.length !== 0 || cards.length === 0;
			clearBtn.hidden = state.q === '';
			$$('[data-mep-sort]', inst).forEach(function (b) { b.classList.toggle('is-active', b.getAttribute('data-mep-sort') === state.sort); });
			$$('[data-mep-letter]', inst).forEach(function (b) { b.classList.toggle('is-active', b.getAttribute('data-mep-letter') === state.letter); });
		};

		search.addEventListener('input', function () { state.q = search.value; render(); });
		clearBtn.addEventListener('click', function () { search.value = ''; state.q = ''; render(); });
		$$('[data-mep-sort]', inst).forEach(function (b) {
			b.addEventListener('click', function () { state.sort = b.getAttribute('data-mep-sort'); render(); });
		});
		$$('[data-mep-letter]', inst).forEach(function (b) {
			b.addEventListener('click', function () {
				var l = b.getAttribute('data-mep-letter');
				state.letter = state.letter === l ? '' : l;
				render();
			});
		});
		$$('[data-mep-inst-reset]', inst).forEach(function (b) {
			b.addEventListener('click', function () { search.value = ''; state = { q: '', letter: '', sort: 'asc' }; render(); });
		});

		var openCard = function (card) {
			cards.forEach(function (c) { c.classList.toggle('is-open', c === card); });
		};
		inst.addEventListener('click', function (e) {
			var o = e.target.closest('[data-mep-inst-open]');
			if (o) { openCard(o.closest('[data-mep-inst]')); return; }
			var c = e.target.closest('[data-mep-inst-close]');
			if (c) { c.closest('[data-mep-inst]').classList.remove('is-open'); }
		});

		render();

		// Link direto: /instituicoes/#instituicao-nome abre os detalhes.
		if (window.location.hash.indexOf('#instituicao-') === 0) {
			var target = document.getElementById(window.location.hash.slice(1));
			if (target) {
				openCard(target);
				setTimeout(function () { target.scrollIntoView({ behavior: 'smooth', block: 'center' }); }, 100);
			}
		}
	}

	/* Downloads: busca. */
	var dl = $('[data-mep-downloads]');
	if (dl) {
		var items = $$('[data-mep-dl]', dl);
		var input = $('[data-mep-dl-search]', dl);
		var empty = $('[data-mep-dl-empty]', dl);
		if (input && items.length) {
			input.addEventListener('input', function () {
				var term = input.value.toLowerCase();
				var count = 0;
				items.forEach(function (it) {
					var ok = it.getAttribute('data-search').indexOf(term) !== -1;
					it.hidden = !ok;
					if (ok) { count++; }
				});
				empty.hidden = count !== 0;
			});
		}
	}

	/* Contato: mostra "Enviando..." no botão. */
	var form = $('[data-mep-contact-form]');
	if (form) {
		form.addEventListener('submit', function () {
			var btn = $('.mep-form__submit', form);
			btn.disabled = true;
			btn.textContent = btn.getAttribute('data-sending');
		});
	}
})();
