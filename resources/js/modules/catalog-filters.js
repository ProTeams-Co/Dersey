import $ from 'jquery';

/**
 * Category page filters (Batch 4.3) - every control is a plain GET input
 * inside one <form data-module="catalog-filters">, so a filter combination
 * is always a real, bookmarkable URL. This module only auto-submits the
 * form when a [data-auto-submit] control changes (checkboxes, the sort
 * select) - the price range inputs deliberately have no data-auto-submit
 * and rely on their own "apply" button instead, so a request isn't fired
 * on every keystroke.
 */
function init() {
    $(document).on('change', '[data-module="catalog-filters"] [data-auto-submit]', function () {
        $(this).closest('form').trigger('submit');
    });
}

export default { init };
