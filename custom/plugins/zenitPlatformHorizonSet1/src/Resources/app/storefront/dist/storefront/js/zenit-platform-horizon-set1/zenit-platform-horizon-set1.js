(function ($) {
    /**
     * Q24 Search
     */
    // toggle kacheln
    function search_toggleKachel() {
        const container = $('.q24-search');
        const previewKacheln = container.find('.kachel.preview');
        previewKacheln.each(function () {
            $(this).on('click', function () {
                // corresponding search container
                const searchContainer = $(this).next();
                // hide other preview
                $(this).siblings('.preview').hide();
                // hide current arrow
                $(this).find('.img').hide();
                // show search
                searchContainer.css('display', 'flex');
                // focus on input field on classic search
                if (searchContainer.hasClass('classic')) {
                    searchContainer.find('input').trigger('focus');
                }
                // show back btn
                container.find('.get-back').show();
                // make it unclickable
                $(this).css('pointer-events', 'none');
            });
        });
    }

    // get back button
    function search_getBack() {
        const container = $('.q24-search');
        const getBackContainer = container.find('.get-back');
        const getBackBtn = container.find('a.back');
        const previewKacheln = container.find('.kachel.preview');
        const searchKacheln = container.find('.kachel.search');

        getBackBtn.on('click', function () {
            previewKacheln.each(function () {
                $(this).css('display', 'flex');
                $(this).css('pointer-events', 'all');
                $(this).find('.img').show();
            });
            getBackContainer.hide();
            searchKacheln.hide();
        });
    }

    // submit ersatzteile form
    function search_handleFormSubmit() {
        // URL definitions
        const URI_1 = '/quad-ssv-ersatzteile/';
        const URI_2 = '/search/';
        // Handle form submission‚
        document.getElementById('q24-ersatzteile-search').addEventListener('submit', function (event) {
            event.preventDefault(); // Prevent default form submission
            const manufacturerField = document.getElementById('q24-ersatzteile-manufacturer');
            const partNumberField = document.getElementById('q24-ersatzteile-part-number');
            const selectedOption = manufacturerField.value;
            const partNumber = partNumberField.value;
            const partNumberEncrypted = encodeURIComponent(partNumber);
            if (!selectedOption || !partNumber) {
                alert('Bitte wählen Sie einen Hersteller und geben eine Teilenummer ein');
                return;
            }
            let redirectUrl = '';
            if (selectedOption.startsWith('ari_')) {
                const manufacturerValue = selectedOption.replace(/^ari_/, '');
                redirectUrl = `${URI_1}?arisbrand=${manufacturerValue}&arispart=${partNumber}&arilangcode=de`;
            } else {
                redirectUrl = `${URI_2}?search=${partNumberEncrypted}`;
            }
            // Redirect to the appropriate URL
            window.location.href = redirectUrl;
        });
    }

    // scroll to top on collapse toggle
    function scrollOnCollapseToggle(){
        document.querySelectorAll('.accordion-collapse').forEach(item => {
            item.addEventListener('shown.bs.collapse', event => {
                const header = event.target.previousElementSibling; 
                if (header) {
                    window.scrollTo({
                        top: header.getBoundingClientRect().top + window.scrollY - 170,
                        behavior: "smooth"
                    });
                }
            });
        });
    }

    // on dom load
    $(document).ready(function () {
        search_toggleKachel();
        search_getBack();
        search_handleFormSubmit();
        scrollOnCollapseToggle();
    });
})(jQuery);

// scroll to anchor
function scrollToAnchor(anchorId) {
    const element = document.getElementById(anchorId);
    if (element) {
        const topPosition = element.getBoundingClientRect().top + window.scrollY - 50; // 50px offset
        window.scrollTo({ top: topPosition, behavior: 'smooth' });
    }
}

// add class to ersatzteile cms element to add loading class
function updateCMSBlockVisibility() {
    const container = document.querySelector(".ari-partstream-catalogue");
    const stream = document.querySelector("#ariPartStream");

    if (container && stream) {
        if (getComputedStyle(stream).display !== "none") {
            container.classList.add("has-visible-stream");
        } else {
            container.classList.remove("has-visible-stream");
        }
    }
}

document.addEventListener("DOMContentLoaded", () => {
    // Run initially (in case it's already there)
    updateCMSBlockVisibility();

    // Observe changes in the DOM
    const observer = new MutationObserver(() => {
        updateCMSBlockVisibility();
    });

    // Watch for new elements being added/removed
    observer.observe(document.body, { childList: true, subtree: true });

    // check visibility changes periodically
    const interval = setInterval(() => {
        const stream = document.querySelector("#ariPartStream");
        if (stream) {
            updateCMSBlockVisibility();
            clearInterval(interval); // Stop checking once it's found
        }
    }, 250);
});
