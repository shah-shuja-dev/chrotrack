/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

/*!
 * [CHROTRACK] ChroTrackLoader: bootstrap the application and all plugins
 */

import { Settings } from 'luxon';
import ChroTrackTranslation from "./ChroTrackTranslation";
import ChroTrackConfiguration from "./ChroTrackConfiguration";
import ChroTrackContainer from "./ChroTrackContainer";
import ChroTrackDatatableColumnView from './plugins/ChroTrackDatatableColumnView.js';
import ChroTrackThemeInitializer from "./plugins/ChroTrackThemeInitializer";
import ChroTrackDateRangePicker from "./forms/ChroTrackDateRangePicker";
import ChroTrackDatatable from "./plugins/ChroTrackDatatable";
import ChroTrackToolbar from "./plugins/ChroTrackToolbar";
import ChroTrackAPI from "./plugins/ChroTrackAPI";
import ChroTrackAlternativeLinks from "./plugins/ChroTrackAlternativeLinks";
import ChroTrackAjaxModalForm from "./plugins/ChroTrackAjaxModalForm";
import ChroTrackActiveRecords from "./plugins/ChroTrackActiveRecords";
import ChroTrackEvent from "./plugins/ChroTrackEvent";
import ChroTrackAPILink from "./plugins/ChroTrackAPILink";
import ChroTrackAlert from "./plugins/ChroTrackAlert";
import ChroTrackAutocomplete from "./forms/ChroTrackAutocomplete";
import ChroTrackFormSelect from "./forms/ChroTrackFormSelect";
import ChroTrackForm from "./plugins/ChroTrackForm";
import ChroTrackDatePicker from "./forms/ChroTrackDatePicker";
import ChroTrackConfirmationLink from "./plugins/ChroTrackConfirmationLink";
import ChroTrackMultiUpdateTable from "./plugins/ChroTrackMultiUpdateTable";
import ChroTrackDateUtils from "./plugins/ChroTrackDateUtils";
import ChroTrackEscape from "./plugins/ChroTrackEscape";
import ChroTrackFetch from "./plugins/ChroTrackFetch";
import ChroTrackTimesheetForm from "./forms/ChroTrackTimesheetForm";
import ChroTrackTeamForm from "./forms/ChroTrackTeamForm";
import ChroTrackCopyDataForm from "./forms/ChroTrackCopyDataForm";
import ChroTrackDateNowForm from "./forms/ChroTrackDateNowForm";
import ChroTrackNotification from "./plugins/ChroTrackNotification";
import ChroTrackHotkeys from "./plugins/ChroTrackHotkeys";
import ChroTrackRemoteModal from "./plugins/ChroTrackRemoteModal";
import ChroTrackUser from "./plugins/ChroTrackUser";

export default class ChroTrackLoader {

    constructor(configurations, translations) {
        // set the current locale for all javascript components
        Settings.defaultLocale = configurations['locale'].replace('_', '-').toLowerCase();
        Settings.defaultZone = configurations['timezone'];

        const chrotrack = new ChroTrackContainer(
            new ChroTrackConfiguration(configurations),
            new ChroTrackTranslation(translations)
        );

        // GLOBAL HELPER PLUGINS
        chrotrack.registerPlugin(new ChroTrackUser());
        chrotrack.registerPlugin(new ChroTrackEscape());
        chrotrack.registerPlugin(new ChroTrackEvent());
        chrotrack.registerPlugin(new ChroTrackAPI());
        chrotrack.registerPlugin(new ChroTrackAlert());
        chrotrack.registerPlugin(new ChroTrackFetch());
        chrotrack.registerPlugin(new ChroTrackDateUtils());
        chrotrack.registerPlugin(new ChroTrackNotification());

        // FORM PLUGINS
        chrotrack.registerPlugin(new ChroTrackFormSelect('.selectpicker', 'select[data-related-select]'));
        chrotrack.registerPlugin(new ChroTrackDateRangePicker('input[data-daterangepicker="on"]'));
        chrotrack.registerPlugin(new ChroTrackDatePicker('input[data-datepicker="on"]'));
        chrotrack.registerPlugin(new ChroTrackAutocomplete());
        chrotrack.registerPlugin(new ChroTrackTimesheetForm());
        chrotrack.registerPlugin(new ChroTrackTeamForm());
        chrotrack.registerPlugin(new ChroTrackCopyDataForm());
        chrotrack.registerPlugin(new ChroTrackDateNowForm());
        chrotrack.registerPlugin(new ChroTrackForm());
        chrotrack.registerPlugin(new ChroTrackHotkeys());

        // SPECIAL FEATURES
        chrotrack.registerPlugin(new ChroTrackConfirmationLink('confirmation-link'));
        chrotrack.registerPlugin(new ChroTrackDatatableColumnView('data-column-visibility'));
        chrotrack.registerPlugin(new ChroTrackDatatable('section.content', 'table.dataTable'));
        chrotrack.registerPlugin(new ChroTrackToolbar('form.searchform', 'toolbar-action'));
        chrotrack.registerPlugin(new ChroTrackAlternativeLinks('.alternative-link'));
        chrotrack.registerPlugin(new ChroTrackAjaxModalForm('.modal-ajax-form'));
        chrotrack.registerPlugin(new ChroTrackRemoteModal());
        chrotrack.registerPlugin(new ChroTrackActiveRecords());
        chrotrack.registerPlugin(new ChroTrackAPILink('api-link'));
        chrotrack.registerPlugin(new ChroTrackMultiUpdateTable());
        chrotrack.registerPlugin(new ChroTrackThemeInitializer());

        // notify all listeners that ChroTrack plugins can now be registered
        document.dispatchEvent(new CustomEvent('chrotrack.pluginRegister', {detail: {'chrotrack': chrotrack}}));

        // initialize all plugins
        chrotrack.getPlugins().map(plugin => { plugin.init(); });

        // notify all listeners that ChroTrack is now ready to be used
        document.dispatchEvent(new CustomEvent('chrotrack.initialized', {detail: {'chrotrack': chrotrack}}));

        this.chrotrack = chrotrack;
    }

    getChroTrack() {
        return this.chrotrack;
    }

}
