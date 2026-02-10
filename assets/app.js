
require('./sass/_app.scss');

// ------ ChroTrack itself ------
require('./js/ChroTrackWebLoader.js');
global.ChroTrackPaginatedBoxWidget = require('./js/widgets/ChroTrackPaginatedBoxWidget').default;
global.ChroTrackReloadPageWidget = require('./js/widgets/ChroTrackReloadPageWidget').default;
global.ChroTrackColor = require('./js/widgets/ChroTrackColor').default;
global.ChroTrackStorage = require('./js/widgets/ChroTrackStorage').default;
