import { __ } from '@wordpress/i18n';
import { useBlockProps, RichText, InspectorControls } from '@wordpress/block-editor';
import { PanelBody, TextControl } from '@wordpress/components';
import { getNextEventCard } from '../schedule/days';
import './editor.scss';

export default function Edit({ attributes, setAttributes }) {
	const {
		brandLabel,
		title,
		titleAccent,
		text,
		primaryLabel,
		primaryUrl,
		secondaryLabel,
		secondaryUrl,
		visualLabel,
		visualImage,
	} = attributes;

	const nextEvent = getNextEventCard();
	const blockProps = useBlockProps({ className: 'home-hero' });

	return (
		<>
			<InspectorControls>
				<PanelBody title={__('CTA links', 'fishka')} initialOpen={false}>
					<TextControl
						label={__('Primary URL', 'fishka')}
						value={primaryUrl}
						onChange={(value) => setAttributes({ primaryUrl: value })}
					/>
					<TextControl
						label={__('Secondary URL', 'fishka')}
						value={secondaryUrl}
						onChange={(value) => setAttributes({ secondaryUrl: value })}
					/>
				</PanelBody>
			</InspectorControls>

			<section {...blockProps}>
				<div className="container home-hero__grid">
					<div className="home-hero__content">
						<RichText
							tagName="p"
							className="home-hero__brand"
							value={brandLabel}
							onChange={(value) => setAttributes({ brandLabel: value })}
							placeholder={__('Brand…', 'fishka')}
							allowedFormats={[]}
						/>
						<h1>
							<RichText
								tagName="span"
								value={title}
								onChange={(value) => setAttributes({ title: value })}
								placeholder={__('Title…', 'fishka')}
								allowedFormats={[]}
							/>{' '}
							<RichText
								tagName="span"
								className="accent"
								value={titleAccent}
								onChange={(value) => setAttributes({ titleAccent: value })}
								placeholder={__('Accent…', 'fishka')}
								allowedFormats={[]}
							/>
						</h1>
						<RichText
							tagName="p"
							className="home-hero__text"
							value={text}
							onChange={(value) => setAttributes({ text: value })}
							placeholder={__('Intro text…', 'fishka')}
						/>

						<div className="home-hero__actions">
							<RichText
								tagName="a"
								className="button button--primary"
								value={primaryLabel}
								onChange={(value) => setAttributes({ primaryLabel: value })}
								allowedFormats={[]}
								withoutInteractiveFormatting
							/>
							<RichText
								tagName="a"
								className="button button--secondary"
								value={secondaryLabel}
								onChange={(value) => setAttributes({ secondaryLabel: value })}
								allowedFormats={[]}
								withoutInteractiveFormatting
							/>
						</div>
					</div>

					<div className="home-hero__visual">
						<figure className="home-hero__media">
							{visualImage ? (
								<img src={visualImage} alt={visualLabel || ''} />
							) : (
								<span className="media-placeholder home-hero__media-fallback">
									<RichText
										tagName="span"
										value={visualLabel}
										onChange={(value) => setAttributes({ visualLabel: value })}
										allowedFormats={[]}
									/>
								</span>
							)}
						</figure>
						<aside className="home-hero__next-event" aria-label={nextEvent.label}>
							<span className="home-hero__next-event-label">{nextEvent.label}</span>
							<div className="home-hero__next-event-main">
								<span className="home-hero__next-event-day">{nextEvent.day}</span>
								<div className="home-hero__next-event-meta">
									<span className="home-hero__next-event-month">{nextEvent.month}</span>
									<span className="home-hero__next-event-time">{nextEvent.time}</span>
								</div>
							</div>
							<strong className="home-hero__next-event-title">{nextEvent.title}</strong>
						</aside>
						<span className="home-hero__dice" aria-hidden="true">
							<svg viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg">
								<rect x="3.5" y="3.5" width="33" height="33" rx="4" stroke="currentColor" strokeWidth="2.5" />
								<circle cx="12.5" cy="12.5" r="2.6" fill="currentColor" />
								<circle cx="27.5" cy="12.5" r="2.6" fill="currentColor" />
								<circle cx="20" cy="20" r="2.6" fill="currentColor" />
								<circle cx="12.5" cy="27.5" r="2.6" fill="currentColor" />
								<circle cx="27.5" cy="27.5" r="2.6" fill="currentColor" />
							</svg>
						</span>
					</div>
				</div>
			</section>
		</>
	);
}
