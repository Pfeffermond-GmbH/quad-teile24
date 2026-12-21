export const zenSavePositionMethods = {
    // grab scroll position + active tab before saving so we can jump back to them once
    // getTheme() has refetched everything - see zenRestoreSavePosition()
    zenStoreSavePosition() {
        const container = document.querySelector('.sw-page .sw-page__main-content-inner');
        const activeTabIndex = Array.from(document.querySelectorAll('.sw-tabs-item'))
            .findIndex((tab) => tab.classList.contains('sw-tabs-item--active'));

        sessionStorage.setItem('zenThemeSavePosition', JSON.stringify({
            themeId: this.themeId,
            scrollTop: container?.scrollTop ?? 0,
            activeTabIndex,
        }));
    },

    // jumps back to what onSaveTheme() saved - only ever called once hasContent is true
    async zenRestoreSavePosition() {
        const raw = sessionStorage.getItem('zenThemeSavePosition');

        if (!raw) {
            return;
        }

        sessionStorage.removeItem('zenThemeSavePosition');

        const saved = JSON.parse(raw);

        if (saved.themeId !== this.themeId) {
            return;
        }

        // we're still inside the watcher here, before Vue's actually patched the DOM -
        // nextTick waits for that to happen
        await this.$nextTick();

        if (saved.activeTabIndex >= 0) {
            await this.zenClickTabUntilActive(saved.activeTabIndex);
        }

        const container = document.querySelector('.sw-page .sw-page__main-content-inner');

        if (container) {
            container.scrollTop = saved.scrollTop;
        }
    },

    // sw-tabs snaps back to its default tab once it re-renders after a save, so a single
    // click can get overwritten - keep clicking until it's confirmed active
    async zenClickTabUntilActive(index) {
        for (let attempt = 0; attempt < 15; attempt += 1) {
            const target = document.querySelectorAll('.sw-tabs-item')[index];

            if (target?.classList.contains('sw-tabs-item--active')) {
                return;
            }

            target?.click();
            await new Promise((resolve) => setTimeout(resolve, 200));
        }
    },
};
