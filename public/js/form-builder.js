(function () {
  'use strict';

  var app = document.getElementById('fbApp');
  if (!app) return;

  var types = JSON.parse(document.getElementById('fbTypes').textContent);
  var state = JSON.parse(document.getElementById('fbSchema').textContent);
  var saveUrl = app.getAttribute('data-save-url');
  var publishUrl = app.getAttribute('data-publish-url');
  var unpublishUrl = app.getAttribute('data-unpublish-url');
  var templateUrl = app.getAttribute('data-template-url');
  var csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
  var status = app.getAttribute('data-status');
  var savedSnapshot = JSON.stringify(state);
  var selected = null; // {section: i, field: j}
  var addTarget = null;
  var dragData = null;

  // Question types shown in the Google Forms-style picker, grouped like the real menu.
  var TYPE_GROUPS = [
    ['short_text', 'long_text'],
    ['radio', 'checkboxes', 'dropdown', 'yes_no'],
    ['email', 'phone', 'number', 'url'],
    ['file', 'image'],
    ['date', 'time', 'datetime'],
    ['signature', 'heading', 'description_text']
  ];

  var MOCK_HINT = {
    short_text: 'Short answer text',
    email: 'name@example.com',
    phone: 'Phone number',
    number: 'Number',
    url: 'https://example.com',
    date: 'Date',
    time: 'Time',
    datetime: 'Date and time'
  };

  function uid() { return 'f' + Math.random().toString(36).slice(2, 9); }
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
    });
  }
  function clone(o) { return JSON.parse(JSON.stringify(o)); }
  function el(id) { return document.getElementById(id); }
  function intVal(v, fallback) { var n = parseInt(v, 10); return isNaN(n) ? fallback : n; }

  // ---------------- Toast ----------------
  function toast(message, kind) {
    var box = el('fbToast');
    if (!box) { if (window.console) console.log(message); return; }
    var div = document.createElement('div');
    div.className = 'alert alert-' + (kind || 'success') + ' shadow-sm alert-dismissible fade show mb-2';
    div.innerHTML = esc(message) + '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
    box.appendChild(div);
    window.setTimeout(function () { try { div.remove(); } catch (e) {} }, 4500);
  }

  function markDirty() {
    var dirty = JSON.stringify(state) !== savedSnapshot;
    var flag = el('fbDirty');
    if (flag) flag.classList.toggle('d-none', !dirty);
    var saved = el('fbSavedState');
    if (saved) saved.textContent = dirty ? 'Unsaved changes' : 'All changes saved';
  }

  function autoGrow(t) {
    if (!t || t.tagName !== 'TEXTAREA') return;
    t.style.height = 'auto';
    t.style.height = Math.max(24, t.scrollHeight) + 'px';
  }
  function autoGrowAll(root) {
    if (!root) return;
    root.querySelectorAll('textarea').forEach(autoGrow);
  }

  // ---------------- Side drawer ----------------
  function openSide(title) {
    var side = el('fbSide');
    if (!side) return;
    var t = el('fbSideTitle');
    if (t) {
      var isForm = title === 'Form settings';
      t.innerHTML = '<i class="bi ' + (isForm ? 'bi-gear' : 'bi-sliders') + ' me-1"></i>' + esc(title || 'Field settings');
    }
    side.classList.add('open');
    side.setAttribute('aria-hidden', 'false');
  }
  function closeSide() {
    var side = el('fbSide');
    if (!side) return;
    side.classList.remove('open');
    side.setAttribute('aria-hidden', 'true');
  }
  function activateTab(name) {
    document.querySelectorAll('.gf-tab[data-tab]').forEach(function (x) {
      x.classList.toggle('active', x.getAttribute('data-tab') === name);
    });
  }

  // ---------------- Field factory ----------------
  function makeField(type) {
    var meta = types[type] || { label: type };
    var field = {
      type: type,
      label: '',
      field_key: type + '_' + uid(),
      placeholder: '',
      placeholder_sw: '',
      help_text: '',
      help_text_sw: '',
      is_required: false,
      default_value: '',
      settings: {},
      options: [],
      logic: null
    };
    if (meta.is_static) field.label = meta.label || '';
    if (meta.has_options) field.options = [{ label: 'Option 1', value: 'Option 1' }];
    return field;
  }

  function activeSectionIndex() {
    if (addTarget !== null && state.sections[addTarget]) return addTarget;
    if (selected && state.sections[selected.section]) return selected.section;
    return Math.max(0, state.sections.length - 1);
  }

  function addQuestion(presetType) {
    var type = presetType || 'radio';
    if (!types[type]) type = 'short_text';
    if (!state.sections.length) {
      state.sections.push({ title: 'General Information', description: '', title_sw: '', description_sw: '', fields: [] });
    }
    var si = activeSectionIndex();
    addTarget = null;
    state.sections[si].fields.push(makeField(type));
    selected = { section: si, field: state.sections[si].fields.length - 1 };
    render();
    openSide('Field settings');
    var input = canvas ? canvas.querySelector('.gf-q.selected [data-q-label]') : null;
    if (input) {
      try { input.scrollIntoView({ block: 'center', behavior: 'smooth' }); } catch (err) { input.scrollIntoView(); }
      input.focus();
    }
  }

  function addSection() {
    var n = state.sections.length + 1;
    state.sections.push({ title: 'Section ' + n, description: '', title_sw: '', description_sw: '', fields: [] });
    selected = null;
    render();
    closeSide();
    activateTab('questions');
    var cards = canvas ? canvas.querySelectorAll('.gf-section') : [];
    var last = cards[cards.length - 1];
    if (last) {
      try { last.scrollIntoView({ block: 'center', behavior: 'smooth' }); } catch (err) { last.scrollIntoView(); }
      var ti = last.querySelector('.gf-section-title');
      if (ti) { ti.focus(); if (ti.select) ti.select(); }
    }
  }

  function moveField(si, fi, dir) {
    var fields = state.sections[si].fields;
    var ni = fi + dir;
    if (ni < 0 || ni >= fields.length) return;
    var tmp = fields[fi];
    fields[fi] = fields[ni];
    fields[ni] = tmp;
    selected = { section: si, field: ni };
    render();
    markDirty();
  }

  function changeType(si, fi, newType) {
    var section = state.sections[si];
    var field = section && section.fields[fi];
    if (!field || !types[newType] || field.type === newType) return;
    var meta = types[newType];
    field.type = newType;
    if (meta.has_options) {
      if (!field.options || !field.options.length) {
        field.options = [{ label: 'Option 1', value: 'Option 1' }];
      }
    } else {
      field.options = [];
    }
    selected = { section: si, field: fi };
    render();
    openSide('Field settings');
    toast('Question type changed to ' + (meta.label || newType) + '.', 'info');
  }

  // ---------------- Canvas rendering (Google Forms style) ----------------
  function questionBody(field, meta) {
    var t = field.type;
    if (meta.has_options) {
      var icon = t === 'checkboxes' ? 'bi-check-square' : (t === 'dropdown' ? 'bi-caret-down-square' : 'bi-circle');
      var opts = field.options || [];
      var h = '<div class="gf-opts">';
      opts.forEach(function (opt, oi) {
        h += '<div class="gf-opt">';
        h += '<i class="bi ' + icon + ' gf-opt-icon"></i>';
        h += '<input type="text" class="gf-opt-input" data-opt-label="' + oi + '" value="' + esc(opt.label) + '" placeholder="Option ' + (oi + 1) + '" maxlength="255">';
        if (opts.length > 1) h += '<button type="button" class="gf-icon-btn gf-opt-x" data-remove-option="' + oi + '" title="Remove option"><i class="bi bi-x-lg"></i></button>';
        h += '</div>';
      });
      h += '<div class="gf-opt"><i class="bi ' + icon + ' gf-opt-icon"></i><button type="button" class="gf-add-opt" data-add-option="1">Add option</button></div>';
      h += '</div>';
      return h;
    }
    if (t === 'yes_no') {
      return '<div class="gf-opts"><div class="gf-opt"><i class="bi bi-circle gf-opt-icon"></i><span class="gf-opt-static">Yes</span></div><div class="gf-opt"><i class="bi bi-circle gf-opt-icon"></i><span class="gf-opt-static">No</span></div></div>';
    }
    if (t === 'long_text') return '<div class="gf-mock gf-mock-area">' + esc(field.placeholder || 'Long answer text') + '</div>';
    if (t === 'file' || t === 'image') {
      return '<div class="gf-mock"><span class="gf-mock-file"><i class="bi bi-upload"></i><strong>' + (t === 'image' ? 'Upload image' : 'Upload file') + '</strong></span></div>';
    }
    if (t === 'signature') return '<div class="gf-mock-sig">Signature pad</div>';
    if (t === 'heading') return '<div class="gf-static-note"><i class="bi bi-type-h1"></i><span>Section heading — displayed as a bold heading on the public form.</span></div>';
    if (t === 'description_text') return '<div class="gf-static-note"><i class="bi bi-card-text"></i><span>Description block — displayed as a paragraph on the public form.</span></div>';
    var hint = field.placeholder || MOCK_HINT[t] || 'Short answer text';
    if (t === 'date') return '<div class="gf-mock"><span class="gf-mock-chip"><i class="bi bi-calendar-event"></i>' + esc(hint) + '</span></div>';
    if (t === 'time') return '<div class="gf-mock"><span class="gf-mock-chip"><i class="bi bi-clock"></i>' + esc(hint) + '</span></div>';
    if (t === 'datetime') return '<div class="gf-mock"><span class="gf-mock-chip"><i class="bi bi-calendar-week"></i>' + esc(hint) + '</span></div>';
    return '<div class="gf-mock gf-mock-line">' + esc(hint) + '</div>';
  }

  function questionCard(section, si, fi) {
    var field = section.fields[fi];
    var meta = types[field.type] || {};
    var isSel = !!(selected && selected.section === si && selected.field === fi);
    var h = '';
    h += '<div class="gf-q' + (isSel ? ' selected' : '') + '" data-si="' + si + '" data-fi="' + fi + '">';
    h += '<span class="gf-q-grip" draggable="true" data-drag-handle="field" title="Drag to reorder"><i class="bi bi-grip-vertical"></i></span>';
    h += '<div class="gf-q-inner">';
    h += '<div class="gf-q-head">';
    h += '<input type="text" class="gf-q-title" data-q-label value="' + esc(field.label) + '" placeholder="Question" maxlength="255">';
    h += '<button type="button" class="gf-type-btn" data-type-pick title="Change question type"><i class="bi ' + (meta.icon || 'bi-question') + '"></i><span class="gf-type-name">' + esc(meta.label || field.type) + '</span><i class="bi bi-caret-down-fill gf-caret"></i></button>';
    h += '</div>';
    if (isSel || field.help_text) {
      h += '<input type="text" class="gf-q-help" data-q-help value="' + esc(field.help_text || '') + '" placeholder="Description (optional)" maxlength="500">';
    }
    h += '<div class="gf-q-body">' + questionBody(field, meta) + '</div>';
    h += '<div class="gf-q-foot">';
    h += '<label class="gf-req" title="Mark this question as required"><input type="checkbox" class="form-check-input mt-0" data-q-required' + (field.is_required ? ' checked' : '') + '><span>Required</span></label>';
    if (field.logic && field.logic.rules && field.logic.rules.length) {
      h += '<span class="gf-logic-chip" title="Conditional logic is active"><i class="bi bi-diagram-3"></i>' + (field.logic.action === 'hide' ? 'Hide when…' : 'Show when…') + '</span>';
    }
    h += '<div class="gf-q-tools">';
    h += '<button type="button" class="gf-icon-btn" data-move-up="' + si + ':' + fi + '" title="Move up"><i class="bi bi-arrow-up"></i></button>';
    h += '<button type="button" class="gf-icon-btn" data-move-down="' + si + ':' + fi + '" title="Move down"><i class="bi bi-arrow-down"></i></button>';
    h += '<button type="button" class="gf-icon-btn" data-duplicate="' + si + ':' + fi + '" title="Duplicate"><i class="bi bi-files"></i></button>';
    h += '<button type="button" class="gf-icon-btn" data-open-props="' + si + ':' + fi + '" title="More settings: validation, Kiswahili, logic"><i class="bi bi-sliders"></i></button>';
    h += '<button type="button" class="gf-icon-btn gf-danger" data-delete-field="' + si + ':' + fi + '" title="Delete"><i class="bi bi-trash3"></i></button>';
    h += '</div></div></div></div>';
    return h;
  }

  function render() {
    var canvas = el('fbCanvas');
    if (!canvas) return;

    var html = '';
    html += '<div class="gf-card gf-form-head">';
    html += '<div class="gf-strip"></div>';
    html += '<input type="text" class="gf-form-title" data-form-title value="' + esc(state.title) + '" placeholder="Untitled form" maxlength="190">';
    html += '<textarea class="gf-form-desc" data-form-desc rows="1" placeholder="Form description">' + esc(state.description || '') + '</textarea>';
    if (state.sections.length === 1) {
      html += '<div class="gf-single-section" title="Shown as the section heading on the public form when it is not the default name"><i class="bi bi-collection"></i><span>Section</span><input type="text" data-section-title="0" value="' + esc(state.sections[0].title || '') + '" placeholder="Section title (optional)"></div>';
    }
    html += '</div>';

    if (!state.sections.length) {
      html += '<button type="button" class="gf-empty-add" data-add-question><i class="bi bi-plus-lg me-1"></i>Add question</button>';
    }

    state.sections.forEach(function (section, si) {
      var multi = state.sections.length > 1;
      html += '<div class="gf-section" data-section="' + si + '">';
      if (multi) {
        html += '<div class="gf-card gf-section-head">';
        html += '<div class="gf-strip gf-strip-soft"></div>';
        html += '<div class="gf-section-meta"><span class="gf-section-label">Section ' + (si + 1) + ' of ' + state.sections.length + '</span><div class="gf-section-tools">';
        html += '<span class="gf-drag-dots" draggable="true" data-drag-handle="section" data-si="' + si + '" title="Drag to reorder section"><i class="bi bi-grip-vertical"></i></span>';
        if (state.sections.length > 1) html += '<button type="button" class="gf-icon-btn gf-danger" data-delete-section="' + si + '" title="Delete section"><i class="bi bi-trash3"></i></button>';
        html += '</div></div>';
        html += '<input type="text" class="gf-section-title" data-section-title="' + si + '" value="' + esc(section.title || '') + '" placeholder="Section title">';
        html += '<textarea class="gf-section-desc" data-section-desc="' + si + '" rows="1" placeholder="Section description">' + esc(section.description || '') + '</textarea>';
        html += '</div>';
      }
      html += '<div class="gf-fields" data-fields-of="' + si + '">';
      if (!section.fields.length && !multi) {
        html += '<button type="button" class="gf-empty-add" data-add-question-in="' + si + '"><i class="bi bi-plus-lg me-1"></i>Add a question</button>';
      }
      section.fields.forEach(function (field, fi) { html += questionCard(section, si, fi); });
      html += '</div>';
      if (multi) {
        html += '<div class="gf-section-add"><button type="button" class="gf-add-q" data-add-question-in="' + si + '"><i class="bi bi-plus-lg me-1"></i>Add question</button></div>';
      }
      html += '</div>';
    });

    canvas.innerHTML = html;
    autoGrowAll(canvas);
    renderProps();
    markDirty();
  }

  // ---------------- Property panel ----------------
  function pushTitleToUi(source) {
    var top = el('fbFormName');
    if (top && top !== source && top.value !== state.title) top.value = state.title;
    var ct = document.querySelector('#fbCanvas [data-form-title]');
    if (ct && ct !== source && ct.value !== state.title) ct.value = state.title;
    var pt = el('fbTitle');
    if (pt && pt !== source && pt.value !== state.title) pt.value = state.title;
  }
  function pushDescToUi(source) {
    var d = state.description || '';
    var ct = document.querySelector('#fbCanvas [data-form-desc]');
    if (ct && ct !== source && ct.value !== d) ct.value = d;
    var pd = el('fbDesc');
    if (pd && pd !== source && pd.value !== d) pd.value = d;
  }

  function formSettingsHtml() {
    var html = '<div class="props-body">';
    html += '<h6 class="fw-bold mb-3"><i class="bi bi-gear me-1"></i>Form settings</h6>';
    html += '<div class="mb-2"><label class="form-label small fw-semibold">Form title</label><input class="form-control form-control-sm" id="fbTitle" value="' + esc(state.title) + '"></div>';
    html += '<div class="mb-2"><label class="form-label small fw-semibold">Description</label><textarea class="form-control form-control-sm" id="fbDesc" rows="3">' + esc(state.description || '') + '</textarea></div>';
    html += '<div class="mb-2"><label class="form-label small fw-semibold">Submit button label</label><input class="form-control form-control-sm" id="fbSubmitLabel" value="' + esc(state.submit_label || 'Submit Request') + '"></div>';
    html += '<div class="mb-2"><label class="form-label small fw-semibold">Success message</label><textarea class="form-control form-control-sm" id="fbSuccess" rows="2">' + esc(state.success_message || '') + '</textarea></div>';
    html += '<hr><div class="small fw-semibold mb-1">Kiswahili (optional translations)</div>';
    html += '<div class="mb-2"><label class="form-label small fw-semibold">Title (Kiswahili)</label><input class="form-control form-control-sm" id="fbTitleSw" value="' + esc(state.title_sw || '') + '"></div>';
    html += '<div class="mb-2"><label class="form-label small fw-semibold">Description (Kiswahili)</label><textarea class="form-control form-control-sm" id="fbDescSw" rows="2">' + esc(state.description_sw || '') + '</textarea></div>';
    html += '<div class="mb-2"><label class="form-label small fw-semibold">Submit label (Kiswahili)</label><input class="form-control form-control-sm" id="fbSubmitLabelSw" value="' + esc(state.submit_label_sw || '') + '"></div>';
    html += '<div class="mb-2"><label class="form-label small fw-semibold">Success message (Kiswahili)</label><textarea class="form-control form-control-sm" id="fbSuccessSw" rows="2">' + esc(state.success_message_sw || '') + '</textarea></div>';
    html += '<div class="mb-2"><label class="form-label small fw-semibold">Accent color</label><input type="color" class="form-control form-control-color" id="fbThemeColor" value="' + esc((state.appearance && state.appearance.theme_color) || '#2563eb') + '"></div>';
    html += '<hr><div class="small fw-semibold mb-1"><i class="bi bi-layout-text-window-reverse me-1"></i>Sections (Kiswahili)</div>';
    state.sections.forEach(function (section, si) {
      html += '<div class="border rounded p-2 mb-2"><div class="small fw-semibold mb-1">Section ' + (si + 1) + '</div>';
      html += '<input class="form-control form-control-sm mb-1" data-section-title-sw="' + si + '" value="' + esc(section.title_sw || '') + '" placeholder="Kichwa cha sehemu (Kiswahili)">';
      html += '<input class="form-control form-control-sm" data-section-desc-sw="' + si + '" value="' + esc(section.description_sw || '') + '" placeholder="Maelezo ya sehemu (Kiswahili)">';
      html += '</div>';
    });
    html += '<div class="small text-secondary">Click a question on the canvas to edit its options, validation, Kiswahili text and conditional logic.</div>';
    html += '</div>';
    return html;
  }

  function renderProps() {
    var panel = el('fbProps');
    if (!panel) return;

    var field = currentField();
    if (!field) {
      panel.innerHTML = formSettingsHtml();
      bindFormSettings();
      return;
    }

    var sec = state.sections[selected.section];
    var meta = types[field.type] || {};
    var html2 = '<div class="props-body">';
    html2 += '<div class="d-flex align-items-center justify-content-between mb-2"><h6 class="fw-bold mb-0"><i class="bi ' + (meta.icon || 'bi-question') + ' me-1"></i>' + esc(meta.label || field.type) + '</h6><button type="button" class="btn btn-sm btn-light" id="fbDeselect" title="Close"><i class="bi bi-x-lg"></i></button></div>';
    html2 += '<div class="small text-secondary mb-2">Section ' + (selected.section + 1) + (sec && sec.title ? ' · ' + esc(sec.title) : '') + '</div>';
    if (meta.is_static) {
      html2 += '<div class="mb-2"><label class="form-label small fw-semibold">Heading text</label><input class="form-control form-control-sm" data-prop="label" value="' + esc(field.label) + '"></div>';
      html2 += '<div class="mb-2"><label class="form-label small fw-semibold">Heading text (Kiswahili)</label><input class="form-control form-control-sm" data-prop="label_sw" value="' + esc(field.label_sw || '') + '"></div>';
    } else {
      html2 += '<div class="mb-2"><label class="form-label small fw-semibold">Label</label><input class="form-control form-control-sm" data-prop="label" value="' + esc(field.label) + '"></div>';
      html2 += '<div class="mb-2"><label class="form-label small fw-semibold">Label (Kiswahili)</label><input class="form-control form-control-sm" data-prop="label_sw" value="' + esc(field.label_sw || '') + '"></div>';
    }
    html2 += '<div class="mb-2"><label class="form-label small fw-semibold">Help text</label><textarea class="form-control form-control-sm" rows="2" data-prop="help_text">' + esc(field.help_text || '') + '</textarea></div>';
    html2 += '<div class="mb-2"><label class="form-label small fw-semibold">Help text (Kiswahili)</label><textarea class="form-control form-control-sm" rows="2" data-prop="help_text_sw">' + esc(field.help_text_sw || '') + '</textarea></div>';
    if (!meta.is_static && !meta.is_file && field.type !== 'signature') {
      html2 += '<div class="mb-2"><label class="form-label small fw-semibold">Placeholder</label><input class="form-control form-control-sm" data-prop="placeholder" value="' + esc(field.placeholder || '') + '"></div>';
      html2 += '<div class="mb-2"><label class="form-label small fw-semibold">Placeholder (Kiswahili)</label><input class="form-control form-control-sm" data-prop="placeholder_sw" value="' + esc(field.placeholder_sw || '') + '"></div>';
    }
    if (!meta.is_static) {
      html2 += '<div class="form-check mb-2"><input class="form-check-input" type="checkbox" id="fbRequired" data-prop-check="is_required"' + (field.is_required ? ' checked' : '') + '><label class="form-check-label small fw-semibold" for="fbRequired">Required field</label></div>';
    }
    if (['short_text', 'long_text', 'email', 'phone', 'number', 'date', 'url', 'dropdown', 'radio'].indexOf(field.type) !== -1) {
      html2 += '<div class="mb-2"><label class="form-label small fw-semibold">Default value</label><input class="form-control form-control-sm" data-prop="default_value" value="' + esc(field.default_value || '') + '"></div>';
    }

    // Options
    if (meta.has_options) {
      html2 += '<hr><div class="d-flex justify-content-between align-items-center mb-1"><span class="small fw-semibold">Options</span><button type="button" class="btn btn-sm btn-outline-primary" id="fbAddOption"><i class="bi bi-plus"></i> Add</button></div>';
      (field.options || []).forEach(function (opt, oi) {
        html2 += '<div class="input-group input-group-sm mb-1"><input class="form-control" data-option-label="' + oi + '" value="' + esc(opt.label) + '" placeholder="Option label">' +
          '<button type="button" class="btn btn-outline-danger" data-remove-option="' + oi + '"><i class="bi bi-x"></i></button></div>';
        html2 += '<input class="form-control form-control-sm mb-2" data-option-label-sw="' + oi + '" value="' + esc(opt.label_sw || '') + '" placeholder="Chaguo (Kiswahili)">';
      });
      if (!(field.options || []).length) html2 += '<div class="small text-danger">Add at least one option.</div>';
    }

    // Type-specific settings
    var settings = field.settings || {};
    html2 += '<hr><div class="small fw-semibold mb-1">Validation &amp; settings</div>';
    if (field.type === 'short_text' || field.type === 'long_text') {
      html2 += '<div class="row g-2 mb-2"><div class="col-6"><label class="form-label small">Min length</label><input type="number" min="0" class="form-control form-control-sm" data-setting="min_length" value="' + esc(settings.min_length || '') + '"></div>' +
        '<div class="col-6"><label class="form-label small">Max length</label><input type="number" min="0" class="form-control form-control-sm" data-setting="max_length" value="' + esc(settings.max_length || '') + '"></div></div>';
    }
    if (field.type === 'long_text') {
      html2 += '<div class="mb-2"><label class="form-label small">Visible rows</label><input type="number" min="2" max="12" class="form-control form-control-sm" data-setting="rows" value="' + esc(settings.rows || 4) + '"></div>';
    }
    if (field.type === 'number') {
      html2 += '<div class="row g-2 mb-2"><div class="col-6"><label class="form-label small">Min value</label><input type="number" step="any" class="form-control form-control-sm" data-setting="min" value="' + esc(settings.min || '') + '"></div>' +
        '<div class="col-6"><label class="form-label small">Max value</label><input type="number" step="any" class="form-control form-control-sm" data-setting="max" value="' + esc(settings.max || '') + '"></div></div>';
    }
    if (field.type === 'checkboxes') {
      html2 += '<div class="row g-2 mb-2"><div class="col-6"><label class="form-label small">Min selected</label><input type="number" min="0" class="form-control form-control-sm" data-setting="min_selected" value="' + esc(settings.min_selected || '') + '"></div>' +
        '<div class="col-6"><label class="form-label small">Max selected</label><input type="number" min="0" class="form-control form-control-sm" data-setting="max_selected" value="' + esc(settings.max_selected || '') + '"></div></div>';
    }
    if (field.type === 'file' || field.type === 'image') {
      html2 += '<div class="mb-2"><label class="form-label small">Max file size (KB)</label><input type="number" min="1" class="form-control form-control-sm" data-setting="max_file_size" value="' + esc(settings.max_file_size || 5120) + '"></div>';
      html2 += '<div class="mb-2"><label class="form-label small">Max files</label><input type="number" min="1" max="10" class="form-control form-control-sm" data-setting="max_files" value="' + esc(settings.max_files || 1) + '"></div>';
      if (field.type === 'file') {
        html2 += '<div class="mb-2"><label class="form-label small">Allowed extensions (comma separated)</label><input class="form-control form-control-sm" data-setting="allowed_extensions" value="' + esc((settings.allowed_extensions || ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx']).join(', ')) + '"></div>';
      }
    }
    html2 += '<div class="mb-2"><label class="form-label small">Custom error message (optional)</label><input class="form-control form-control-sm" data-setting="custom_error" value="' + esc(settings.custom_error || '') + '"></div>';

    // Conditional logic
    if (!meta.is_static) {
      html2 += '<hr><div class="small fw-semibold mb-1"><i class="bi bi-diagram-3 me-1"></i>Conditional logic</div>';
      var others = [];
      state.sections.forEach(function (s, si) {
        s.fields.forEach(function (f, fi) {
          if (!(si === selected.section && fi === selected.field) && !(types[f.type] && types[f.type].is_static)) {
            others.push(f);
          }
        });
      });
      if (!others.length) {
        html2 += '<div class="small text-secondary">Add more questions to use conditional logic.</div>';
      } else {
        var logic = field.logic || { action: 'show', match: 'all', rules: [] };
        var enabled = !!(field.logic && field.logic.rules && field.logic.rules.length);
        html2 += '<div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" id="fbLogicToggle"' + (enabled ? ' checked' : '') + '><label class="form-check-label small" for="fbLogicToggle">Enable logic for this field</label></div>';
        if (enabled) {
          html2 += '<div class="row g-2 mb-2"><div class="col-6"><select class="form-select form-select-sm" id="fbLogicAction"><option value="show"' + (logic.action === 'show' ? ' selected' : '') + '>Show if</option><option value="hide"' + (logic.action === 'hide' ? ' selected' : '') + '>Hide if</option></select></div>' +
            '<div class="col-6"><select class="form-select form-select-sm" id="fbLogicMatch"><option value="all"' + (logic.match === 'all' ? ' selected' : '') + '>ALL match</option><option value="any"' + (logic.match === 'any' ? ' selected' : '') + '>ANY matches</option></select></div></div>';
          logic.rules.forEach(function (rule, ri) {
            var trigger = others.find(function (f) { return f.field_key === rule.field_key; }) || others[0];
            html2 += '<div class="border rounded p-2 mb-2 logic-rule" data-rule="' + ri + '">';
            html2 += '<select class="form-select form-select-sm mb-1" data-rule-field="' + ri + '">' + others.map(function (f) { return '<option value="' + esc(f.field_key) + '"' + (f.field_key === rule.field_key ? ' selected' : '') + '>' + esc(f.label || types[f.type] && types[f.type].label || 'Question') + '</option>'; }).join('') + '</select>';
            html2 += '<div class="row g-1"><div class="col-6"><select class="form-select form-select-sm" data-rule-op="' + ri + '">' + operatorOptions(rule.operator) + '</select></div><div class="col-6">' + ruleValueInput(trigger, rule, ri) + '</div></div>';
            html2 += '<button type="button" class="btn btn-link btn-sm text-danger p-0 mt-1" data-remove-rule="' + ri + '"><i class="bi bi-trash"></i> Remove rule</button>';
            html2 += '</div>';
          });
          html2 += '<button type="button" class="btn btn-sm btn-outline-primary" id="fbAddRule"><i class="bi bi-plus"></i> Add rule</button>';
          html2 += '<div class="small text-secondary mt-2">The field is ' + (logic.action === 'hide' ? 'hidden' : 'shown') + ' when ' + (logic.match === 'any' ? 'any' : 'all') + ' rule(s) match the customer\'s answers.</div>';
        }
      }
    }

    html2 += '<hr><div class="d-flex gap-2"><button type="button" class="btn btn-sm btn-outline-secondary flex-grow-1" data-duplicate="' + selected.section + ':' + selected.field + '"><i class="bi bi-files me-1"></i>Duplicate</button>' +
      '<button type="button" class="btn btn-sm btn-outline-danger" data-delete-field="' + selected.section + ':' + selected.field + '"><i class="bi bi-trash3 me-1"></i>Delete</button></div>';
    html2 += '</div>';
    panel.innerHTML = html2;
  }

  function operatorOptions(current) {
    var ops = [
      ['equals', 'equals'], ['not_equals', 'does not equal'], ['contains', 'contains'],
      ['not_contains', 'does not contain'], ['gt', 'greater than'], ['lt', 'less than'],
      ['is_empty', 'is empty'], ['is_not_empty', 'is not empty']
    ];
    return ops.map(function (o) { return '<option value="' + o[0] + '"' + (current === o[0] ? ' selected' : '') + '>' + o[1] + '</option>'; }).join('');
  }

  function ruleValueInput(trigger, rule, ri) {
    if (!trigger) return '<input class="form-control form-control-sm" data-rule-value="' + ri + '" value="' + esc(rule.value || '') + '">';
    if (types[trigger.type] && types[trigger.type].has_options) {
      return '<select class="form-select form-select-sm" data-rule-value="' + ri + '">' + (trigger.options || []).map(function (o) {
        return '<option value="' + esc(o.value || o.label) + '"' + ((rule.value || '') === (o.value || o.label) ? ' selected' : '') + '>' + esc(o.label) + '</option>';
      }).join('') + '</select>';
    }
    if (trigger.type === 'yes_no') {
      return '<select class="form-select form-select-sm" data-rule-value="' + ri + '"><option value="yes"' + (rule.value === 'yes' ? ' selected' : '') + '>Yes</option><option value="no"' + (rule.value === 'no' ? ' selected' : '') + '>No</option></select>';
    }
    return '<input class="form-control form-control-sm" data-rule-value="' + ri + '" value="' + esc(rule.value || '') + '" placeholder="Value">';
  }

  function bindFormSettings() {
    var title = el('fbTitle');
    if (title) title.addEventListener('input', function () { state.title = title.value; pushTitleToUi(title); markDirty(); });
    var desc = el('fbDesc');
    if (desc) desc.addEventListener('input', function () { state.description = desc.value; pushDescToUi(desc); markDirty(); });
    var sl = el('fbSubmitLabel');
    if (sl) sl.addEventListener('input', function () { state.submit_label = sl.value; markDirty(); });
    var sm = el('fbSuccess');
    if (sm) sm.addEventListener('input', function () { state.success_message = sm.value; markDirty(); });
    var tc = el('fbThemeColor');
    if (tc) tc.addEventListener('input', function () { state.appearance = state.appearance || {}; state.appearance.theme_color = tc.value; markDirty(); });
    [['fbTitleSw', 'title_sw'], ['fbDescSw', 'description_sw'], ['fbSubmitLabelSw', 'submit_label_sw'], ['fbSuccessSw', 'success_message_sw']].forEach(function (pair) {
      var input = el(pair[0]);
      if (input) input.addEventListener('input', function () { state[pair[1]] = input.value; markDirty(); });
    });
  }

  function currentField() {
    if (!selected) return null;
    var sec = state.sections[selected.section];
    return sec ? sec.fields[selected.field] : null;
  }

  // ---------------- Props events (delegated) ----------------
  var props = el('fbProps');
  if (props) {
    props.addEventListener('input', function (e) {
      var t = e.target;
      if (t.hasAttribute('data-section-title-sw')) {
        var s1 = state.sections[intVal(t.getAttribute('data-section-title-sw'), 0)];
        if (s1) s1.title_sw = t.value;
        markDirty();
        return;
      }
      if (t.hasAttribute('data-section-desc-sw')) {
        var s2 = state.sections[intVal(t.getAttribute('data-section-desc-sw'), 0)];
        if (s2) s2.description_sw = t.value;
        markDirty();
        return;
      }
      var field = currentField();
      if (!field) return;
      if (t.hasAttribute('data-prop')) {
        var prop = t.getAttribute('data-prop');
        field[prop] = t.value;
        if (prop === 'label') {
          var card = document.querySelector('#fbCanvas .gf-q.selected [data-q-label]');
          if (card) card.value = t.value;
        }
        if (prop === 'help_text') {
          var help = document.querySelector('#fbCanvas .gf-q.selected [data-q-help]');
          if (help) help.value = t.value;
        }
        markDirty();
      } else if (t.hasAttribute('data-setting')) {
        field.settings = field.settings || {};
        if (t.value === '') delete field.settings[t.getAttribute('data-setting')];
        else field.settings[t.getAttribute('data-setting')] = t.value;
        markDirty();
      } else if (t.hasAttribute('data-option-label')) {
        var oi = intVal(t.getAttribute('data-option-label'), 0);
        if (!field.options[oi]) return;
        var oldLabel = field.options[oi].label;
        field.options[oi].label = t.value;
        if (!field.options[oi].value || field.options[oi].value === oldLabel) field.options[oi].value = t.value;
        var optInput = document.querySelector('#fbCanvas .gf-q.selected [data-opt-label="' + oi + '"]');
        if (optInput) optInput.value = t.value;
        markDirty();
      } else if (t.hasAttribute('data-option-label-sw')) {
        var ois = intVal(t.getAttribute('data-option-label-sw'), 0);
        if (field.options[ois]) field.options[ois].label_sw = t.value;
        markDirty();
      } else if (t.hasAttribute('data-rule-field') || t.hasAttribute('data-rule-op') || t.hasAttribute('data-rule-value')) {
        var ruleIdx = intVal(t.getAttribute('data-rule-field') || t.getAttribute('data-rule-op') || t.getAttribute('data-rule-value'), 0);
        var logic = field.logic;
        if (!logic || !logic.rules[ruleIdx]) return;
        if (t.hasAttribute('data-rule-field')) logic.rules[ruleIdx].field_key = t.value;
        if (t.hasAttribute('data-rule-op')) logic.rules[ruleIdx].operator = t.value;
        if (t.hasAttribute('data-rule-value')) logic.rules[ruleIdx].value = t.value;
        if (t.hasAttribute('data-rule-field')) { renderProps(); }
        markDirty();
      }
    });
    props.addEventListener('change', function (e) {
      var field = currentField();
      if (!field) return;
      var t = e.target;
      if (t.hasAttribute('data-prop-check')) {
        field[t.getAttribute('data-prop-check')] = t.checked;
        render();
      }
      if (t.id === 'fbLogicToggle') {
        if (t.checked) {
          var trigger = null;
          state.sections.forEach(function (s, si) { s.fields.forEach(function (f, fi) { if (!trigger && !(si === selected.section && fi === selected.field) && !(types[f.type] && types[f.type].is_static)) trigger = f; }); });
          field.logic = { action: 'show', match: 'all', rules: trigger ? [{ field_key: trigger.field_key, operator: 'equals', value: (trigger.options && trigger.options[0] ? (trigger.options[0].value || trigger.options[0].label) : '') }] : [] };
        } else {
          field.logic = null;
        }
        render();
      }
      if (t.id === 'fbLogicAction' && field.logic) { field.logic.action = t.value; renderProps(); render(); markDirty(); }
      if (t.id === 'fbLogicMatch' && field.logic) { field.logic.match = t.value; renderProps(); render(); markDirty(); }
      if (t.hasAttribute('data-rule-field')) {
        var ri = intVal(t.getAttribute('data-rule-field'), 0);
        var trigger2 = null;
        state.sections.forEach(function (s) { s.fields.forEach(function (f) { if (f.field_key === t.value) trigger2 = f; }); });
        if (field.logic && field.logic.rules[ri]) {
          field.logic.rules[ri].field_key = t.value;
          field.logic.rules[ri].value = trigger2 && trigger2.options && trigger2.options[0] ? (trigger2.options[0].value || trigger2.options[0].label) : '';
        }
        renderProps();
        markDirty();
      }
    });
    props.addEventListener('click', function (e) {
      var field = currentField();
      if (e.target.closest('#fbDeselect')) { selected = null; render(); closeSide(); activateTab('questions'); return; }
      if (!field) return;
      if (e.target.closest('#fbAddOption')) {
        var n = (field.options || []).length + 1;
        field.options = field.options || [];
        field.options.push({ label: 'Option ' + n, value: 'Option ' + n });
        render();
      }
      var removeOpt = e.target.closest('[data-remove-option]');
      if (removeOpt) {
        field.options.splice(intVal(removeOpt.getAttribute('data-remove-option'), 0), 1);
        render();
      }
      if (e.target.closest('#fbAddRule') && field.logic) {
        var trigger = null;
        state.sections.forEach(function (s, si) { s.fields.forEach(function (f, fi) { if (!trigger && !(si === selected.section && fi === selected.field) && !(types[f.type] && types[f.type].is_static)) trigger = f; }); });
        if (trigger) field.logic.rules.push({ field_key: trigger.field_key, operator: 'equals', value: trigger.options && trigger.options[0] ? (trigger.options[0].value || trigger.options[0].label) : '' });
        renderProps();
        markDirty();
      }
      var removeRule = e.target.closest('[data-remove-rule]');
      if (removeRule && field.logic) {
        field.logic.rules.splice(intVal(removeRule.getAttribute('data-remove-rule'), 0), 1);
        if (!field.logic.rules.length) field.logic = null;
        render();
      }
    });
  }

  // ---------------- Type picker menu ----------------
  var typeMenu = el('fbTypeMenu');
  function hideTypeMenu() {
    if (!typeMenu) return;
    typeMenu.classList.add('d-none');
    typeMenu.removeAttribute('data-si');
    typeMenu.removeAttribute('data-fi');
  }
  function openTypeMenu(btn, si, fi) {
    if (!typeMenu) return;
    var field = state.sections[si] && state.sections[si].fields[fi];
    if (!field) return;
    var html = '';
    TYPE_GROUPS.forEach(function (group, gi) {
      if (gi > 0) html += '<div class="gf-typemenu-sep"></div>';
      group.forEach(function (key) {
        var meta = types[key];
        if (!meta) return;
        var active = field.type === key;
        html += '<button type="button" class="gf-typemenu-item' + (active ? ' active' : '') + '" data-pick-type="' + key + '" role="menuitemradio" aria-checked="' + (active ? 'true' : 'false') + '"><i class="bi ' + meta.icon + '"></i><span>' + esc(meta.label) + '</span>' + (active ? '<i class="bi bi-check2 gf-pick-check"></i>' : '') + '</button>';
      });
    });
    typeMenu.innerHTML = html;
    typeMenu.setAttribute('data-si', si);
    typeMenu.setAttribute('data-fi', fi);
    typeMenu.classList.remove('d-none');
    var r = btn.getBoundingClientRect();
    var w = Math.min(300, window.innerWidth - 16);
    typeMenu.style.width = w + 'px';
    var left = Math.max(8, Math.min(r.right - w, window.innerWidth - w - 8));
    typeMenu.style.left = left + 'px';
    var top = r.bottom + 4;
    typeMenu.style.top = top + 'px';
    var mh = typeMenu.offsetHeight;
    if (top + mh > window.innerHeight - 10) {
      top = Math.max(10, r.top - mh - 4);
      typeMenu.style.top = top + 'px';
    }
  }
  if (typeMenu) {
    typeMenu.addEventListener('click', function (e) {
      var b = e.target.closest('[data-pick-type]');
      if (!b) return;
      var si = intVal(typeMenu.getAttribute('data-si'), -1);
      var fi = intVal(typeMenu.getAttribute('data-fi'), -1);
      hideTypeMenu();
      changeType(si, fi, b.getAttribute('data-pick-type'));
    });
  }
  document.addEventListener('click', function (e) {
    if (!typeMenu || typeMenu.classList.contains('d-none')) return;
    if (e.target.closest('#fbTypeMenu') || e.target.closest('[data-type-pick]')) return;
    hideTypeMenu();
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') hideTypeMenu(); });
  window.addEventListener('resize', hideTypeMenu);
  window.addEventListener('scroll', function (e) {
    if (!typeMenu || typeMenu.classList.contains('d-none')) return;
    if (e.target === typeMenu || (e.target && e.target.nodeType === 1 && e.target.contains && e.target.contains(typeMenu))) return;
    hideTypeMenu();
  }, true);

  // ---------------- Canvas events ----------------
  var canvas = el('fbCanvas');
  if (canvas) {
    canvas.addEventListener('click', function (e) {
      var t = e.target;

      var addEmpty = t.closest('[data-add-question], [data-add-question-in]');
      if (addEmpty) {
        var inBtn = t.closest('[data-add-question-in]');
        addTarget = inBtn ? intVal(inBtn.getAttribute('data-add-question-in'), null) : null;
        addQuestion('radio');
        return;
      }

      var addOptBtn = t.closest('[data-add-option]');
      if (addOptBtn) {
        var qa = addOptBtn.closest('.gf-q');
        if (!qa) return;
        var sa = intVal(qa.getAttribute('data-si'), -1), fa = intVal(qa.getAttribute('data-fi'), -1);
        var fld = state.sections[sa] && state.sections[sa].fields[fa];
        if (!fld) return;
        fld.options = fld.options || [];
        var idx = fld.options.length;
        fld.options.push({ label: 'Option ' + (idx + 1), value: 'Option ' + (idx + 1) });
        selected = { section: sa, field: fa };
        render();
        openSide('Field settings');
        var newInput = canvas.querySelector('.gf-q.selected [data-opt-label="' + idx + '"]');
        if (newInput) { newInput.focus(); if (newInput.select) newInput.select(); }
        return;
      }

      var remOptBtn = t.closest('[data-remove-option]');
      if (remOptBtn) {
        var qr = remOptBtn.closest('.gf-q');
        if (!qr) return;
        var sr = intVal(qr.getAttribute('data-si'), -1), fr = intVal(qr.getAttribute('data-fi'), -1);
        var fldr = state.sections[sr] && state.sections[sr].fields[fr];
        if (!fldr) return;
        fldr.options.splice(intVal(remOptBtn.getAttribute('data-remove-option'), 0), 1);
        selected = { section: sr, field: fr };
        render();
        return;
      }

      var typeBtn = t.closest('[data-type-pick]');
      if (typeBtn) {
        var qt = typeBtn.closest('.gf-q');
        if (!qt) return;
        openTypeMenu(typeBtn, intVal(qt.getAttribute('data-si'), -1), intVal(qt.getAttribute('data-fi'), -1));
        return;
      }

      var delSec = t.closest('[data-delete-section]');
      if (delSec) {
        var dsi = intVal(delSec.getAttribute('data-delete-section'), -1);
        var sec = state.sections[dsi];
        if (!sec) return;
        if (sec.fields.length && !window.confirm('Delete this section and its ' + sec.fields.length + ' question(s)?')) return;
        state.sections.splice(dsi, 1);
        selected = null;
        render();
        closeSide();
        activateTab('questions');
        return;
      }

      var up = t.closest('[data-move-up]');
      if (up) { var pu = up.getAttribute('data-move-up').split(':').map(Number); moveField(pu[0], pu[1], -1); return; }
      var down = t.closest('[data-move-down]');
      if (down) { var pdn = down.getAttribute('data-move-down').split(':').map(Number); moveField(pdn[0], pdn[1], 1); return; }

      var dup = t.closest('[data-duplicate]');
      if (dup) {
        var pd = dup.getAttribute('data-duplicate').split(':').map(Number);
        var src = state.sections[pd[0]] && state.sections[pd[0]].fields[pd[1]];
        if (!src) return;
        var copy = clone(src);
        copy.field_key = copy.type + '_' + uid();
        copy.label = (copy.label || 'Question') + ' (copy)';
        state.sections[pd[0]].fields.splice(pd[1] + 1, 0, copy);
        selected = { section: pd[0], field: pd[1] + 1 };
        render();
        openSide('Field settings');
        return;
      }

      var delField = t.closest('[data-delete-field]');
      if (delField) {
        var pdel = delField.getAttribute('data-delete-field').split(':').map(Number);
        if (state.sections[pdel[0]]) state.sections[pdel[0]].fields.splice(pdel[1], 1);
        selected = null;
        render();
        closeSide();
        return;
      }

      var openProps = t.closest('[data-open-props]');
      if (openProps) {
        var pp = openProps.getAttribute('data-open-props').split(':').map(Number);
        selected = { section: pp[0], field: pp[1] };
        render();
        openSide('Field settings');
        return;
      }

      var cardEl = t.closest('.gf-q');
      if (cardEl && !t.closest('button')) {
        var si = intVal(cardEl.getAttribute('data-si'), -1);
        var fi = intVal(cardEl.getAttribute('data-fi'), -1);
        if (!selected || selected.section !== si || selected.field !== fi) {
          var keepSel = null;
          if (t.matches && t.matches('input, textarea')) {
            if (t.hasAttribute('data-q-label')) keepSel = '[data-q-label]';
            else if (t.hasAttribute('data-q-help')) keepSel = '[data-q-help]';
            else if (t.hasAttribute('data-opt-label')) keepSel = '[data-opt-label="' + t.getAttribute('data-opt-label') + '"]';
          }
          selected = { section: si, field: fi };
          render();
          openSide('Field settings');
          if (keepSel) {
            var again = canvas.querySelector('.gf-q.selected ' + keepSel);
            if (again) {
              again.focus();
              try { again.setSelectionRange(again.value.length, again.value.length); } catch (err) {}
            }
          }
        }
        return;
      }
    });

    canvas.addEventListener('input', function (e) {
      var t = e.target;
      if (t.hasAttribute('data-form-title')) { state.title = t.value; pushTitleToUi(t); markDirty(); return; }
      if (t.hasAttribute('data-form-desc')) { state.description = t.value; autoGrow(t); pushDescToUi(t); markDirty(); return; }
      if (t.hasAttribute('data-section-title')) {
        var st = state.sections[intVal(t.getAttribute('data-section-title'), -1)];
        if (st) st.title = t.value;
        markDirty();
        return;
      }
      if (t.hasAttribute('data-section-desc')) {
        var sd = state.sections[intVal(t.getAttribute('data-section-desc'), -1)];
        if (sd) sd.description = t.value;
        autoGrow(t);
        markDirty();
        return;
      }
      var q = t.closest('.gf-q');
      if (!q) return;
      var si = intVal(q.getAttribute('data-si'), -1), fi = intVal(q.getAttribute('data-fi'), -1);
      var field = state.sections[si] && state.sections[si].fields[fi];
      if (!field) return;
      if (t.hasAttribute('data-q-label')) {
        field.label = t.value;
        var pl = document.querySelector('#fbProps [data-prop="label"]');
        if (pl && pl !== document.activeElement) pl.value = t.value;
        markDirty();
        return;
      }
      if (t.hasAttribute('data-q-help')) {
        field.help_text = t.value;
        var ph = document.querySelector('#fbProps [data-prop="help_text"]');
        if (ph && ph !== document.activeElement) ph.value = t.value;
        markDirty();
        return;
      }
      if (t.hasAttribute('data-opt-label')) {
        var oi = intVal(t.getAttribute('data-opt-label'), 0);
        var opt = field.options && field.options[oi];
        if (!opt) return;
        var old = opt.label;
        opt.label = t.value;
        if (!opt.value || opt.value === old) opt.value = t.value;
        var po = document.querySelector('#fbProps [data-option-label="' + oi + '"]');
        if (po && po !== document.activeElement) po.value = t.value;
        markDirty();
        return;
      }
      if (t.tagName === 'TEXTAREA') autoGrow(t);
    });

    canvas.addEventListener('change', function (e) {
      var t = e.target;
      if (t.hasAttribute('data-q-required')) {
        var q = t.closest('.gf-q');
        if (!q) return;
        var si = intVal(q.getAttribute('data-si'), -1), fi = intVal(q.getAttribute('data-fi'), -1);
        var field = state.sections[si] && state.sections[si].fields[fi];
        if (!field) return;
        field.is_required = t.checked;
        var pr = el('fbRequired');
        if (pr) pr.checked = t.checked;
        markDirty();
      }
    });

    // HTML5 drag & drop (questions + sections)
    canvas.addEventListener('dragstart', function (e) {
      var grip = e.target.closest ? e.target.closest('.gf-q-grip') : null;
      if (grip) {
        var q = grip.closest('.gf-q');
        if (q) {
          dragData = { kind: 'field', si: intVal(q.getAttribute('data-si'), 0), fi: intVal(q.getAttribute('data-fi'), 0) };
          q.classList.add('dragging');
          e.dataTransfer.effectAllowed = 'move';
          try { e.dataTransfer.setData('text/plain', 'field'); } catch (err) {}
        }
        return;
      }
      var handle = e.target.closest ? e.target.closest('[data-drag-handle="section"]') : null;
      if (handle) {
        dragData = { kind: 'section', si: intVal(handle.getAttribute('data-si'), 0) };
        var secEl = handle.closest('.gf-section');
        if (secEl) secEl.classList.add('dragging');
        try { e.dataTransfer.setData('text/plain', 'section'); } catch (err) {}
      }
    });
    canvas.addEventListener('dragend', function () {
      dragData = null;
      canvas.querySelectorAll('.dragging').forEach(function (n) { n.classList.remove('dragging'); });
      canvas.querySelectorAll('.drop-target').forEach(function (n) { n.classList.remove('drop-target'); });
    });
    canvas.addEventListener('dragover', function (e) {
      if (!dragData) return;
      e.preventDefault();
      try { e.dataTransfer.dropEffect = 'move'; } catch (err) {}
      var target = e.target.closest ? e.target.closest(dragData.kind === 'field' ? '.gf-q' : '.gf-section') : null;
      canvas.querySelectorAll('.drop-target').forEach(function (n) { if (n !== target) n.classList.remove('drop-target'); });
      if (target && dragData.kind === 'section' && target === e.target.closest('.gf-section')) target.classList.add('drop-target');
      else if (target && dragData.kind === 'field') target.classList.add('drop-target');
    });
    canvas.addEventListener('drop', function (e) {
      if (!dragData) return;
      e.preventDefault();
      var d = dragData;
      dragData = null;
      if (d.kind === 'section') {
        var secEl = e.target.closest('.gf-section');
        if (!secEl) return;
        var to = intVal(secEl.getAttribute('data-section'), -1);
        if (to < 0 || to === d.si) return;
        var moved = state.sections.splice(d.si, 1)[0];
        state.sections.splice(to, 0, moved);
        selected = null;
        render();
        return;
      }
      var fieldEl = e.target.closest('.gf-q');
      if (fieldEl) {
        var tsi = intVal(fieldEl.getAttribute('data-si'), -1);
        var tfi = intVal(fieldEl.getAttribute('data-fi'), -1);
        if (tsi < 0 || (tsi === d.si && tfi === d.fi)) return;
        var field = state.sections[d.si].fields.splice(d.fi, 1)[0];
        if (d.si === tsi && d.fi < tfi) tfi--;
        state.sections[tsi].fields.splice(tfi, 0, field);
        selected = { section: tsi, field: tfi };
        render();
        openSide('Field settings');
        return;
      }
      var container = e.target.closest('[data-fields-of]');
      if (container) {
        var si2 = intVal(container.getAttribute('data-fields-of'), -1);
        if (si2 < 0 || si2 === d.si) return;
        var f2 = state.sections[d.si].fields.splice(d.fi, 1)[0];
        state.sections[si2].fields.push(f2);
        selected = { section: si2, field: state.sections[si2].fields.length - 1 };
        render();
        openSide('Field settings');
      }
    });
  }

  // ---------------- Preview ----------------
  function previewFieldHtml(field) {
    var meta = types[field.type] || {};
    var req = field.is_required ? ' <span class="text-danger">*</span>' : '';
    var h = '<div class="mb-3">';
    if (field.type === 'heading') {
      return '<hr><h5 class="fw-bold">' + esc(field.label) + '</h5>' + (field.help_text ? '<p class="text-secondary small">' + esc(field.help_text) + '</p>' : '');
    }
    if (field.type === 'description_text') {
      return '<p class="text-secondary">' + esc(field.label) + (field.help_text ? ' ' + esc(field.help_text) : '') + '</p>';
    }
    h += '<label class="form-label fw-semibold">' + esc(field.label) + req + '</label>';
    var ph = esc(field.placeholder || '');
    if (field.type === 'long_text') h += '<textarea class="form-control" rows="' + ((field.settings && field.settings.rows) || 4) + '" placeholder="' + ph + '"></textarea>';
    else if (field.type === 'dropdown') h += '<select class="form-select"><option>Select…</option>' + (field.options || []).map(function (o) { return '<option>' + esc(o.label) + '</option>'; }).join('') + '</select>';
    else if (field.type === 'radio' || field.type === 'yes_no') {
      var opts = field.type === 'yes_no' ? [{ label: 'Yes' }, { label: 'No' }] : (field.options || []);
      opts.forEach(function (o) { h += '<div class="form-check"><input class="form-check-input" type="radio" disabled><label class="form-check-label">' + esc(o.label) + '</label></div>'; });
    } else if (field.type === 'checkboxes') {
      (field.options || []).forEach(function (o) { h += '<div class="form-check"><input class="form-check-input" type="checkbox" disabled><label class="form-check-label">' + esc(o.label) + '</label></div>'; });
    } else if (field.type === 'file' || field.type === 'image') {
      h += '<input class="form-control" type="file"' + (field.type === 'image' ? ' accept="image/*"' : '') + (parseInt((field.settings && field.settings.max_files) || 1, 10) > 1 ? ' multiple' : '') + '>';
    } else if (field.type === 'signature') {
      h += '<div class="signature-pad d-flex align-items-end justify-content-end p-2 text-secondary small" style="height:110px">Signature pad</div>';
    } else {
      var map = { email: 'email', phone: 'tel', number: 'number', date: 'date', time: 'time', datetime: 'datetime-local', url: 'url' };
      h += '<input class="form-control" type="' + (map[field.type] || 'text') + '" placeholder="' + ph + '" disabled>';
    }
    if (field.help_text) h += '<div class="form-text">' + esc(field.help_text) + '</div>';
    h += '</div>';
    return h;
  }

  function openPreview() {
    var body = el('fbPreviewBody');
    var formTitle = el('fbPreviewTitle');
    if (formTitle) formTitle.textContent = state.title;
    var html = '';
    if (state.description) html += '<p class="text-secondary">' + esc(state.description) + '</p>';
    state.sections.forEach(function (section, si) {
      html += '<div class="mb-4">';
      if (state.sections.length > 1 || (section.title && section.title !== 'General Information')) {
        html += '<h6 class="fw-bold text-uppercase small text-secondary border-bottom pb-1 mb-3">' + esc(section.title) + '</h6>';
      }
      if (section.description) html += '<p class="small text-secondary">' + esc(section.description) + '</p>';
      section.fields.forEach(function (field) { html += previewFieldHtml(field); });
      html += '</div>';
    });
    html += '<button type="button" class="btn pub-btn-primary" disabled>' + esc(state.submit_label || 'Submit Request') + '</button>';
    body.innerHTML = html || '<div class="text-center text-secondary py-4">This form has no questions yet.</div>';
    var modal = el('fbPreviewModal');
    if (modal && window.bootstrap) new bootstrap.Modal(modal).show();
  }

  // ---------------- Save / publish / template ----------------
  function postJson(url, method, payload) {
    return fetch(url, {
      method: method,
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
      body: JSON.stringify(payload || {}),
      credentials: 'same-origin'
    }).then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); });
  }

  var saveBtn = el('fbSave');
  if (saveBtn) {
    saveBtn.addEventListener('click', function () {
      saveBtn.disabled = true;
      saveBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Saving…';
      postJson(saveUrl, 'PUT', state).then(function (res) {
        saveBtn.disabled = false;
        saveBtn.innerHTML = '<i class="bi bi-check2 me-1"></i>Save form';
        if (res.data.ok) {
          state = res.data.schema;
          savedSnapshot = JSON.stringify(state);
          if (selected && (!state.sections[selected.section] || !state.sections[selected.section].fields[selected.field])) selected = null;
          render();
          pushTitleToUi(null);
          pushDescToUi(null);
          toast(res.data.message || 'Form saved.');
        } else {
          toast(res.data.message || 'Could not save the form.', 'danger');
        }
      }).catch(function () {
        saveBtn.disabled = false;
        saveBtn.innerHTML = '<i class="bi bi-check2 me-1"></i>Save form';
        toast('Network error while saving. Please try again.', 'danger');
      });
    });
  }

  function updateStatusUi() {
    var badge = el('fbStatusBadge');
    var btn = el('fbTogglePublish');
    if (badge) {
      badge.className = 'badge rounded-pill ' + (status === 'published' ? 'text-bg-success' : 'text-bg-secondary');
      badge.textContent = status === 'published' ? 'Published' : 'Draft';
    }
    if (btn) {
      btn.innerHTML = status === 'published' ? '<i class="bi bi-eye-slash me-1"></i>Unpublish' : '<i class="bi bi-send me-1"></i>Publish';
      btn.className = 'btn btn-sm ' + (status === 'published' ? 'btn-outline-secondary' : 'btn-success');
    }
  }
  var toggleBtn = el('fbTogglePublish');
  if (toggleBtn) {
    toggleBtn.addEventListener('click', function () {
      var url = status === 'published' ? unpublishUrl : publishUrl;
      toggleBtn.disabled = true;
      postJson(url, 'POST', {}).then(function (res) {
        toggleBtn.disabled = false;
        if (res.data.ok) {
          status = res.data.status;
          updateStatusUi();
          toast(res.data.message);
        } else {
          toast(res.data.message || 'Action failed.', 'danger');
        }
      }).catch(function () { toggleBtn.disabled = false; toast('Network error.', 'danger'); });
    });
  }

  var tplBtn = el('fbSaveTemplateBtn');
  if (tplBtn) {
    tplBtn.addEventListener('click', function () {
      var name = window.prompt('Template name (saves the current saved version of this form):', state.title);
      if (!name) return;
      postJson(templateUrl, 'POST', { name: name }).then(function (res) {
        toast(res.data.message || (res.data.ok ? 'Template saved.' : 'Could not save template.'), res.data.ok ? 'success' : 'danger');
      });
    });
  }

  var previewBtn = el('fbPreviewBtn');
  if (previewBtn) previewBtn.addEventListener('click', openPreview);
  var previewBtn2 = el('fbPreviewBtn2');
  if (previewBtn2) previewBtn2.addEventListener('click', openPreview);

  // ---------------- Header / toolbar wiring ----------------
  var appHeader = document.querySelector('.topbar');
  function syncTopbarHeight() {
    if (appHeader) document.documentElement.style.setProperty('--app-topbar-h', appHeader.offsetHeight + 'px');
  }
  syncTopbarHeight();
  window.addEventListener('resize', syncTopbarHeight);

  var flashBox = document.querySelector('.content-wrap .no-print');
  if (flashBox && !flashBox.querySelector('.alert')) app.classList.add('gf-bleed');

  var formName = el('fbFormName');
  if (formName) {
    formName.addEventListener('input', function () {
      state.title = formName.value;
      pushTitleToUi(formName);
      markDirty();
    });
  }

  document.querySelectorAll('.gf-tab[data-tab]').forEach(function (tab) {
    tab.addEventListener('click', function () {
      var which = tab.getAttribute('data-tab');
      activateTab(which);
      if (which === 'settings') {
        selected = null;
        render();
        openSide('Form settings');
      } else {
        closeSide();
      }
    });
  });

  var addQBtn = el('fbAddQuestion');
  if (addQBtn) addQBtn.addEventListener('click', function () { addTarget = null; addQuestion('radio'); });
  var addSBtn = el('fbAddSection');
  if (addSBtn) addSBtn.addEventListener('click', addSection);
  var settingsBtn = el('fbOpenSettings');
  if (settingsBtn) settingsBtn.addEventListener('click', function () {
    activateTab('settings');
    selected = null;
    render();
    openSide('Form settings');
  });
  var sideClose = el('fbSideClose');
  if (sideClose) sideClose.addEventListener('click', function () { closeSide(); });

  // ---------- Initial render ----------
  updateStatusUi();
  render();
})();
