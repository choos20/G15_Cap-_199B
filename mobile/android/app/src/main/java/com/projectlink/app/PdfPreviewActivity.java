package com.projectlink.app;

import android.graphics.Bitmap;
import android.graphics.Color;
import android.graphics.pdf.PdfRenderer;
import android.os.Bundle;
import android.os.ParcelFileDescriptor;
import android.view.Gravity;
import android.view.ViewGroup;
import android.widget.Button;
import android.widget.ImageView;
import android.widget.LinearLayout;
import android.widget.ScrollView;
import android.widget.TextView;

import androidx.appcompat.app.AppCompatActivity;

import java.io.File;
import java.io.IOException;

public class PdfPreviewActivity extends AppCompatActivity {

    public static final String EXTRA_FILE_PATH = "projectlink.pdf.file_path";
    public static final String EXTRA_TITLE = "projectlink.pdf.title";

    private PdfRenderer renderer;
    private ParcelFileDescriptor fileDescriptor;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);

        LinearLayout root = new LinearLayout(this);
        root.setOrientation(LinearLayout.VERTICAL);
        root.setBackgroundColor(Color.rgb(237, 243, 240));

        LinearLayout toolbar = new LinearLayout(this);
        toolbar.setGravity(Gravity.CENTER_VERTICAL);
        toolbar.setPadding(dp(10), dp(8), dp(10), dp(8));
        toolbar.setBackgroundColor(Color.rgb(11, 42, 36));

        Button back = new Button(this);
        back.setText("Back");
        back.setTextColor(Color.WHITE);
        back.setOnClickListener(view -> finish());
        toolbar.addView(back, new LinearLayout.LayoutParams(dp(78), dp(48)));

        TextView title = new TextView(this);
        String previewTitle = getIntent().getStringExtra(EXTRA_TITLE);
        title.setText(previewTitle == null || previewTitle.isBlank() ? "Certificate preview" : previewTitle);
        title.setTextColor(Color.WHITE);
        title.setTextSize(16);
        title.setMaxLines(1);
        title.setEllipsize(android.text.TextUtils.TruncateAt.END);
        LinearLayout.LayoutParams titleParams = new LinearLayout.LayoutParams(0, ViewGroup.LayoutParams.WRAP_CONTENT, 1f);
        titleParams.setMargins(dp(12), 0, 0, 0);
        toolbar.addView(title, titleParams);
        root.addView(toolbar, new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT));

        ScrollView scroll = new ScrollView(this);
        LinearLayout pages = new LinearLayout(this);
        pages.setOrientation(LinearLayout.VERTICAL);
        pages.setPadding(0, 0, 0, dp(14));
        scroll.addView(pages, new ScrollView.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT));
        root.addView(scroll, new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, 0, 1f));
        setContentView(root);

        String filePath = getIntent().getStringExtra(EXTRA_FILE_PATH);
        if (filePath == null || filePath.isBlank()) {
            showError(pages, "The certificate preview file is unavailable.");
            return;
        }

        try {
            fileDescriptor = ParcelFileDescriptor.open(new File(filePath), ParcelFileDescriptor.MODE_READ_ONLY);
            renderer = new PdfRenderer(fileDescriptor);
            renderPages(pages);
        } catch (IOException | RuntimeException error) {
            showError(pages, "This certificate could not be rendered on this device.");
        }
    }

    private void renderPages(LinearLayout pages) {
        int availableWidth = getResources().getDisplayMetrics().widthPixels - dp(24);

        for (int index = 0; index < renderer.getPageCount(); index++) {
            PdfRenderer.Page page = renderer.openPage(index);
            int width = Math.max(1, availableWidth);
            int height = Math.max(1, Math.round(width * page.getHeight() / (float) page.getWidth()));
            Bitmap bitmap = Bitmap.createBitmap(width, height, Bitmap.Config.ARGB_8888);
            page.render(bitmap, null, null, PdfRenderer.Page.RENDER_MODE_FOR_DISPLAY);
            page.close();

            ImageView image = new ImageView(this);
            image.setBackgroundColor(Color.WHITE);
            image.setImageBitmap(bitmap);
            image.setAdjustViewBounds(true);
            image.setContentDescription("Certificate page " + (index + 1));
            LinearLayout.LayoutParams params = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT);
            params.setMargins(dp(12), dp(12), dp(12), 0);
            pages.addView(image, params);
        }
    }

    private void showError(LinearLayout pages, String message) {
        TextView error = new TextView(this);
        error.setText(message);
        error.setTextColor(Color.rgb(82, 102, 93));
        error.setTextSize(16);
        error.setGravity(Gravity.CENTER);
        error.setPadding(dp(24), dp(48), dp(24), dp(48));
        pages.addView(error, new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT));
    }

    private int dp(int value) {
        return Math.round(value * getResources().getDisplayMetrics().density);
    }

    @Override
    protected void onDestroy() {
        if (renderer != null) {
            renderer.close();
        }
        if (fileDescriptor != null) {
            try {
                fileDescriptor.close();
            } catch (IOException ignored) {
                // Nothing else is needed when the preview screen closes.
            }
        }
        super.onDestroy();
    }
}
