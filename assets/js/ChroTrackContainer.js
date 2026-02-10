/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

/*!
 * [CHROTRACK] ChroTrackContainer
 *
 * ServiceContainer for ChroTrack
 */

import ChroTrackConfiguration from './ChroTrackConfiguration';
import ChroTrackTranslation from './ChroTrackTranslation';
import ChroTrackPlugin from './ChroTrackPlugin';

export default class ChroTrackContainer {

    /**
     * Create a new Container with the given configurations and translations.
     *
     * @param {ChroTrackConfiguration} configuration
     * @param {ChroTrackTranslation} translation
     */
    constructor(configuration, translation) {
        if (!(configuration instanceof ChroTrackConfiguration)) {
            throw new Error('Configuration needs to a ChroTrackConfiguration instance');
        }
        this._configuration = configuration;

        if (!(translation instanceof ChroTrackTranslation)) {
            throw new Error('Configuration needs to a ChroTrackTranslation instance');
        }
        this._translation = translation;
        this._plugins = [];
    }

    /**
     * Register a new Plugin.
     *
     * @param {ChroTrackPlugin} plugin
     * @returns {ChroTrackPlugin}
     */
    registerPlugin(plugin) {
        if (!(plugin instanceof ChroTrackPlugin)) {
            throw new Error('Invalid plugin given, needs to be a ChroTrackPlugin instance');
        }

        plugin.setContainer(this);

        this._plugins.push(plugin);

        return plugin;
    }

    /**
     * @param {string} name
     * @returns {ChroTrackPlugin}
     */
    getPlugin(name) {
        for (let plugin of this._plugins) {
            if (plugin.getId() !== null && plugin.getId() === name) {
                return plugin;
            }
        }
        throw new Error('Unknown plugin: ' + name);
    }

    /**
     * @returns {Array<ChroTrackPlugin>}
     */
    getPlugins() {
        return this._plugins;
    }

    /**
     * @returns {ChroTrackTranslation}
     */
    getTranslation() {
        return this._translation;
    }

    /**
     * @returns {ChroTrackConfiguration}
     */
    getConfiguration() {
        return this._configuration;
    }

    /**
     * @returns {ChroTrackUser}
     */
    getUser() {
        return this.getPlugin('user');
    }

}
