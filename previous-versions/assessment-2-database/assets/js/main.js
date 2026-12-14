/* ThreadCraft - small progressive-enhancement helpers (the site works without JavaScript). */
document.addEventListener('DOMContentLoaded', function () {

    // 1. Mobile navigation toggle
    var toggle = document.querySelector('.nav-toggle');
    var nav = document.getElementById('main-nav');
    if (toggle && nav) {
        toggle.addEventListener('click', function () {
            var open = nav.classList.toggle('open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    // 2. Ask before destructive actions: <form data-confirm="Are you sure?">
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.getAttribute('data-confirm'))) {
                event.preventDefault();
            }
        });
    });

    // 3. Checkout: hide the address box when "collection" is chosen
    var radios = document.querySelectorAll('[data-toggle-address]');
    var box = document.getElementById('address-box');
    function syncAddress() {
        var selected = document.querySelector('[data-toggle-address]:checked');
        if (box && selected) {
            box.style.display = selected.value === 'delivery' ? '' : 'none';
        }
    }
    radios.forEach(function (r) { r.addEventListener('change', syncAddress); });
    syncAddress();

    // 4. Reports: show From/To date fields only for the "custom" range
    var select = document.querySelector('[data-range-select]');
    var dates = document.querySelectorAll('[data-custom-dates]');
    function syncDates() {
        dates.forEach(function (d) { d.style.display = select.value === 'custom' ? '' : 'none'; });
    }
    if (select) {
        select.addEventListener('change', syncDates);
        syncDates();
    }
});
