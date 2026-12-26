// Going back on a UI v2 page: htmx restores a copy of the body, and Alpine then runs each
// x-teleport again. The copies teleported before the page was saved have lost their
// component, so they are marked when saving and removed when restoring.

const MARK = 'data-teleported';
const isTeleported = (element) => '_x_teleportBack' in element;

document.addEventListener('htmx:beforeHistorySave', () => {
    if (!document.querySelector('.ui-v2')) return;

    [...document.body.children].forEach((element) => element.toggleAttribute(MARK, isTeleported(element)));
});

// Not htmx:historyRestore: with view transitions on, that comes before the page is swapped in
document.addEventListener('htmx:afterSwap', () => {
    document.querySelectorAll(`body > [${MARK}]`).forEach((element) => {
        if (!isTeleported(element)) element.remove();
    });
});
