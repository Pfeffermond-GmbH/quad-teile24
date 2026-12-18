const assert = require('node:assert/strict');
const { before, describe, it, mock } = require('node:test');
const { readFileSync } = require('node:fs');
const { resolve } = require('node:path');
const { pathToFileURL } = require('node:url');

const providers = {};

describe('api.init', () => {
    let httpClient;
    let loginService;

    before(async () => {
        httpClient = { get: mock.fn() };
        loginService = { getToken: mock.fn() };

        global.Shopware = {
            Classes: {
                ApiService: class {
                    constructor(client, login, apiEndpoint) {
                        this.httpClient = client;
                        this.loginService = login;
                        this.apiEndpoint = apiEndpoint;
                    }
                },
            },
            Application: {
                addServiceProvider: (name, factory) => {
                    providers[name] = factory;
                },
                getContainer: () => ({ httpClient }),
            },
        };

        // Evaluated from a data: URL so the Shopware global exists before the module body runs, and a data:
        // base cannot resolve a bare filesystem path.
        const source = readFileSync(resolve(__dirname, 'api.init.js'), 'utf8').replace(
            /from '\.\.\/([^']+)'/g,
            (_, target) => `from '${pathToFileURL(resolve(__dirname, '..', `${target}.js`)).href}'`,
        );

        await import(`data:text/javascript,${encodeURIComponent(source)}`);
    });

    it('registers both security service providers', () => {
        assert.deepEqual(Object.keys(providers).sort(), [
            'swagSecurityApi',
            'swagSecurityState',
        ]);
    });

    it('builds the api client from the init container http client', () => {
        const client = providers.swagSecurityApi({ loginService });

        assert.equal(client.httpClient, httpClient);
        assert.equal(client.loginService, loginService);
        assert.equal(client.apiEndpoint, 'swag-security');
    });

    it('builds the state service', () => {
        assert.equal(typeof providers.swagSecurityState().isActive, 'function');
    });
});
