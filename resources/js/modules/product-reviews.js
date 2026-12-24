import $ from 'jquery';
import Ajax from '../core/ajax';

/**
 * "Show more" on the product page's reviews. Page 1 is already in the HTML;
 * each click appends the next page and the button goes away after the last.
 * Errors (and re-enabling the button after one) are core/ajax.js's job.
 */
function init() {
    const $root = $('[data-module="product-reviews"]');
    const $list = $root.find('[data-reviews-list]');
    const $more = $root.find('[data-reviews-more]');
    const $skeleton = $root.find('[data-reviews-skeleton]');

    $more.on('click', function () {
        $skeleton.prop('hidden', false);

        Ajax.request({
            url: $more.data('url'),
            data: { page: $more.data('nextPage') },
            $trigger: $more,
        })
            .done((response) => {
                // Trusted HTML: the same escaped Blade partial as page 1.
                const $items = $($.parseHTML(response.html)).filter('[data-review]');
                $list.append($items);

                // Keyboard and screen-reader users continue from the first
                // new review instead of being left on a button that moved.
                $items.first().attr('tabindex', '-1').trigger('focus');

                if (response.nextPage) {
                    $more.data('nextPage', response.nextPage);
                } else {
                    $more.remove();
                }
            })
            .always(() => $skeleton.prop('hidden', true));
    });
}

export default { init };
