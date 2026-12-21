const STORAGE_KEY = 'zen-cms-clipboard';
const MAX_AGE_MS = 24 * 60 * 60 * 1000;

function currentUserId() {
    return Shopware.Store.get('session')?.currentUser?.id ?? null;
}

function readStorage() {
    try {
        const raw = window.localStorage.getItem(STORAGE_KEY);
        const data = raw ? JSON.parse(raw) : null;

        if (!data || Date.now() - data.savedAt > MAX_AGE_MS) {
            return null;
        }

        // never expose another admin user's clipboard on a shared browser
        const userId = currentUserId();
        if (!userId || !data.userId || data.userId !== userId) {
            return null;
        }

        return data;
    } catch (e) {
        return null;
    }
}

function writeStorage(state) {
    const userId = currentUserId();
    if (!userId) {
        return;
    }

    try {
        window.localStorage.setItem(STORAGE_KEY, JSON.stringify({
            savedAt: Date.now(),
            userId,
            slot: state.slot,
            blocks: state.blocks,
        }));
    } catch (e) {
        // storage unavailable or full - the clipboard just stays in memory then
    }
}

function clearStorage() {
    try {
        window.localStorage.removeItem(STORAGE_KEY);
    } catch (e) {
        // nothing to clear
    }
}

Shopware.Store.register({
    id: 'zenCmsClipboard',
    state: () => ({
        slot: null,
        blocks: [],
    }),
    actions: {
        hydrate() {
            const data = readStorage();

            this.$state.slot = data?.slot ?? null;
            this.$state.blocks = data?.blocks ?? [];
        },
        reset() {
            this.$state.slot = null;
            this.$state.blocks = [];
            clearStorage();
        },
        storeSlot(data) {
            this.$state.slot = data;
            writeStorage(this.$state);
        },
        clearSlot() {
            this.$state.slot = null;
            writeStorage(this.$state);
        },
        storeBlock(data) {
            this.$state.blocks.unshift({
                ...data,
                _clipboardId: Math.random().toString(36).slice(2, 11),
            });
            writeStorage(this.$state);
        },
        removeBlock(index) {
            this.$state.blocks.splice(index, 1);
            writeStorage(this.$state);
        },
        clearBlocks() {
            this.$state.blocks = [];
            writeStorage(this.$state);
        },
    },
});

// keep all open admin tabs in sync
window.addEventListener('storage', (event) => {
    if (event.key === STORAGE_KEY || event.key === null) {
        Shopware.Store.get('zenCmsClipboard').hydrate();
    }
});

// drop the clipboard when the user logs out
try {
    Shopware.Service('loginService').addOnLogoutListener(() => {
        Shopware.Store.get('zenCmsClipboard').reset();
    });
} catch (e) {
    // login service not ready - the 24 h expiry still applies
}
