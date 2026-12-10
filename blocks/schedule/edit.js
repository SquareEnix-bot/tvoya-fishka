import { __ } from '@wordpress/i18n';
import { useBlockProps, RichText } from '@wordpress/block-editor';
import { ScheduleDays } from './days';
import './editor.scss';

export default function Edit({ attributes, setAttributes }) {
	const { eyebrow, title, weekLabel, shareLabel } = attributes;
	const blockProps = useBlockProps({
		className: 'home-schedule',
		id: 'schedule',
	});

	return (
		<section {...blockProps}>
			<div className="container">
				<div className="section-heading home-schedule__heading">
					<div>
						<RichText
							tagName="p"
							className="eyebrow"
							value={eyebrow}
							onChange={(value) => setAttributes({ eyebrow: value })}
							allowedFormats={[]}
						/>
						<RichText
							tagName="h2"
							value={title}
							onChange={(value) => setAttributes({ title: value })}
							allowedFormats={[]}
						/>
						<RichText
							tagName="p"
							className="home-schedule__week"
							value={weekLabel}
							onChange={(value) => setAttributes({ weekLabel: value })}
							allowedFormats={[]}
						/>
					</div>

					<div className="home-schedule__controls">
						<button className="icon-button" type="button" aria-label={__('Попередній тиждень', 'fishka')}>
							<svg className="icon-button__icon" viewBox="0 0 8 15" width="8" height="15" aria-hidden="true" focusable="false">
								<path
									d="M7.25 1.25 1.25 7.5l6 6.25"
									fill="none"
									stroke="currentColor"
									strokeWidth="1.5"
									strokeLinecap="round"
									strokeLinejoin="round"
								/>
							</svg>
						</button>
						<button className="icon-button icon-button--next" type="button" aria-label={__('Наступний тиждень', 'fishka')}>
							<svg className="icon-button__icon" viewBox="0 0 8 15" width="8" height="15" aria-hidden="true" focusable="false">
								<path
									d="M7.25 1.25 1.25 7.5l6 6.25"
									fill="none"
									stroke="currentColor"
									strokeWidth="1.5"
									strokeLinecap="round"
									strokeLinejoin="round"
								/>
							</svg>
						</button>
						<RichText
							tagName="span"
							className="button button--secondary"
							value={shareLabel}
							onChange={(value) => setAttributes({ shareLabel: value })}
							allowedFormats={[]}
						/>
					</div>
				</div>

				<ScheduleDays />
			</div>
		</section>
	);
}
