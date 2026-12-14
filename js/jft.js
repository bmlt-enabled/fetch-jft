jQuery(document).ready(function($) {
    const jftLanguageSelect = $('#jft_language');
    const timezoneContainer = $('#timezone-container');
    const layoutContainer = $('#layout-container');

    function updateLanguageOptions() {
        const language = jftLanguageSelect.val();
        const isEnglish = language === 'english';
        const isFrench = language === 'french';

        // The timezone applies to the English and French JFT sources.
        if (isEnglish || isFrench) {
            timezoneContainer.show();
        } else {
            timezoneContainer.hide();
        }

        // Layout is only configurable for English.
        if (isEnglish) {
            layoutContainer.show();
        } else {
            layoutContainer.hide();
        }
    }

    // Initial update
    updateLanguageOptions();

    // Listen for changes
    jftLanguageSelect.on('change', updateLanguageOptions);
});
