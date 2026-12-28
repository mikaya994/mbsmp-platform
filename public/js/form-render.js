(function () {
  'use strict';

  function parseJson(el, attr, fallback) {
    try { return JSON.parse(el.getAttribute(attr)) || fallback; } catch (e) { return fallback; }
  }

  function fieldValue(wrap) {
    var key = wrap.getAttribute('data-key');
    var type = wrap.getAttribute('data-type');
    if (type === 'checkboxes') {
      return Array.prototype.slice.call(wrap.querySelectorAll('input[type="checkbox"]:checked')).map(function (i) { return i.value; });
    }
    if (type === 'radio' || type === 'yes_no') {
      var checked = wrap.querySelector('input[type="radio"]:checked');
      return checked ? checked.value : '';
    }
    if (type === 'file' || type === 'image') {
      var fileInput = wrap.querySelector('input[type="file"]');
      var hidden = wrap.querySelector('input[data-existing-file]');
      if (fileInput && fileInput.files && fileInput.files.length > 0) return ['__file__'];
      if (fileInput && fileInput.getAttribute('data-required-old')) return ['__file__'];
      return '';
    }
    if (type === 'signature') {
      var sig = wrap.querySelector('input[type="hidden"]');
      return sig ? sig.value : '';
    }
    var name = 'fields[' + key + ']';
    var el = wrap.querySelector('[name="' + name + '"]');
    if (el && el.type === 'file') {
      return el.files && el.files.length ? ['__file__'] : '';
    }
    return el ? el.value : '';
  }

  function matches(actual, op, expected) {
    var list = Array.isArray(actual) ? actual.map(String) : null;
    switch (op) {
      case 'equals':
        return list ? list.indexOf(String(expected)) !== -1 : String(actual == null ? '' : actual).toLowerCase() === String(expected).toLowerCase();
      case 'not_equals':
        return !matches(actual, 'equals', expected);
      case 'contains':
        return list ? list.indexOf(String(expected)) !== -1 : String(actual == null ? '' : actual).toLowerCase().indexOf(String(expected).toLowerCase()) !== -1;
      case 'not_contains':
        return !matches(actual, 'contains', expected);
      case 'gt':
        return actual !== '' && !isNaN(Number(actual)) && Number(actual) > Number(expected);
      case 'lt':
        return actual !== '' && !isNaN(Number(actual)) && Number(actual) < Number(expected);
      case 'is_empty':
        return actual === '' || actual == null || (Array.isArray(actual) && actual.length === 0);
      case 'is_not_empty':
        return !matches(actual, 'is_empty', expected);
      default:
        return false;
    }
  }

  function evaluate(logic, values) {
    if (!logic || !logic.rules || !logic.rules.length) return null;
    var results = logic.rules.map(function (rule) {
      return matches(values[rule.field_key] == null ? '' : values[rule.field_key], rule.operator || 'equals', rule.value == null ? '' : rule.value);
    });
    var matched = logic.match === 'any' ? results.some(Boolean) : results.every(Boolean);
    return logic.action === 'hide' ? !matched : matched;
  }

  var form = document.getElementById('dynamicForm');
  if (!form) return;

  var wraps = Array.prototype.slice.call(form.querySelectorAll('.field-wrap[data-key]'));
  var steps = Array.prototype.slice.call(form.querySelectorAll('.form-step'));
  var currentStep = 0;

  function refreshLogic() {
    var values = {};
    wraps.forEach(function (wrap) {
      values[wrap.getAttribute('data-key')] = fieldValue(wrap);
    });
    wraps.forEach(function (wrap) {
      var logic = parseJson(wrap, 'data-logic', null);
      var visible = evaluate(logic, values);
      if (visible === null) return;
      wrap.classList.toggle('is-hidden', !visible);
      wrap.querySelectorAll('input, select, textarea, button').forEach(function (input) {
        if (input.type === 'hidden' && wrap.getAttribute('data-type') === 'signature') return;
        if (visible) {
          if (input.getAttribute('data-was-disabled') === '1') {
            input.disabled = false;
            input.removeAttribute('data-was-disabled');
          }
        } else if (!input.disabled) {
          input.disabled = true;
          input.setAttribute('data-was-disabled', '1');
        }
      });
    });
  }

  // ---------- Signature pads ----------
  function initSignature(wrap) {
    var canvas = wrap.querySelector('canvas.signature-pad');
    if (!canvas) return;
    var hidden = wrap.querySelector('input[type="hidden"]');
    var clearBtn = wrap.querySelector('[data-signature-clear]');
    var ctx = canvas.getContext('2d');
    var drawing = false;
    var hasInk = false;

    function resize() {
      var ratio = window.devicePixelRatio || 1;
      var rect = canvas.getBoundingClientRect();
      canvas.width = Math.max(300, Math.round(rect.width * ratio));
      canvas.height = Math.round(150 * ratio);
      ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
      ctx.lineWidth = 2.2;
      ctx.lineCap = 'round';
      ctx.lineJoin = 'round';
      ctx.strokeStyle = '#0f172a';
      ctx.fillStyle = '#ffffff';
      ctx.fillRect(0, 0, canvas.width, canvas.height);
    }
    function pos(e) {
      var rect = canvas.getBoundingClientRect();
      var p = e.touches ? e.touches[0] : e;
      return { x: p.clientX - rect.left, y: p.clientY - rect.top };
    }
    function start(e) {
      e.preventDefault();
      drawing = true;
      hasInk = true;
      var p = pos(e);
      ctx.beginPath();
      ctx.moveTo(p.x, p.y);
    }
    function move(e) {
      if (!drawing) return;
      e.preventDefault();
      var p = pos(e);
      ctx.lineTo(p.x, p.y);
      ctx.stroke();
    }
    function end() {
      if (!drawing) return;
      drawing = false;
      hidden.value = canvas.toDataURL('image/png');
      canvas.dispatchEvent(new Event('change', { bubbles: true }));
    }
    resize();
    window.addEventListener('resize', function () {
      if (!hasInk) resize();
    });
    canvas.addEventListener('mousedown', start);
    canvas.addEventListener('mousemove', move);
    window.addEventListener('mouseup', end);
    canvas.addEventListener('touchstart', start, { passive: false });
    canvas.addEventListener('touchmove', move, { passive: false });
    canvas.addEventListener('touchend', end);
    if (clearBtn) {
      clearBtn.addEventListener('click', function () {
        hasInk = false;
        hidden.value = '';
        resize();
      });
    }
  }
  wraps.forEach(function (wrap) {
    if (wrap.getAttribute('data-type') === 'signature') initSignature(wrap);
  });

  // ---------- Steps ----------
  function stepPills() {
    document.querySelectorAll('.pub-step-pill').forEach(function (pill, i) {
      pill.classList.toggle('active', i === currentStep);
      pill.classList.toggle('done', i < currentStep);
    });
  }
  function showStep(index) {
    if (!steps.length) return;
    currentStep = Math.max(0, Math.min(index, steps.length - 1));
    steps.forEach(function (step, i) {
      step.classList.toggle('d-none', i !== currentStep);
    });
    var prev = document.getElementById('prevStep');
    var next = document.getElementById('nextStep');
    var submit = document.getElementById('submitBtn');
    if (prev) prev.classList.toggle('d-none', currentStep === 0);
    if (next) next.classList.toggle('d-none', currentStep === steps.length - 1);
    if (submit) submit.classList.toggle('d-none', steps.length > 1 && currentStep !== steps.length - 1);
    stepPills();
  }
  function validateStep(index) {
    var step = steps[index] || form;
    var ok = true;
    var firstInvalid = null;
    step.querySelectorAll('.field-wrap:not(.is-hidden)').forEach(function (wrap) {
      var type = wrap.getAttribute('data-type');
      if (type === 'heading' || type === 'description_text') return;
      var required = wrap.getAttribute('data-required') === '1';
      if (type === 'checkboxes') {
        if (required) {
          var any = wrap.querySelector('input[type="checkbox"]:checked');
          if (!any) {
            ok = false;
            if (!firstInvalid) firstInvalid = wrap.querySelector('input[type="checkbox"]');
            wrap.classList.add('border', 'border-danger');
          } else {
            wrap.classList.remove('border', 'border-danger');
          }
        }
        return;
      }
      var inputs = wrap.querySelectorAll('input:not([type="hidden"]), select, textarea');
      inputs.forEach(function (input) {
        if (input.disabled) return;
        if (!input.checkValidity()) {
          ok = false;
          if (!firstInvalid) firstInvalid = input;
        }
      });
      if (type === 'signature' && required) {
        var sig = wrap.querySelector('input[type="hidden"]');
        if (!sig || !sig.value) {
          ok = false;
          if (!firstInvalid) firstInvalid = wrap.querySelector('canvas');
        }
      }
    });
    if (!ok && firstInvalid) {
      if (firstInvalid.reportValidity) {
        try { firstInvalid.reportValidity(); } catch (e) {}
      }
      firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    return ok;
  }

  form.addEventListener('input', refreshLogic);
  form.addEventListener('change', refreshLogic);
  form.addEventListener('click', function (e) {
    if (e.target.closest('#nextStep')) {
      e.preventDefault();
      if (validateStep(currentStep)) showStep(currentStep + 1);
    }
    if (e.target.closest('#prevStep')) {
      e.preventDefault();
      showStep(currentStep - 1);
    }
  });
  form.addEventListener('submit', function (e) {
    // Ensure signature data is captured.
    wraps.forEach(function (wrap) {
      if (wrap.getAttribute('data-type') === 'signature') {
        var canvas = wrap.querySelector('canvas.signature-pad');
        var hidden = wrap.querySelector('input[type="hidden"]');
        if (canvas && hidden && !hidden.value) {
          // nothing drawn
        }
      }
    });
    for (var i = 0; i < steps.length; i++) {
      // validate every visible step; jump to the first invalid one
      var step = steps[i];
      var wasHidden = step.classList.contains('d-none');
      step.classList.remove('d-none');
      var valid = validateStep(i);
      if (wasHidden) step.classList.add('d-none');
      if (!valid) {
        e.preventDefault();
        showStep(i);
        return;
      }
    }
  });

  refreshLogic();
  showStep(0);
})();
