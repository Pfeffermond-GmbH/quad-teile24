const assert = require('node:assert/strict');
const { before, beforeEach, describe, it } = require('node:test');
const { readFileSync } = require('node:fs');
const { resolve } = require('node:path');

let SwagSecurityState;

describe('swagSecurityState', () => {
    before(async () => {
        const source = readFileSync(resolve(__dirname, 'swagSecurityState.js'), 'utf8');
        ({ default: SwagSecurityState } = await import(`data:text/javascript,${encodeURIComponent(source)}`));
    });

    beforeEach(() => {
        global.Shopware = {
            Store: {
                get: () => ({
                    app: {
                        config: {
                            swagSecurity: ['GHSA-rrc3-p9vx-5373'],
                        },
                    },
                }),
            },
        };
    });

    it('reads active fixes from the context store', () => {
        const state = new SwagSecurityState();

        assert.equal(state.isActive('GHSA-rrc3-p9vx-5373'), true);
        assert.equal(state.isActive('GHSA-not-active'), false);
    });
});
