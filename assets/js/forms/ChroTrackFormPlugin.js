/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

/*!
 * [CHROTRACK] ChroTrackFormPlugin: base class for all none ID plugin that handle forms
 */

import ChroTrackPlugin from '../ChroTrackPlugin';

export default class ChroTrackFormPlugin extends ChroTrackPlugin {

    /**
     * @param {HTMLFormElement} form
     * @return boolean
     */
    supportsForm(form) // eslint-disable-line no-unused-vars
    {
        return false;
    }

    /**
     * @param {HTMLFormElement} form
     */
    activateForm(form) // eslint-disable-line no-unused-vars
    {
    }

    /**
     * @param {HTMLFormElement} form
     */
    destroyForm(form) // eslint-disable-line no-unused-vars
    {
    }

}
