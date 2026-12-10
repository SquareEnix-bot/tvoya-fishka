# DESIGN — Твоя фішка (redesign guardrails)

Short branch companion. Full principles (Project store): `docs/design-principles.md`.  
Canonical tech context: `TECH.md`. Tokens: `scss/helpers/_tokens.scss`.

## Preserve (mood / brand / patterns)

- **Metaphor:** tabletop desk — paper, ink edges, hard-offset shadows, slight card tilt, dice/notes/polaroids as props.
- **Brand:** red `#d92924`; display **Unbounded** + body **Golos Text**; warm Paper/Ink light; **Warm dusk** dark (not OLED neon).
- **IA jobs:** Hero → Schedule → Newcomers → About → Contacts/map → Footer (order may shift; jobs stay).
- **Panels:** raised surfaces + border + hard `box-shadow` (tabletop panel recipe for chrome/cards).
- **Hover:** lift + larger shadow; neutral cards get **red** shadow; red/yellow accents keep **ink** shadow; primary buttons lift, don’t darken fill.
- **Systems:** `html[data-theme]` light/dark + FOUC-safe toggle; theme-owned styles; native `fishka/*` Gutenberg blocks (not a page builder).
- **A11y anchors:** one `h1` in hero; landmarks; theme `role="switch"`; map iframe `title`.

## Free to change

Art direction strength (photos/illustration), exact tokens/radii/tilts, schedule board layout details, copy, motion richness, dark-theme craft, live events data—**without** dropping paper/ink/red/type or the tabletop idea.

## Redesign test

Remove the logo: does it still feel like a warm Lutsk tabletop club, or a generic template?
