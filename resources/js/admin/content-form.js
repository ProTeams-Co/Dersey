import $ from 'jquery';
import Editor from './editor';

/**
 * Batch 3.5-C1 - shared between the Pages and Posts forms, which both have
 * the exact same "content" locale-tab shape: a [data-editor-lazy] CKEditor
 * field per locale panel inside a translatable-tabs group, where only the
 * first locale's panel is visible on page load (same reasoning
 * product-form.js's own translations tab already documents - mounting
 * CKEditor on a hidden element is broken, and editor.js's own bulk init()
 * would do exactly that here since the field is in the DOM from the start).
 *
 * The click handler defers its init check with setTimeout(fn, 0) rather
 * than relying on running after translatable-tabs.blade.php's own
 * hidden-toggling handler - both are delegated on the same
 * [data-tab-trigger] click, and which one jQuery calls first depends on
 * script registration order, not something this file should have to know
 * about. Deferring to the next tick means the toggle has already happened
 * by the time this runs, regardless of binding order.
 */

function initEditorsIn($panel) {
    $panel.find('[data-editor-lazy]').each(function () {
        if ($(this).data('editorInitialized')) return;
        $(this).data('editorInitialized', true);
        Editor.initEditor(this);
    });
}

function init() {
    $('[data-translatable-tabs] [data-tab-panel]:not([hidden])').each(function () {
        initEditorsIn($(this));
    });

    $(document).on('click', '[data-translatable-tabs] [data-tab-trigger]', function () {
        const $tabsRoot = $(this).closest('[data-tabs]');
        const key = $(this).data('tabTrigger');

        setTimeout(() => {
            initEditorsIn($tabsRoot.find('[data-tab-panel="' + key + '"]'));
        }, 0);
    });
}

export default { init };
