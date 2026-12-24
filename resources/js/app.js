import $ from 'jquery';

window.$ = window.jQuery = $;

import Toast from './core/toast';
import Loader from './core/loader';
import Modal from './core/modal';
import Form from './core/form';
import Ajax from './core/ajax';
import Events from './core/events';

window.Dersey = window.Dersey || {};
window.Dersey.ajax = Ajax;
window.Dersey.toast = Toast;
window.Dersey.events = Events;

let resolveMotion;
// `enabled` is read synchronously so it's available immediately, independent
// of whether (or when) the motion bundle itself loads - see the window
// 'load' handler below.
// `ready` resolves to core/motion.js once it runs, or to null under reduced
// motion; unlike the motion:ready event, it still answers a late subscriber.
window.Dersey.motion = {
    enabled: !window.matchMedia('(prefers-reduced-motion: reduce)').matches,
    ready: new Promise((resolve) => {
        resolveMotion = resolve;
    }),
    core: null,
};

/**
 * Feature modules (cart, filters, ...) are none of this batch's business —
 * this registry exists so a later batch only has to add one line here and
 * drop a modules/<name>.js file, not touch this bootstrapping code again.
 * A module only loads and runs if its own [data-module="name"] element is
 * actually present on the page — nothing here runs for every page by
 * default.
 */
const modules = {
    // Keys are kebab-case on purpose - they're matched directly against
    // each element's data-module="..." value below, not camelCased.
    header: () => import('./modules/header'),
    'mega-menu': () => import('./modules/mega-menu'),
    'mobile-nav': () => import('./modules/mobile-nav'),
    'cart-drawer': () => import('./modules/cart-drawer'),
    search: () => import('./modules/search'),
    'catalog-filters': () => import('./modules/catalog-filters'),
    'product-variant-picker': () => import('./modules/product-variant-picker'),
    'product-reviews': () => import('./modules/product-reviews'),
};

let modulesStarted = Promise.resolve();

$(function () {
    Toast.init();
    Loader.init();
    Modal.init();
    Form.init();

    modulesStarted = Promise.all(
        Object.entries(modules)
            .filter(([name]) => document.querySelector(`[data-module="${name}"]`))
            .map(([name, load]) =>
                load()
                    .then((module) => module.default.init())
                    // One broken module must not hold motion back for the rest.
                    .catch((error) => console.error(`Module "${name}" failed to start`, error))
            )
    );

    Events.emit('app:ready');
});

// GSAP + Lenis are a genuinely heavy pair for something this batch only
// initializes, never animates with — deferred past window.load so they
// never compete with anything the page actually needs first, and
// dynamically imported only when motion is allowed. For
// prefers-reduced-motion, this branch never runs at all: the bundle is
// never requested, not just skipped after downloading.
$(window).on('load', function () {
    if (!window.Dersey.motion.enabled) {
        resolveMotion(null);
        return;
    }

    // Waiting for the modules means every one of them has subscribed to
    // motion:ready (e.g. modules/header.js) before it fires, however slowly
    // its own file arrived.
    Promise.all([import('./core/motion'), modulesStarted]).then(([{ default: motion }]) => {
        motion.init();
        window.Dersey.motion.core = motion;
        Events.emit('motion:ready', motion);
        resolveMotion(motion);
    });
});
