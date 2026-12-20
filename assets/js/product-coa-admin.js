document.addEventListener('DOMContentLoaded', () => {
    const rows = document.getElementById('hpr-coa-rows');
    if (!rows) return;
    let index = rows.children.length;
    document.getElementById('hpr-coa-add').addEventListener('click', () => {
        const fragment = document.getElementById('hpr-coa-template').content.cloneNode(true);
        fragment.querySelectorAll('[data-coa-field]').forEach(input => {
            input.name = 'hpr_coa_records[' + index + '][' + input.dataset.coaField + ']';
        });
        rows.append(fragment);
        index++;
    });
    rows.addEventListener('click', event => {
        const button = event.target.closest('button');
        if (!button) return;
        if (button.classList.contains('hpr-coa-remove')) button.closest('fieldset').remove();
        if (button.classList.contains('hpr-coa-media')) {
            const input = button.parentElement.querySelector('[data-coa-field="document"]');
            const frame = wp.media({title: 'Select original certificate', multiple: false});
            frame.on('select', () => { input.value = frame.state().get('selection').first().toJSON().url; });
            frame.open();
        }
    });
});
