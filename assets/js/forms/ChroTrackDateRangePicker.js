/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

/*!
 * [CHROTRACK] ChroTrackDateRangePicker: activate the (daterange picker) compound field in toolbar
 */

import ChroTrackDatePicker from "./ChroTrackDatePicker";

export default class ChroTrackDateRangePicker extends ChroTrackDatePicker {

    prepareOptions(options)
    {
        return {...options, ...{
            plugins: ['mobilefriendly'],
            singleMode: false,
            autoRefresh: true,
        }};
    }

}
