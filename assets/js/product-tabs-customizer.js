(function ($, api, wp) {
  'use strict';

  const editorOptions = {
    tinymce: {
      toolbar1: 'formatselect,bold,italic,bullist,numlist,blockquote,link,unlink,undo,redo',
      toolbar2: 'alignleft,aligncenter,alignright,outdent,indent,forecolor,removeformat,charmap,fontsizeselect',
      setup: function (editor) {
        editor.on('change keyup undo redo', function () {
          const textarea = document.getElementById(editor.id);
          if (textarea) textarea.dispatchEvent(new Event('input', { bubbles: true }));
        });
      }
    },
    quicktags: true
  };

  function editorContent(textarea) {
    const editor = wp && wp.editor && wp.editor.getContent ? wp.editor.getContent(textarea.id) : null;
    const tiny = window.tinymce && window.tinymce.get(textarea.id);
    return tiny ? tiny.getContent() : (editor || textarea.value);
  }

  function initializeEditor(textarea) {
    if (!wp || !wp.editor || !wp.editor.initialize || !textarea || window.tinymce && window.tinymce.get(textarea.id)) return;
    wp.editor.initialize(textarea.id, editorOptions);
  }

  function watchEditor(textarea, callback) {
    let attempts = 0;
    function attach() {
      const editor = window.tinymce && window.tinymce.get(textarea.id);
      if (editor) {
        if (!editor._hprChangeHandler) {
          editor._hprChangeHandler = true;
          editor.on('change keyup undo redo', callback);
        }
      } else if (attempts++ < 40) {
        window.setTimeout(attach, 100);
      }
    }
    attach();
  }

  function bindSharedTabs(control) {
    const container = control.container[0];
    const list = container.querySelector('.hpr-shared-tabs-list');
    const template = container.querySelector('.hpr-shared-tab-template');
    const addButton = container.querySelector('.hpr-add-shared-tab');
    if (!list || !template || !addButton) return;

    function sync() {
      const tabs = Array.from(list.querySelectorAll('.hpr-shared-tab-row')).map(function (row) {
        const textarea = row.querySelector('textarea');
        return {
          enabled: !!row.querySelector('.hpr-shared-tab-enabled').checked,
          title: row.querySelector('.hpr-shared-tab-title').value,
          content: editorContent(textarea)
        };
      });
      control.setting.set(JSON.stringify(tabs));
    }

    function insertImage(button) {
      if (!wp || !wp.media) return;
      const row = button.closest('.hpr-shared-tab-row');
      const textarea = row && row.querySelector('textarea');
      if (!textarea) return;
      const frame = wp.media({ title: 'Select an image', button: { text: 'Insert image' }, multiple: false, library: { type: 'image' } });
      frame.on('select', function () {
        const attachment = frame.state().get('selection').first().toJSON();
        const image = document.createElement('img');
        image.src = attachment.url;
        image.alt = attachment.alt || '';
        const html = image.outerHTML;
        const tiny = window.tinymce && window.tinymce.get(textarea.id);
        if (tiny) tiny.insertContent(html);
        else textarea.value += html;
        sync();
      });
      frame.open();
    }

    list.addEventListener('input', sync);
    list.addEventListener('change', sync);
    list.addEventListener('click', function (event) {
      const imageButton = event.target.closest('.hpr-shared-tab-image');
      if (imageButton) {
        insertImage(imageButton);
        return;
      }
      const removeButton = event.target.closest('.hpr-remove-shared-tab');
      if (removeButton) {
        const row = removeButton.closest('.hpr-shared-tab-row');
        const textarea = row && row.querySelector('textarea');
        if (textarea && wp && wp.editor && wp.editor.remove) wp.editor.remove(textarea.id);
        if (row) row.remove();
        sync();
      }
    });

    addButton.addEventListener('click', function () {
      const rows = list.querySelectorAll('.hpr-shared-tab-row');
      if (rows.length >= 20) {
        addButton.disabled = true;
        addButton.textContent = 'Maximum of 20 shared tabs';
        return;
      }
      const index = Date.now() + Math.floor(Math.random() * 1000);
      const html = template.textContent.replaceAll('__INDEX__', String(index));
      const wrapper = document.createElement('div');
      wrapper.innerHTML = html;
      const row = wrapper.firstElementChild;
      list.appendChild(row);
      const textarea = row.querySelector('textarea');
      initializeEditor(textarea);
      row.querySelector('.hpr-shared-tab-title').focus();
      sync();
    });

    list.querySelectorAll('textarea').forEach(function (textarea) {
      initializeEditor(textarea);
      watchEditor(textarea, sync);
    });
  }

  function bindRichTextControl(control) {
    const textarea = control.container.find('.hpr-customizer-rich-text')[0];
    if (!textarea) return;
    initializeEditor(textarea);
    watchEditor(textarea, function () { textarea.dispatchEvent(new Event('input', { bubbles: true })); });
    control.container.on('click', '.hpr-customizer-insert-image', function () {
      const frame = wp.media({ title: 'Select an image', button: { text: 'Insert image' }, multiple: false, library: { type: 'image' } });
      frame.on('select', function () {
        const attachment = frame.state().get('selection').first().toJSON();
        const image = document.createElement('img');
        image.src = attachment.url;
        image.alt = attachment.alt || '';
        const tiny = window.tinymce && window.tinymce.get(textarea.id);
        if (tiny) tiny.insertContent(image.outerHTML);
        else textarea.value += image.outerHTML;
        textarea.dispatchEvent(new Event('input', { bubbles: true }));
      });
      frame.open();
    });
  }

  function bindProductPreviewControl(control) {
    const section = api.section('hpr_product_page');
    function switchToProduct(productId) {
      const product = window.hprProductPreviewUrls && window.hprProductPreviewUrls[productId];
      if (product && product.url && api.previewer && api.previewer.previewUrl) {
        api.previewer.previewUrl(product.url);
      }
    }
    control.setting.bind('change', switchToProduct);
    if (section && section.expanded) {
      section.expanded.bind(function (expanded) {
        if (expanded) switchToProduct(control.setting.get());
      });
      if (section.expanded()) switchToProduct(control.setting.get());
    }
  }

  api.bind('ready', function () {
    api.control('hpr_product_shared_tabs', bindSharedTabs);
    api.control('hpr_product_fda_disclaimer_content', bindRichTextControl);
    api.control('hpr_product_preview_product_id', bindProductPreviewControl);
  });
})(jQuery, wp.customize, window.wp);
