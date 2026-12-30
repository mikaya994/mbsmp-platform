/* English / Kiswahili interface strings for the mobile app. */
(function (global) {
  var DICT = {
    en: {
      app_name: 'MBSMP', tagline: 'Business Service Manager',
      login_title: 'Sign in', login_subtitle: 'Manage requests, jobs and money on the go.',
      login_id: 'Email or username', login_id_ph: 'admin@business.com', password: 'Password', password_ph: 'Your password',
      sign_in: 'Sign in', signing_in: 'Signing in…', server_settings: 'Server settings', api_base: 'API base URL',
      save_server: 'Save server', server_hint: 'Local Wi-Fi: http://YOUR-PC-IP:8010/api/v1 · Production: https://your-domain/api/v1',
      invalid_login: 'Wrong email/username or password.', account_blocked: 'Your account is blocked or deactivated. Contact the platform administrator.', forgot_password: 'Forgot password?', forgot_title: 'Reset your password', forgot_email: 'Registered email address', send_code: 'Send 6-digit code', otp_label: 'Verification code (6 digits)', verify_continue: 'Verify code', new_password_confirm: 'Confirm new password', reset_password: 'Reset password', resend_code: 'Resend code', reset_done: 'Password reset. Sign in with your new password.', password_rule: '8+ characters with uppercase, lowercase and a number.',
      nav_home: 'Home', nav_requests: 'Requests', nav_finance: 'Finance', nav_alerts: 'Alerts', nav_more: 'More', nav_businesses: 'Businesses',
      greeting: 'Hello, {name}', cash_today: 'Cash position today', closing_cash: 'Closing balance', net_movement: 'Net movement',
      opening: 'Opening', income: 'Income', expenses: 'Expenses', stock_purchases: 'Stock purchases', stock_paid: 'Stock paid',
      profit: 'Profit', outstanding: 'Outstanding', today: 'Today', week: 'Week', month: 'Month',
      stat_pending: 'Pending', stat_in_progress: 'In progress', stat_completed: 'Completed', stat_total_requests: 'Requests',
      stat_customers: 'Customers', stat_staff: 'Staff', stat_assigned: 'Assigned', stat_active: 'Active', stat_urgent: 'Urgent',
      recent_requests: 'Recent requests', view_all: 'View all', quick_actions: 'Quick actions', record_income: 'Record income', add_expense: 'Add expense',
      requests: 'Requests', search_requests: 'Search reference, customer, phone…', all: 'All', load_more: 'Load more',
      no_requests: 'No requests yet.', no_results: 'Nothing matches your filters.',
      request_detail: 'Request', customer: 'Customer', phone: 'Phone', email: 'Email', answers: 'Submitted details',
      attachments: 'Files', job: 'Job', assignee: 'Assignee', unassigned: 'Unassigned', priority: 'Priority', due_date: 'Due date',
      price: 'Price', payment_status: 'Payment', timeline: 'History', internal_notes: 'Internal notes', payments: 'Payments',
      change_status: 'Change status', assign_job: 'Assign', add_note: 'Add note', upload_files: 'Upload completed files',
      download: 'Download', no_attachments: 'No files attached.', no_notes: 'No internal notes yet.', no_payments: 'No payments recorded.',
      new_status: 'New status', note_optional: 'Note (optional)', save: 'Save', cancel: 'Cancel', saving: 'Saving…',
      select_staff: 'Assign to', staff: 'Staff', note: 'Internal note', note_ph: 'Write an internal note…',
      income_title: 'Record income', expense_title: 'Add expense', service: 'Service', category: 'Category', amount: 'Amount',
      method: 'Payment method', date: 'Date', time: 'Time', reference: 'Reference', description: 'Description', title: 'Title / reason',
      supplier: 'Supplier / recipient', optional: 'optional', add_income: 'Save income', add_expense_btn: 'Save expense',
      files_to_upload: 'Choose files (PDF, JPG, PNG, DOC, XLS · max 5 MB each)', upload: 'Upload',
      finance: 'Finance', finance_summary: 'Financial summary', income_ledger: 'Income ledger', expense_ledger: 'Expenses',
      cashbook: 'Daily cashbook', no_transactions: 'No income recorded in this period.', no_expenses: 'No expenses in this period.',
      notifications: 'Notifications', mark_all_read: 'Mark all read', no_notifications: 'You are all caught up.', mark_read: 'Mark read',
      more: 'More', profile: 'Account', role_admin: 'Business Admin', role_staff: 'Staff', role_super: 'Super Admin',
      business: 'Business', expires: 'Expires', language: 'Language', change_password: 'Change password', current_password: 'Current password',
      new_password: 'New password', confirm_password: 'Confirm new password', customers: 'Customers', server: 'Server', about: 'About',
      logout: 'Sign out', logout_confirm: 'Sign out of this device?', app_version: 'App version', platform: 'Platform',
      businesses: 'Businesses', business_detail: 'Business', activate: 'Activate', suspend: 'Suspend', extend_30: 'Extend +30 days',
      extend_90: 'Extend +90 days', status: 'Status', subscription: 'Subscription', requests_count: 'Requests', users_count: 'Users',
      jobs_count: 'Jobs', admins: 'Administrators', suspend_reason: 'Reason (optional)', confirm_suspend: 'Suspend this business? Data is preserved.',
      session_expired: 'Your session expired. Please sign in again.', business_expired: 'Business subscription expired. Contact the platform admin.',
      business_suspended: 'Business account suspended. Contact the platform admin.', error_generic: 'Something went wrong. Please try again.',
      network_error: 'Cannot reach the server. Check the API URL and your connection.', retry: 'Retry', saved: 'Saved', loading: 'Loading…',
      no_customers: 'No customers found.', no_businesses: 'No businesses found.', since: 'Member since', no_access: 'No access',
      copied: 'Copied', unknown: 'Unknown', select_optional: 'Select (optional)', none: 'None', search_customers: 'Search name, phone, email…',
      history: 'History', recent_businesses: 'Recent registrations', platform_overview: 'Platform overview', please_wait: 'Please wait…',
      all_statuses: 'All statuses', active: 'Active', expired: 'Expired', suspended: 'Suspended',
      st_pending_review: 'Pending Review', st_under_review: 'Under Review', st_accepted: 'Accepted', st_rejected: 'Rejected',
      st_awaiting_payment: 'Awaiting Payment', st_payment_confirmed: 'Payment Confirmed', st_in_progress: 'In Progress',
      st_completed: 'Completed', st_ready_for_delivery: 'Ready for Delivery', st_delivered: 'Delivered', st_cancelled: 'Cancelled',
      pr_low: 'Low', pr_normal: 'Normal', pr_high: 'High', pr_urgent: 'Urgent',
      pay_cash: 'Cash', pay_mobile_money: 'Mobile Money', pay_bank: 'Bank', pay_other: 'Other'
    },
    sw: {
      app_name: 'MBSMP', tagline: 'Mfumo wa Usimamizi wa Huduma',
      login_title: 'Ingia', login_subtitle: 'Simamia maombi, kazi na fedha popote ulipo.',
      login_id: 'Barua pepe au jina la mtumiaji', login_id_ph: 'admin@biashara.com', password: 'Nenosiri', password_ph: 'Nenosiri lako',
      sign_in: 'Ingia', signing_in: 'Inaingia…', server_settings: 'Mipangilio ya seva', api_base: 'Anwani ya API',
      save_server: 'Hifadhi seva', server_hint: 'Wi-Fi ya ndani: http://IP-YA-PC:8010/api/v1 · Rasmi: https://domain-yako/api/v1',
      invalid_login: 'Barua pepe/jina la mtumiaji au nenosiri si sahihi.', account_blocked: 'Akaunti yako imezuiwa au imezimwa. Wasiliana na msimamizi wa jukwaa.', forgot_password: 'Umesahau nenosiri?', forgot_title: 'Weka upya nenosiri', forgot_email: 'Barua pepe iliyosajiliwa', send_code: 'Tuma msimbo wa tarakimu 6', otp_label: 'Msimbo wa uthibitisho (tarakimu 6)', verify_continue: 'Thibitisha msimbo', new_password_confirm: 'Thibitisha nenosiri jipya', reset_password: 'Weka upya nenosiri', resend_code: 'Tuma tena msimbo', reset_done: 'Nenosiri limewekwa upya. Ingia na nenosiri jipya.', password_rule: 'Herufi 8+ zenye kubwa, ndogo na namba.',
      nav_home: 'Nyumbani', nav_requests: 'Maombi', nav_finance: 'Fedha', nav_alerts: 'Arifa', nav_more: 'Zaidi', nav_businesses: 'Biashara',
      greeting: 'Habari, {name}', cash_today: 'Hali ya fedha leo', closing_cash: 'Salio la kufunga', net_movement: 'Mabadiliko halisi',
      opening: 'Kufungua', income: 'Mapato', expenses: 'Matumizi', stock_purchases: 'Ununuzi wa stoo', stock_paid: 'Stoo iliyolipwa',
      profit: 'Faida', outstanding: 'Deni linalosubiriwa', today: 'Leo', week: 'Wiki', month: 'Mwezi',
      stat_pending: 'Zinasubiri', stat_in_progress: 'Zinaendelea', stat_completed: 'Zimekamilika', stat_total_requests: 'Maombi',
      stat_customers: 'Wateja', stat_staff: 'Wafanyakazi', stat_assigned: 'Zilizopewa', stat_active: 'Zinazoendelea', stat_urgent: 'Za haraka',
      recent_requests: 'Maombi ya karibuni', view_all: 'Tazama zote', quick_actions: 'Vitendo vya haraka', record_income: 'Rekodi mapato', add_expense: 'Ongeza matumizi',
      requests: 'Maombi', search_requests: 'Tafuta kumbukumbu, mteja, simu…', all: 'Zote', load_more: 'Pakia zaidi',
      no_requests: 'Bado hakuna maombi.', no_results: 'Hakuna kinacholingana na kichujio chako.',
      request_detail: 'Ombi', customer: 'Mteja', phone: 'Simu', email: 'Barua pepe', answers: 'Taarifa zilizotumwa',
      attachments: 'Faili', job: 'Kazi', assignee: 'Mtekelezaji', unassigned: 'Hajapewa', priority: 'Kipaumbele', due_date: 'Tarehe ya mwisho',
      price: 'Bei', payment_status: 'Malipo', timeline: 'Historia', internal_notes: 'Maelezo ya ndani', payments: 'Malipo',
      change_status: 'Badilisha hali', assign_job: 'Teua', add_note: 'Ongeza maelezo', upload_files: 'Pakia faili za kazi',
      download: 'Pakua', no_attachments: 'Hakuna faili.', no_notes: 'Bado hakuna maelezo ya ndani.', no_payments: 'Hakuna malipo yaliyorekodiwa.',
      new_status: 'Hali mpya', note_optional: 'Maelezo (hiari)', save: 'Hifadhi', cancel: 'Ghairi', saving: 'Inahifadhi…',
      select_staff: 'Mpe', staff: 'Mfanyakazi', note: 'Maelezo ya ndani', note_ph: 'Andika maelezo ya ndani…',
      income_title: 'Rekodi mapato', expense_title: 'Ongeza matumizi', service: 'Huduma', category: 'Aina', amount: 'Kiasi',
      method: 'Njia ya malipo', date: 'Tarehe', time: 'Muda', reference: 'Kumbukumbu', description: 'Maelezo', title: 'Kichwa / sababu',
      supplier: 'Msambazaji / mpokeaji', optional: 'hiari', add_income: 'Hifadhi mapato', add_expense_btn: 'Hifadhi matumizi',
      files_to_upload: 'Chagua faili (PDF, JPG, PNG, DOC, XLS · kiwango cha juu 5 MB)', upload: 'Pakia',
      finance: 'Fedha', finance_summary: 'Muhtasari wa fedha', income_ledger: 'Daftari la mapato', expense_ledger: 'Matumizi',
      cashbook: 'Daftari la fedha la leo', no_transactions: 'Hakuna mapato katika kipindi hiki.', no_expenses: 'Hakuna matumizi katika kipindi hiki.',
      notifications: 'Arifa', mark_all_read: 'Weka zote kama zimesomwa', no_notifications: 'Hakuna arifa mpya.', mark_read: 'Soma',
      more: 'Zaidi', profile: 'Akaunti', role_admin: 'Msimamizi wa Biashara', role_staff: 'Mfanyakazi', role_super: 'Msimamizi Mkuu',
      business: 'Biashara', expires: 'Inaisha', language: 'Lugha', change_password: 'Badilisha nenosiri', current_password: 'Nenosiri la sasa',
      new_password: 'Nenosiri jipya', confirm_password: 'Thibitisha nenosiri jipya', customers: 'Wateja', server: 'Seva', about: 'Kuhusu',
      logout: 'Toka', logout_confirm: 'Toka kwenye kifaa hiki?', app_version: 'Toleo la programu', platform: 'Jukwaa',
      businesses: 'Biashara', business_detail: 'Biashara', activate: 'Amilisha', suspend: 'Simamisha', extend_30: 'Ongeza siku 30',
      extend_90: 'Ongeza siku 90', status: 'Hali', subscription: 'Usajili', requests_count: 'Maombi', users_count: 'Watumiaji',
      jobs_count: 'Kazi', admins: 'Wasimamizi', suspend_reason: 'Sababu (hiari)', confirm_suspend: 'Simamisha biashara hii? Kumbukumbu zinahifadhiwa.',
      session_expired: 'Muda wa kipindi umeisha. Tafadhali ingia tena.', business_expired: 'Usajili wa biashara umeisha. Wasiliana na msimamizi wa jukwaa.',
      business_suspended: 'Akaunti ya biashara imesimamishwa. Wasiliana na msimamizi wa jukwaa.', error_generic: 'Hitilafu imetokea. Jaribu tena.',
      network_error: 'Seva haipatikani. Angalia anwani ya API na muunganisho wako.', retry: 'Jaribu tena', saved: 'Imehifadhiwa', loading: 'Inapakia…',
      no_customers: 'Hakuna wateja.', no_businesses: 'Hakuna biashara.', since: 'Mwanachama tangu', no_access: 'Hakuna ruhusa',
      copied: 'Imenakiliwa', unknown: 'Haijulikani', select_optional: 'Chagua (hiari)', none: 'Hakuna', search_customers: 'Tafuta jina, simu, barua pepe…',
      history: 'Historia', recent_businesses: 'Usajili wa karibuni', platform_overview: 'Muhtasari wa jukwaa', please_wait: 'Tafadhali subiri…',
      all_statuses: 'Hali zote', active: 'Hai', expired: 'Imeisha', suspended: 'Imesimamishwa',
      st_pending_review: 'Inasubiri Ukaguzi', st_under_review: 'Inakaguliwa', st_accepted: 'Imekubaliwa', st_rejected: 'Imekataliwa',
      st_awaiting_payment: 'Inasubiri Malipo', st_payment_confirmed: 'Malipo Yamethibitishwa', st_in_progress: 'Inaendelea',
      st_completed: 'Imekamilika', st_ready_for_delivery: 'Tayari kwa Utoaji', st_delivered: 'Imekabidhiwa', st_cancelled: 'Imeghairiwa',
      pr_low: 'Chini', pr_normal: 'Kawaida', pr_high: 'Juu', pr_urgent: 'Haraka',
      pay_cash: 'Fedha taslimu', pay_mobile_money: 'Pesa za Simu', pay_bank: 'Benki', pay_other: 'Nyingine'
    }
  };

  var current = global.localStorage.getItem('mbsmp.locale') || (global.MBSMP_CONFIG && global.MBSMP_CONFIG.defaultLocale) || 'en';
  if (!DICT[current]) { current = 'en'; }

  function t(key, params) {
    var table = DICT[current] || DICT.en;
    var value = table[key];
    if (value === undefined) { value = DICT.en[key]; }
    if (value === undefined) { value = key; }
    if (params) {
      Object.keys(params).forEach(function (k) {
        value = value.split('{' + k + '}').join(String(params[k]));
      });
    }
    return value;
  }

  global.I18N = {
    t: t,
    get locale() { return current; },
    setLocale: function (code) {
      if (DICT[code]) {
        current = code;
        global.localStorage.setItem('mbsmp.locale', code);
        document.documentElement.setAttribute('lang', code);
      }
    },
    statusLabel: function (value, fallback) {
      var key = 'st_' + value;
      var table = DICT[current] || DICT.en;
      if (table[key] !== undefined) { return table[key]; }
      if (DICT.en[key] !== undefined) { return DICT.en[key]; }
      return fallback || value;
    },
    methodLabel: function (value, fallback) {
      var key = 'pay_' + value;
      var table = DICT[current] || DICT.en;
      if (table[key] !== undefined) { return table[key]; }
      return fallback || value;
    },
    priorityLabel: function (value, fallback) {
      var key = 'pr_' + value;
      var table = DICT[current] || DICT.en;
      if (table[key] !== undefined) { return table[key]; }
      return fallback || value;
    }
  };
})(window);
