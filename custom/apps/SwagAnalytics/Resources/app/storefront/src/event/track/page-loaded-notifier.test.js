import { jest } from '@jest/globals';

const pageLoadedMock = jest.fn();

jest.unstable_mockModule('./order-created-event.js', () => ({
    pageLoaded: pageLoadedMock,
}));

const { notify } = await import('./page-loaded-notifier.js');

describe('src/event/track/page-loaded-notifier.js', () => {
    test('calls pageLoaded of the events mapped to the page', () => {
        const context = { some: 'context' };

        notify('Checkout finish', context);

        expect(pageLoadedMock).toHaveBeenCalledWith(context);
    });

    test('calls nothing for a page without events', () => {
        notify('Home', {});

        expect(pageLoadedMock).not.toHaveBeenCalled();
    });
});
