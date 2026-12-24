import $ from 'jquery';

/**
 * Product page variant selection (Batch 4.3) - reads every variant
 * combination pre-rendered into data-variants (see ProductController::
 * variantsPayload()'s docblock for why this is not an AJAX round trip: no
 * new core/ajax.js endpoint, and a product's variant count is always
 * small). Picking an attribute value finds the one variant whose full set
 * of selected value ids matches, then swaps price/availability text and,
 * when the changed attribute is a color with tagged gallery images, the
 * main image.
 */
function lang(key) {
    return window.Dersey?.lang?.[key] ?? key;
}

function findVariant(variants, selectedValueIds) {
    return variants.find((variant) => {
        if (variant.valueIds.length !== selectedValueIds.length) return false;

        return variant.valueIds.every((id) => selectedValueIds.includes(id));
    });
}

function init() {
    const $root = $('[data-module="product-variant-picker"]');
    if (!$root.length) return;

    let variants = [];
    let gallery = { all: [], byColor: {} };

    try {
        variants = JSON.parse($root.attr('data-variants') || '[]');
        gallery = JSON.parse($root.attr('data-gallery') || '{"all":[],"byColor":{}}');
    } catch (error) {
        return;
    }

    function selectedValueIds() {
        return $root
            .find('[data-variant-option]:checked')
            .map(function () {
                return Number($(this).data('valueId'));
            })
            .get();
    }

    function showImage(image) {
        if (!image) return;

        // srcset has to change too: when present, the browser ignores src.
        // null removes the attribute (resized copies not ready yet).
        $('#product-main-image').attr('srcset', image.srcset ?? null).attr({
            src: image.url,
            alt: image.alt,
            width: image.width,
            height: image.height,
        });
    }

    function applyVariant(variant) {
        if (!variant) return;

        $('#product-price').text(variant.price);

        const $compare = $('#product-compare-price');
        if (variant.compareAtPrice) {
            $compare.text(variant.compareAtPrice).removeClass('hidden');
        } else {
            $compare.addClass('hidden').text('');
        }

        $('#product-availability')
            .text(variant.inStock ? lang('product_in_stock') : lang('product_out_of_stock'))
            .toggleClass('text-success-700', variant.inStock)
            .toggleClass('text-danger-700', !variant.inStock);
    }

    $root.on('change', '[data-variant-option]', function () {
        applyVariant(findVariant(variants, selectedValueIds()));

        const valueId = Number($(this).data('valueId'));
        const imageIndexes = gallery.byColor[valueId];
        if (imageIndexes && imageIndexes.length) {
            showImage(gallery.all[imageIndexes[0]]);
        }
    });

    $root.on('click', '[data-gallery-thumb]', function () {
        showImage(gallery.all[Number($(this).data('galleryThumb'))]);
    });
}

export default { init };
