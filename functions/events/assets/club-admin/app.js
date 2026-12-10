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

	var state = {
		view: 'week',
		anchor: startOfLocalDay(new Date()),
		events: [],
		templates: Array.isArray(cfg.templates) ? cfg.templates.slice() : [],
		loading: false,
		error: '',
		notice: '',
		modal: null,
	};

	function t(key) {
		return (cfg.i18n && cfg.i18n[key]) || key;
	}

	function pad(n) {
		return n < 10 ? '0' + n : String(n);
	}

	function startOfLocalDay(d) {
		return new Date(d.getFullYear(), d.getMonth(), d.getDate(), 0, 0, 0, 0);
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
		return d.toLocaleDateString(undefined, { month: 'long', year: 'numeric' });
	}

	function weekLabel(monday) {
		var sunday = addDays(monday, 6);
		var opts = { day: 'numeric', month: 'short' };
		return (
			monday.toLocaleDateString(undefined, opts) +
			' – ' +
			sunday.toLocaleDateString(undefined, Object.assign({}, opts, { year: 'numeric' }))
		);
	}

	function rangeForView() {
		if (state.view === 'month') {
			var first = new Date(state.anchor.getFullYear(), state.anchor.getMonth(), 1);
			var gridStart = mondayOf(first);
			var last = new Date(state.anchor.getFullYear(), state.anchor.getMonth() + 1, 0);
			var gridEnd = addDays(mondayOf(last), 6);
			return { start: ymd(gridStart), end: ymd(gridEnd) };
		}
		var mon = mondayOf(state.anchor);
		return { start: ymd(mon), end: ymd(addDays(mon, 6)) };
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
			return res.json().then(function (data) {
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

	function loadEvents() {
		var range = rangeForView();
		state.loading = true;
		state.error = '';
		render();
		return api('/events?start=' + encodeURIComponent(range.start) + '&end=' + encodeURIComponent(range.end))
			.then(function (data) {
				state.events = (data && data.events) || [];
				state.loading = false;
				render();
			})
			.catch(function (err) {
				state.loading = false;
				state.error = err.message || t('error');
				render();
			});
	}

	function loadTemplates() {
		return api('/templates')
			.then(function (data) {
				state.templates = (data && data.templates) || [];
				render();
			})
			.catch(function () {
				/* keep existing templates list */
			});
	}

	function blankModal(date, hour) {
		var start = new Date(date.getFullYear(), date.getMonth(), date.getDate(), hour, 0, 0, 0);
		var end = new Date(start.getTime() + 2 * 60 * 60 * 1000);
		return {
			mode: 'create',
			id: null,
			template_id: '',
			title: '',
			tag_id: cfg.tags && cfg.tags[0] ? cfg.tags[0].id : 0,
			start_at: toLocalInput(ymd(start) + ' ' + formatTime(start) + ':00'),
			end_at: toLocalInput(ymd(end) + ' ' + formatTime(end) + ':00'),
			status: 'publish',
			capacity: 0,
			seats_taken: 0,
			signup_required: false,
			badge_newcomer: false,
			badge_no_signup: true,
			link_url: '',
			link_label: '',
			status_note: '',
			template_name: '',
		};
	}

	function applyTemplateFields(modal, fields, keepTimes) {
		if (!fields) {
			return modal;
		}
		var next = Object.assign({}, modal);
		if (fields.title) {
			next.title = fields.title;
		}
		if (fields.tag_ids && fields.tag_ids.length) {
			next.tag_id = fields.tag_ids[0];
		} else if (typeof fields.tag_id !== 'undefined') {
			next.tag_id = fields.tag_id;
		}
		if (fields.status) {
			next.status = fields.status;
		}
		next.capacity = fields.capacity || 0;
		next.seats_taken = fields.seats_taken || 0;
		next.signup_required = !!fields.signup_required;
		next.badge_newcomer = !!fields.badge_newcomer;
		next.badge_no_signup = !!fields.badge_no_signup;
		next.link_url = fields.link_url || '';
		next.link_label = fields.link_label || '';
		next.status_note = fields.status_note || '';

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

	function openCreate(date, hour) {
		state.notice = '';
		state.modal = blankModal(date, hour);
		render();
	}

	function openEdit(ev) {
		state.notice = '';
		state.modal = {
			mode: 'edit',
			id: ev.id,
			template_id: '',
			title: ev.title || '',
			tag_id: ev.tags && ev.tags[0] ? ev.tags[0].id : 0,
			start_at: toLocalInput(ev.start_at),
			end_at: toLocalInput(ev.end_at),
			status: ev.status || 'publish',
			capacity: ev.capacity || 0,
			seats_taken: ev.seats_taken || 0,
			signup_required: !!ev.signup_required,
			badge_newcomer: !!ev.badge_newcomer,
			badge_no_signup: !!ev.badge_no_signup,
			link_url: ev.link_url || '',
			link_label: ev.link_label || '',
			status_note: ev.status_note || '',
			template_name: '',
		};
		render();
	}

	function closeModal() {
		state.modal = null;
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

	function readForm(form) {
		return {
			title: form.title.value.trim(),
			tag_ids: form.tag_id.value ? [parseInt(form.tag_id.value, 10)] : [],
			start_at: fromLocalInput(form.start_at.value),
			end_at: fromLocalInput(form.end_at.value),
			status: form.status.value,
			capacity: parseInt(form.capacity.value, 10) || 0,
			seats_taken: parseInt(form.seats_taken.value, 10) || 0,
			signup_required: form.signup_required.checked,
			badge_newcomer: form.badge_newcomer.checked,
			badge_no_signup: form.badge_no_signup.checked,
			link_url: form.link_url.value.trim(),
			link_label: form.link_label.value.trim(),
			status_note: form.status_note.value.trim(),
		};
	}

	function saveModal(form) {
		var body = readForm(form);
		if (!body.title || !body.start_at) {
			state.error = t('error');
			render();
			return;
		}
		state.loading = true;
		state.error = '';
		state.notice = '';
		render();

		var req =
			state.modal.mode === 'edit'
				? api('/events/' + state.modal.id, { method: 'PUT', body: body })
				: api('/events', { method: 'POST', body: body });

		req
			.then(function () {
				state.modal = null;
				return loadEvents();
			})
			.catch(function (err) {
				state.loading = false;
				state.error = err.message || t('error');
				render();
			});
	}

	function saveAsTemplate(form) {
		if (!state.modal) {
			return;
		}
		var name = (form.template_name.value || '').trim();
		if (!name) {
			name = window.prompt(t('templateName'), state.modal.title || '');
			if (!name) {
				return;
			}
		}
		var body = readForm(form);
		state.loading = true;
		state.error = '';
		state.notice = '';
		render();

		api('/templates', {
			method: 'POST',
			body: {
				name: name,
				fields: Object.assign({}, body, {
					duration_minutes: durationMinutes(form.start_at.value, form.end_at.value),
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
					state.modal.template_id = saved.id;
					state.modal.template_name = '';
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
				if (state.modal && state.modal.template_id === id) {
					state.modal.template_id = '';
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

	function deleteModal() {
		if (!state.modal || !state.modal.id) {
			return;
		}
		if (!window.confirm(t('confirmDelete'))) {
			return;
		}
		state.loading = true;
		api('/events/' + state.modal.id, { method: 'DELETE' })
			.then(function () {
				state.modal = null;
				return loadEvents();
			})
			.catch(function (err) {
				state.loading = false;
				state.error = err.message || t('error');
				render();
			});
	}

	function eventTopHeight(ev) {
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
		var span = HOUR_COUNT * 60;
		var topPct = ((clampedStart - gridStart) / span) * 100;
		var heightPct = ((clampedEnd - clampedStart) / span) * 100;
		return { top: topPct + '%', height: Math.max(heightPct, 2.2) + '%' };
	}

	function eventsForDay(day) {
		var key = ymd(day);
		return state.events.filter(function (ev) {
			return String(ev.start_at || '').slice(0, 10) === key;
		});
	}

	function el(tag, attrs, children) {
		var node = document.createElement(tag);
		if (attrs) {
			Object.keys(attrs).forEach(function (k) {
				if (k === 'className') {
					node.className = attrs[k];
				} else if (k === 'text') {
					node.textContent = attrs[k];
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

	function renderToolbar() {
		var label =
			state.view === 'month' ? monthLabel(state.anchor) : weekLabel(mondayOf(state.anchor));

		return el('div', { className: 'fishka-calendar__toolbar' }, [
			el('div', { className: 'fishka-calendar__label', text: label }),
			el('div', { className: 'fishka-calendar__nav' }, [
				el('button', {
					type: 'button',
					className: 'fishka-calendar__btn',
					text: '←',
					'aria-label': t('prev'),
					onClick: function () {
						state.anchor =
							state.view === 'month'
								? new Date(state.anchor.getFullYear(), state.anchor.getMonth() - 1, 1)
								: addDays(state.anchor, -7);
						loadEvents();
					},
				}),
				el('button', {
					type: 'button',
					className: 'fishka-calendar__btn',
					text: t('today'),
					onClick: function () {
						state.anchor = startOfLocalDay(new Date());
						loadEvents();
					},
				}),
				el('button', {
					type: 'button',
					className: 'fishka-calendar__btn',
					text: '→',
					'aria-label': t('next'),
					onClick: function () {
						state.anchor =
							state.view === 'month'
								? new Date(state.anchor.getFullYear(), state.anchor.getMonth() + 1, 1)
								: addDays(state.anchor, 7);
						loadEvents();
					},
				}),
			]),
			el('div', { className: 'fishka-calendar__views' }, [
				el('button', {
					type: 'button',
					className: 'fishka-calendar__btn' + (state.view === 'week' ? ' is-active' : ''),
					text: t('week'),
					onClick: function () {
						state.view = 'week';
						loadEvents();
					},
				}),
				el('button', {
					type: 'button',
					className: 'fishka-calendar__btn' + (state.view === 'month' ? ' is-active' : ''),
					text: t('month'),
					onClick: function () {
						state.view = 'month';
						loadEvents();
					},
				}),
			]),
		]);
	}

	function renderWeek() {
		var monday = mondayOf(state.anchor);
		var todayKey = ymd(startOfLocalDay(new Date()));
		var heads = [el('div', { className: 'fishka-calendar__corner' })];
		var cols = [];

		var hours = el('div', { className: 'fishka-calendar__hours' });
		for (var h = HOUR_START; h < HOUR_END; h++) {
			hours.appendChild(
				el('div', { className: 'fishka-calendar__hour-label', text: pad(h) + ':00' })
			);
		}
		cols.push(hours);

		for (var i = 0; i < 7; i++) {
			(function (dayIndex) {
				var day = addDays(monday, dayIndex);
				var key = ymd(day);
				var isToday = key === todayKey;
				heads.push(
					el('div', { className: 'fishka-calendar__day-head' + (isToday ? ' is-today' : '') }, [
						el('strong', { text: (cfg.weekdays && cfg.weekdays[dayIndex]) || '' }),
						document.createTextNode(String(day.getDate())),
					])
				);

				var col = el('div', {
					className: 'fishka-calendar__day-col' + (isToday ? ' is-today' : ''),
					'data-day': key,
					onClick: function (e) {
						if (e.target.closest('.fishka-calendar__event')) {
							return;
						}
						var rect = col.getBoundingClientRect();
						var y = e.clientY - rect.top;
						var hour = HOUR_START + Math.floor((y / rect.height) * HOUR_COUNT);
						hour = Math.max(HOUR_START, Math.min(HOUR_END - 1, hour));
						openCreate(day, hour);
					},
				});

				eventsForDay(day).forEach(function (ev) {
					var pos = eventTopHeight(ev);
					if (!pos) {
						return;
					}
					var tag = ev.tags && ev.tags[0] ? ev.tags[0].name : '';
					var start = parseMysql(ev.start_at);
					col.appendChild(
						el(
							'button',
							{
								type: 'button',
								className:
									'fishka-calendar__event' + (ev.status === 'draft' ? ' is-draft' : ''),
								style: 'top:' + pos.top + ';height:' + pos.height + ';',
								onClick: function (e) {
									e.stopPropagation();
									openEdit(ev);
								},
							},
							[
								el('span', {
									className: 'fishka-calendar__event-time',
									text: start ? formatTime(start) : '',
								}),
								el('span', { className: 'fishka-calendar__event-title', text: ev.title || '' }),
								tag
									? el('span', { className: 'fishka-calendar__event-tag', text: tag })
									: null,
							]
						)
					);
				});

				cols.push(col);
			})(i);
		}

		var inner = el('div', { className: 'fishka-calendar__week-inner' }, heads.concat(cols));
		return el('div', { className: 'fishka-calendar__week' }, [inner]);
	}

	function renderMonth() {
		var first = new Date(state.anchor.getFullYear(), state.anchor.getMonth(), 1);
		var gridStart = mondayOf(first);
		var todayKey = ymd(startOfLocalDay(new Date()));
		var nodes = [];

		for (var w = 0; w < 7; w++) {
			nodes.push(
				el('div', {
					className: 'fishka-calendar__month-head',
					text: (cfg.weekdays && cfg.weekdays[w]) || '',
				})
			);
		}

		for (var i = 0; i < 42; i++) {
			(function (idx) {
				var day = addDays(gridStart, idx);
				var key = ymd(day);
				var outside = day.getMonth() !== state.anchor.getMonth();
				var dayEvents = eventsForDay(day).slice(0, 3);
				nodes.push(
					el(
						'button',
						{
							type: 'button',
							className:
								'fishka-calendar__month-day' +
								(outside ? ' is-outside' : '') +
								(key === todayKey ? ' is-today' : ''),
							onClick: function () {
								state.view = 'week';
								state.anchor = day;
								loadEvents();
							},
						},
						[
							el('div', { className: 'fishka-calendar__month-num', text: String(day.getDate()) }),
						].concat(
							dayEvents.map(function (ev) {
								return el('span', {
									className: 'fishka-calendar__month-chip',
									text: ev.title || '',
								});
							})
						)
					)
				);
			})(i);
		}

		return el('div', { className: 'fishka-calendar__month' }, nodes);
	}

	function renderModal() {
		if (!state.modal) {
			return null;
		}
		var m = state.modal;
		var tagOptions = [el('option', { value: '0', text: t('noTag') })].concat(
			(cfg.tags || []).map(function (tag) {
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
				saveModal(e.target);
			},
		});

		if (m.mode === 'create') {
			form.appendChild(
				el('div', { className: 'fishka-calendar__template-bar' }, [
					el('div', { className: 'fishka-calendar__row fishka-calendar__row--2' }, [
						el('label', {}, [
							el('span', { text: t('template') }),
							el('select', {
								name: 'template_pick',
								onChange: function (e) {
									var id = e.target.value;
									state.modal.template_id = id;
									if (!id) {
										render();
										return;
									}
									var tpl = state.templates.find(function (row) {
										return row.id === id;
									});
									if (tpl) {
										state.modal = applyTemplateFields(state.modal, tpl.fields, false);
									}
									render();
								},
							}, templateOptions),
						]),
						el('div', { className: 'fishka-calendar__actions', style: 'margin:0;justify-content:flex-start;' }, [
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
						]),
					]),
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
			el('div', { className: 'fishka-calendar__row fishka-calendar__row--2' }, [
				el('label', {}, [
					el('span', { text: t('capacity') }),
					el('input', {
						type: 'number',
						name: 'capacity',
						min: '0',
						step: '1',
						value: String(m.capacity),
					}),
				]),
				el('label', {}, [
					el('span', { text: t('seatsTaken') }),
					el('input', {
						type: 'number',
						name: 'seats_taken',
						min: '0',
						step: '1',
						value: String(m.seats_taken),
					}),
				]),
			])
		);

		form.appendChild(
			el('div', { className: 'fishka-calendar__checks' }, [
				el('label', { className: 'fishka-calendar__check' }, [
					el('input', {
						type: 'checkbox',
						name: 'signup_required',
						checked: m.signup_required,
					}),
					document.createTextNode(t('signupRequired')),
				]),
				el('label', { className: 'fishka-calendar__check' }, [
					el('input', {
						type: 'checkbox',
						name: 'badge_newcomer',
						checked: m.badge_newcomer,
					}),
					document.createTextNode(t('forNewcomers')),
				]),
				el('label', { className: 'fishka-calendar__check' }, [
					el('input', {
						type: 'checkbox',
						name: 'badge_no_signup',
						checked: m.badge_no_signup,
					}),
					document.createTextNode(t('noSignupBadge')),
				]),
			])
		);

		form.appendChild(
			el('div', { className: 'fishka-calendar__row fishka-calendar__row--2' }, [
				el('label', {}, [
					el('span', { text: t('ctaUrl') }),
					el('input', { type: 'url', name: 'link_url', value: m.link_url }),
				]),
				el('label', {}, [
					el('span', { text: t('ctaLabel') }),
					el('input', { type: 'text', name: 'link_label', value: m.link_label }),
				]),
			])
		);

		form.appendChild(
			el('div', { className: 'fishka-calendar__row' }, [
				el('label', {}, [
					el('span', { text: t('placesNote') }),
					el('input', { type: 'text', name: 'status_note', value: m.status_note }),
				]),
			])
		);

		form.appendChild(
			el('div', { className: 'fishka-calendar__template-bar' }, [
				el('div', { className: 'fishka-calendar__row fishka-calendar__row--2' }, [
					el('label', {}, [
						el('span', { text: t('templateName') }),
						el('input', {
							type: 'text',
							name: 'template_name',
							value: m.template_name || '',
							placeholder: t('saveAsTemplate'),
						}),
					]),
					el('div', {
						className: 'fishka-calendar__actions',
						style: 'margin:0;align-items:end;',
					}, [
						el('button', {
							type: 'button',
							className: 'fishka-calendar__btn',
							text: t('saveAsTemplate'),
							onClick: function (e) {
								e.preventDefault();
								saveAsTemplate(form);
							},
						}),
					]),
				]),
			])
		);

		var actions = el('div', { className: 'fishka-calendar__actions' });
		if (m.mode === 'edit') {
			actions.appendChild(
				el('button', {
					type: 'button',
					className: 'fishka-calendar__btn fishka-calendar__btn--danger',
					text: t('delete'),
					onClick: deleteModal,
				})
			);
		}
		actions.appendChild(
			el('button', {
				type: 'button',
				className: 'fishka-calendar__btn',
				text: t('cancel'),
				onClick: closeModal,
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

		return el(
			'div',
			{
				className: 'fishka-calendar__modal-backdrop',
				onClick: function (e) {
					if (e.target === e.currentTarget) {
						closeModal();
					}
				},
			},
			[
				el('div', { className: 'fishka-calendar__modal', role: 'dialog', 'aria-modal': 'true' }, [
					el('h2', { text: m.mode === 'edit' ? t('editEvent') : t('newEvent') }),
					form,
				]),
			]
		);
	}

	function render() {
		root.innerHTML = '';
		root.appendChild(renderToolbar());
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
		root.appendChild(state.view === 'month' ? renderMonth() : renderWeek());
		var modal = renderModal();
		if (modal) {
			root.appendChild(modal);
		}
	}

	render();
	loadEvents();
	loadTemplates();
})();
