(function () {
  'use strict';
  function init() {
    const select = document.getElementById('hpr-heading-select');
    const clear = document.getElementById('hpr-heading-clear');
    const id = document.getElementById('hpr-heading-image');
    const preview = document.getElementById('hpr-heading-preview');
    if (!select || !clear || !id || !preview || !window.wp || !wp.media) return;
    let frame;
    select.addEventListener('click', () => {
      if (!frame) {
        frame = wp.media({title:'Choose heading image',button:{text:'Use image'},multiple:false});
        frame.on('select', () => {
          const image = frame.state().get('selection').first().toJSON();
          id.value = image.id;
          const img = document.createElement('img');
          img.src = image.sizes && image.sizes.thumbnail ? image.sizes.thumbnail.url : image.url;
          img.alt = '';
          img.style.maxWidth = '100%';
          preview.replaceChildren(img);
        });
      }
      frame.open();
    });
    clear.addEventListener('click', () => {id.value = '0'; preview.replaceChildren();});
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
