/* eslint-env node */

const assert = require('node:assert/strict');
const { beforeEach, describe, it, mock } = require('node:test');

const securityFix = 'GHSA-28fx-g7qc-7c24';
const appOptions = { 'sw-app-integration-id': 'integration-id' };

class Criteria {}

describe('extension api auth token security patch', () => {
    let active;
    let isActive;
    let repository;
    let originalCreate;
    let repositoryFactory;
    let adminContext;
    let writeResponse;

    function load() {
        delete require.cache[require.resolve('./extension-api-auth-token.init')];

        // eslint-disable-next-line global-require
        require('./extension-api-auth-token.init');
    }

    beforeEach(() => {
        active = true;
        isActive = mock.fn(() => active);
        adminContext = { authToken: { access: 'admin-token' }, languageId: 'language-id' };
        writeResponse = { config: { headers: { Authorization: 'Bearer admin-token' } } };

        repository = {
            search: mock.fn(async () => ({
                context: adminContext,
                0: { _draft: { categories: { context: adminContext } } },
            })),
            get: mock.fn(async () => ({ _draft: { categories: { context: adminContext } } })),
            clone: mock.fn(async () => ({ id: 'cloned-id', context: adminContext })),
            save: mock.fn(async () => writeResponse),
            saveAll: mock.fn(async () => [writeResponse]),
            delete: mock.fn(async () => writeResponse),
            hasChanges: mock.fn(() => true),
        };

        originalCreate = mock.fn(() => repository);
        repositoryFactory = { create: originalCreate };

        global.Shopware = {
            Data: { Criteria },
            Service: mock.fn((name) => (name === 'repositoryFactory' ? repositoryFactory : { isActive })),
        };
    });

    it('does not patch the repository factory when the security fix is inactive', () => {
        active = false;

        load();

        assert.deepEqual(isActive.mock.calls[0].arguments, [securityFix]);
        assert.equal(repositoryFactory.create, originalCreate);
    });

    it('returns repositories without an app integration unchanged', () => {
        const { search, save } = repository;

        load();

        assert.equal(repositoryFactory.create('product'), repository);
        assert.equal(repository.search, search);
        assert.equal(repository.save, save);
        assert.deepEqual(originalCreate.mock.calls[0].arguments, [
            'product',
            undefined,
            undefined,
        ]);
    });

    it('strips the cache key and the auth token from search results', async () => {
        const originalSearch = repository.search;
        load();

        const appRepository = repositoryFactory.create('product', '', appOptions);
        const criteria = { limit: 1 };
        const result = await appRepository.search(criteria, {
            authToken: true,
            cacheKey: ['product'],
            languageId: 'language-id',
        });

        assert.deepEqual(originalCreate.mock.calls[0].arguments, [
            'product',
            '',
            appOptions,
        ]);
        assert.deepEqual(originalSearch.mock.calls[0].arguments, [
            criteria,
            { authToken: true, languageId: 'language-id' },
        ]);
        assert.deepEqual(result.context, { languageId: 'language-id' });
        assert.deepEqual(result[0]._draft.categories.context, { languageId: 'language-id' });
        assert.deepEqual(adminContext.authToken, { access: 'admin-token' });
    });

    it('strips the cache key and the auth token from get results', async () => {
        const originalGet = repository.get;
        load();

        const appRepository = repositoryFactory.create('product', '', appOptions);
        const criteria = new Criteria();
        const result = await appRepository.get('product-id', { cacheKey: ['product'] }, criteria);

        assert.deepEqual(originalGet.mock.calls[0].arguments, [
            'product-id',
            {},
            criteria,
        ]);
        assert.equal(originalGet.mock.calls[0].arguments[2], criteria);
        assert.deepEqual(result._draft.categories.context, { languageId: 'language-id' });
        assert.deepEqual(adminContext.authToken, { access: 'admin-token' });
    });

    it('does not pass cache options as criteria to get', async () => {
        const originalGet = repository.get;
        load();

        await repositoryFactory.create('product', '', appOptions).get('product-id', {}, { cacheKey: ['product'] });

        assert.equal(originalGet.mock.calls[0].arguments[2], null);
    });

    it('removes the auth token from clone results', async () => {
        load();

        const appRepository = repositoryFactory.create('product', '', appOptions);
        const result = await appRepository.clone('product-id', {}, {});

        assert.deepEqual(result, { id: 'cloned-id', context: { languageId: 'language-id' } });
    });

    it('handles results that reference themselves', async () => {
        const cyclic = { context: adminContext };
        cyclic.self = cyclic;
        repository.get = mock.fn(async () => cyclic);
        load();

        const result = await repositoryFactory.create('product', '', appOptions).get('product-id', {});

        assert.equal(result.self, result);
        assert.deepEqual(result.context, { languageId: 'language-id' });
    });

    it('does not resolve write operations with the raw response', async () => {
        const { save, saveAll } = repository;
        const remove = repository.delete;
        load();

        const appRepository = repositoryFactory.create('product', '', appOptions);
        const context = { languageId: 'language-id' };

        assert.equal(await appRepository.save({ id: 'product-id' }, context), undefined);
        assert.equal(await appRepository.saveAll([{ id: 'product-id' }], context), undefined);
        assert.equal(await appRepository.delete('product-id', context), undefined);

        assert.deepEqual(save.mock.calls[0].arguments, [
            { id: 'product-id' },
            context,
        ]);
        assert.deepEqual(saveAll.mock.calls[0].arguments, [
            [{ id: 'product-id' }],
            context,
        ]);
        assert.deepEqual(remove.mock.calls[0].arguments, [
            'product-id',
            context,
        ]);
    });

    it('passes repository errors on to the extension', async () => {
        const error = new Error('save failed');
        repository.save = mock.fn(async () => {
            throw error;
        });
        load();

        await assert.rejects(repositoryFactory.create('product', '', appOptions).save({ id: 'product-id' }), error);
    });

    it('keeps the remaining repository methods', () => {
        const { hasChanges } = repository;
        load();

        assert.equal(repositoryFactory.create('product', '', appOptions).hasChanges, hasChanges);
    });
});
