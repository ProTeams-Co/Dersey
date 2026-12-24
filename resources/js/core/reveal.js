import $ from 'jquery';

/**
 * The storefront's entrance patterns (dersey-ui §4). Content is always in its
 * final state in the HTML; these only ever hide something in order to bring
 * it in, which gives three guarantees without any CSS:
 *
 * - No flash: an element the visitor may already have seen (on or above the
 *   fold when this runs) is left alone, never hidden and re-shown.
 * - Reduced motion: motion.ready resolves to null, so nothing is touched.
 * - If the motion bundle never loads, the page is simply still.
 *
 * gsap comes from motion.ready rather than an import, so a module using this
 * can't pull the library in early or for a reduced-motion visitor.
 */

const START = 'top 85%';

function whenReady(run) {
    window.Dersey.motion.ready.then((motion) => {
        if (motion) run(motion.gsap);
    });
}

function belowTheFold(targets) {
    return $(targets)
        .toArray()
        .filter((el) => el.getBoundingClientRect().top >= window.innerHeight);
}

/**
 * A CSS transition on the same properties would fight every frame GSAP
 * writes, so it's off until the entrance ends; clearing the inline styles
 * then hands the element back to its own classes (hover effects included).
 */
function enter(gsap, targets, from, to) {
    gsap.set(targets, { transition: 'none' });
    gsap.fromTo(targets, from, {
        ...to,
        clearProps: 'opacity,transform,clipPath,transition',
        scrollTrigger: { trigger: [].concat(targets)[0], start: START, once: true },
    });
}

const FADE_FROM = { opacity: 0, y: 24 };
const FADE_TO = { opacity: 1, y: 0, duration: 0.7, ease: 'power3.out' };

/** Each element enters on its own as it's reached. */
export function reveal(targets) {
    whenReady((gsap) => belowTheFold(targets).forEach((el) => enter(gsap, el, FADE_FROM, FADE_TO)));
}

/** A group (one grid row, a list) enters together, one after another. */
export function revealStagger(targets) {
    whenReady((gsap) => {
        const elements = belowTheFold(targets);
        if (elements.length) enter(gsap, elements, FADE_FROM, { ...FADE_TO, stagger: 0.07 });
    });
}

/** The parent needs overflow-hidden, or the 1.08 scale spills out of it. */
export function revealImage(targets) {
    whenReady((gsap) =>
        belowTheFold(targets).forEach((el) =>
            enter(
                gsap,
                el,
                { scale: 1.08, clipPath: 'inset(0 0 100% 0)' },
                { scale: 1, clipPath: 'inset(0 0 0% 0)', duration: 1.1, ease: 'expo.out' }
            )
        )
    );
}

/**
 * Editorial hero image only - never product cards. Safe above the fold: it
 * starts from the resting position and moves only as the hero scrolls away.
 */
export function parallax(target) {
    whenReady((gsap) => {
        const [el] = $(target).toArray();
        if (!el) return;

        gsap.set(el, { transition: 'none' });
        gsap.to(el, {
            yPercent: 12,
            ease: 'none',
            scrollTrigger: { trigger: el.closest('section') ?? el.parentElement, start: 'top top', end: 'bottom top', scrub: true },
        });
    });
}
