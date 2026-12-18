/**
 * @package framework
 */

// Only the extension data handler of the Administration creates repositories with this option
const APP_INTEGRATION_OPTION = 'sw-app-integration-id';

/**
 * A `cacheKey` makes the repository treat the context as cache options and send the request with the admin context
 */
function withoutCacheKey(context) {
    if (!context || typeof context !== 'object') {
        return context;
    }

    const safeContext = { ...context };
    delete safeContext.cacheKey;

    return safeContext;
}

/**
 * Replaces every context in the result with a copy without the auth token, because the original may be shared
 */
function removeAuthToken(result, visited = new WeakSet()) {
    if (!result || typeof result !== 'object' || visited.has(result)) {
        return;
    }

    visited.add(result);

    Object.keys(result).forEach((key) => {
        const value = result[key];

        if (key === 'context' && value && typeof value === 'object') {
            const context = { ...value };
            delete context.authToken;

            result[key] = context;
            return;
        }

        removeAuthToken(value, visited);
    });
}

function secureAppRepository(repository) {
    const { search, get, clone, save, saveAll } = repository;
    const remove = repository.delete;

    return Object.assign(repository, {
        async search(criteria, context, ...args) {
            const result = await search.call(repository, criteria, withoutCacheKey(context), ...args);
            removeAuthToken(result);

            return result;
        },

        async get(id, context, criteria, ...args) {
            // Anything but a criteria is treated as cache options as well, the repository then creates its default criteria
            const safeCriteria = criteria instanceof Shopware.Data.Criteria ? criteria : null;
            const result = await get.call(repository, id, withoutCacheKey(context), safeCriteria, ...args);
            removeAuthToken(result);

            return result;
        },

        async clone(...args) {
            const result = await clone.call(repository, ...args);
            removeAuthToken(result);

            return result;
        },

        // The write methods resolve with the raw response, whose request config carries the admin auth token
        async save(...args) {
            await save.call(repository, ...args);
        },

        async saveAll(...args) {
            await saveAll.call(repository, ...args);
        },

        async delete(...args) {
            await remove.call(repository, ...args);
        },
    });
}

if (Shopware.Service('swagSecurityState').isActive('GHSA-28fx-g7qc-7c24')) {
    const repositoryFactory = Shopware.Service('repositoryFactory');
    const create = repositoryFactory.create.bind(repositoryFactory);

    repositoryFactory.create = (entityName, route, options) => {
        const repository = create(entityName, route, options);

        if (!options?.[APP_INTEGRATION_OPTION]) {
            return repository;
        }

        return secureAppRepository(repository);
    };
}
