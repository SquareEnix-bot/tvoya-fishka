import { useBlockProps, RichText, InspectorControls } from '@wordpress/block-editor';
import { PanelBody, TextControl } from '@wordpress/components';
import { PROTOTYPE_STANDING_HOURS } from '../schedule/days';
import './editor.scss';

export default function Edit({ attributes, setAttributes }) {
	const {
		eyebrow,
		title,
		titleAccent,
		addressLabel,
		addressValue,
		hoursLabel,
		hoursValue,
		hoursScheduleLabel,
		contactLabel,
		telegramLabel,
		telegramUrl,
		instagramLabel,
		instagramUrl,
		ctaLabel,
		ctaUrl,
		mapEmbedUrl,
		mapTitle,
	} = attributes;
	const blockProps = useBlockProps({ className: 'home-contacts', id: 'contacts' });

	return (
		<>
			<InspectorControls>
				<PanelBody title="Посилання" initialOpen>
					<TextControl
						label="Telegram URL"
						value={telegramUrl}
						onChange={(v) => setAttributes({ telegramUrl: v })}
					/>
					<TextControl
						label="Instagram URL"
						value={instagramUrl}
						onChange={(v) => setAttributes({ instagramUrl: v })}
					/>
					<TextControl
						label="Google Maps (організація)"
						value={ctaUrl}
						onChange={(v) => setAttributes({ ctaUrl: v })}
					/>
					<TextControl
						label="Embed URL карти"
						value={mapEmbedUrl}
						onChange={(v) => setAttributes({ mapEmbedUrl: v })}
					/>
					<TextControl
						label="Title iframe"
						value={mapTitle}
						onChange={(v) => setAttributes({ mapTitle: v })}
					/>
				</PanelBody>
			</InspectorControls>
			<section {...blockProps}>
				<div className="container home-contacts__grid">
					<div className="home-contacts__content">
						<RichText
							tagName="p"
							className="eyebrow"
							value={eyebrow}
							onChange={(v) => setAttributes({ eyebrow: v })}
							allowedFormats={[]}
						/>
						<h2 className="home-contacts__title">
							<RichText
								tagName="span"
								value={title}
								onChange={(v) => setAttributes({ title: v })}
								allowedFormats={[]}
							/>{' '}
							<RichText
								tagName="span"
								className="accent home-contacts__brand"
								value={titleAccent}
								onChange={(v) => setAttributes({ titleAccent: v })}
								allowedFormats={[]}
							/>
						</h2>

						<ul className="home-contacts__details">
							<li className="home-contacts__card home-contacts__card--1">
								<RichText
									tagName="span"
									value={addressLabel}
									onChange={(v) => setAttributes({ addressLabel: v })}
									allowedFormats={[]}
								/>
								<RichText
									tagName="strong"
									value={addressValue}
									onChange={(v) => setAttributes({ addressValue: v })}
									allowedFormats={[]}
								/>
							</li>
							<li className="home-contacts__card home-contacts__card--2">
								<RichText
									tagName="span"
									value={hoursLabel}
									onChange={(v) => setAttributes({ hoursLabel: v })}
									allowedFormats={[]}
								/>
								<RichText
									tagName="strong"
									value={hoursValue || PROTOTYPE_STANDING_HOURS}
									onChange={(v) => setAttributes({ hoursValue: v })}
									allowedFormats={[]}
								/>
								<RichText
									tagName="a"
									className="home-contacts__hours-link"
									value={hoursScheduleLabel}
									onChange={(v) => setAttributes({ hoursScheduleLabel: v })}
									allowedFormats={[]}
									withoutInteractiveFormatting
								/>
							</li>
							<li className="home-contacts__card home-contacts__card--3">
								<RichText
									tagName="span"
									value={contactLabel}
									onChange={(v) => setAttributes({ contactLabel: v })}
									allowedFormats={[]}
								/>
								<strong className="home-contacts__socials">
									<RichText
										tagName="span"
										value={telegramLabel}
										onChange={(v) => setAttributes({ telegramLabel: v })}
										allowedFormats={[]}
									/>
									<span aria-hidden="true"> · </span>
									<RichText
										tagName="span"
										value={instagramLabel}
										onChange={(v) => setAttributes({ instagramLabel: v })}
										allowedFormats={[]}
									/>
								</strong>
							</li>
						</ul>

						<RichText
							tagName="a"
							className="button button--primary home-contacts__cta"
							value={ctaLabel}
							onChange={(v) => setAttributes({ ctaLabel: v })}
							allowedFormats={[]}
							withoutInteractiveFormatting
						/>
					</div>

					<div className="home-contacts__map-wrap">
						<div className="home-contacts__map">
							<iframe
								title={mapTitle || 'Карта'}
								src={mapEmbedUrl}
								loading="lazy"
								referrerPolicy="no-referrer-when-downgrade"
								allowFullScreen
							/>
						</div>
						<span className="home-contacts__pin" aria-hidden="true" />
					</div>
				</div>
			</section>
		</>
	);
}
