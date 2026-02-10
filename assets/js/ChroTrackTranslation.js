/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

/*!
 * [CHROTRACK] ChroTrackTranslation: handling translation strings
 */

export default class ChroTrackTranslation {

    /**
     * @param {Array<string, string>} translations
     */
    constructor(translations) {
        this._translations = translations;
    }

    /**
     * @param {string} name
     * @returns {string}
     */
    get(name) {
        return this._translations[name];
    }

    /**
     * @param {string} name
     * @returns {boolean}
     */
    has(name) {
        return name in this._translations;
    }

}
