(function (wp, config) {
  'use strict';
  if (!wp || !config) return;
  const el = wp.element.createElement;
  const Fragment = wp.element.Fragment;
  const { InspectorControls, MediaUpload, MediaUploadCheck, useBlockProps } = wp.blockEditor;
  const { PanelBody, TextControl, TextareaControl, RangeControl, ToggleControl, ColorPalette, Button, SelectControl } = wp.components;
  const colors = [
    { name:'HPR red', color:'#c90020' }, { name:'Ink', color:'#111212' },
    { name:'Paper', color:'#fafafa' }, { name:'Soft gray', color:'#e8e8e8' }, { name:'White', color:'#ffffff' }
  ];
  const icons = ['document','flask','shield','truck','book','support','account','cart','resource-coa','resource-research','resource-shipping'].map(x => ({ label:x, value:x }));
  const imageUrl = v => v && (v.url || (v.file ? window.HPRThemeImages + v.file : ''));
  function control(field, value, change, key) {
    const props = { key, label:field.label, onChange:change };
    if (field.control === 'media') {
      return el('div', {key}, el('p', {}, field.label),
        imageUrl(value) && el('img', {src:imageUrl(value), alt:'', style:{width:'100%',maxHeight:'120px',objectFit:'contain'}}),
        el(MediaUploadCheck, {}, el(MediaUpload, {allowedTypes:['image'], value:value && value.id,
          onSelect:m => change({id:m.id || 0, url:m.url || '', file:''}),
          render:({open}) => el(Button, {variant:'secondary',onClick:open}, 'Choose image')})),
        el(Button, {variant:'tertiary',onClick:() => change({id:0,url:'',file:''})}, 'Clear'));
    }
    if (field.control === 'list') {
      const list = Array.isArray(value) ? value : [];
      const replace = (i, k, v) => change(list.map((item, n) => n === i ? {...item, [k]:v} : item));
      const add = () => {
        const item = {};
        Object.keys(field.children).forEach(k => { item[k] = field.children[k].default; });
        change([...list, item]);
      };
      const move = (i, delta) => {
        const next = [...list]; [next[i],next[i+delta]] = [next[i+delta],next[i]]; change(next);
      };
      return el('div', {key}, el('p', {}, field.label),
        ...list.map((item,i) => el(PanelBody, {key:i,title:item.title || 'Item ' + (i+1),initialOpen:false},
          ...Object.keys(field.children).map(k => control(field.children[k],item[k],v => replace(i,k,v),k)),
          el(Button,{variant:'tertiary',disabled:i===0,onClick:()=>move(i,-1)},'Move up'),
          el(Button,{variant:'tertiary',disabled:i===list.length-1,onClick:()=>move(i,1)},'Move down'),
          el(Button,{variant:'secondary',isDestructive:true,onClick:()=>change(list.filter((_,n)=>n!==i))},'Remove'))),
        el(Button,{variant:'secondary',onClick:add},'Add item'));
    }
    if (field.control === 'lines') return el(TextareaControl,{...props,value:(value || []).join('\n'),onChange:v=>change(v.split('\n'))});
    if (field.control === 'color') return el('div',{key},el('p',{},field.label),
      el(ColorPalette,{colors,value,onChange:v=>change(v || field.default),clearable:false}));
    if (field.control === 'icon') return el(SelectControl,{...props,value,options:icons});
    if (field.control === 'select') return el(SelectControl,{...props,value,options:field.options || []});
    if (field.type === 'boolean') return el(ToggleControl,{...props,checked:!!value});
    if (field.type === 'number') return el(RangeControl,{...props,value:Number(value),min:field.min,max:field.max});
    if (field.control === 'textarea') return el(TextareaControl,{...props,value:value || ''});
    return el(TextControl,{...props,value:value || ''});
  }
  Object.keys(config).forEach(name => {
    const spec = config[name], attributes = {};
    Object.keys(spec.fields).forEach(k => {
      const f = spec.fields[k]; attributes[k] = {type:f.type,default:f.default};
    });
    wp.blocks.registerBlockType('hpr/' + name, {
      apiVersion:3, title:spec.title, category:'design', icon:'layout', attributes,
      supports:{html:false,multiple:true},
      edit:({attributes:a,setAttributes}) => {
        const props = useBlockProps({className:'hpr-editor-preview'});
        const first = name === 'hero' && a.slides && a.slides[0];
        const label = first ? [first.title,first.accent,first.suffix].join(' ') : (name === 'page-heading' ? [a.title || spec.title,a.accent].filter(Boolean).join(' — ') : (a.title || a.text || spec.title));
        return el(Fragment, {},
          el(InspectorControls, {}, el(PanelBody,{title:spec.title,initialOpen:true},
            ...Object.keys(spec.fields).map(k => control(spec.fields[k],a[k],v=>setAttributes({[k]:v}),k)))),
          el('div', props, el('strong',{},label),
            first && imageUrl(first.image) && el('img',{src:imageUrl(first.image),alt:'',style:{maxWidth:'200px',maxHeight:'140px',display:'block'}}),
            el('small',{},'Select this block to edit its settings.')));
      },
      save:() => null
    });
  });
})(window.wp, window.HPRBlockConfig);
