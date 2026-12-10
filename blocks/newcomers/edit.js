import { useBlockProps, RichText } from '@wordpress/block-editor';
import './editor.scss';

export default function Edit({ attributes, setAttributes }) {
	const { eyebrow, title, text, steps } = attributes;
	const blockProps = useBlockProps({ className: 'home-newcomers' });

	const updateStep = (index, key, value) => {
		const next = steps.map((step, i) => (i === index ? { ...step, [key]: value } : step));
		setAttributes({ steps: next });
	};

	return (
		<section {...blockProps}>
			<div className="container">
				<div className="section-heading">
					<div>
						<RichText tagName="p" className="eyebrow" value={eyebrow} onChange={(v) => setAttributes({ eyebrow: v })} allowedFormats={[]} />
						<RichText tagName="h2" value={title} onChange={(v) => setAttributes({ title: v })} allowedFormats={[]} />
					</div>
					<RichText tagName="p" className="section-heading__text" value={text} onChange={(v) => setAttributes({ text: v })} />
				</div>

				<ol className="steps-grid">
					{steps.map((step, index) => (
						<li key={step.number} className={`step-card${step.accent ? ' step-card--accent' : ''}`}>
							<span className="step-card__number">{step.number}</span>
							<RichText tagName="h3" value={step.title} onChange={(v) => updateStep(index, 'title', v)} allowedFormats={[]} />
							<RichText tagName="p" value={step.text} onChange={(v) => updateStep(index, 'text', v)} />
						</li>
					))}
				</ol>
			</div>
		</section>
	);
}
