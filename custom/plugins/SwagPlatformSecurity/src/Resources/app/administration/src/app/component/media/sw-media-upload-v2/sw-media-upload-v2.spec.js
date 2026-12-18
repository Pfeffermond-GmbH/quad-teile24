const assert = require('node:assert/strict');
const { beforeEach, describe, it, mock } = require('node:test');

const securityFix = 'GHSA-xvhc-gm7j-mhmc';

describe('sw-media-upload-v2 security override', () => {
    let active;
    let isActive;
    let override;

    beforeEach(() => {
        delete require.cache[require.resolve('./index')];

        active = false;
        isActive = mock.fn(() => active);
        override = mock.fn();
        global.Shopware = {
            Component: { override },
            Service: mock.fn(() => ({ isActive })),
        };
    });

    it('does not register the override when the security fix is inactive', () => {
        require('./index');

        assert.deepEqual(isActive.mock.calls[0].arguments, [securityFix]);
        assert.equal(override.mock.callCount(), 0);
    });

    it('delegates to the original handler when the security fix is active', () => {
        active = true;

        require('./index');

        const configuration = override.mock.calls[0].arguments[1];
        const event = { action: 'media-upload-finish' };
        const vm = { $super: mock.fn() };

        configuration.methods.handleMediaServiceUploadEvent.call(vm, event);

        assert.deepEqual(vm.$super.mock.calls[0].arguments, [
            'handleMediaServiceUploadEvent',
            event,
        ]);
    });

    it('shows the upload error when the security fix is active', () => {
        active = true;

        require('./index');

        const configuration = override.mock.calls[0].arguments[1];
        const event = { action: 'media-upload-fail', payload: { error: 'upload failed' } };
        const vm = {
            $super: mock.fn(),
            $t: mock.fn(() => 'Error'),
            createNotificationError: mock.fn(),
            getUploadFailureMessage: mock.fn(() => 'Upload failed'),
        };

        configuration.methods.handleMediaServiceUploadEvent.call(vm, event);

        assert.deepEqual(vm.$super.mock.calls[0].arguments, [
            'handleMediaServiceUploadEvent',
            event,
        ]);
        assert.deepEqual(vm.createNotificationError.mock.calls[0].arguments, [
            {
                title: 'Error',
                message: 'Upload failed',
            },
        ]);
    });
});
