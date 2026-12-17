package com.projectlink.app;

import android.Manifest;
import android.app.DownloadManager;
import android.content.Intent;
import android.graphics.Color;
import android.content.pm.PackageManager;
import android.net.Uri;
import android.os.Bundle;
import android.os.Build;
import android.os.Handler;
import android.os.Looper;
import android.os.Environment;
import android.view.MotionEvent;
import android.view.ViewGroup;
import android.webkit.CookieManager;
import android.webkit.DownloadListener;
import android.webkit.JavascriptInterface;
import android.webkit.URLUtil;
import android.webkit.WebView;
import android.webkit.WebSettings;
import android.widget.Toast;

import java.io.File;
import java.io.FileOutputStream;
import java.io.IOException;
import java.io.InputStream;
import java.net.HttpURLConnection;
import java.net.URL;

import androidx.appcompat.app.AlertDialog;
import androidx.activity.EdgeToEdge;
import androidx.swiperefreshlayout.widget.SwipeRefreshLayout;

import com.getcapacitor.BridgeActivity;
import com.getcapacitor.WebViewListener;

public class MainActivity extends BridgeActivity {

    private static final int WRITE_STORAGE_REQUEST = 4101;
    private static final long REFRESH_TIMEOUT_MS = 25000;
    private static final long MIN_REFRESH_VISIBLE_MS = 500;
    private static final String REFRESH_ERROR_MESSAGE = "Unable to refresh. Please check your internet connection.";
    private PendingDownload pendingDownload;
    private final Handler refreshHandler = new Handler(Looper.getMainLooper());
    private SwipeRefreshLayout swipeRefreshLayout;
    private boolean refreshInProgress;
    private boolean refreshGestureReady;
    private boolean refreshAllowedAtTouch;
    private int refreshGestureSequence;
    private long refreshStartedAt;
    private final Runnable refreshTimeout = () -> finishRefresh(true);

    @Override
    protected void load() {
        WebView webView = findViewById(com.getcapacitor.android.R.id.webview);
        if (webView != null) {
            WebSettings settings = webView.getSettings();
            String userAgent = settings.getUserAgentString();
            if (userAgent != null && !userAgent.contains("ProjectLinkAndroid")) {
                settings.setUserAgentString(userAgent + " ProjectLinkAndroid");
            }
        }
        super.load();
    }

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        EdgeToEdge.enable(this);
        configurePullToRefresh();
        configureDownloads();
    }

    @Override
    public void onResume() {
        super.onResume();
        if (bridge == null || bridge.getWebView() == null) {
            return;
        }

        WebView webView = bridge.getWebView();
        webView.postDelayed(() -> webView.evaluateJavascript(
                "window.dispatchEvent(new Event('projectlink:app-resume'));", null), 250);
    }

    private void configurePullToRefresh() {
        WebView webView = getBridge().getWebView();
        if (!(webView.getParent() instanceof ViewGroup)) {
            return;
        }

        ViewGroup parent = (ViewGroup) webView.getParent();
        int index = parent.indexOfChild(webView);
        ViewGroup.LayoutParams webViewLayoutParams = webView.getLayoutParams();
        parent.removeView(webView);

        swipeRefreshLayout = new SwipeRefreshLayout(this);
        swipeRefreshLayout.setLayoutParams(webViewLayoutParams);
        swipeRefreshLayout.setColorSchemeColors(Color.rgb(8, 124, 91));
        swipeRefreshLayout.setProgressBackgroundColorSchemeColor(Color.WHITE);
        swipeRefreshLayout.setProgressViewOffset(false, dp(32), dp(104));
        swipeRefreshLayout.setDistanceToTriggerSync(dp(64));
        swipeRefreshLayout.setOnChildScrollUpCallback((layout, child) ->
                webView.canScrollVertically(-1) || !refreshGestureReady || !refreshAllowedAtTouch);
        swipeRefreshLayout.setOnRefreshListener(() -> checkUnsavedChanges(webView));
        swipeRefreshLayout.addView(webView, new SwipeRefreshLayout.LayoutParams(
                ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.MATCH_PARENT));
        parent.addView(swipeRefreshLayout, index, webViewLayoutParams);

        webView.addJavascriptInterface(new AndroidAppBridge(), "ProjectLinkAndroidApp");
        webView.setOnTouchListener((view, event) -> {
            if (event.getActionMasked() == MotionEvent.ACTION_DOWN) {
                inspectRefreshTarget(webView, event);
            }
            return false;
        });

        bridge.addWebViewListener(new WebViewListener() {
            @Override
            public void onPageLoaded(WebView view) {
                finishRefresh(false);
            }

            @Override
            public void onReceivedError(WebView view) {
                if (refreshInProgress && view.getProgress() == 0) {
                    finishRefresh(true);
                }
            }
        });
    }

    private void inspectRefreshTarget(WebView webView, MotionEvent event) {
        refreshGestureReady = false;
        int gestureSequence = ++refreshGestureSequence;
        float scale = webView.getScale();
        if (scale <= 0) {
            scale = getResources().getDisplayMetrics().density;
        }
        float x = event.getX() / scale;
        float y = event.getY() / scale;
        String script = "(function(x,y){"
                + "var active=document.activeElement;"
                + "if(active&&active.matches('input,textarea,select,[contenteditable=\\\"true\\\"]'))return false;"
                + "if(document.querySelector('dialog[open],[role=dialog][aria-modal=true],.modal.show,.dropdown-menu.show'))return false;"
                + "var selection=window.getSelection();if(selection&&String(selection).length)return false;"
                + "var node=document.elementFromPoint(x,y);if(!node)return true;"
                + "if(node.closest('input,textarea,select,[contenteditable=\\\"true\\\"],dialog[open],[role=dialog]'))return false;"
                + "for(;node&&node!==document.body;node=node.parentElement){"
                + "var style=getComputedStyle(node);"
                + "if((style.overflowY==='auto'||style.overflowY==='scroll')&&node.scrollTop>1)return false;"
                + "}return true;}) (" + x + "," + y + ")";

        webView.evaluateJavascript(script, result -> {
            if (gestureSequence != refreshGestureSequence) {
                return;
            }
            refreshAllowedAtTouch = "true".equals(result);
            refreshGestureReady = true;
        });
    }

    private void checkUnsavedChanges(WebView webView) {
        if (refreshInProgress) {
            swipeRefreshLayout.setRefreshing(false);
            return;
        }

        String script = "(function(){return Array.from(document.querySelectorAll('input,textarea,select')).some(function(el){"
                + "if(el.type==='file')return el.files&&el.files.length>0;"
                + "if(el.type==='checkbox'||el.type==='radio')return el.checked!==el.defaultChecked;"
                + "if(el.tagName==='SELECT')return Array.from(el.options).some(function(option){return option.selected!==option.defaultSelected;});"
                + "return el.value!==el.defaultValue;});})()";
        webView.evaluateJavascript(script, result -> {
            if (!"false".equals(result)) {
                swipeRefreshLayout.setRefreshing(false);
                new AlertDialog.Builder(this)
                        .setTitle("Unsaved changes")
                        .setMessage("Refreshing may discard your form changes. Refresh anyway?")
                        .setNegativeButton("Keep editing", (dialog, which) -> dialog.dismiss())
                        .setPositiveButton("Refresh", (dialog, which) -> startRefresh(webView))
                        .setOnCancelListener(dialog -> swipeRefreshLayout.setRefreshing(false))
                        .show();
            } else {
                startRefresh(webView);
            }
        });
    }

    private void startRefresh(WebView webView) {
        if (refreshInProgress) {
            return;
        }

        refreshInProgress = true;
        refreshStartedAt = android.os.SystemClock.elapsedRealtime();
        swipeRefreshLayout.setRefreshing(true);
        refreshHandler.removeCallbacks(refreshTimeout);
        refreshHandler.postDelayed(refreshTimeout, REFRESH_TIMEOUT_MS);
        webView.reload();
    }

    private void finishRefresh(boolean showError) {
        if (!refreshInProgress) {
            return;
        }

        refreshHandler.removeCallbacks(refreshTimeout);
        long visibleFor = android.os.SystemClock.elapsedRealtime() - refreshStartedAt;
        if (!showError && visibleFor < MIN_REFRESH_VISIBLE_MS) {
            refreshHandler.postDelayed(() -> finishRefresh(false), MIN_REFRESH_VISIBLE_MS - visibleFor);
            return;
        }

        refreshInProgress = false;
        if (swipeRefreshLayout != null) {
            swipeRefreshLayout.setRefreshing(false);
        }
        if (showError) {
            Toast.makeText(this, REFRESH_ERROR_MESSAGE, Toast.LENGTH_LONG).show();
        }
    }

    private int dp(int value) {
        return Math.round(value * getResources().getDisplayMetrics().density);
    }

    public final class AndroidAppBridge {
        @JavascriptInterface
        public boolean isAndroidApp() {
            return true;
        }

        @JavascriptInterface
        public void openPdfPreview(String url, String fileName) {
            MainActivity.this.openPdfPreview(url, fileName);
        }
    }

    private void configureDownloads() {
        WebView webView = getBridge().getWebView();
        webView.setDownloadListener(new DownloadListener() {
            @Override
            public void onDownloadStart(String url, String userAgent, String contentDisposition,
                                        String mimeType, long contentLength) {
                if (isCertificatePreviewUrl(url)) {
                    openPdfPreview(url, URLUtil.guessFileName(url, contentDisposition, mimeType));
                    return;
                }
                startDownload(url, userAgent, contentDisposition, mimeType);
            }
        });
    }

    private boolean isCertificatePreviewUrl(String url) {
        if (url == null || url.isBlank()) {
            return false;
        }

        String path = Uri.parse(url).getPath();
        return path != null && path.contains("/participant/certificates/") && path.endsWith("/preview");
    }

    private void openPdfPreview(String url, String fileName) {
        if (url == null || url.isBlank()) {
            return;
        }

        WebView webView = getBridge().getWebView();
        Uri target = Uri.parse(url);
        Uri current = Uri.parse(webView.getUrl() == null ? "" : webView.getUrl());
        if (!"https".equalsIgnoreCase(target.getScheme())
                || target.getHost() == null
                || current.getHost() == null
                || !target.getHost().equalsIgnoreCase(current.getHost())) {
            Toast.makeText(this, "Certificate preview is unavailable for this link.", Toast.LENGTH_LONG).show();
            return;
        }

        String cookie = CookieManager.getInstance().getCookie(url);
        String userAgent = webView.getSettings().getUserAgentString();
        String safeFileName = (fileName == null || fileName.isBlank() ? "certificate.pdf" : fileName)
                .replaceAll("[^A-Za-z0-9._-]", "_");
        if (!safeFileName.toLowerCase().endsWith(".pdf")) {
            safeFileName += ".pdf";
        }
        final String previewFileName = safeFileName;

        Toast.makeText(this, "Preparing certificate preview...", Toast.LENGTH_SHORT).show();
        new Thread(() -> {
            File cachedPdf = new File(getCacheDir(), "preview-" + System.currentTimeMillis() + "-" + previewFileName);
            HttpURLConnection connection = null;
            try {
                connection = (HttpURLConnection) new URL(url).openConnection();
                connection.setInstanceFollowRedirects(true);
                connection.setConnectTimeout(15000);
                connection.setReadTimeout(30000);
                connection.setRequestProperty("Accept", "application/pdf");
                if (cookie != null && !cookie.isBlank()) {
                    connection.setRequestProperty("Cookie", cookie);
                }
                if (userAgent != null && !userAgent.isBlank()) {
                    connection.setRequestProperty("User-Agent", userAgent);
                }
                int responseCode = connection.getResponseCode();
                if (responseCode < 200 || responseCode >= 300) {
                    throw new IOException("Certificate preview returned HTTP " + responseCode);
                }

                try (InputStream input = connection.getInputStream(); FileOutputStream output = new FileOutputStream(cachedPdf)) {
                    byte[] buffer = new byte[8192];
                    int read;
                    while ((read = input.read(buffer)) != -1) {
                        output.write(buffer, 0, read);
                    }
                }

                runOnUiThread(() -> {
                    Intent intent = new Intent(MainActivity.this, PdfPreviewActivity.class);
                    intent.putExtra(PdfPreviewActivity.EXTRA_FILE_PATH, cachedPdf.getAbsolutePath());
                    intent.putExtra(PdfPreviewActivity.EXTRA_TITLE, previewFileName);
                    startActivity(intent);
                });
            } catch (Exception error) {
                cachedPdf.delete();
                runOnUiThread(() -> Toast.makeText(this, "Unable to open certificate preview. Use Download PDF instead.", Toast.LENGTH_LONG).show());
            } finally {
                if (connection != null) {
                    connection.disconnect();
                }
            }
        }, "projectlink-pdf-preview").start();
    }

    private void startDownload(String url, String userAgent, String contentDisposition, String mimeType) {
        if (url == null || url.isBlank()) {
            return;
        }

        PendingDownload download = new PendingDownload(url, userAgent, contentDisposition, mimeType);
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.Q
                && checkSelfPermission(Manifest.permission.WRITE_EXTERNAL_STORAGE)
                != PackageManager.PERMISSION_GRANTED) {
            pendingDownload = download;
            requestPermissions(new String[]{Manifest.permission.WRITE_EXTERNAL_STORAGE}, WRITE_STORAGE_REQUEST);
            return;
        }

        enqueueDownload(download);
    }

    private void enqueueDownload(PendingDownload download) {
        String fileName = URLUtil.guessFileName(download.url, download.contentDisposition, download.mimeType);
        String safeMimeType = download.mimeType == null || download.mimeType.isBlank()
                ? "application/octet-stream" : download.mimeType;

        DownloadManager.Request request = new DownloadManager.Request(Uri.parse(download.url));
        request.setTitle(fileName);
        request.setDescription("Downloading from ProjectLink");
        request.setMimeType(safeMimeType);
        request.setNotificationVisibility(DownloadManager.Request.VISIBILITY_VISIBLE_NOTIFY_COMPLETED);
        request.setAllowedOverMetered(true);
        request.setAllowedOverRoaming(false);
        request.setDestinationInExternalPublicDir(Environment.DIRECTORY_DOWNLOADS, fileName);

        String cookie = CookieManager.getInstance().getCookie(download.url);
        if (cookie != null && !cookie.isBlank()) {
            request.addRequestHeader("Cookie", cookie);
        }
        if (download.userAgent != null && !download.userAgent.isBlank()) {
            request.addRequestHeader("User-Agent", download.userAgent);
        }

        DownloadManager manager = (DownloadManager) getSystemService(DOWNLOAD_SERVICE);
        if (manager == null) {
            Toast.makeText(this, "Downloads are unavailable on this device.", Toast.LENGTH_LONG).show();
            return;
        }

        manager.enqueue(request);
        Toast.makeText(this, "Download started: " + fileName, Toast.LENGTH_SHORT).show();
    }

    @Override
    public void onRequestPermissionsResult(int requestCode, String[] permissions, int[] grantResults) {
        super.onRequestPermissionsResult(requestCode, permissions, grantResults);
        if (requestCode != WRITE_STORAGE_REQUEST) {
            return;
        }

        PendingDownload download = pendingDownload;
        pendingDownload = null;
        if (download == null) {
            return;
        }

        if (grantResults.length > 0 && grantResults[0] == PackageManager.PERMISSION_GRANTED) {
            enqueueDownload(download);
        } else {
            Toast.makeText(this, "Storage permission is required to save this file.", Toast.LENGTH_LONG).show();
        }
    }

    private static final class PendingDownload {
        private final String url;
        private final String userAgent;
        private final String contentDisposition;
        private final String mimeType;

        private PendingDownload(String url, String userAgent, String contentDisposition, String mimeType) {
            this.url = url;
            this.userAgent = userAgent;
            this.contentDisposition = contentDisposition;
            this.mimeType = mimeType;
        }
    }
}
