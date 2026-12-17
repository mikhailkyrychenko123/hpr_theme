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
        toolbar2: 'alignleft,aligncenter,alignright,outdent,indent,forecolor,removeformat,charmap,fontsizeselect'
      },
      quicktags: true
    });
  }

  function insertImage(button) {
    if (!window.wp || !wp.media) return;
    const row = button.closest('.hpr-product-custom-tab-row');
    const textarea = row && row.querySelector('textarea');
    if (!textarea) return;
    const frame = wp.media({ title: 'Select an image', button: { text: 'Insert image' }, multiple: false, library: { type: 'image' } });
    frame.on('select', function () {
      const attachment = frame.state().get('selection').first().toJSON();
      const image = document.createElement('img');
      image.src = attachment.url;
      image.alt = attachment.alt || '';
      const editor = window.tinymce && window.tinymce.get(textarea.id);
      if (editor) editor.insertContent(image.outerHTML);
      else textarea.value += image.outerHTML;
    });
    frame.open();
  }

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
    initializeEditor(list.lastElementChild.querySelector('textarea'));
    list.lastElementChild.querySelector('input').focus();
  });

  list.addEventListener('click', function (event) {
    const imageButton = event.target.closest('.hpr-product-tab-image');
    if (imageButton) {
      insertImage(imageButton);
      return;
    }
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
