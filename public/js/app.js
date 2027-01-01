/**
 * TAU-SEN 305 Blog — small progressive enhancements.
 *
 * Bootstrap's bundle handles the responsive navbar and dropdowns. This file
 * only adds two behaviours on top of server-rendered HTML:
 *   1. a confirmation prompt for forms that delete content, and
 *   2. an optional live character counter for textareas that declare a limit.
 *
 * Validation and authorization always happen on the server; nothing here is
 * relied on for security.
 */
(function () {
    'use strict';

    // Confirm destructive actions before the form is submitted.
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            var message = form.getAttribute('data-confirm') || 'Are you sure?';

            if (!window.confirm(message)) {
                event.preventDefault();
                event.stopPropagation();
            }
        });
    });

    // Live character counter for textareas with data-maxlength="N".
    // An element with id "<textarea id>-count" receives the current count.
    document.querySelectorAll('textarea[data-maxlength]').forEach(function (field) {
        var limit = parseInt(field.getAttribute('data-maxlength'), 10);
        var counter = document.getElementById(field.id + '-count');

        if (!limit || !counter) {
            return;
        }

        var update = function () {
            var length = field.value.length;

            counter.textContent = length + ' / ' + limit + (limit === 1 ? ' character' : ' characters');
            counter.classList.toggle('is-near-limit', length >= limit * 0.9);
        };

        update();
        field.addEventListener('input', update);
    });
})();
