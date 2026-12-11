/**
 * Editor preview helpers for the schedule block.
 * Front source of truth: CPT Події via blocks/schedule/data.php.
 * Keep PROTOTYPE_* only as a static skeleton so the editor does not drift into a second seed.
 */
export const PROTOTYPE_WEEK_LABEL = 'Розклад на сайті';
export const PROTOTYPE_STANDING_HOURS = 'Ср і пт з 18:00 · сб–нд з 14:00';

/** Static empty-ish skeleton — live week is rendered on the front from Події. */
export const PROTOTYPE_DAYS = [
	{
		weekday: '—',
		date: '',
		hours: '',
		events: [
			{
				time: '',
				tag: 'Події',
				title: 'Розклад на сайті береться з Події',
				text: 'Додайте або відредагуйте записи в адмінці WordPress → Події.',
			},
		],
	},
];

const UK_MONTH_GENITIVE = {
	'01': 'січня',
	'02': 'лютого',
	'03': 'березня',
	'04': 'квітня',
	'05': 'травня',
	'06': 'червня',
	'07': 'липня',
	'08': 'серпня',
	'09': 'вересня',
	10: 'жовтня',
	11: 'листопада',
	12: 'грудня',
};

/**
 * Hero editor contract — prefers first provided day/event; front PHP uses CPT next-upcoming.
 */
export function getNextEventCard(days = PROTOTYPE_DAYS) {
	const day = days[0];
	const event = day?.events?.[0];

	if (!day || !event || !event.title) {
		return {
			label: 'Найближча зустріч',
			day: '',
			month: '',
			time: '',
			title: '',
		};
	}

	const [dayNum = '', monthNum = ''] = String(day.date).split('.');
	const monthKey = monthNum.padStart(2, '0');
	const month = UK_MONTH_GENITIVE[monthKey] || UK_MONTH_GENITIVE[Number(monthNum)] || '';
	const weekday = String(day.weekday || '').toLocaleLowerCase('uk-UA');

	return {
		label: 'Найближча зустріч',
		day: dayNum.padStart(2, '0'),
		month: [month, weekday].filter(Boolean).join(' / '),
		time: event.time || '',
		title: event.title || '',
	};
}

export function ScheduleDays({ days = PROTOTYPE_DAYS }) {
	return (
		<div className="schedule-grid">
			<p className="home-schedule__editor-note" style={{ marginBottom: '1rem', opacity: 0.75 }}>
				Розклад на сайті береться з Події
			</p>
			{days.map((day) => (
				<article className="schedule-day" key={`${day.weekday}-${day.date}-${day.events?.[0]?.title || 'empty'}`}>
					<header className="schedule-day__header">
						<div>
							<p className="schedule-day__weekday">{day.weekday}</p>
							<p className="schedule-day__date">{day.date}</p>
						</div>
						<span className="schedule-day__hours">{day.hours}</span>
					</header>
					<div className="schedule-day__events">
						{day.events.map((event) => {
							const hasDetails = Boolean(
								String(event.content || event.text || '')
									.replace(/<[^>]*>/g, ' ')
									.trim()
							);

							return (
								<div
									className={`event-card${hasDetails ? ' event-card--has-details' : ''}`}
									key={`${day.date}-${event.time}-${event.title}`}
								>
									<div className="event-card__meta">
										<span className="event-card__time">{event.time}</span>
										{String(event.tag || '').trim() ? (
											<span className="tag">{event.tag}</span>
										) : null}
									</div>
									<h3>{event.title}</h3>
									{String(event.accent || '').trim() || hasDetails ? (
										<div className="event-card__footer">
											{String(event.accent || '').trim() ? (
												<span className="tag tag--accent">{event.accent}</span>
											) : null}
											{hasDetails ? (
												<button type="button" className="button button--secondary event-card__details">
													Деталі
												</button>
											) : null}
										</div>
									) : null}
								</div>
							);
						})}
					</div>
				</article>
			))}
		</div>
	);
}
