import { initImageFallbacks } from './modules/image-fallback';
import { initMobileNav } from './modules/mobile-nav';
import { initDropdowns } from './modules/dropdown';
import { initFilterGroups } from './modules/filter-group';
import { initSaveButtons } from './modules/save-button';
import { initGuideDashboard } from './modules/guide-dashboard';
import { initCityPickers, initCityGridSearch } from './modules/city-picker';
import { initMatchQuiz } from './modules/match-quiz';

const init = () => {
    initImageFallbacks();
    initMobileNav();
    initDropdowns();
    initFilterGroups();
    initSaveButtons();
    initGuideDashboard();
    initCityPickers();
    initCityGridSearch();
    initMatchQuiz();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
