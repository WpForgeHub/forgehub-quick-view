(function () {
	'use strict';

	if (typeof window.wpfhQvData === 'undefined') {
		return;
	}

	var cfg = window.wpfhQvData;
	var i18n = cfg.i18n || {};
	var modal = document.getElementById('wpfh-qv-modal');
	if (!modal) {
		return;
	}

	var bodyEl = modal.querySelector('.wpfh-qv-body');
	var closeBtn = modal.querySelector('.wpfh-qv-close');
	var prevBtn = modal.querySelector('.wpfh-qv-nav--prev');
	var nextBtn = modal.querySelector('.wpfh-qv-nav--next');

	var cache = Object.create(null);
	var productIds = [];
	var currentIndex = -1;
	var lastTrigger = null;

	function collectProductIds() {
		var triggers = document.querySelectorAll('.wpfh-qv-trigger[data-product-id]');
		var seen = Object.create(null);
		var ids = [];
		for (var i = 0; i < triggers.length; i++) {
			var pid = parseInt(triggers[i].getAttribute('data-product-id'), 10);
			if (pid && !seen[pid]) {
				seen[pid] = true;
				ids.push(pid);
			}
		}
		productIds = ids;
	}

	function updateNavButtons() {
		if (!prevBtn || !nextBtn) {
			return;
		}
		var showNav = Boolean(cfg.enableKeyboard) && productIds.length > 1;
		prevBtn.hidden = !showNav;
		nextBtn.hidden = !showNav;
	}

	function openModal(productId, triggerEl) {
		collectProductIds();
		currentIndex = productIds.indexOf(productId);
		if (triggerEl) {
			lastTrigger = triggerEl;
		}
		modal.hidden = false;
		document.body.style.overflow = 'hidden';
		updateNavButtons();
		loadProduct(productId);
		if (closeBtn) {
			closeBtn.focus();
		}
	}

	function closeModal() {
		modal.hidden = true;
		document.body.style.overflow = '';
		if (lastTrigger && typeof lastTrigger.focus === 'function') {
			lastTrigger.focus();
		}
	}

	function navigateProduct(delta) {
		if (!cfg.enableKeyboard || productIds.length < 2 || currentIndex < 0) {
			return;
		}
		currentIndex = (currentIndex + delta + productIds.length) % productIds.length;
		loadProduct(productIds[currentIndex]);
	}

	function loadProduct(productId) {
		if (cache[productId]) {
			renderProduct(cache[productId]);
			return;
		}

		bodyEl.innerHTML = '';
		var loading = document.createElement('div');
		loading.className = 'wpfh-qv-loading';
		loading.textContent = i18n.loading || 'Loading product…';
		bodyEl.appendChild(loading);

		var fd = new FormData();
		fd.append('action', 'wpfh_qv_load_product');
		fd.append('nonce', cfg.nonce || '');
		fd.append('product_id', String(productId));

		fetch(cfg.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: fd
		})
			.then(function (res) {
				return res.json();
			})
			.then(function (json) {
				if (json && json.success && json.data) {
					cache[productId] = json.data;
					renderProduct(json.data);
				} else {
					renderError((json && json.data && json.data.message) || i18n.error || 'Could not load product details.');
				}
			})
			.catch(function () {
				renderError(i18n.error || 'Could not load product details.');
			});
	}

	function renderError(message) {
		bodyEl.innerHTML = '';
		var err = document.createElement('div');
		err.className = 'wpfh-qv-error';
		err.textContent = message;
		bodyEl.appendChild(err);
	}

	function matchVariation(variations, selected) {
		for (var i = 0; i < variations.length; i++) {
			var v = variations[i];
			var attrs = v.attributes || {};
			var keys = Object.keys(selected);
			var matched = true;
			for (var j = 0; j < keys.length; j++) {
				var k = keys[j];
				var req = selected[k];
				var vVal = typeof attrs[k] === 'string' ? attrs[k] : '';
				if (!req) {
					matched = false;
					break;
				}
				if (vVal !== '' && vVal.toLowerCase() !== req.toLowerCase()) {
					matched = false;
					break;
				}
			}
			if (matched) {
				return v;
			}
		}
		return null;
	}

	function renderProduct(data) {
		bodyEl.innerHTML = '';

		var grid = document.createElement('div');
		grid.className = 'wpfh-qv-grid';

		// Media column
		var mediaCol = document.createElement('div');
		mediaCol.className = 'wpfh-qv-media';

		var mainImg = document.createElement('img');
		mainImg.className = 'wpfh-qv-main-img';
		mainImg.src = data.image_url || '';
		mainImg.alt = data.image_alt || data.title || '';
		mediaCol.appendChild(mainImg);

		// Pro Gallery Slider Thumbnails
		if (cfg.enableGallery && Array.isArray(data.gallery) && data.gallery.length > 1) {
			var thumbsWrap = document.createElement('div');
			thumbsWrap.className = 'wpfh-qv-thumbs';
			data.gallery.forEach(function (item, idx) {
				var btn = document.createElement('button');
				btn.type = 'button';
				btn.className = 'wpfh-qv-thumb-btn' + (idx === 0 ? ' is-active' : '');
				btn.setAttribute('aria-label', (data.title || 'Product') + ' ' + String(idx + 1));

				var tImg = document.createElement('img');
				tImg.src = item.thumb || item.url;
				tImg.alt = item.alt || data.title || '';
				btn.appendChild(tImg);

				btn.addEventListener('click', function () {
					mainImg.src = item.url;
					mainImg.alt = item.alt || data.title || '';
					var all = thumbsWrap.querySelectorAll('.wpfh-qv-thumb-btn');
					for (var k = 0; k < all.length; k++) {
						all[k].classList.remove('is-active');
					}
					btn.classList.add('is-active');
				});
				thumbsWrap.appendChild(btn);
			});
			mediaCol.appendChild(thumbsWrap);
		}

		grid.appendChild(mediaCol);

		// Info column
		var infoCol = document.createElement('div');
		infoCol.className = 'wpfh-qv-info';

		var titleEl = document.createElement('h2');
		titleEl.id = 'wpfh-qv-title';
		titleEl.className = 'wpfh-qv-title';
		titleEl.textContent = data.title || '';
		infoCol.appendChild(titleEl);

		var priceEl = document.createElement('div');
		priceEl.className = 'wpfh-qv-price';
		priceEl.innerHTML = data.price_html || '';
		infoCol.appendChild(priceEl);

		var stockEl = null;
		if (data.show_stock) {
			stockEl = document.createElement('span');
			stockEl.className = 'wpfh-qv-stock ' + (data.in_stock ? 'wpfh-qv-stock--in' : 'wpfh-qv-stock--out');
			stockEl.textContent = data.in_stock ? (i18n.inStock || 'In stock') : (i18n.outOfStock || 'Out of stock');
			infoCol.appendChild(stockEl);
		}

		if (data.short_desc) {
			var descEl = document.createElement('div');
			descEl.className = 'wpfh-qv-desc';
			descEl.innerHTML = data.short_desc;
			infoCol.appendChild(descEl);
		}

		var feedbackEl = document.createElement('div');
		feedbackEl.className = 'wpfh-qv-feedback';
		feedbackEl.setAttribute('aria-live', 'polite');

		var selectedAttrs = Object.create(null);
		var activeVariation = null;
		var isVariable = data.type === 'variable' && Array.isArray(data.attributes) && data.attributes.length > 0;
		var addBtn = null;

		// Pro Variation Selector
		if (cfg.enableAjaxCart && isVariable) {
			var varsWrap = document.createElement('div');
			varsWrap.className = 'wpfh-qv-variations';

			data.attributes.forEach(function (attr) {
				var row = document.createElement('div');
				row.className = 'wpfh-qv-attr-row';

				var selId = 'wpfh-qv-attr-' + attr.name;
				var label = document.createElement('label');
				label.setAttribute('for', selId);
				label.textContent = attr.label || attr.name;
				row.appendChild(label);

				var sel = document.createElement('select');
				sel.id = selId;
				sel.name = attr.name;

				var placeholder = document.createElement('option');
				placeholder.value = '';
				placeholder.textContent = i18n.chooseOption || 'Choose an option';
				sel.appendChild(placeholder);

				(attr.options || []).forEach(function (opt) {
					var optEl = document.createElement('option');
					if (typeof opt === 'object' && opt !== null) {
						optEl.value = opt.value || '';
						optEl.textContent = opt.label || opt.value || '';
					} else {
						optEl.value = String(opt);
						optEl.textContent = String(opt);
					}
					sel.appendChild(optEl);
				});

				selectedAttrs[attr.name] = '';
				sel.addEventListener('change', function () {
					selectedAttrs[attr.name] = sel.value;
					activeVariation = matchVariation(data.variations || [], selectedAttrs);
					if (activeVariation) {
						if (activeVariation.price_html) {
							priceEl.innerHTML = activeVariation.price_html;
						}
						if (activeVariation.image_url) {
							mainImg.src = activeVariation.image_url;
						}
						if (stockEl) {
							stockEl.className = 'wpfh-qv-stock ' + (activeVariation.is_in_stock ? 'wpfh-qv-stock--in' : 'wpfh-qv-stock--out');
							stockEl.textContent = activeVariation.is_in_stock ? (i18n.inStock || 'In stock') : (i18n.outOfStock || 'Out of stock');
						}
						if (addBtn) {
							addBtn.disabled = !activeVariation.is_in_stock;
						}
						feedbackEl.textContent = '';
					} else if (addBtn) {
						addBtn.disabled = true;
					}
				});

				row.appendChild(sel);
				varsWrap.appendChild(row);
			});

			infoCol.appendChild(varsWrap);
		}

		// Actions row
		var actions = document.createElement('div');
		actions.className = 'wpfh-qv-actions';

		if (cfg.enableAjaxCart && (data.type === 'simple' || isVariable) && data.in_stock) {
			var qtyInput = document.createElement('input');
			qtyInput.type = 'number';
			qtyInput.min = '1';
			qtyInput.value = '1';
			qtyInput.className = 'wpfh-qv-qty';
			qtyInput.setAttribute('aria-label', i18n.quantityLabel || 'Quantity');
			actions.appendChild(qtyInput);

			addBtn = document.createElement('button');
			addBtn.type = 'button';
			addBtn.className = 'wpfh-qv-btn-primary';
			addBtn.textContent = i18n.addToCart || 'Add to Cart';
			if (isVariable) {
				addBtn.disabled = true;
			}

			addBtn.addEventListener('click', function () {
				if (isVariable && !activeVariation) {
					feedbackEl.className = 'wpfh-qv-feedback wpfh-qv-feedback--err';
					feedbackEl.textContent = i18n.selectVariant || 'Please select all product options.';
					return;
				}
				var qty = Math.max(1, parseInt(qtyInput.value, 10) || 1);
				addBtn.disabled = true;
				addBtn.textContent = i18n.adding || 'Adding…';
				feedbackEl.textContent = '';

				var fd = new FormData();
				fd.append('action', 'wpfh_qv_add_to_cart');
				fd.append('nonce', cfg.nonce || '');
				fd.append('product_id', String(data.id));
				fd.append('quantity', String(qty));
				if (activeVariation && activeVariation.variation_id) {
					fd.append('variation_id', String(activeVariation.variation_id));
					Object.keys(selectedAttrs).forEach(function (k) {
						fd.append('variation[' + k + ']', selectedAttrs[k]);
					});
				}

				fetch(cfg.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					body: fd
				})
					.then(function (r) {
						return r.json();
					})
					.then(function (res) {
						addBtn.disabled = false;
						addBtn.textContent = i18n.addToCart || 'Add to Cart';
						if (res && res.success) {
							feedbackEl.className = 'wpfh-qv-feedback wpfh-qv-feedback--ok';
							feedbackEl.textContent = i18n.addedToCart || 'Added to cart!';
							var cartHref = (res.data && res.data.cart_url) || cfg.cartUrl;
							if (cartHref) {
								var link = document.createElement('a');
								link.href = cartHref;
								link.textContent = i18n.viewCart || 'View Cart';
								feedbackEl.appendChild(link);
							}
							if (window.jQuery) {
								window.jQuery(document.body).trigger('wc_fragment_refresh');
							}
						} else {
							feedbackEl.className = 'wpfh-qv-feedback wpfh-qv-feedback--err';
							feedbackEl.textContent = (res && res.data && res.data.message) || i18n.error || 'Could not add item to cart.';
						}
					})
					.catch(function () {
						addBtn.disabled = false;
						addBtn.textContent = i18n.addToCart || 'Add to Cart';
						feedbackEl.className = 'wpfh-qv-feedback wpfh-qv-feedback--err';
						feedbackEl.textContent = i18n.error || 'Could not add item to cart.';
					});
			});

			actions.appendChild(addBtn);
		} else if (data.add_to_cart) {
			var directAdd = document.createElement('a');
			directAdd.href = data.add_to_cart;
			directAdd.className = 'wpfh-qv-btn-primary';
			directAdd.textContent = i18n.addToCart || 'Add to Cart';
			actions.appendChild(directAdd);
		}

		if (data.permalink) {
			var viewLink = document.createElement('a');
			viewLink.href = data.permalink;
			viewLink.className = actions.childNodes.length ? 'wpfh-qv-btn-secondary' : 'wpfh-qv-btn-primary';
			viewLink.textContent = i18n.viewFull || 'View Full Product';
			actions.appendChild(viewLink);
		}

		infoCol.appendChild(actions);
		infoCol.appendChild(feedbackEl);

		// Meta (SKU & Categories)
		if (data.sku || data.categories) {
			var metaEl = document.createElement('div');
			metaEl.className = 'wpfh-qv-meta';
			if (data.sku) {
				var skuRow = document.createElement('div');
				skuRow.textContent = (i18n.skuLabel || 'SKU:') + ' ' + data.sku;
				metaEl.appendChild(skuRow);
			}
			if (data.categories) {
				var catRow = document.createElement('div');
				catRow.textContent = (i18n.categoriesLabel || 'Categories:') + ' ' + data.categories;
				metaEl.appendChild(catRow);
			}
			infoCol.appendChild(metaEl);
		}

		grid.appendChild(infoCol);
		bodyEl.appendChild(grid);
	}

	// Event delegation for Quick View triggers
	document.addEventListener('click', function (e) {
		var trigger = e.target.closest('.wpfh-qv-trigger[data-product-id]');
		if (!trigger) {
			return;
		}
		e.preventDefault();
		var pid = parseInt(trigger.getAttribute('data-product-id'), 10);
		if (pid) {
			openModal(pid, trigger);
		}
	});

	if (closeBtn) {
		closeBtn.addEventListener('click', closeModal);
	}

	if (prevBtn) {
		prevBtn.addEventListener('click', function () {
			navigateProduct(-1);
		});
	}

	if (nextBtn) {
		nextBtn.addEventListener('click', function () {
			navigateProduct(1);
		});
	}

	modal.addEventListener('click', function (e) {
		if (e.target === modal) {
			closeModal();
		}
	});

	document.addEventListener('keydown', function (e) {
		if (modal.hidden) {
			return;
		}
		if (e.key === 'Escape') {
			closeModal();
		} else if (e.key === 'ArrowLeft') {
			navigateProduct(-1);
		} else if (e.key === 'ArrowRight') {
			navigateProduct(1);
		}
	});
})();
