import { useBlockProps, RichText } from '@wordpress/block-editor';
import './editor.scss';

const defaultPhotoOne = '/wp-content/themes/tvoya-fishka/img/home/about-cat.jpg';
const defaultPhotoTwo = '/wp-content/themes/tvoya-fishka/img/home/about-table.jpg';

export default function Edit({ attributes, setAttributes }) {
	const {
		eyebrow,
		title,
		text,
		note,
		photoOne,
		photoOneAlt,
		photoTwo,
		photoTwoAlt,
		tags,
	} = attributes;
	const blockProps = useBlockProps({ className: 'home-about', id: 'about' });
	const imageOne = photoOne || defaultPhotoOne;
	const imageTwo = photoTwo || defaultPhotoTwo;

	return (
		<section {...blockProps}>
			<div className="container">
				<div className="home-about__top">
					<div className="home-about__intro">
						<RichText
							tagName="p"
							className="eyebrow"
							value={eyebrow}
							onChange={(v) => setAttributes({ eyebrow: v })}
							allowedFormats={[]}
						/>
						<RichText
							tagName="h2"
							value={title}
							onChange={(v) => setAttributes({ title: v })}
							allowedFormats={[]}
						/>
						<RichText
							tagName="p"
							className="home-about__lead"
							value={text}
							onChange={(v) => setAttributes({ text: v })}
						/>

						<ul className="home-about__tags">
							{tags.map((tag, index) => (
								<li
									key={tag.title}
									className={`home-about__tag home-about__tag--${index + 1}`}
								>
									<strong>{tag.title}</strong>
									<span>{tag.text}</span>
								</li>
							))}
						</ul>
					</div>

					<div className="home-about__desk" aria-label="Атмосфера клубу">
						<figure className="home-about__polaroid home-about__polaroid--one">
							<div className="home-about__frame">
								{imageOne ? (
									<img src={imageOne} alt={photoOneAlt || ''} />
								) : (
									<span className="media-placeholder">Фото 01</span>
								)}
							</div>
						</figure>

						<figure className="home-about__polaroid home-about__polaroid--two">
							<div className="home-about__frame">
								{imageTwo ? (
									<img src={imageTwo} alt={photoTwoAlt || ''} />
								) : (
									<span className="media-placeholder">Фото 02</span>
								)}
							</div>
						</figure>

						<aside className="home-about__note">
							<RichText
								tagName="p"
								value={note}
								onChange={(v) => setAttributes({ note: v })}
							/>
						</aside>

						<span className="home-about__token" aria-hidden="true" />
						<span className="home-about__dice" aria-hidden="true">
							<svg viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg">
								<rect x="3.5" y="3.5" width="33" height="33" rx="4" stroke="currentColor" stroke-width="2.5" />
								<circle cx="12.5" cy="12.5" r="2.6" fill="currentColor" />
								<circle cx="27.5" cy="12.5" r="2.6" fill="currentColor" />
								<circle cx="20" cy="20" r="2.6" fill="currentColor" />
								<circle cx="12.5" cy="27.5" r="2.6" fill="currentColor" />
								<circle cx="27.5" cy="27.5" r="2.6" fill="currentColor" />
							</svg>
						</span>
					</div>
				</div>
			</div>
		</section>
	);
}
