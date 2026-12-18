const assert = require('node:assert/strict');
const { before, describe, it } = require('node:test');
const { readFileSync } = require('node:fs');
const { resolve } = require('node:path');

let SwagSecurityApiClient;
let httpClient;

class ApiServiceStub {
    constructor(client, loginService, apiEndpoint) {
        this.httpClient = client;
        this.loginService = loginService;
        this.apiEndpoint = apiEndpoint;
    }

    getApiBasePath() {
        return this.apiEndpoint;
    }

    getBasicHeaders() {
        return { Authorization: 'Bearer token' };
    }

    static handleResponse(response) {
        return response.data;
    }
}

function recordingHttpClient() {
    const calls = [];
    const respond =
        (method) =>
        (...args) => {
            calls.push({ method, args });
            return Promise.resolve({ data: 'ok' });
        };

    return {
        calls,
        get: respond('get'),
        post: respond('post'),
        delete: respond('delete'),
    };
}

describe('swagSecurityApiClient', () => {
    before(async () => {
        // The module reads Shopware.Classes.ApiService at evaluation time, so the global has to exist
        // before the import.
        global.Shopware = { Classes: { ApiService: ApiServiceStub } };

        const source = readFileSync(resolve(__dirname, 'swagSecurityApiClient.js'), 'utf8');
        ({ default: SwagSecurityApiClient } = await import(`data:text/javascript,${encodeURIComponent(source)}`));
    });

    it('defaults to the swag-security endpoint', () => {
        httpClient = recordingHttpClient();
        const client = new SwagSecurityApiClient(httpClient, {});

        assert.equal(client.getApiBasePath(), 'swag-security');
    });

    it('requests the available fixes', async () => {
        httpClient = recordingHttpClient();
        const client = new SwagSecurityApiClient(httpClient, {});

        assert.equal(await client.getFixes(), 'ok');
        assert.equal(httpClient.calls[0].method, 'get');
        assert.equal(httpClient.calls[0].args[0], '_action/swag-security/available-fixes');
    });

    it('requests the security update status', async () => {
        httpClient = recordingHttpClient();
        const client = new SwagSecurityApiClient(httpClient, {});

        assert.equal(await client.getUpdateStatus(), 'ok');
        assert.equal(httpClient.calls[0].method, 'get');
        assert.equal(httpClient.calls[0].args[0], '_action/swag-security/update-status');
        assert.deepEqual(httpClient.calls[0].args[1], { headers: { Authorization: 'Bearer token' } });
    });

    it('posts the config together with the confirmation password', async () => {
        httpClient = recordingHttpClient();
        const client = new SwagSecurityApiClient(httpClient, {});
        const config = { 'GHSA-rrc3-p9vx-5373': true };

        assert.equal(await client.saveValues(config, 'shopware'), 'ok');
        assert.equal(httpClient.calls[0].method, 'post');
        assert.equal(httpClient.calls[0].args[0], '_action/swag-security/save-config');
        assert.deepEqual(httpClient.calls[0].args[1], { config, currentPassword: 'shopware' });
    });

    it('clears the container cache', async () => {
        httpClient = recordingHttpClient();
        const client = new SwagSecurityApiClient(httpClient, {});

        assert.equal(await client.cacheClear(), 'ok');
        assert.equal(httpClient.calls[0].method, 'delete');
        assert.equal(httpClient.calls[0].args[0], '_action/swag-security/clear-container-cache');
    });
});
