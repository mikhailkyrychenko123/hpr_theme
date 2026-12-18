(function ($, api, wp) {
  'use strict';
  if (!api) return;

  const editorOptions = {
    tinymce: {
      toolbar1: 'formatselect,bold,italic,bullist,numlist,blockquote,link,unlink,undo,redo',
      toolbar2: 'alignleft,aligncenter,alignright,outdent,indent,forecolor,removeformat,charmap,fontsizeselect',
      browser_spellcheck: false,
      gecko_spellcheck: false,
      content_style: 'html,body{background:#fff!important;color:#222!important}body{font-family:Arial,sans-serif;font-size:14px;}',
      setup: function (editor) {
        const stripBookmarks = function (content) {
          return String(content || '')
            .replace(/<span\b(?=[^>]*data-mce-type=["']bookmark["'])[^>]*>[\s\S]*?<\/span>/gi, '')
            .replace(/<span\b(?=[^>]*class=["'][^"']*mce_SELRES_(?:start|end))[^>]*>[\s\S]*?<\/span>/gi, '');
        };
        editor.on('BeforeSetContent', function (event) { event.content = stripBookmarks(event.content); });
        editor.on('GetContent', function (event) { event.content = stripBookmarks(event.content); });
        editor.on('init', function () {
          const textarea = document.getElementById(editor.id);
          const wrap = textarea && textarea.closest('.wp-editor-wrap');
          if (wrap) {
            wrap.classList.add('tmce-active');
            wrap.classList.remove('html-active');
          }
        });
        editor.on('change keyup undo redo', function () {
          const textarea = document.getElementById(editor.id);
          if (textarea) textarea.dispatchEvent(new Event('input', { bubbles: true }));
        });
      }
    },
    quicktags: true
  };

  function stripBookmarks(content) {
    return String(content || '')
      .replace(/<span\b(?=[^>]*data-mce-type=["']bookmark["'])[^>]*>[\s\S]*?<\/span>/gi, '')
      .replace(/<span\b(?=[^>]*class=["'][^"']*mce_SELRES_(?:start|end))[^>]*>[\s\S]*?<\/span>/gi, '')
      .replace(/<span\b(?=[^>]*mce_SELRES_(?:start|end))[^>]*>[\s\S]*?<\/span>/gi, '')
      .replace(/[\u200B-\u200D\uFEFF]/g, '');
  }

  function editorContent(textarea) {
    const editor = wp && wp.editor && wp.editor.getContent ? wp.editor.getContent(textarea.id) : null;
    const tiny = window.tinymce && window.tinymce.get(textarea.id);
    const content = tiny ? tiny.getContent() : (editor || textarea.value);
    return stripBookmarks(content);
  }

  function initializeEditor(textarea, attempts) {
    attempts = attempts || 0;
    if (!textarea || !textarea.id || window.tinymce && window.tinymce.get(textarea.id)) return;
    if (!wp || !wp.editor || !wp.editor.initialize || !window.tinymce) {
      if (attempts < 40) window.setTimeout(function () { initializeEditor(textarea, attempts + 1); }, 150);
      return;
    }
    if (textarea.dataset.hprEditorInitRequested === '1') return;
    textarea.value = stripBookmarks(textarea.value);
    textarea.dataset.hprEditorInitRequested = '1';
    try {
      wp.editor.initialize(textarea.id, editorOptions);
    } catch (error) {
      delete textarea.dataset.hprEditorInitRequested;
      if (attempts < 40) window.setTimeout(function () { initializeEditor(textarea, attempts + 1); }, 150);
    }
  }

  function labelEditorModes(container) {
    if (!container) return;
    const wrappers = container.matches && container.matches('.wp-editor-wrap')
      ? [container].concat(Array.from(container.querySelectorAll('.wp-editor-wrap')))
      : Array.from(container.querySelectorAll('.wp-editor-wrap'));
    wrappers.forEach(function (editor) {
      const visuals = Array.from(editor.querySelectorAll('.wp-switch-editor.switch-tmce'));
      const codes = Array.from(editor.querySelectorAll('.wp-switch-editor.switch-html'));
      visuals.slice(1).forEach(function (button) { button.remove(); });
      codes.slice(1).forEach(function (button) { button.remove(); });
      const visual = visuals[0];
      const code = codes[0];
      const textarea = editor.querySelector('textarea.wp-editor-area');
      if (textarea) { textarea.setAttribute('spellcheck', 'false'); textarea.style.setProperty('color', '#222', 'important'); textarea.style.setProperty('background-color', '#fff', 'important'); textarea.style.fontSize = '14px'; }
      if (visual) { visual.textContent = 'Visual'; visual.setAttribute('aria-label', 'Visual editor'); }
      if (code) { code.textContent = 'Code'; code.setAttribute('aria-label', 'Code editor'); }
      const tiny = textarea && window.tinymce && window.tinymce.get(textarea.id);
      const body = tiny && tiny.getBody();
      if (body) {
        body.setAttribute('spellcheck', 'false');
        body.style.fontFamily = 'Arial, sans-serif';
        body.style.fontSize = '14px';
        body.style.setProperty('color', '#222', 'important');
        body.style.setProperty('background-color', '#fff', 'important');
      }
    });
  }

  function watchEditor(textarea, callback) {
    let attempts = 0;
    function attach() {
      const editor = window.tinymce && window.tinymce.get(textarea.id);
      if (editor) {
        labelEditorModes(textarea.closest('.wp-editor-wrap'));
        const body = editor.getBody();
        if (body) {
          body.setAttribute('spellcheck', 'false');
          body.style.fontFamily = 'Arial, sans-serif';
          body.style.fontSize = '14px';
          body.style.setProperty('color', '#222', 'important');
          body.style.setProperty('background-color', '#fff', 'important');
        }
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

    list.addEventListener('input', sync);
    list.addEventListener('change', sync);
    list.addEventListener('click', function (event) {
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
      const html = template.innerHTML.replaceAll('__INDEX__', String(index));
      const wrapper = document.createElement('div');
      wrapper.innerHTML = html;
      const row = wrapper.firstElementChild;
      list.appendChild(row);
      const textarea = row.querySelector('textarea');
      initializeEditor(textarea);
      labelEditorModes(row);
      watchEditor(textarea, sync);
      row.querySelector('.hpr-shared-tab-title').focus();
      sync();
    });

    list.querySelectorAll('textarea').forEach(function (textarea) {
      textarea.value = stripBookmarks(textarea.value);
      initializeEditor(textarea);
      watchEditor(textarea, sync);
    });
    labelEditorModes(container);
    window.setTimeout(function () { labelEditorModes(container); }, 300);
  }

  function bindRichTextControl(control) {
    const container = control.container[0];
    const textarea = container && container.querySelector('textarea.wp-editor-area');
    if (!textarea) return;
    const sync = function () { control.setting.set(editorContent(textarea)); };
    const cleanExistingContent = stripBookmarks(textarea.value);
    if (cleanExistingContent !== textarea.value) {
      textarea.value = cleanExistingContent;
      control.setting.set(cleanExistingContent);
    }
    textarea.addEventListener('input', sync);
    textarea.addEventListener('change', sync);
    initializeEditor(textarea);
    watchEditor(textarea, sync);
    labelEditorModes(container);
    container.addEventListener('click', function (event) {
      const switchButton = event.target.closest('.wp-switch-editor');
      if (!switchButton) return;
      const editor = textarea.id && window.tinymce && window.tinymce.get(textarea.id);
      if (editor && switchButton.classList.contains('switch-html')) {
        textarea.value = stripBookmarks(editor.getContent());
      } else {
        textarea.value = stripBookmarks(textarea.value);
      }
    }, true);
    window.setTimeout(function () { labelEditorModes(container); }, 300);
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
    api.control('hpr_product_coa_content', bindRichTextControl);
    api.control('hpr_product_preview_product_id', bindProductPreviewControl);
  });
})(window.jQuery, window.wp && window.wp.customize, window.wp);
