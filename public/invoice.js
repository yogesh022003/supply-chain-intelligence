document.querySelectorAll('[data-add-line]').forEach((button) => {
    const form = button.closest('form');
    const lines = form.querySelector('[data-lines]');
    const template = form.querySelector('[data-line-template]');
    let index = Math.max(-1, ...Array.from(lines.querySelectorAll('[data-line] input:first-child'), (input) =>
        Number(input.name.match(/^lines\[(\d+)\]/)?.[1] ?? -1))) + 1;

    function updateButtons() {
        const removeButtons = lines.querySelectorAll('[data-remove-line]');
        removeButtons.forEach((remove) => { remove.disabled = removeButtons.length <= 1; });
        button.disabled = removeButtons.length >= 100;
    }

    button.addEventListener('click', () => {
        const fragment = template.content.cloneNode(true);
        fragment.querySelectorAll('[name]').forEach((field) => {
            field.name = field.name.replace('__INDEX__', String(index));
        });
        index += 1;
        lines.append(fragment);
        lines.lastElementChild.querySelector('input').focus();
        updateButtons();
    });

    lines.addEventListener('click', (event) => {
        const remove = event.target.closest('[data-remove-line]');
        if (remove && !remove.disabled) {
            remove.closest('[data-line]').remove();
            updateButtons();
            button.focus();
        }
    });

    updateButtons();
});

const pdf = document.querySelector('[data-pdf-frame]');
if (pdf) {
    document.querySelectorAll('[data-pdf-page]').forEach((link) => {
        link.addEventListener('click', (event) => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            pdf.src = link.href;
            pdf.scrollIntoView({ block: 'nearest' });
        });
    });
}
