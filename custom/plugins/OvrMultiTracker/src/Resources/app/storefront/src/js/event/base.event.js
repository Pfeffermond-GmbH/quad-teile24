export default class BaseEvent{
    active = true;
    tracker = 'base';

    disable() {
        this.active = false;
    }

    enable(){
        this.active = true;
    }

    execute() {
        const events = this.getEvents();
        const pluginRegistry = window.PluginManager;

        pluginRegistry.getPluginInstances(this.getPluginName()).forEach((pluginInstance) => {
            Object.keys(events).forEach((eventName) => {
                pluginInstance.$emitter.subscribe(eventName, events[eventName]);
            });
        });
    }

    /* eslint-disable no-unused-vars */
    /**
     * @param {string} controllerName
     * @param {string} actionName
     * @returns {boolean}
     */
    supports(controllerName, actionName) {
        console.warn('[OvrMultiTracker] Method \'supports\' was not overridden by `' + this.constructor.name + '`. Default return set to false.');
        return false;
    }
    /* eslint-enable no-unused-vars */

    /**
     * @return {Object}
     */
    getEvents() {
        console.warn('[OvrMultiTracker] Method \'getEvents\' was not overridden by `' + this.constructor.name + '`.');
    }

    /**
     * @return string
     */
    getPluginName() {
        console.warn('[OvrMultiTracker] Method \'getPluginName\' was not overridden by `' + this.constructor.name + '`.');
    }
}