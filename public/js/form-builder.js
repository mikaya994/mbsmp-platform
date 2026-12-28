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

  function uid() { return 'f' + Math.random().toString(36).slice(2, 9); }
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
    });
  }
  function clone(o) { return JSON.parse(JSON.stringify(o)); }
  function el(id) { return document.getElementById(id); }

  // ---------------- Toast ----------------
  function toast(message, kind) {
    var box = el('fbToast');
    if (!box) { window.alert(message); return; }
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
  }

  // ---------------- Field factory ----------------
  function makeField(type) {
    var meta = types[type] || { label: type };
    var count = 1;
    state.sections.forEach(function (s) {
      s.fields.forEach(function (f) { if (f.type === type) count++; });
    });
    var label = meta.label + (count > 1 ? ' ' + count : '');
    var key = type + '_' + uid();
    var field = {
      type: type,
      label: label,
      field_key: key,
      placeholder: '',
      help_text: '',
      is_required: false,
      default_value: '',
      settings: {},
      options: [],
      logic: null
    };
    if (meta.has_options) {
      field.options = [
        { label: 'Option 1', value: 'Option 1' },
        { label: 'Option 2', value: 'Option 2' }
      ];
    }
    return field;
  }

  function activeSectionIndex() {
    if (addTarget !== null && state.sections[addTarget]) return addTarget;
    if (selected && state.sections[selected.section]) return selected.section;
    return Math.max(0, state.sections.length - 1);
  }

  function addField(type) {
    if (!types[type]) return;
    if (!state.sections.length) {
      state.sections.push({ title: 'General Information', description: '', fields: [] });
    }
    var si = activeSectionIndex();
    addTarget = null;
    state.sections[si].fields.push(makeField(type));
    selected = { section: si, field: state.sections[si].fields.length - 1 };
    render();
    markDirty();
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

  // ---------------- Rendering canvas ----------------
  function render() {
    var canvas = el('fbCanvas');
    if (!canvas) return;
    var html = '';
    if (!state.sections.length) {
      html += '<div class="fb-empty-drop"><i class="bi bi-plus-square fs-2 d-block mb-2"></i><strong>No sections yet.</strong><br>Add a section or click a field type on the left to start building.</div>';
    }
    state.sections.forEach(function (section, si) {
      html += '<div class="fb-section" data-section="' + si + '">';
      html += '<div class="fb-section-head" draggable="true" data-drag-handle="section" data-si="' + si + '">';
      html += '<i class="bi bi-grip-vertical text-secondary"></i>';
      html += '<input type="text" class="form-control form-control-sm border-0 bg-transparent fw-semibold" value="' + esc(section.title) + '" data-section-title="' + si + '" placeholder="Section title">';
      html += '<span class="badge bg-secondary bg-opacity-10 text-secondary">' + section.fields.length + ' field' + (section.fields.length === 1 ? '' : 's') + '</span>';
      html += '<button type="button" class="btn btn-sm btn-outline-danger ms-auto" data-delete-section="' + si + '" title="Delete section"><i class="bi bi-trash"></i></button>';
      html += '</div>';
      html += '<div class="px-3 pt-2"><input type="text" class="form-control form-control-sm" value="' + esc(section.description || '') + '" data-section-desc="' + si + '" placeholder="Section description (optional)"></div>';
      html += '<div class="px-3 pt-2 row g-2"><div class="col-md-6"><input type="text" class="form-control form-control-sm" value="' + esc(section.title_sw || '') + '" data-section-title-sw="' + si + '" placeholder="Kichwa cha sehemu (Kiswahili)"></div><div class="col-md-6"><input type="text" class="form-control form-control-sm" value="' + esc(section.description_sw || '') + '" data-section-desc-sw="' + si + '" placeholder="Maelezo ya sehemu (Kiswahili)"></div></div>';
      html += '<div class="fb-fields" data-fields-of="' + si + '">';
      if (!section.fields.length) {
        html += '<div class="fb-empty-drop m-2 py-3 small">Drag a field here or click a field type to add it to this section.</div>';
      }
      section.fields.forEach(function (field, fi) {
        var meta = types[field.type] || {};
        var isSel = selected && selected.section === si && selected.field === fi;
        html += '<div class="fb-field' + (isSel ? ' selected' : '') + '" draggable="true" data-si="' + si + '" data-fi="' + fi + '">';
        html += '<div class="d-flex align-items-start gap-2">';
        html += '<i class="bi bi-grip-vertical text-secondary mt-1"></i>';
        html += '<div class="flex-grow-1 min-w-0">';
        html += '<div class="d-flex align-items-center gap-2 flex-wrap"><span class="field-type-tag"><i class="bi ' + (meta.icon || 'bi-question') + ' me-1"></i>' + esc(meta.label || field.type) + '</span>';
        if (field.is_required) html += '<span class="badge bg-danger bg-opacity-10 text-danger">Required</span>';
        if (field.logic && field.logic.rules && field.logic.rules.length) html += '<span class="badge bg-info bg-opacity-10 text-info field-logic-badge"><i class="bi bi-diagram-3 me-1"></i>' + (field.logic.action === 'hide' ? 'Hide when' : 'Show when') + '</span>';
        html += '</div>';
        html += '<div class="fw-semibold mt-1">' + esc(field.label || '(untitled)') + '</div>';
        if (field.help_text) html += '<div class="small text-secondary">' + esc(field.help_text) + '</div>';
        if (types[field.type] && types[field.type].has_options) {
          html += '<div class="small text-secondary mt-1">' + field.options.map(function (o) { return esc(o.label); }).join(' · ') + '</div>';
        }
        html += '</div>';
        html += '<div class="field-actions">';
        html += '<button type="button" class="btn btn-sm btn-light" data-move-up="' + si + ':' + fi + '" title="Move up"><i class="bi bi-arrow-up"></i></button>';
        html += '<button type="button" class="btn btn-sm btn-light" data-move-down="' + si + ':' + fi + '" title="Move down"><i class="bi bi-arrow-down"></i></button>';
        html += '<button type="button" class="btn btn-sm btn-light" data-duplicate="' + si + ':' + fi + '" title="Duplicate"><i class="bi bi-copy"></i></button>';
        html += '<button type="button" class="btn btn-sm btn-light text-danger" data-delete-field="' + si + ':' + fi + '" title="Delete"><i class="bi bi-x-lg"></i></button>';
        html += '</div></div></div>';
      });
      html += '</div>';
      html += '<div class="px-3 pb-3 pt-1"><button type="button" class="btn btn-sm btn-outline-primary w-100" data-add-to-section="' + si + '"><i class="bi bi-plus-lg me-1"></i>Add field to this section</button></div>';
      html += '</div>';
    });
    html += '<button type="button" class="btn btn-outline-secondary btn-sm" id="fbAddSection"><i class="bi bi-plus-lg me-1"></i>Add section</button>';
    canvas.innerHTML = html;
    renderProps();
    markDirty();
  }

  // ---------------- Property panel ----------------
  function renderProps() {
    var panel = el('fbProps');
    if (!panel) return;

    if (!selected || !state.sections[selected.section] || !state.sections[selected.section].fields[selected.field]) {
      var html = '<div class="props-body">';
      html += '<h6 class="fw-bold mb-3"><i class="bi bi-sliders me-1"></i>Form settings</h6>';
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
      html += '<div class="small text-secondary">Select a field on the canvas to edit its settings, options and conditional logic.</div>';
      html += '</div>';
      panel.innerHTML = html;
      bindFormSettings();
      return;
    }

    var field = state.sections[selected.section].fields[selected.field];
    var meta = types[field.type] || {};
    var html2 = '<div class="props-body">';
    html2 += '<div class="d-flex align-items-center justify-content-between mb-2"><h6 class="fw-bold mb-0"><i class="bi ' + (meta.icon || 'bi-question') + ' me-1"></i>' + esc(meta.label || field.type) + '</h6><button type="button" class="btn btn-sm btn-light" id="fbDeselect" title="Close"><i class="bi bi-x-lg"></i></button></div>';

    if (!meta.is_static) {
      html2 += '<div class="mb-2"><label class="form-label small fw-semibold">Label</label><input class="form-control form-control-sm" data-prop="label" value="' + esc(field.label) + '"></div>';
      html2 += '<div class="mb-2"><label class="form-label small fw-semibold">Label (Kiswahili)</label><input class="form-control form-control-sm" data-prop="label_sw" value="' + esc(field.label_sw || '') + '"></div>';
    } else {
      html2 += '<div class="mb-2"><label class="form-label small fw-semibold">Heading text</label><input class="form-control form-control-sm" data-prop="label" value="' + esc(field.label) + '"></div>';
      html2 += '<div class="mb-2"><label class="form-label small fw-semibold">Heading text (Kiswahili)</label><input class="form-control form-control-sm" data-prop="label_sw" value="' + esc(field.label_sw || '') + '"></div>';
    }
    html2 += '<div class="mb-2"><label class="form-label small fw-semibold">Help text</label><textarea class="form-control form-control-sm" rows="2" data-prop="help_text">' + esc(field.help_text || '') + '</textarea></div>';
    html2 += '<div class="mb-2"><label class="form-label small fw-semibold">Help text (Kiswahili)</label><textarea class="form-control form-control-sm" rows="2" data-prop="help_text_sw">' + esc(field.help_text_sw || '') + '</textarea></div>';
    if (field.type === 'long_text') {
      html2 += '<div class="mb-2"><label class="form-label small fw-semibold">Placeholder</label><input class="form-control form-control-sm" data-prop="placeholder" value="' + esc(field.placeholder || '') + '"></div>';
      html2 += '<div class="mb-2"><label class="form-label small fw-semibold">Placeholder (Kiswahili)</label><input class="form-control form-control-sm" data-prop="placeholder_sw" value="' + esc(field.placeholder_sw || '') + '"></div>';
    } else if (!meta.is_static && !meta.is_file && field.type !== 'signature') {
      html2 += '<div class="mb-2"><label class="form-label small fw-semibold">Placeholder</label><input class="form-control form-control-sm" data-prop="placeholder" value="' + esc(field.placeholder || '') + '"></div>';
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
      field.options.forEach(function (opt, oi) {
        html2 += '<div class="input-group input-group-sm mb-1"><input class="form-control" data-option-label="' + oi + '" value="' + esc(opt.label) + '" placeholder="Option label">' +
          '<button type="button" class="btn btn-outline-danger" data-remove-option="' + oi + '"><i class="bi bi-x"></i></button></div>';
        html2 += '<input class="form-control form-control-sm mb-2" data-option-label-sw="' + oi + '" value="' + esc(opt.label_sw || '') + '" placeholder="Chaguo (Kiswahili)">';
      });
      if (!field.options.length) html2 += '<div class="small text-danger">Add at least one option.</div>';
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
        html2 += '<div class="small text-secondary">Add more fields to use conditional logic.</div>';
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
            html2 += '<select class="form-select form-select-sm mb-1" data-rule-field="' + ri + '">' + others.map(function (f) { return '<option value="' + esc(f.field_key) + '"' + (f.field_key === rule.field_key ? ' selected' : '') + '>' + esc(f.label) + '</option>'; }).join('') + '</select>';
            html2 += '<div class="row g-1"><div class="col-6"><select class="form-select form-select-sm" data-rule-op="' + ri + '">' + operatorOptions(rule.operator) + '</select></div><div class="col-6">' + ruleValueInput(trigger, rule, ri) + '</div></div>';
            html2 += '<button type="button" class="btn btn-link btn-sm text-danger p-0 mt-1" data-remove-rule="' + ri + '"><i class="bi bi-trash"></i> Remove rule</button>';
            html2 += '</div>';
          });
          html2 += '<button type="button" class="btn btn-sm btn-outline-primary" id="fbAddRule"><i class="bi bi-plus"></i> Add rule</button>';
          html2 += '<div class="small text-secondary mt-2">The field is ' + (logic.action === 'hide' ? 'hidden' : 'shown') + ' when ' + (logic.match === 'any' ? 'any' : 'all') + ' rule(s) match the customer\'s answers.</div>';
        }
      }
    }

    html2 += '<hr><div class="d-flex gap-2"><button type="button" class="btn btn-sm btn-outline-secondary flex-grow-1" data-duplicate="' + selected.section + ':' + selected.field + '"><i class="bi bi-copy me-1"></i>Duplicate</button>' +
      '<button type="button" class="btn btn-sm btn-outline-danger" data-delete-field="' + selected.section + ':' + selected.field + '"><i class="bi bi-trash me-1"></i>Delete</button></div>';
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
      return '<select class="form-select form-select-sm" data-rule-value="' + ri + '">' + trigger.options.map(function (o) {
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
    if (title) title.addEventListener('input', function () { state.title = title.value; markDirty(); });
    var desc = el('fbDesc');
    if (desc) desc.addEventListener('input', function () { state.description = desc.value; markDirty(); });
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
      var field = currentField();
      if (!field) return;
      var t = e.target;
      if (t.hasAttribute('data-prop')) {
        field[t.getAttribute('data-prop')] = t.value;
        if (t.getAttribute('data-prop') === 'label') {
          var card = document.querySelector('.fb-field.selected .fw-semibold');
          if (card) card.textContent = t.value;
        }
        markDirty();
      } else if (t.hasAttribute('data-setting')) {
        field.settings = field.settings || {};
        if (t.value === '') delete field.settings[t.getAttribute('data-setting')];
        else field.settings[t.getAttribute('data-setting')] = t.value;
        markDirty();
      } else if (t.hasAttribute('data-option-label')) {
        var oi = parseInt(t.getAttribute('data-option-label'), 10);
        var oldLabel = field.options[oi].label;
        field.options[oi].label = t.value;
        if (!field.options[oi].value || field.options[oi].value === oldLabel) field.options[oi].value = t.value;
        markDirty();
      } else if (t.hasAttribute('data-option-label-sw')) {
        var ois = parseInt(t.getAttribute('data-option-label-sw'), 10);
        field.options[ois].label_sw = t.value;
        markDirty();
      } else if (t.hasAttribute('data-rule-field') || t.hasAttribute('data-rule-op') || t.hasAttribute('data-rule-value')) {
        var ruleIdx = parseInt(t.getAttribute('data-rule-field') || t.getAttribute('data-rule-op') || t.getAttribute('data-rule-value'), 10);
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
          field.logic = { action: 'show', match: 'all', rules: trigger ? [{ field_key: trigger.field_key, operator: 'equals', value: (trigger.options[0] ? (trigger.options[0].value || trigger.options[0].label) : '') }] : [] };
        } else {
          field.logic = null;
        }
        render();
      }
      if (t.id === 'fbLogicAction' && field.logic) { field.logic.action = t.value; renderProps(); markDirty(); }
      if (t.id === 'fbLogicMatch' && field.logic) { field.logic.match = t.value; markDirty(); }
      if (t.hasAttribute('data-rule-field')) {
        var ri = parseInt(t.getAttribute('data-rule-field'), 10);
        var trigger2 = null;
        state.sections.forEach(function (s) { s.fields.forEach(function (f) { if (f.field_key === t.value) trigger2 = f; }); });
        if (field.logic && field.logic.rules[ri]) {
          field.logic.rules[ri].field_key = t.value;
          field.logic.rules[ri].value = trigger2 && trigger2.options[0] ? (trigger2.options[0].value || trigger2.options[0].label) : '';
        }
        renderProps();
        markDirty();
      }
    });
    props.addEventListener('click', function (e) {
      var field = currentField();
      if (e.target.closest('#fbDeselect')) { selected = null; render(); return; }
      if (!field) return;
      if (e.target.closest('#fbAddOption')) {
        field.options.push({ label: 'Option ' + (field.options.length + 1), value: 'Option ' + (field.options.length + 1) });
        render();
      }
      var removeOpt = e.target.closest('[data-remove-option]');
      if (removeOpt) {
        field.options.splice(parseInt(removeOpt.getAttribute('data-remove-option'), 10), 1);
        render();
      }
      if (e.target.closest('#fbAddRule') && field.logic) {
        var trigger = null;
        state.sections.forEach(function (s, si) { s.fields.forEach(function (f, fi) { if (!trigger && !(si === selected.section && fi === selected.field) && !(types[f.type] && types[f.type].is_static)) trigger = f; }); });
        if (trigger) field.logic.rules.push({ field_key: trigger.field_key, operator: 'equals', value: trigger.options[0] ? (trigger.options[0].value || trigger.options[0].label) : '' });
        renderProps();
        markDirty();
      }
      var removeRule = e.target.closest('[data-remove-rule]');
      if (removeRule && field.logic) {
        field.logic.rules.splice(parseInt(removeRule.getAttribute('data-remove-rule'), 10), 1);
        if (!field.logic.rules.length) field.logic = null;
        render();
      }
    });
  }

  // ---------------- Canvas events ----------------
  var canvas = el('fbCanvas');
  if (canvas) {
    canvas.addEventListener('click', function (e) {
      var addSec = e.target.closest('#fbAddSection');
      if (addSec) {
        state.sections.push({ title: 'Section ' + (state.sections.length + 1), description: '', fields: [] });
        selected = null;
        render();
        return;
      }
      var delSec = e.target.closest('[data-delete-section]');
      if (delSec) {
        var si = parseInt(delSec.getAttribute('data-delete-section'), 10);
        if (state.sections[si].fields.length && !window.confirm('Delete this section and its fields?')) return;
        state.sections.splice(si, 1);
        selected = null;
        render();
        return;
      }
      var addTo = e.target.closest('[data-add-to-section]');
      if (addTo) {
        addTarget = parseInt(addTo.getAttribute('data-add-to-section'), 10);
        selected = null;
        toast('Pick a field type from the left panel to add it to that section.', 'info');
        render();
        return;
      }
      var up = e.target.closest('[data-move-up]');
      if (up) { var p = up.getAttribute('data-move-up').split(':').map(Number); moveField(p[0], p[1], -1); return; }
      var down = e.target.closest('[data-move-down]');
      if (down) { var p2 = down.getAttribute('data-move-down').split(':').map(Number); moveField(p2[0], p2[1], 1); return; }
      var dup = e.target.closest('[data-duplicate]');
      if (dup) {
        var p3 = dup.getAttribute('data-duplicate').split(':').map(Number);
        var copy = clone(state.sections[p3[0]].fields[p3[1]]);
        copy.field_key = copy.type + '_' + uid();
        copy.label = copy.label + ' (copy)';
        state.sections[p3[0]].fields.splice(p3[1] + 1, 0, copy);
        selected = { section: p3[0], field: p3[1] + 1 };
        render();
        return;
      }
      var del = e.target.closest('[data-delete-field]');
      if (del) {
        var p4 = del.getAttribute('data-delete-field').split(':').map(Number);
        state.sections[p4[0]].fields.splice(p4[1], 1);
        selected = null;
        render();
        return;
      }
      var fieldCard = e.target.closest('.fb-field');
      if (fieldCard && !e.target.closest('button')) {
        selected = { section: parseInt(fieldCard.getAttribute('data-si'), 10), field: parseInt(fieldCard.getAttribute('data-fi'), 10) };
        render();
      }
    });

    canvas.addEventListener('input', function (e) {
      var t = e.target;
      if (t.hasAttribute('data-section-title')) {
        state.sections[parseInt(t.getAttribute('data-section-title'), 10)].title = t.value;
        markDirty();
      }
      if (t.hasAttribute('data-section-desc')) {
        state.sections[parseInt(t.getAttribute('data-section-desc'), 10)].description = t.value;
        markDirty();
      }
      if (t.hasAttribute('data-section-title-sw')) {
        state.sections[parseInt(t.getAttribute('data-section-title-sw'), 10)].title_sw = t.value;
        markDirty();
      }
      if (t.hasAttribute('data-section-desc-sw')) {
        state.sections[parseInt(t.getAttribute('data-section-desc-sw'), 10)].description_sw = t.value;
        markDirty();
      }
    });

    // HTML5 drag & drop
    canvas.addEventListener('dragstart', function (e) {
      var fieldCard = e.target.closest('.fb-field');
      if (fieldCard) {
        dragData = { kind: 'field', si: parseInt(fieldCard.getAttribute('data-si'), 10), fi: parseInt(fieldCard.getAttribute('data-fi'), 10) };
        fieldCard.classList.add('dragging');
        e.dataTransfer.effectAllowed = 'move';
        try { e.dataTransfer.setData('text/plain', 'field'); } catch (err) {}
        return;
      }
      var handle = e.target.closest('[data-drag-handle="section"]');
      if (handle) {
        dragData = { kind: 'section', si: parseInt(handle.getAttribute('data-si'), 10) };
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
      var target = e.target.closest('.fb-field, .fb-section');
      if (target && dragData.kind === 'field') target.classList.add('drop-target');
    });
    canvas.addEventListener('drop', function (e) {
      if (!dragData) return;
      e.preventDefault();
      if (dragData.kind === 'section') {
        var secEl = e.target.closest('.fb-section');
        if (!secEl) return;
        var to = parseInt(secEl.getAttribute('data-section'), 10);
        var from = dragData.si;
        if (to === from) return;
        var moved = state.sections.splice(from, 1)[0];
        state.sections.splice(to, 0, moved);
        selected = null;
        render();
        return;
      }
      var fieldEl = e.target.closest('.fb-field');
      if (fieldEl) {
        var tsi = parseInt(fieldEl.getAttribute('data-si'), 10);
        var tfi = parseInt(fieldEl.getAttribute('data-fi'), 10);
        var field = state.sections[dragData.si].fields.splice(dragData.fi, 1)[0];
        if (dragData.si === tsi && dragData.fi < tfi) tfi--;
        state.sections[tsi].fields.splice(tfi, 0, field);
        selected = { section: tsi, field: tfi };
        render();
        return;
      }
      var container = e.target.closest('[data-fields-of]');
      if (container) {
        var si2 = parseInt(container.getAttribute('data-fields-of'), 10);
        var f2 = state.sections[dragData.si].fields.splice(dragData.fi, 1)[0];
        state.sections[si2].fields.push(f2);
        selected = { section: si2, field: state.sections[si2].fields.length - 1 };
        render();
      }
    });
  }

  // ---------------- Palette ----------------
  document.querySelectorAll('[data-add-type]').forEach(function (btn) {
    btn.addEventListener('click', function () { addField(btn.getAttribute('data-add-type')); });
  });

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
    if (field.type === 'long_text') h += '<textarea class="form-control" rows="' + (field.settings.rows || 4) + '" placeholder="' + ph + '"></textarea>';
    else if (field.type === 'dropdown') h += '<select class="form-select"><option>Select…</option>' + field.options.map(function (o) { return '<option>' + esc(o.label) + '</option>'; }).join('') + '</select>';
    else if (field.type === 'radio' || field.type === 'yes_no') {
      var opts = field.type === 'yes_no' ? [{ label: 'Yes' }, { label: 'No' }] : field.options;
      opts.forEach(function (o) { h += '<div class="form-check"><input class="form-check-input" type="radio" disabled><label class="form-check-label">' + esc(o.label) + '</label></div>'; });
    } else if (field.type === 'checkboxes') {
      field.options.forEach(function (o) { h += '<div class="form-check"><input class="form-check-input" type="checkbox" disabled><label class="form-check-label">' + esc(o.label) + '</label></div>'; });
    } else if (field.type === 'file' || field.type === 'image') {
      h += '<input class="form-control" type="file"' + (field.type === 'image' ? ' accept="image/*"' : '') + (parseInt(field.settings.max_files || 1, 10) > 1 ? ' multiple' : '') + '>';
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
    state.sections.forEach(function (section) {
      html += '<div class="mb-4"><h6 class="fw-bold text-uppercase small text-secondary border-bottom pb-1 mb-3">' + esc(section.title) + '</h6>';
      if (section.description) html += '<p class="small text-secondary">' + esc(section.description) + '</p>';
      section.fields.forEach(function (field) { html += previewFieldHtml(field); });
      html += '</div>';
    });
    html += '<button type="button" class="btn pub-btn-primary" disabled>' + esc(state.submit_label || 'Submit Request') + '</button>';
    body.innerHTML = html || '<div class="text-center text-secondary py-4">This form has no fields yet.</div>';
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
      badge.className = 'badge ' + (status === 'published' ? 'bg-success' : 'bg-secondary');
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

  // ---------- Initial render ----------
  updateStatusUi();
  render();
})();

