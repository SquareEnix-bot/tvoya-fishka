## fishka theme

Local WordPress theme for «Твоя фішка».

### Setup

```bash
npm install
npm run build
npm run dev
```

Activate the **fishka** theme in WP Admin → Appearance → Themes.

### Pipelines

| Command | What |
|---------|------|
| `npm run dev` | Theme styles (gulp) + blocks (wp-scripts) |
| `npm run build` | Full production build |
| `npm run build:theme` | SCSS / SVG / images |
| `npm run build:blocks` | Gutenberg blocks → `build/` |

### Design system

- **CSS variables** — `scss/helpers/_tokens.scss` (light + `html[data-theme="dark"]`)
- **rem units** — homepage layout/components
- **Theme toggle** — `js/components/theme-switcher.js` + FOUC script in `header.php`

### Homepage blocks (React / Gutenberg)

| Block | Role |
|-------|------|
| `fishka/hero` | Intro |
| `fishka/schedule` | Weekly schedule (prototype data → later Events CPT) |
| `fishka/newcomers` | First-visit steps |
| `fishka/about` | About the club |
| `fishka/contacts` | Location / contact |

`front-page.php` renders these blocks automatically when the front page has no editor content yet. You can also insert them from the **Fishka** category in Gutenberg.
