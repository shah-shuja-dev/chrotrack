/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

/*!
 * [CHROTRACK] ChroTrackEscape: sanitize strings
 */

import ChroTrackPlugin from "../ChroTrackPlugin";

export default class ChroTrackEscape extends ChroTrackPlugin {

    getId() {
        return 'escape';
    }

    /**
     * @param {string} title
     * @returns {string}
     */
    escapeForHtml(title) {
        if (title === undefined || title === null) {
            return '';
        }

        const tagsToReplace = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
        };

        return title.replace(/[&<>]/g, function(tag) {
            return tagsToReplace[tag] || tag;
        });
    }
}
