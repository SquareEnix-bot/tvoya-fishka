(function () {
	'use strict';

	var cfg = window.fishkaClubAdmin;
	if (!cfg || !cfg.restUrl) {
		return;
	}

	var HOUR_START = 10;
	var HOUR_END = 24;
	var HOUR_COUNT = HOUR_END - HOUR_START;

	var root = document.getElementById('fishka-club-admin-app');
	if (!root) {
		return;
	}

	function pad(n) {
		return n < 10 ? '0' + n : String(n);
	}

	function startOfLocalDay(d) {
		return new Date(d.getFullYear(), d.getMonth(), d.getDate(), 0, 0, 0, 0);
	}

	function parseYmd(value) {
		var m = String(value || '').match(/^(\d{4})-(\d{2})-(\d{2})/);
		if (!m) {
			return startOfLocalDay(new Date());
		}
		return new Date(+m[1], +m[2] - 1, +m[3], 0, 0, 0, 0);
	}

	function startOfMonth(d) {
		return new Date(d.getFullYear(), d.getMonth(), 1, 0, 0, 0, 0);
	}

	var todayDate = parseYmd(cfg.today);
	var fetchSeq = 0;

	var state = {
		screen: 'month', // month | day
		anchor: startOfMonth(todayDate),
		day: null,
		events: [],
		tags: Array.isArray(cfg.tags) ? cfg.tags.slice() : [],
		templates: Array.isArray(cfg.templates) ? cfg.templates.slice() : [],
		loading: false,
		error: '',
		notice: '',
		form: null,
	};

	function t(key) {
		return (cfg.i18n && cfg.i18n[key]) || key;
	}

	function addDays(d, n) {
		var x = new Date(d.getTime());
		x.setDate(x.getDate() + n);
		return x;
	}

	function mondayOf(d) {
		var day = d.getDay();
		var offset = day === 0 ? -6 : 1 - day;
		return startOfLocalDay(addDays(d, offset));
	}

	function ymd(d) {
		return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
	}

	function toLocalInput(mysql) {
		if (!mysql) {
			return '';
		}
		return String(mysql).replace(' ', 'T').slice(0, 16);
	}

	function fromLocalInput(value) {
		if (!value) {
			return '';
		}
		return value.replace('T', ' ') + (value.length === 16 ? ':00' : '');
	}

	function parseMysql(mysql) {
		if (!mysql) {
			return null;
		}
		var m = String(mysql).match(/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})/);
		if (!m) {
			return null;
		}
		return new Date(+m[1], +m[2] - 1, +m[3], +m[4], +m[5], 0, 0);
	}

	function formatTime(d) {
		return pad(d.getHours()) + ':' + pad(d.getMinutes());
	}

	function monthLabel(d) {
		var months = cfg.months || [];
		var name = months[d.getMonth()];
		if (name) {
			return name + ' ' + d.getFullYear();
		}
		try {
			return d.toLocaleDateString(cfg.locale || 'uk', { month: 'long', year: 'numeric' });
		} catch (err) {
			return d.getFullYear() + '-' + pad(d.getMonth() + 1);
		}
	}

	function dayLabel(d) {
		try {
			return d.toLocaleDateString(cfg.locale || 'uk', {
				weekday: 'long',
				day: 'numeric',
				month: 'long',
				year: 'numeric',
			});
		} catch (err) {
			return ymd(d);
		}
	}

	function rangeForScreen() {
		if (state.screen === 'day' && state.day) {
			var key = ymd(state.day);
			return { start: key, end: key };
		}
		var first = new Date(state.anchor.getFullYear(), state.anchor.getMonth(), 1);
		var gridStart = mondayOf(first);
		var last = new Date(state.anchor.getFullYear(), state.anchor.getMonth() + 1, 0);
		var gridEnd = addDays(mondayOf(last), 6);
		return { start: ymd(gridStart), end: ymd(gridEnd) };
	}

	function api(path, options) {
		options = options || {};
		return fetch(cfg.restUrl + path, {
			method: options.method || 'GET',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': cfg.nonce,
			},
			credentials: 'same-origin',
			body: options.body ? JSON.stringify(options.body) : undefined,
		}).then(function (res) {
			return res.text().then(function (text) {
				var data = null;
				if (text) {
					try {
						data = JSON.parse(text);
					} catch (err) {
						throw new Error(t('error'));
					}
				}
				if (!res.ok) {
					var msg =
						(data && data.message) ||
						(data && data.code) ||
						t('error');
					throw new Error(msg);
				}
				return data;
			});
		});
	}

	function field(formEl, name) {
		if (!formEl || !formEl.elements) {
			return null;
		}
		return formEl.elements.namedItem(name);
	}

	function fieldValue(formEl, name) {
		var node = field(formEl, name);
		return node && typeof node.value === 'string' ? node.value : '';
	}

	function fieldChecked(formEl, name) {
		var node = field(formEl, name);
		return !!(node && node.checked);
	}

	function applyPayloadToFormState(body, extras) {
		if (!state.form || !body) {
			return;
		}
		state.form.title = body.title || '';
		state.form.content = typeof body.content === 'string' ? body.content : state.form.content || '';
		state.form.tag_id = body.tag_ids && body.tag_ids.length ? body.tag_ids[0] : 0;
		state.form.start_at = toLocalInput(body.start_at);
		state.form.end_at = toLocalInput(body.end_at);
		state.form.status = body.status || state.form.status || 'publish';
		state.form.badge_newcomer = !!body.badge_newcomer;
		if (extras) {
			if (typeof extras.template_name === 'string') {
				state.form.template_name = extras.template_name;
			}
			if (typeof extras.new_tag_name === 'string') {
				state.form.new_tag_name = extras.new_tag_name;
			}
		}
	}

	function syncFormToState(formEl) {
		if (!state.form || !formEl) {
			return;
		}
		applyPayloadToFormState(readForm(formEl), {
			template_name: fieldValue(formEl, 'template_name'),
			new_tag_name: fieldValue(formEl, 'new_tag_name'),
		});
	}

	function loadEvents() {
		var range = rangeForScreen();
		var seq = ++fetchSeq;
		state.loading = true;
		state.error = '';
		render();
		return api('/events?start=' + encodeURIComponent(range.start) + '&end=' + encodeURIComponent(range.end))
			.then(function (data) {
				if (seq !== fetchSeq) {
					return;
				}
				state.events = (data && data.events) || [];
				state.loading = false;
				render();
			})
			.catch(function (err) {
				if (seq !== fetchSeq) {
					return;
				}
				state.loading = false;
				state.error = err.message || t('error');
				render();
			});
	}

	function goTodayMonth() {
		state.screen = 'month';
		state.day = null;
		state.form = null;
		state.notice = '';
		state.anchor = startOfMonth(parseYmd(cfg.today) || todayDate);
		loadEvents();
	}

	function shiftMonth(delta) {
		state.screen = 'month';
		state.day = null;
		state.form = null;
		state.notice = '';
		state.anchor = new Date(
			state.anchor.getFullYear(),
			state.anchor.getMonth() + delta,
			1,
			0,
			0,
			0,
			0
		);
		loadEvents();
	}

	function shiftDay(delta) {
		if (!state.day) {
			return;
		}
		openDay(addDays(state.day, delta));
	}

	function loadTemplates() {
		return api('/templates')
			.then(function (data) {
				state.templates = (data && data.templates) || [];
				render();
			})
			.catch(function () {});
	}

	function blankForm(date, hour) {
		var start = new Date(date.getFullYear(), date.getMonth(), date.getDate(), hour, 0, 0, 0);
		var end = new Date(start.getTime() + 2 * 60 * 60 * 1000);
		return {
			mode: 'create',
			id: null,
			template_id: '',
			title: '',
			content: '',
			tag_id: state.tags && state.tags[0] ? state.tags[0].id : 0,
			start_at: toLocalInput(ymd(start) + ' ' + formatTime(start) + ':00'),
			end_at: toLocalInput(ymd(end) + ' ' + formatTime(end) + ':00'),
			status: 'publish',
			badge_newcomer: false,
			template_name: '',
			new_tag_name: '',
		};
	}

	function applyTemplateFields(form, fields, keepTimes) {
		if (!fields) {
			return form;
		}
		var next = Object.assign({}, form);
		if (fields.title) {
			next.title = fields.title;
		}
		if (typeof fields.content === 'string') {
			next.content = fields.content;
		}
		if (fields.tag_ids && fields.tag_ids.length) {
			next.tag_id = fields.tag_ids[0];
		} else if (typeof fields.tag_id !== 'undefined') {
			next.tag_id = fields.tag_id;
		}
		if (fields.status) {
			next.status = fields.status;
		}
		next.badge_newcomer = !!fields.badge_newcomer;

		if (!keepTimes && next.start_at) {
			var start = parseMysql(fromLocalInput(next.start_at));
			if (start) {
				var mins = fields.duration_minutes || 120;
				var end = new Date(start.getTime() + mins * 60 * 1000);
				next.end_at = toLocalInput(ymd(end) + ' ' + formatTime(end) + ':00');
			}
		}
		return next;
	}

	function openDay(day) {
		state.screen = 'day';
		state.day = startOfLocalDay(day);
		state.anchor = startOfMonth(day);
		state.form = null;
		state.notice = '';
		loadEvents();
	}

	function backToMonth() {
		state.screen = 'month';
		state.day = null;
		state.form = null;
		state.notice = '';
		if (!(state.anchor instanceof Date) || isNaN(state.anchor.getTime())) {
			state.anchor = startOfMonth(todayDate);
		} else {
			state.anchor = startOfMonth(state.anchor);
		}
		loadEvents();
	}

	function openCreate(hour) {
		if (!state.day) {
			return;
		}
		state.notice = '';
		state.form = blankForm(state.day, hour);
		render();
	}

	function openEdit(ev) {
		state.notice = '';
		state.form = {
			mode: 'edit',
			id: ev.id,
			template_id: '',
			title: ev.title || '',
			content: ev.content || '',
			tag_id: ev.tags && ev.tags[0] ? ev.tags[0].id : 0,
			start_at: toLocalInput(ev.start_at),
			end_at: toLocalInput(ev.end_at),
			status: ev.status || 'publish',
			badge_newcomer: !!ev.badge_newcomer,
			template_name: '',
			new_tag_name: '',
		};
		render();
	}

	function clearForm() {
		state.form = null;
		render();
	}

	function durationMinutes(startLocal, endLocal) {
		var start = parseMysql(fromLocalInput(startLocal));
		var end = parseMysql(fromLocalInput(endLocal));
		if (!start || !end) {
			return 120;
		}
		var mins = Math.round((end.getTime() - start.getTime()) / 60000);
		return mins >= 15 ? mins : 120;
	}

	function readForm(formEl) {
		var tagRaw = fieldValue(formEl, 'tag_id');
		var tagId = parseInt(tagRaw, 10);
		return {
			title: fieldValue(formEl, 'title').trim(),
			content: fieldValue(formEl, 'content'),
			tag_ids: tagId ? [tagId] : [],
			start_at: fromLocalInput(fieldValue(formEl, 'start_at')),
			end_at: fromLocalInput(fieldValue(formEl, 'end_at')),
			status: fieldValue(formEl, 'status') || 'publish',
			badge_newcomer: fieldChecked(formEl, 'badge_newcomer'),
		};
	}

	function createTagFromForm(formEl) {
		syncFormToState(formEl);
		var name = ((state.form && state.form.new_tag_name) || '').trim();
		if (!name) {
			state.error = t('error');
			render();
			return;
		}
		state.loading = true;
		state.error = '';
		state.notice = '';
		render();
		api('/tags', { method: 'POST', body: { name: name } })
			.then(function (tag) {
				state.loading = false;
				if (!tag || !tag.id) {
					state.error = t('error');
					render();
					return;
				}
				var exists = state.tags.some(function (row) {
					return Number(row.id) === Number(tag.id);
				});
				if (!exists) {
					state.tags = state.tags.concat([
						{ id: tag.id, name: tag.name, slug: tag.slug || '' },
					]);
				}
				cfg.tags = state.tags.slice();
				if (state.form) {
					state.form.tag_id = tag.id;
					state.form.new_tag_name = '';
				}
				state.notice = t('tagCreated');
				render();
			})
			.catch(function (err) {
				state.loading = false;
				state.error = err.message || t('error');
				render();
			});
	}

	function saveForm(formEl) {
		if (!state.form) {
			return;
		}
		var body = readForm(formEl);
		applyPayloadToFormState(body, {
			template_name: fieldValue(formEl, 'template_name'),
			new_tag_name: fieldValue(formEl, 'new_tag_name'),
		});
		if (!body.title || !body.start_at) {
			state.error = t('error');
			render();
			return;
		}
		var editing = state.form.mode === 'edit';
		var eventId = state.form.id;
		state.loading = true;
		state.error = '';
		state.notice = '';
		render();

		var req = editing
			? api('/events/' + eventId, { method: 'PUT', body: body })
			: api('/events', { method: 'POST', body: body });

		req
			.then(function () {
				state.form = null;
				state.notice = t('eventSaved');
				return loadEvents();
			})
			.catch(function (err) {
				state.loading = false;
				state.error = err.message || t('error');
				render();
			});
	}

	function saveAsTemplate(formEl) {
		if (!state.form) {
			return;
		}
		var body = readForm(formEl);
		applyPayloadToFormState(body, {
			template_name: fieldValue(formEl, 'template_name'),
			new_tag_name: fieldValue(formEl, 'new_tag_name'),
		});
		var name = fieldValue(formEl, 'template_name').trim();
		if (!name) {
			name = window.prompt(t('templateName'), state.form.title || '');
			if (!name) {
				return;
			}
		}
		var startLocal = fieldValue(formEl, 'start_at');
		var endLocal = fieldValue(formEl, 'end_at');
		state.loading = true;
		state.error = '';
		state.notice = '';
		render();

		api('/templates', {
			method: 'POST',
			body: {
				name: name,
				fields: Object.assign({}, body, {
					duration_minutes: durationMinutes(startLocal, endLocal),
				}),
			},
		})
			.then(function (saved) {
				state.loading = false;
				state.notice = t('templateSaved');
				if (saved && saved.id) {
					var exists = state.templates.some(function (tpl) {
						return tpl.id === saved.id;
					});
					if (exists) {
						state.templates = state.templates.map(function (tpl) {
							return tpl.id === saved.id ? saved : tpl;
						});
					} else {
						state.templates = state.templates.concat([saved]);
					}
					if (state.form) {
						state.form.template_id = saved.id;
						state.form.template_name = '';
					}
				}
				render();
			})
			.catch(function (err) {
				state.loading = false;
				state.error = err.message || t('error');
				render();
			});
	}

	function deleteTemplate(id) {
		if (!id) {
			return;
		}
		if (!window.confirm(t('confirmDeleteTemplate'))) {
			return;
		}
		state.loading = true;
		api('/templates/' + encodeURIComponent(id), { method: 'DELETE' })
			.then(function () {
				state.templates = state.templates.filter(function (tpl) {
					return tpl.id !== id;
				});
				if (state.form && state.form.template_id === id) {
					state.form.template_id = '';
				}
				state.loading = false;
				render();
			})
			.catch(function (err) {
				state.loading = false;
				state.error = err.message || t('error');
				render();
			});
	}

	function deleteForm() {
		if (!state.form || !state.form.id) {
			return;
		}
		if (!window.confirm(t('confirmDelete'))) {
			return;
		}
		state.loading = true;
		state.error = '';
		state.notice = '';
		api('/events/' + state.form.id, { method: 'DELETE' })
			.then(function () {
				state.form = null;
				state.notice = t('eventDeleted');
				return loadEvents();
			})
			.catch(function (err) {
				state.loading = false;
				state.error = err.message || t('error');
				render();
			});
	}

	function eventMinutes(ev) {
		var start = parseMysql(ev.start_at);
		var end = parseMysql(ev.end_at) || (start ? new Date(start.getTime() + 60 * 60 * 1000) : null);
		if (!start || !end) {
			return null;
		}
		var startMin = start.getHours() * 60 + start.getMinutes();
		var endMin = end.getHours() * 60 + end.getMinutes();
		var gridStart = HOUR_START * 60;
		var gridEnd = HOUR_END * 60;
		var clampedStart = Math.max(startMin, gridStart);
		var clampedEnd = Math.min(Math.max(endMin, clampedStart + 30), gridEnd);
		return {
			ev: ev,
			start: start,
			startMin: clampedStart,
			endMin: clampedEnd,
		};
	}

	function eventTopHeight(item) {
		var span = HOUR_COUNT * 60;
		var gridStart = HOUR_START * 60;
		var topPct = ((item.startMin - gridStart) / span) * 100;
		var heightPct = ((item.endMin - item.startMin) / span) * 100;
		return { top: topPct + '%', height: Math.max(heightPct, 2.2) + '%' };
	}

	function eventsForDay(day) {
		var key = ymd(day);
		return state.events.filter(function (ev) {
			return String(ev.start_at || '').slice(0, 10) === key;
		});
	}

	/**
	 * Pack overlapping events into columns so concurrent items sit side-by-side.
	 */
	function layoutDayEvents(day) {
		var items = eventsForDay(day)
			.map(eventMinutes)
			.filter(Boolean)
			.sort(function (a, b) {
				if (a.startMin !== b.startMin) {
					return a.startMin - b.startMin;
				}
				return b.endMin - a.endMin;
			});

		var colEnds = [];
		items.forEach(function (item) {
			var placed = false;
			for (var c = 0; c < colEnds.length; c++) {
				if (colEnds[c] <= item.startMin) {
					item.col = c;
					colEnds[c] = item.endMin;
					placed = true;
					break;
				}
			}
			if (!placed) {
				item.col = colEnds.length;
				colEnds.push(item.endMin);
			}
		});

		items.forEach(function (item) {
			var maxCol = item.col;
			items.forEach(function (other) {
				if (other.startMin < item.endMin && other.endMin > item.startMin) {
					maxCol = Math.max(maxCol, other.col);
				}
			});
			item.cols = maxCol + 1;
		});

		return items;
	}

	function el(tag, attrs, children) {
		var node = document.createElement(tag);
		if (attrs) {
			Object.keys(attrs).forEach(function (k) {
				if (k === 'className') {
					node.className = attrs[k];
				} else if (k === 'text') {
					node.textContent = attrs[k];
				} else if (k === 'html') {
					node.innerHTML = attrs[k];
				} else if (k.indexOf('on') === 0 && typeof attrs[k] === 'function') {
					node.addEventListener(k.slice(2).toLowerCase(), attrs[k]);
				} else if (attrs[k] !== null && attrs[k] !== undefined && attrs[k] !== false) {
					node.setAttribute(k, attrs[k] === true ? '' : String(attrs[k]));
				}
			});
		}
		(children || []).forEach(function (child) {
			if (child == null || child === false) {
				return;
			}
			node.appendChild(typeof child === 'string' ? document.createTextNode(child) : child);
		});
		return node;
	}

	function syncEditorToHidden(area, hidden) {
		if (!area || !hidden) {
			return;
		}
		hidden.value = area.innerHTML === '<br>' ? '' : area.innerHTML;
	}

	function runEditorCommand(command, value) {
		try {
			document.execCommand(command, false, value || null);
		} catch (err) {
			/* constrained editor — ignore unsupported commands */
		}
	}

	function renderRichEditor(initialHtml) {
		var wrap = el('div', { className: 'fishka-calendar__editor' });
		var hidden = el('textarea', {
			name: 'content',
			className: 'fishka-calendar__editor-input',
			tabIndex: '-1',
			'aria-hidden': 'true',
		});
		hidden.value = initialHtml || '';

		var area = el('div', {
			className: 'fishka-calendar__editor-area',
			contenteditable: 'true',
			role: 'textbox',
			'aria-multiline': 'true',
			'aria-label': t('description'),
			html: initialHtml || '',
		});

		function toolbarBtn(label, onClick) {
			return el('button', {
				type: 'button',
				className: 'fishka-calendar__editor-btn',
				text: label,
				onClick: function (e) {
					e.preventDefault();
					area.focus();
					onClick();
					syncEditorToHidden(area, hidden);
				},
			});
		}

		var toolbar = el('div', { className: 'fishka-calendar__editor-toolbar', role: 'toolbar' }, [
			toolbarBtn(t('bold'), function () {
				runEditorCommand('bold');
			}),
			toolbarBtn(t('italic'), function () {
				runEditorCommand('italic');
			}),
			toolbarBtn(t('heading'), function () {
				runEditorCommand('formatBlock', 'h3');
			}),
			toolbarBtn(t('bulletList'), function () {
				runEditorCommand('insertUnorderedList');
			}),
			toolbarBtn(t('numberedList'), function () {
				runEditorCommand('insertOrderedList');
			}),
			toolbarBtn(t('link'), function () {
				var url = window.prompt(t('linkUrl'), 'https://');
				if (!url) {
					return;
				}
				runEditorCommand('createLink', url);
			}),
			toolbarBtn(t('clearFormat'), function () {
				runEditorCommand('removeFormat');
				runEditorCommand('unlink');
			}),
		]);

		area.addEventListener('input', function () {
			syncEditorToHidden(area, hidden);
		});
		area.addEventListener('blur', function () {
			syncEditorToHidden(area, hidden);
		});
		area.addEventListener('paste', function (e) {
			e.preventDefault();
			var text = (e.clipboardData || window.clipboardData).getData('text/plain');
			runEditorCommand('insertText', text);
			syncEditorToHidden(area, hidden);
		});

		wrap.appendChild(toolbar);
		wrap.appendChild(area);
		wrap.appendChild(hidden);
		return wrap;
	}

	function renderMonthToolbar() {
		return el('div', { className: 'fishka-calendar__toolbar' }, [
			el('div', {
				className: 'fishka-calendar__label',
				text: monthLabel(state.anchor),
				'data-cal-month': ymd(state.anchor).slice(0, 7),
			}),
			el('div', { className: 'fishka-calendar__nav' }, [
				el('button', {
					type: 'button',
					className: 'fishka-calendar__btn',
					text: '←',
					'aria-label': t('prev'),
					'data-cal-action': 'month-prev',
				}),
				el('button', {
					type: 'button',
					className: 'fishka-calendar__btn',
					text: t('today'),
					'data-cal-action': 'month-today',
				}),
				el('button', {
					type: 'button',
					className: 'fishka-calendar__btn',
					text: '→',
					'aria-label': t('next'),
					'data-cal-action': 'month-next',
				}),
			]),
		]);
	}

	function renderDayToolbar() {
		return el('div', { className: 'fishka-calendar__toolbar' }, [
			el('div', { className: 'fishka-calendar__label', text: dayLabel(state.day) }),
			el('div', { className: 'fishka-calendar__nav' }, [
				el('button', {
					type: 'button',
					className: 'fishka-calendar__btn',
					text: t('backToMonth'),
					'data-cal-action': 'back-month',
				}),
				el('button', {
					type: 'button',
					className: 'fishka-calendar__btn',
					text: '←',
					'aria-label': t('prev'),
					'data-cal-action': 'day-prev',
				}),
				el('button', {
					type: 'button',
					className: 'fishka-calendar__btn',
					text: '→',
					'aria-label': t('next'),
					'data-cal-action': 'day-next',
				}),
			]),
		]);
	}

	function renderMonth() {
		var first = new Date(state.anchor.getFullYear(), state.anchor.getMonth(), 1);
		var gridStart = mondayOf(first);
		var todayKey = ymd(startOfLocalDay(new Date()));
		var nodes = [];

		for (var w = 0; w < 7; w++) {
			var weekday = (cfg.weekdays && cfg.weekdays[w]) || '';
			var weekdayShort =
				(cfg.weekdaysShort && cfg.weekdaysShort[w]) ||
				(weekday ? weekday.slice(0, 2) : '');
			nodes.push(
				el('div', {
					className: 'fishka-calendar__month-head',
					title: weekday,
					text: weekdayShort || weekday,
				})
			);
		}

		for (var i = 0; i < 42; i++) {
			(function (idx) {
				var day = addDays(gridStart, idx);
				var key = ymd(day);
				var outside = day.getMonth() !== state.anchor.getMonth();
				var allDayEvents = eventsForDay(day);
				var dayEvents = allDayEvents.slice(0, 3);
				var extra = allDayEvents.length - dayEvents.length;
				var children = [
					el('div', { className: 'fishka-calendar__month-num', text: String(day.getDate()) }),
				].concat(
					dayEvents.map(function (ev) {
						return el('span', {
							className: 'fishka-calendar__month-chip',
							text: ev.title || '',
						});
					})
				);
				if (extra > 0) {
					children.push(
						el('span', {
							className: 'fishka-calendar__month-more',
							text: t('moreEvents').replace('%d', String(extra)),
						})
					);
				}
				nodes.push(
					el(
						'button',
						{
							type: 'button',
							className:
								'fishka-calendar__month-day' +
								(outside ? ' is-outside' : '') +
								(key === todayKey ? ' is-today' : '') +
								(allDayEvents.length ? ' has-events' : ''),
							onClick: function () {
								openDay(day);
							},
						},
						children
					)
				);
			})(i);
		}

		return el('div', { className: 'fishka-calendar__month' }, nodes);
	}

	function renderDayHours() {
		var day = state.day;
		var col = el('div', {
			className: 'fishka-calendar__day-col fishka-day__hours-col',
			onClick: function (e) {
				if (e.target.closest('.fishka-calendar__event')) {
					return;
				}
				var rect = col.getBoundingClientRect();
				var y = e.clientY - rect.top;
				var hour = HOUR_START + Math.floor((y / rect.height) * HOUR_COUNT);
				hour = Math.max(HOUR_START, Math.min(HOUR_END - 1, hour));
				openCreate(hour);
			},
		});

		layoutDayEvents(day).forEach(function (item) {
			var pos = eventTopHeight(item);
			var ev = item.ev;
			var tag = ev.tags && ev.tags[0] ? ev.tags[0].name : '';
			var selected = state.form && state.form.mode === 'edit' && Number(state.form.id) === Number(ev.id);
			var gap = 0.35;
			var width = 100 / item.cols;
			var left = item.col * width;
			col.appendChild(
				el(
					'button',
					{
						type: 'button',
						className:
							'fishka-calendar__event' +
							(ev.status === 'draft' ? ' is-draft' : '') +
							(selected ? ' is-selected' : ''),
						style:
							'top:' +
							pos.top +
							';height:' +
							pos.height +
							';left:calc(' +
							left +
							'% + ' +
							gap +
							'rem);width:calc(' +
							width +
							'% - ' +
							gap * 1.5 +
							'rem);',
						onClick: function (e) {
							e.stopPropagation();
							openEdit(ev);
						},
					},
					[
						el('span', {
							className: 'fishka-calendar__event-time',
							text: item.start ? formatTime(item.start) : '',
						}),
						el('span', { className: 'fishka-calendar__event-title', text: ev.title || '' }),
						tag ? el('span', { className: 'fishka-calendar__event-tag', text: tag }) : null,
					]
				)
			);
		});

		var hours = el('div', { className: 'fishka-calendar__hours' });
		for (var h = HOUR_START; h < HOUR_END; h++) {
			hours.appendChild(
				el('div', { className: 'fishka-calendar__hour-label', text: pad(h) + ':00' })
			);
		}

		return el('div', { className: 'fishka-day__hours' }, [
			el('p', { className: 'fishka-day__hours-hint', text: t('clickSlot') }),
			el('div', { className: 'fishka-day__hours-scroll' }, [
				el('div', { className: 'fishka-day__hours-grid' }, [hours, col]),
			]),
		]);
	}

	function renderFormPanel() {
		if (!state.form) {
			return el('div', { className: 'fishka-day__form fishka-day__form--empty' }, [
				el('h2', { text: t('schedule') }),
				el('p', { text: t('pickEvent') }),
			]);
		}

		var m = state.form;
		var tagOptions = [el('option', { value: '0', text: t('noTag') })].concat(
			state.tags.map(function (tag) {
				return el('option', {
					value: String(tag.id),
					text: tag.name,
					selected: Number(m.tag_id) === Number(tag.id),
				});
			})
		);

		var templateOptions = [el('option', { value: '', text: t('noTemplate') })].concat(
			state.templates.map(function (tpl) {
				return el('option', {
					value: String(tpl.id),
					text: tpl.name,
					selected: m.template_id === tpl.id,
				});
			})
		);

		var form = el('form', {
			className: 'fishka-calendar__form',
			onSubmit: function (e) {
				e.preventDefault();
				saveForm(e.target);
			},
		});

		if (m.mode === 'create') {
			form.appendChild(
				el('div', { className: 'fishka-calendar__template-bar' }, [
					el('div', { className: 'fishka-calendar__row' }, [
						el('label', {}, [
							el('span', { text: t('template') }),
							el('select', {
								name: 'template_pick',
								onChange: function (e) {
									var id = e.target.value;
									state.form.template_id = id;
									if (!id) {
										render();
										return;
									}
									var tpl = state.templates.find(function (row) {
										return row.id === id;
									});
									if (tpl) {
										state.form = applyTemplateFields(state.form, tpl.fields, false);
									}
									render();
								},
							}, templateOptions),
						]),
					]),
					m.template_id
						? el('button', {
								type: 'button',
								className: 'fishka-calendar__btn fishka-calendar__btn--danger',
								text: t('deleteTemplate'),
								onClick: function () {
									deleteTemplate(m.template_id);
								},
						  })
						: null,
				])
			);
		}

		form.appendChild(
			el('div', { className: 'fishka-calendar__row' }, [
				el('label', {}, [
					el('span', { text: t('title') }),
					el('input', { type: 'text', name: 'title', required: true, value: m.title }),
				]),
			])
		);

		form.appendChild(
			el('div', { className: 'fishka-calendar__row' }, [
				el('span', { text: t('description') }),
				renderRichEditor(m.content || ''),
			])
		);

		form.appendChild(
			el('div', { className: 'fishka-calendar__row fishka-calendar__row--2' }, [
				el('label', {}, [
					el('span', { text: t('tag') }),
					el('select', { name: 'tag_id' }, tagOptions),
				]),
				el('label', {}, [
					el('span', { text: t('status') }),
					el('select', { name: 'status' }, [
						el('option', {
							value: 'publish',
							text: t('publish'),
							selected: m.status === 'publish',
						}),
						el('option', {
							value: 'draft',
							text: t('draft'),
							selected: m.status === 'draft',
						}),
					]),
				]),
			])
		);

		form.appendChild(
			el('div', { className: 'fishka-calendar__row fishka-calendar__tag-create' }, [
				el('label', { className: 'fishka-calendar__tag-create-field' }, [
					el('span', { text: t('newTag') }),
					el('input', {
						type: 'text',
						name: 'new_tag_name',
						value: m.new_tag_name || '',
						placeholder: t('newTag'),
						autocomplete: 'off',
					}),
				]),
				el('button', {
					type: 'button',
					className: 'fishka-calendar__btn fishka-calendar__tag-create-btn',
					text: t('createTag'),
					onClick: function (e) {
						e.preventDefault();
						createTagFromForm(form);
					},
				}),
			])
		);

		form.appendChild(
			el('div', { className: 'fishka-calendar__row fishka-calendar__row--2' }, [
				el('label', {}, [
					el('span', { text: t('start') }),
					el('input', {
						type: 'datetime-local',
						name: 'start_at',
						required: true,
						value: m.start_at,
					}),
				]),
				el('label', {}, [
					el('span', { text: t('end') }),
					el('input', { type: 'datetime-local', name: 'end_at', value: m.end_at }),
				]),
			])
		);

		form.appendChild(
			el('div', { className: 'fishka-calendar__checks' }, [
				el('label', { className: 'fishka-calendar__check' }, [
					el('input', {
						type: 'checkbox',
						name: 'badge_newcomer',
						checked: m.badge_newcomer,
					}),
					document.createTextNode(t('forNewcomers')),
				]),
			])
		);

		form.appendChild(
			el('div', { className: 'fishka-calendar__template-bar' }, [
				el('div', { className: 'fishka-calendar__row' }, [
					el('label', {}, [
						el('span', { text: t('templateName') }),
						el('input', {
							type: 'text',
							name: 'template_name',
							value: m.template_name || '',
							placeholder: t('saveAsTemplate'),
						}),
					]),
				]),
				el('button', {
					type: 'button',
					className: 'fishka-calendar__btn',
					text: t('saveAsTemplate'),
					onClick: function (e) {
						e.preventDefault();
						saveAsTemplate(form);
					},
				}),
			])
		);

		var actions = el('div', { className: 'fishka-calendar__actions' });
		if (m.mode === 'edit') {
			actions.appendChild(
				el('button', {
					type: 'button',
					className: 'fishka-calendar__btn fishka-calendar__btn--danger',
					text: t('delete'),
					onClick: deleteForm,
				})
			);
		}
		actions.appendChild(
			el('button', {
				type: 'button',
				className: 'fishka-calendar__btn',
				text: t('cancel'),
				onClick: clearForm,
			})
		);
		actions.appendChild(
			el('button', {
				type: 'submit',
				className: 'fishka-calendar__btn fishka-calendar__btn--primary',
				text: t('save'),
			})
		);
		form.appendChild(actions);

		return el('div', { className: 'fishka-day__form' }, [
			el('h2', { text: m.mode === 'edit' ? t('editEvent') : t('newEvent') }),
			form,
		]);
	}

	function renderDayWorkspace() {
		return el('div', { className: 'fishka-day' }, [renderDayHours(), renderFormPanel()]);
	}

	function render() {
		root.innerHTML = '';
		root.appendChild(state.screen === 'day' ? renderDayToolbar() : renderMonthToolbar());
		var statusText = state.error || state.notice || (state.loading ? t('loading') : '');
		root.appendChild(
			el('div', {
				className:
					'fishka-calendar__status' +
					(state.error ? ' is-error' : '') +
					(state.notice && !state.error ? ' is-ok' : ''),
				text: statusText,
			})
		);
		root.appendChild(state.screen === 'day' ? renderDayWorkspace() : renderMonth());
	}

	root.addEventListener('click', function (e) {
		var btn = e.target.closest('[data-cal-action]');
		if (!btn || !root.contains(btn)) {
			return;
		}
		e.preventDefault();
		e.stopPropagation();
		var action = btn.getAttribute('data-cal-action');
		if (action === 'month-prev') {
			shiftMonth(-1);
		} else if (action === 'month-next') {
			shiftMonth(1);
		} else if (action === 'month-today') {
			goTodayMonth();
		} else if (action === 'back-month') {
			backToMonth();
		} else if (action === 'day-prev') {
			shiftDay(-1);
		} else if (action === 'day-next') {
			shiftDay(1);
		}
	});

	render();
	loadEvents();
	loadTemplates();
})();
