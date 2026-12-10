# Технічна ідея сайту «Твоя фішка»

Документ фіксує **як побудований сайт** і **яку дизайн-логіку** він зараз несе. Це не брендбук і не ТЗ на редизайн — орієнтир для розробки й наступних ітерацій UI.

---

## 1. Продукт і контекст

- **Що:** лендинг / головна клубу настільних ігор у Луцьку.
- **Платформа:** WordPress (Local: `tvoya-fishka.local`).
- **Тема:** кастомна `fishka` (цей репозиторій теми).
- **Ціль сторінки:** швидко зрозуміти «куди йти / коли / чи можна новачку», плюс контакти й атмосфера клубу.

Секції головної (зверху вниз):

1. Hero  
2. Розклад тижня  
3. «Вперше у клубі?» (кроки)  
4. Про клуб  
5. Контакти + карта  
6. Футер  

---

## 2. Архітектурна ідея

### 2.1. WordPress + Gutenberg blocks, не page-builder

Головна збирається з **нативних блоків** (`fishka/*`), а не з Elementor/конструктора.

| Блок | Namespace | Роль |
|------|-----------|------|
| Hero | `fishka/hero` | H1, CTA, візуал, «найближча зустріч» |
| Schedule | `fishka/schedule` | тиждень / дні / події (зараз prototype data) |
| Newcomers | `fishka/newcomers` | 4 кроки для новачків |
| About | `fishka/about` | текст + polaroid-колаж + стікер-нотатка |
| Contacts | `fishka/contacts` | адреса, соцмережі, Google Maps embed |

**Dynamic blocks** (`save: null` / `render.php`): розмітка рендериться на сервері з атрибутів. Редактор — React (`edit.js`), фронт — PHP.

`front-page.php`: якщо в контенті сторінки вже є блоки — показує їх; інакше підставляє дефолтний набір `do_blocks(...)`.

### 2.2. Тема володіє дизайном

- Стилі головної й chrome (header/footer) — у темі: `scss/pages/_home.scss`, `_home-dark.scss`.
- Gutenberg core styles на фронті вимкнені (`wp-block-library` dequeue) — типографіка/layout під контролем теми.
- Editor підключений до тієї ж дизайн-системи (`editor-styles` + `styles.min.css` / `editor.min.css`).

### 2.3. Збірка

```
npm run build:theme   → gulp: SCSS → css/styles.min.css (+ editor, SVG, images)
npm run build:blocks  → wp-scripts: blocks/ → build/
npm run build         → обидва
npm run dev           → watch theme + blocks
```

JS на фронті мінімальний і точковий:

- `theme-switcher.js` — light/dark + `localStorage`
- `navigation.js` — моб-меню (dice toggle, outside click, Escape), sticky header hide/show

FOUC-захист теми: інлайн-скрипт у `header.php` виставляє `html[data-theme]` до CSS.

---

## 3. Дизайн-система (поточна)

### 3.1. Напрям: Tabletop Desk / Paper & Ink

Візуальна метафора — **стіл клубу**: папір, жорсткі тіні, легкий tilt карток, фішки/кості як декор.

| Шар | Рішення |
|-----|---------|
| Шрифти | **Unbounded** (заголовки) + **Golos Text** (UI/текст) |
| Акцент | червоний `#d92924` (бренд-фішка) |
| Світла тема | теплий папір `#f7f5f2`, білі raised-панелі, ink `#111` |
| Темна тема | **Warm dusk** (espresso, не OLED): bg `#1c1916`, text `#f3ebe3` |
| Обводки / hard-shadow | токен `--color-ink` (у світлій = text; у темній приглушений `#8f877c`, щоб не було «білого неону») |

Картки секцій, хедер і футер — **білі/raised панелі з бордером + offset box-shadow** (один і той самий «стільниковий» прийом).

### 3.2. Токени

Джерело правди: `scss/helpers/_tokens.scss`  
Каталог палітр (коментарі): `scss/helpers/_palettes.scss`

Ключові змінні: `--color-bg`, `--color-surface*`, `--color-text`, `--color-muted`, `--color-line`, `--color-ink`, `--color-red*`, `--gutter`, `--header-h`, `--ease-fast`.

Перемикання: `html[data-theme="light"|"dark"]`.

### 3.3. Layout

- Контейнер: `.container` + `--gutter` (`10vw` desktop → `5vw` tablet → `1.125rem` phone).
- Розклад на адаптив: **CSS columns** (Pinterest-like), без вирівнювання по висоті рядка: 4 / 2 / 1 колонки.
- Моб-меню ≤ `56.25rem`: кнопка-кістка (той самий dice SVG, що в hero), dropdown-панель, backdrop, закриття outside / Escape / по лінку.

### 3.4. Hover-правила (tabletop)

- Білі/нейтральні картки → тінь на hover **червона**.
- Червоні/жовті акценти (accent step, note, tag--3) → тінь лишається **ink** (не червона на червоному/жовтому).
- Primary button: без затемнення fill на hover (лише lift / shadow).

---

## 4. Семантика й a11y (орієнтири)

- Landmarks: `header` / `main` / `footer`, два `nav` з `aria-label`.
- Один `h1` у hero; секції — `h2`, події/кроки — `h3`.
- День розкладу = `<article class="schedule-day">`, подія всередині = `<div class="event-card">` (без nested article).
- Лого: `aria-label` на лінку, `alt=""` на img.
- Карта: `iframe` з `title`.
- Theme switch: `role="switch"` + `aria-checked`.

Контентні заглушки (поки немає CPT/сторінок): `href="#"` у подіях і legal-лінках; кнопки тижня/share у розкладі — UI без бекенд-логіки.

---

## 5. Дані (зараз vs далі)

**Зараз:** прототипні масиви в `blocks/schedule/render.php` (і дзеркально в editor).

**Задумано далі:**

- Events CPT / календар → живий розклад
- Реальні URL подій замість `#`
- Опційно ACF/block attributes для копірайту з адмінки (частина вже через attributes)

Контакти / карта / Telegram / Instagram — уже зашиті як атрибути блоків із дефолтами.

---

## 6. Структура ключових файлів

```
themes/tvoya-fishka/
  front-page.php          # збірка головної
  header.php / footer.php # chrome + panels
  blocks/{hero,schedule,newcomers,about,contacts}/
  build/                  # зібрані блоки
  scss/helpers/_tokens.scss
  scss/pages/_home.scss
  scss/pages/_home-dark.scss
  js/components/theme-switcher.js
  js/components/navigation.js
  css/styles.min.css
```

---

## 7. Обмеження поточного рішення (чесно)

Що вже добре тримає продукт:

- зрозуміла інформаційна архітектура головної;
- єдина система «панель + hard shadow»;
- світла тема виглядає цілісно.

Де слабке місце (і чому може здаватись «так собі»):

- візуал здебільшого **системний UI**, а не сильний art direction з фото/атмосферою;
- темна тема довго була «інверсією» light → Warm dusk пом’якшив, але це все ще той самий каркас;
- розклад і частина CTA — прототип без живої логіки;
- унікальність бренду залежить від фото/ілюстрацій і наступного дизайн-проходу більше, ніж від ще одного CSS-токена.

Якщо планується редизайн: краще спочатку зафіксувати **новий art direction** (Figma / референси), потім перенести в токени й блоки — не генерувати «весь сайт з нуля» поверх цієї структури.

---

## 8. Команди на щодень

```bash
npm install
npm run build        # theme + blocks
npm run dev          # watch
npm run build:theme  # лише SCSS/assets
npm run build:blocks # лише Gutenberg
```

Сайт: `http://tvoya-fishka.local/`
