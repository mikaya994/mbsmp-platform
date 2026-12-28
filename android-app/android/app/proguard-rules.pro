# Keep the JS bridge callable from the WebView.
-keepclassmembers class com.mbsmp.mobile.MainActivity$Bridge {
    @android.webkit.JavascriptInterface <methods>;
}
