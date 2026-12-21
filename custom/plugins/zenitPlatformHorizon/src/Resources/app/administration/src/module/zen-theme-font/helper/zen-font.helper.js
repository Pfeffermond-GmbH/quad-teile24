const { Criteria } = Shopware.Data;

export const FONT_EXTENSIONS = ['woff2', 'woff', 'ttf', 'otf'];

export const FONT_MIME_TYPES_BY_EXTENSION = {
    woff2: ['font/woff2'],
    woff: ['font/woff', 'application/font-woff', 'application/x-font-woff'],
    ttf: ['font/ttf', 'application/x-font-ttf', 'application/x-font-truetype'],
    otf: ['font/otf', 'application/x-font-otf', 'application/vnd.ms-opentype'],
};

export const FONT_WEIGHTS = [100, 200, 300, 400, 500, 600, 700, 800, 900];

export const FONT_FALLBACKS = ['sans-serif', 'serif', 'monospace', 'cursive', 'fantasy', 'system-ui'];

export const FALLBACK_CUSTOM_FIELD = 'zen_font_fallback';

export const SYSTEM_CUSTOM_FIELD = 'zen_font_system';

// longer names first, so that e.g. "semibold" is matched before "bold"
const WEIGHT_NAMES = [
    ['extralight', 200], ['ultralight', 200],
    ['extrabold', 800], ['ultrabold', 800],
    ['semibold', 600], ['demibold', 600],
    ['hairline', 100], ['thin', 100],
    ['regular', 400], ['normal', 400], ['book', 400],
    ['medium', 500],
    ['light', 300],
    ['black', 900], ['heavy', 900],
    ['bold', 700],
];

/**
 * Criteria for the font folders, the subfolders of the media folder "Fonts"
 */
export function fontFolderCriteria(page = 1, limit = 25) {
    const criteria = new Criteria(page, limit);
    criteria.addFilter(Criteria.equals('parent.defaultFolder.entity', 'zen_font'));

    return criteria;
}

/**
 * Reads weight (or weight range of a variable font) and style from a file name,
 * e.g. "Rubik-SemiBoldItalic" => 600 italic, "Rubik-300-900-latin-ext" => 300-900 normal.
 * Same rules as ZenFontFaceService::parseFileName() in PHP.
 *
 * @param {string} fileName - file name without extension
 * @returns {{ weight: number, weightMax: number, style: string }}
 */
export function parseFontFileName(fileName) {
    const rawName = (fileName ?? '').toLowerCase();
    const name = rawName.replace(/[\s_-]/g, '');
    const style = /italic|oblique/.test(name) ? 'italic' : 'normal';

    const range = rawName.match(/(?:^|\D)([1-9]00)-([1-9]00)(?:\D|$)/);
    if (range && Number(range[1]) < Number(range[2])) {
        return { weight: Number(range[1]), weightMax: Number(range[2]), style };
    }

    const numeric = rawName.match(/(?:^|\D)([1-9]00)(?:\D|$)/);
    if (numeric) {
        return { weight: Number(numeric[1]), weightMax: Number(numeric[1]), style };
    }

    const match = WEIGHT_NAMES.find(([weightName]) => name.includes(weightName));
    const weight = match ? match[1] : 400;

    return { weight, weightMax: weight, style };
}

/**
 * File name that encodes weight (or weight range), style and subset, e.g. "Rubik-600italic" or "Rubik-300-900-latin"
 */
export function buildFontFileName(fontName, { weight, weightMax, style, subset }) {
    const slug = fontName.replace(/[^\p{L}\p{N}]+/gu, '-').replace(/^-|-$/g, '');
    const weights = weightMax > weight ? `${weight}-${weightMax}` : `${weight}`;

    return `${slug}-${weights}${style === 'italic' ? 'italic' : ''}${subset ? `-${subset}` : ''}`;
}

/**
 * Registers the files of a font folder via the FontFace API under a unique family name for previews
 *
 * @param {Object} folder - media_folder entity with media
 * @param {Object} styles - optional parsed weight/style per media id, overrides the file name
 * @returns {{ family: string, faces: FontFace[] }}
 */
export function registerPreviewFont(folder, styles = {}) {
    const family = `zen-font-preview-${folder.id}`;
    const faces = [];

    if (!folder.media || typeof FontFace === 'undefined') {
        return { family, faces };
    }

    const groups = {};

    folder.media.forEach((media) => {
        if (!media.url || !FONT_EXTENSIONS.includes(media.fileExtension)) {
            return;
        }

        const { weight, weightMax, style } = styles[media.id] ?? parseFontFileName(media.fileName);
        const unicodeRange = media.customFields?.zen_font_unicode_range ?? null;
        const key = `${weight}-${weightMax}-${style}-${unicodeRange}`;

        groups[key] ??= { weight, weightMax, style, unicodeRange, files: {} };
        groups[key].files[media.fileExtension] = media.url;
    });

    Object.values(groups).forEach((group) => {
        const sources = FONT_EXTENSIONS
            .filter((extension) => group.files[extension])
            .map((extension) => `url("${group.files[extension]}")`)
            .join(',');

        const descriptors = {
            weight: group.weightMax > group.weight ? `${group.weight} ${group.weightMax}` : String(group.weight),
            style: group.style,
        };

        if (group.unicodeRange) {
            descriptors.unicodeRange = group.unicodeRange;
        }

        try {
            const face = new FontFace(family, sources, descriptors);

            document.fonts.add(face);
            face.load().catch(() => {});
            faces.push(face);
        } catch {
            // invalid descriptor, the face is left out of the preview
        }
    });

    return { family, faces };
}

/**
 * @param {FontFace[]} faces
 */
export function unregisterPreviewFont(faces) {
    faces.forEach((face) => document.fonts.delete(face));
}


const THEME_FONT_API = '/zen/theme/horizon/font/theme-fonts';

// kept for the whole session, so every select and table loads a preview only once
const previewFamilies = new Map();
let themeFontsRequest = null;

function apiHeaders() {
    return { Authorization: `Bearer ${Shopware.Service('loginService').getToken()}` };
}

/**
 * Name of a font of the theme from the value of the theme config, e.g. "'Open Sans', sans-serif [300, regular]" => "Open Sans"
 */
export function themeFontName(value) {
    return (value ?? '').split('[')[0].split(',')[0].trim().replace(/^['"]|['"]$/g, '');
}

/**
 * The fonts that come with the theme
 *
 * @returns {Promise<Array<{ value: string, name: string, fallback: string, slug: string, hasPreview: boolean }>>}
 */
export function loadThemeFonts() {
    themeFontsRequest ??= Shopware.Application.getContainer('init').httpClient
        .get(THEME_FONT_API, { headers: apiHeaders() })
        .then((response) => response.data.fonts ?? [])
        .catch(() => {
            themeFontsRequest = null;

            return [];
        });

    return themeFontsRequest;
}

/**
 * Registers the regular style of a font of the theme for a preview, its files have no public URL in the administration
 *
 * @returns {Promise<string|null>} the font-family of the preview
 */
export function loadThemeFontPreview(font) {
    if (!font.hasPreview || typeof FontFace === 'undefined') {
        // fonts without own files, like Inter, are available in the administration already
        return Promise.resolve(font.hasPreview ? null : font.name);
    }

    const key = `theme-${font.slug}`;

    if (!previewFamilies.has(key)) {
        const family = `zen-font-preview-${key}`;

        previewFamilies.set(key, Shopware.Application.getContainer('init').httpClient
            .get(`${THEME_FONT_API}/${font.slug}/preview`, { headers: apiHeaders(), responseType: 'arraybuffer' })
            .then((response) => {
                const face = new FontFace(family, response.data);
                document.fonts.add(face);

                return face.load().then(() => family);
            })
            .catch(() => null));
    }

    return previewFamilies.get(key);
}

/**
 * Registers the regular style of a font of the font management for a preview: the latin file of the normal style
 * that is closest to weight 400, like the preload of the storefront
 *
 * @param {Object} folder - media_folder entity with media
 * @returns {Promise<string|null>} the font-family of the preview
 */
export function loadFolderFontPreview(folder) {
    let best = null;
    let bestScore = Infinity;

    (folder.media ?? []).forEach((media) => {
        if (!media.url || !FONT_EXTENSIONS.includes(media.fileExtension)) {
            return;
        }

        const { weight, weightMax, style } = parseFontFileName(media.fileName);
        const unicodeRange = media.customFields?.zen_font_unicode_range ?? null;

        if (style !== 'normal' || (unicodeRange && !unicodeRange.includes('U+0000-00FF'))) {
            return;
        }

        const score = Math.max(0, weight - 400, 400 - weightMax) * 10 + FONT_EXTENSIONS.indexOf(media.fileExtension);

        if (score < bestScore) {
            best = media;
            bestScore = score;
        }
    });

    if (!best || typeof FontFace === 'undefined') {
        // a system font without files is previewed by its name
        return Promise.resolve(folder.media?.length ? null : folder.name);
    }

    // per file, so a font gets a new preview once its files change
    const key = `media-${best.id}`;

    if (previewFamilies.has(key)) {
        return previewFamilies.get(key);
    }

    const family = `zen-font-preview-${key}`;
    const face = new FontFace(family, `url("${best.url}")`);
    document.fonts.add(face);
    previewFamilies.set(key, face.load().then(() => family).catch(() => null));

    return previewFamilies.get(key);
}
