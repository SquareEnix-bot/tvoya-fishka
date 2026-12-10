# Fishka blocks

Each folder under `blocks/` is a native Gutenberg block (React editor + save).

```
blocks/<name>/
  block.json
  index.js
  edit.js
  save.js
  style.scss      # optional; shared visuals live in theme SCSS
  editor.scss
build/<name>/     # compiled by wp-scripts
```

Homepage blocks: `hero`, `schedule`, `newcomers`, `about`, `contacts`.

```bash
npm run dev:blocks
# or
npm run build:blocks
```

Visual design (rem + CSS variables) is in `scss/helpers/_tokens.scss` and `scss/pages/_home.scss`.
