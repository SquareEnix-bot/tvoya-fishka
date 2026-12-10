/**
 * Prototype schedule data (editor mirror).
 * Front PHP source of truth: blocks/schedule/data.php — keep in sync.
 */
export const PROTOTYPE_WEEK_LABEL = '5–11 серпня';
export const PROTOTYPE_STANDING_HOURS = 'Ср і пт з 18:00 · сб–нд з 14:00';

export const PROTOTYPE_DAYS = [
	{
		weekday: 'Середа',
		date: '06.08',
		hours: '18:15–21:00',
		events: [
			{
				time: '18:15',
				tag: 'Ігротека',
				title: 'Відкрита ігротека',
				text: 'Обираємо гру на місці та збираємо компанії.',
				accent: 'Для новачків',
				linkLabel: 'Детальніше →',
				linkUrl: '#',
			},
		],
	},
	{
		weekday: 'П’ятниця',
		date: '08.08',
		hours: '18:00–22:00',
		events: [
			{
				time: '18:30',
				tag: 'MTG',
				title: 'Friday Night Magic',
				text: 'Вечір Magic: The Gathering у клубі.',
				places: 'Є місця',
				linkLabel: 'Записатися →',
				linkUrl: '#',
			},
			{
				time: '18:00',
				tag: 'Ігротека',
				title: 'Вільні столи',
				text: 'Можна приходити зі своєю грою або обрати клубну.',
				accent: 'Без запису',
				linkLabel: 'Детальніше →',
				linkUrl: '#',
			},
		],
	},
	{
		weekday: 'Субота',
		date: '09.08',
		hours: '14:00–21:00',
		events: [
			{
				time: '15:00',
				tag: 'Настілки',
				title: 'Знайомство з новими іграми',
				text: 'Пояснюємо правила й одразу сідаємо грати.',
				accent: 'Для новачків',
				linkLabel: 'Детальніше →',
				linkUrl: '#',
			},
		],
	},
	{
		weekday: 'Неділя',
		date: '10.08',
		hours: '14:00–20:00',
		events: [
			{
				time: '14:00',
				tag: 'Ігротека',
				title: 'Недільна ігротека',
				text: 'Спокійний день для великих і маленьких настільних ігор.',
				accent: 'Без запису',
				linkLabel: 'Детальніше →',
				linkUrl: '#',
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
 * Earliest listed day/event — must match PHP fishka_get_next_event_card().
 */
export function getNextEventCard(days = PROTOTYPE_DAYS) {
	const day = days[0];
	const event = day?.events?.[0];

	if (!day || !event) {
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
			{days.map((day) => (
				<article className="schedule-day" key={`${day.weekday}-${day.date}`}>
					<header className="schedule-day__header">
						<div>
							<p className="schedule-day__weekday">{day.weekday}</p>
							<p className="schedule-day__date">{day.date}</p>
						</div>
						<span className="schedule-day__hours">{day.hours}</span>
					</header>
					<div className="schedule-day__events">
						{day.events.map((event) => (
							<div className="event-card" key={`${day.date}-${event.time}-${event.title}`}>
								<div className="event-card__meta">
									<span className="event-card__time">{event.time}</span>
									<span className="tag">{event.tag}</span>
								</div>
								<h3>{event.title}</h3>
								<p>{event.text}</p>
								<div className="event-card__footer">
									{event.accent ? (
										<span className="tag tag--accent">{event.accent}</span>
									) : null}
									{event.places ? (
										<span className="event-card__places">{event.places}</span>
									) : null}
									<a href={event.linkUrl || '#'}>{event.linkLabel}</a>
								</div>
							</div>
						))}
					</div>
				</article>
			))}
		</div>
	);
}
