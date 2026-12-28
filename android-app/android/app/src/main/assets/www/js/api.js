/* Thin fetch wrapper for the Laravel v1 API (Sanctum bearer tokens). */
(function (global) {
  var state = {
    base: global.localStorage.getItem('mbsmp.apiBase') || (global.MBSMP_CONFIG && global.MBSMP_CONFIG.apiBase) || '',
    token: global.localStorage.getItem('mbsmp.token') || ''
  };

  function cleanBase(url) {
    url = String(url || '').trim();
    if (url && url.charAt(url.length - 1) === '/') { url = url.slice(0, -1); }
    return url;
  }

  function ApiError(status, body) {
    this.status = status;
    this.body = body || {};
    this.code = body && body.code ? body.code : null;
    this.message = (body && body.message) || ('HTTP ' + status);
    this.errors = (body && body.errors) || null;
  }
  ApiError.prototype = Object.create(Error.prototype);
  ApiError.prototype.constructor = ApiError;

  function request(path, options) {
    options = options || {};
    var method = options.method || 'GET';
    var url = cleanBase(state.base) + path;
    if (options.query) {
      var qs = [];
      Object.keys(options.query).forEach(function (k) {
        var v = options.query[k];
        if (v !== undefined && v !== null && v !== '') {
          qs.push(encodeURIComponent(k) + '=' + encodeURIComponent(v));
        }
      });
      if (qs.length) { url += (url.indexOf('?') === -1 ? '?' : '&') + qs.join('&'); }
    }

    var headers = { 'Accept': 'application/json', 'X-Locale': global.I18N ? global.I18N.locale : 'en' };
    if (state.token) { headers['Authorization'] = 'Bearer ' + state.token; }

    var body = null;
    if (options.form) {
      body = options.form;
    } else if (options.body !== undefined) {
      headers['Content-Type'] = 'application/json';
      body = JSON.stringify(options.body);
    }

    return fetch(url, { method: method, headers: headers, body: body }).then(function (res) {
      return res.text().then(function (text) {
        var json = {};
        if (text) {
          try { json = JSON.parse(text); } catch (e) { json = { message: text.slice(0, 300) }; }
        }
        if (!res.ok) {
          if (res.status === 401 && state.token && path.indexOf('/auth/login') !== 0) {
            global.dispatchEvent(new CustomEvent('mbsmp:unauthorized'));
          }
          throw new ApiError(res.status, json);
        }
        return json;
      });
    }, function (networkError) {
      throw new ApiError(0, { message: global.I18N ? global.I18N.t('network_error') : 'Network error', code: 'network_error' });
    });
  }

  global.API = {
    state: state,
    ApiError: ApiError,
    setBase: function (url) {
      state.base = cleanBase(url);
      global.localStorage.setItem('mbsmp.apiBase', state.base);
    },
    setToken: function (token) {
      state.token = token || '';
      if (token) { global.localStorage.setItem('mbsmp.token', token); }
      else { global.localStorage.removeItem('mbsmp.token'); }
    },
    get: function (path, query) { return request(path, { query: query }); },
    post: function (path, body) { return request(path, { method: 'POST', body: body || {} }); },
    put: function (path, body) { return request(path, { method: 'PUT', body: body || {} }); },
    upload: function (path, formData) { return request(path, { method: 'POST', form: formData }); }
  };
})(window);
