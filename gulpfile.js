/*
|--------------------------------------------------------------------------
| Project setup / requirements
|--------------------------------------------------------------------------
| 1. Node.js 20+
| 2. npm install
| 3. Optional .env file in project root (TINYPNG_API for image compression)
| 4. npm run dev (main workflow)
|
| NOTE:
| This gulpfile works directly inside a WordPress theme folder.
| Build results are written back into the theme itself.
|
| FTP deploy is disabled (local theme). Leave it off until needed.
|
| Gutenberg blocks use a separate pipeline: @wordpress/scripts
| (see npm run dev:blocks / build:blocks). Gulp does not build blocks.
|--------------------------------------------------------------------------
*/

require('dotenv').config();

const {src, dest, parallel, watch} = require('gulp');
const {Transform} = require('stream');

/* ==========================================================================
Dependencies
========================================================================== */
const
    /* CSS */
    sourcemaps = require('gulp-sourcemaps'),
    gulpSass = require('gulp-sass')(require('sass')),
    postcss = require('gulp-postcss'),
    autoprefixer = require('autoprefixer'),
    cleanCSS = require('gulp-clean-css'),
    sortMediaQueries = require('postcss-sort-media-queries'),

    /* Common */
    rename = require('gulp-rename'),
    path = require('path'),

    /* Images */
    newer = require('gulp-newer'),
    tinypng = require('gulp-tinypng'),

    /* SVG */
    svgstore = require('gulp-svgstore'),
    svgo = require('gulp-svgo');

function logFile(message, extensions = null) {
    return new Transform({
        objectMode: true,
        transform(file, encoding, callback) {
            if (!extensions || extensions.includes(path.extname(file.path))) {
                console.log(`${message}: ${path.relative(__dirname, file.path)}`);
            }

            callback(null, file);
        },
    });
}

/* ==========================================================================
Paths & folders
========================================================================== */
const
    /* Local theme folders */
    cssFolder = 'css/',
    scssFolder = 'scss/',
    imgFolder = 'img/',

    /* SVG */
    svgSrcFolder = `${imgFolder}svg/src/`,
    svgDistFolder = `${imgFolder}svg/dist/`,
    svgSpriteFolder = `${imgFolder}svg-sprite/`,

    /* Images (decor) */
    decorSrcFolder = `${imgFolder}decor/src/`,
    decorDistFolder = `${imgFolder}decor/dist/`;

/* ==========================================================================
Global styles task
========================================================================== */
function styles() {
    return src(`${scssFolder}styles.scss`)
        .pipe(sourcemaps.init())
        .pipe(gulpSass().on('error', gulpSass.logError))
        .pipe(postcss([
            autoprefixer({grid: true}),
            sortMediaQueries(),
        ]))
        .pipe(cleanCSS({level: 2}))
        .pipe(rename('styles.min.css'))
        .pipe(sourcemaps.write('.'))
        .pipe(dest(cssFolder))
        .pipe(logFile('CSS compiled', ['.css']));
}

/* ==========================================================================
Editor styles task
========================================================================== */
function editorStyles() {
    return src(`${scssFolder}editor.scss`)
        .pipe(sourcemaps.init())
        .pipe(gulpSass().on('error', gulpSass.logError))
        .pipe(postcss([
            autoprefixer({grid: true}),
            sortMediaQueries(),
        ]))
        .pipe(cleanCSS({level: 2}))
        .pipe(rename('editor.min.css'))
        .pipe(sourcemaps.write('.'))
        .pipe(dest(cssFolder))
        .pipe(logFile('Editor CSS compiled', ['.css']));
}

/* ==========================================================================
SVG sprite task
========================================================================== */
function svgSprite() {
    return src(`${svgSpriteFolder}*.svg`)
        .pipe(svgo({
            plugins: [
                {removeViewBox: false},
                {convertColors: {currentColor: true}},
            ],
        }))
        .pipe(svgstore())
        .pipe(dest(imgFolder))
        .pipe(logFile('SVG sprite built'));
}

/* ==========================================================================
SVG optimization task
========================================================================== */
function optimizeSvg() {
    return src(`${svgSrcFolder}**/*.svg`)
        .pipe(newer(svgDistFolder))
        .pipe(svgo({
            js2svg: {indent: 2, pretty: true},
            plugins: [
                {removeViewBox: false},
                {cleanupIDs: {remove: true, minify: true, force: true}},
            ],
        }))
        .pipe(dest(svgDistFolder))
        .pipe(logFile('SVG optimized'));
}

/* ==========================================================================
Image optimization (TinyPNG)
========================================================================== */
function tinyImg() {
    return src([
        `${decorSrcFolder}**/*.jpg`,
        `${decorSrcFolder}**/*.jpeg`,
        `${decorSrcFolder}**/*.png`,
    ])
        .pipe(newer(decorDistFolder))
        .pipe(tinypng(process.env.TINYPNG_API))
        .pipe(dest(decorDistFolder))
        .pipe(logFile('Image compressed'));
}

/* ==========================================================================
Watch tasks
========================================================================== */
function watchStyles() {
    watch(`${scssFolder}**/*.scss`, parallel(styles, editorStyles));
}

function watchAssets() {
    watch(`${decorSrcFolder}**/*`, tinyImg);
    watch(`${svgSpriteFolder}*.svg`, svgSprite);
    watch(`${svgSrcFolder}**/*.svg`, optimizeSvg);
}

function startWatch() {
    watchStyles();
    watchAssets();
}

/* ==========================================================================
Exports
========================================================================== */
exports.styles = styles;
exports.editorStyles = editorStyles;
exports.svgSprite = svgSprite;
exports.optimizeSvg = optimizeSvg;
exports.tinyImg = tinyImg;

exports.watchStyles = watchStyles;
exports.watchAssets = watchAssets;

/* Dev mode */
exports.default = parallel(startWatch);

/* One-time full build */
exports._compileAll = parallel(styles, editorStyles, svgSprite, optimizeSvg, tinyImg);
