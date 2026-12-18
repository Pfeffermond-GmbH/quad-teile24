const assert = require('node:assert/strict');
const { describe, it } = require('node:test');
const { existsSync, readdirSync, readFileSync, statSync } = require('node:fs');
const { basename, dirname, join, resolve } = require('node:path');

/**
 * Add an entry whenever the administration drops a global we use.
 */
const REMOVED_GLOBALS = [
    {
        pattern: /\bShopware\.State\b/,
        replacement: 'Shopware.Store',
        removedIn: '6.7',
    },
];

/**
 * Files that have no sibling *.spec.js yet. This list may only ever shrink.
 */
const UNSPECCED = [
    'main.js',
    'module/sw-dashboard/index.js',
    'module/sw-settings-security/index.js',
    'module/sw-settings-security/page/sw-settings-security-view/index.js',
];

function sourceFiles(dir) {
    return readdirSync(dir).flatMap((entry) => {
        const path = join(dir, entry);

        if (statSync(path).isDirectory()) {
            return sourceFiles(path);
        }

        if (!path.endsWith('.js') || path.endsWith('.spec.js')) {
            return [];
        }

        return [path];
    });
}

function specFor(file) {
    if (basename(file) === 'index.js') {
        return join(dirname(file), `${basename(dirname(file))}.spec.js`);
    }

    return file.replace(/\.js$/, '.spec.js');
}

describe('administration api surface', () => {
    const root = resolve(__dirname);
    const files = sourceFiles(root);

    it('finds administration sources to check', () => {
        assert.ok(files.length > 0, 'no administration sources found, the scan is broken');
    });

    REMOVED_GLOBALS.forEach(({ pattern, replacement, removedIn }) => {
        it(`does not use ${pattern.source}, removed in ${removedIn}`, () => {
            const offenders = files.filter((file) => pattern.test(readFileSync(file, 'utf8')));

            assert.deepEqual(
                offenders.map((file) => file.slice(root.length + 1)),
                [],
                `use ${replacement} instead`,
            );
        });
    });

    it('has a spec for every source file except the known gaps', () => {
        const missing = files
            .filter((file) => !existsSync(specFor(file)))
            .map((file) => file.slice(root.length + 1))
            .sort();

        assert.deepEqual(missing, [...UNSPECCED].sort(), 'add a spec, or extend UNSPECCED with a reason');
    });
});
