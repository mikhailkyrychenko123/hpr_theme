(function () {
  const list = document.querySelector('.hpr-product-custom-tab-list');
  const template = document.querySelector('#hpr-product-tab-template');
  const addButton = document.querySelector('.hpr-add-product-tab');
  const mode = document.querySelector('#_hpr_fda_disclaimer_mode');

  function updateDisclaimerFields() {
    const showCustom = mode && mode.value === 'custom';
    document.querySelectorAll('.hpr-fda-custom-field').forEach(function (field) {
      field.style.display = showCustom ? '' : 'none';
    });
  }

  if (mode) {
    mode.addEventListener('change', updateDisclaimerFields);
    updateDisclaimerFields();
  }
  if (!list || !template || !addButton) return;

  function initializeEditor(textarea) {
    if (!textarea || !window.wp || !wp.editor || !wp.editor.initialize) return;
    wp.editor.initialize(textarea.id, {
      tinymce: {
        toolbar1: 'formatselect,bold,italic,bullist,numlist,blockquote,link,unlink,undo,redo',
        toolbar2: 'alignleft,aligncenter,alignright,outdent,indent,forecolor,removeformat,charmap,fontsizeselect',
        browser_spellcheck: false,
        gecko_spellcheck: false,
        content_style: 'body{font-family:Arial,sans-serif;font-size:14px;color:#222;}'
      },
      quicktags: true
    });
  }

  function labelEditorModes(container) {
    if (!container) return;
    container.querySelectorAll('.wp-editor-wrap').forEach(function (editor) {
      const visual = editor.querySelector('.wp-switch-editor.switch-tmce');
      const code = editor.querySelector('.wp-switch-editor.switch-html');
      const textarea = editor.querySelector('textarea.wp-editor-area');
      if (textarea) { textarea.setAttribute('spellcheck', 'false'); textarea.style.color = '#222'; textarea.style.fontSize = '14px'; }
      if (visual) { visual.textContent = 'Visual'; visual.setAttribute('aria-label', 'Visual editor'); }
      if (code) { code.textContent = 'Code'; code.setAttribute('aria-label', 'Code editor'); }
      const tiny = textarea && window.tinymce && window.tinymce.get(textarea.id);
      const body = tiny && tiny.getBody();
      if (body) {
        body.setAttribute('spellcheck', 'false');
        body.style.fontFamily = 'Arial, sans-serif';
        body.style.fontSize = '14px';
        body.style.color = '#222';
      }
    });
  }


  labelEditorModes(document);

  function nextIndex() {
    let highest = -1;
    list.querySelectorAll('[name^="hpr_product_custom_tabs["]').forEach(function (field) {
      const match = field.name.match(/hpr_product_custom_tabs\[(\d+)\]/);
      if (match) highest = Math.max(highest, Number(match[1]));
    });
    return highest + 1;
  }

  addButton.addEventListener('click', function () {
    if (list.querySelectorAll('.hpr-product-custom-tab-row').length >= 10) {
      addButton.disabled = true;
      addButton.textContent = 'Maximum of 10 product tabs';
      return;
    }
    const index = nextIndex();
    const wrapper = document.createElement('div');
    wrapper.innerHTML = template.innerHTML.replaceAll('__INDEX__', String(index));
    list.appendChild(wrapper.firstElementChild);
    const row = list.lastElementChild;
    const textarea = row.querySelector('textarea');
    initializeEditor(textarea);
    labelEditorModes(row);
    row.querySelector('input').focus();
  });

  list.addEventListener('click', function (event) {
    const button = event.target.closest('.hpr-remove-product-tab');
    if (!button) return;
    const row = button.closest('.hpr-product-custom-tab-row');
    const textarea = row && row.querySelector('textarea');
    if (textarea && window.wp && wp.editor && wp.editor.remove) wp.editor.remove(textarea.id);
    if (row) row.remove();
    if (list.querySelectorAll('.hpr-product-custom-tab-row').length < 10) {
      addButton.disabled = false;
      addButton.textContent = 'Add a product tab';
    }
  });
}());
