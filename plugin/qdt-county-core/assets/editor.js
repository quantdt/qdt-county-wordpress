/*
 * The QDT County editor additions, with no build step:
 * 1. A "details" panel with the fields of each content type.
 * 2. The editor versions of the server-rendered QDT blocks.
 */
(function (wp, cfg) {
  'use strict';
  if (!wp || !cfg) { return; }
  var el = wp.element.createElement;
  var C = wp.components;
  var useSelect = wp.data.useSelect;
  var useEntityProp = wp.coreData.useEntityProp;
  var Panel = (wp.editor && wp.editor.PluginDocumentSettingPanel) || (wp.editPost && wp.editPost.PluginDocumentSettingPanel);

  function Control(props) {
    var key = props.name, f = props.field, value = props.value, set = props.onChange;
    var label = f[0], kind = f[1], options = f[2] || [];
    if (kind === 'select' || kind === 'department') {
      var opts = kind === 'department' ? cfg.departments : options.map(function (o) { return { value: o, label: o }; });
      return el(C.SelectControl, {
        label: label, value: value || '', __nextHasNoMarginBottom: true,
        options: [{ value: '', label: 'Select' }].concat(opts),
        onChange: function (v) { set(key, v); }
      });
    }
    if (kind === 'textarea') {
      return el(C.TextareaControl, { label: label, value: value || '', onChange: function (v) { set(key, v); }, __nextHasNoMarginBottom: true });
    }
    var type = { url: 'url', email: 'email', date: 'date', datetime: 'datetime-local', number: 'number' }[kind] || 'text';
    var shown = value || '';
    if (kind === 'datetime' && shown) { shown = shown.slice(0, 16); }
    return el(C.TextControl, {
      label: label, type: type, value: shown, __nextHasNoMarginBottom: true,
      onChange: function (v) { set(key, kind === 'number' ? parseInt(v || '0', 10) : (kind === 'datetime' && v ? v + ':00' : v)); }
    });
  }

  function DetailsPanel() {
    var postType = useSelect(function (select) { return select('core/editor').getCurrentPostType(); }, []);
    var def = cfg.schema[postType];
    var entity = useEntityProp('postType', postType, 'meta');
    var meta = entity[0] || {}, setMeta = entity[1];
    if (!def || !Panel) { return null; }
    function set(key, v) { var next = {}; next[key] = v; setMeta(Object.assign({}, meta, next)); }
    return el(Panel, { name: 'qdt-details', title: def.title, className: 'qdt-details' },
      Object.keys(def.fields).map(function (key) {
        return el('div', { key: key, style: { marginBottom: '12px' } },
          el(Control, { name: key, field: def.fields[key], value: meta[key], onChange: set }));
      }));
  }

  wp.plugins.registerPlugin('qdt-details', { render: DetailsPanel });

  (cfg.blocks || []).forEach(function (b) {
    if (wp.blocks.getBlockType(b.name)) { return; }
    wp.blocks.registerBlockType(b.name, {
      apiVersion: 3,
      title: b.title,
      category: 'widgets',
      icon: 'admin-site-alt3',
      attributes: b.attributes || {},
      supports: { html: false },
      edit: function (props) {
        return el('div', wp.blockEditor ? wp.blockEditor.useBlockProps() : {},
          el(wp.serverSideRender, { block: b.name, attributes: props.attributes }));
      },
      save: function () { return null; }
    });
  });
})(window.wp, window.qdtEditor);
