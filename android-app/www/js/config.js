/*
 * Build-time API configuration for the Android app.
 *
 * debug default  : http://192.168.1.123:8010/api/v1  (Laravel on the LAN â€” change it
 *                  in the app under More â†’ Server, or rebuild for production)
 * production     : https://your-domain.example/api/v1 (HTTPS only)
 */
window.MBSMP_CONFIG = {
  apiBase: 'https://mbsmp-demo.onrender.com/api/v1',
  defaultLocale: 'en',
  pollSeconds: 45
};
