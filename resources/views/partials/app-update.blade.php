@once
    <link rel="stylesheet" href="@versionedAsset('css/app-update.css')">
    <aside class="app-update" data-app-update data-version="{{ app(\App\Support\FrontendAssets::class)->version() }}" data-version-url="{{ route('app.version') }}" role="status" aria-live="polite" aria-atomic="true" hidden>
        <div class="app-update__message">
            <strong>An update is ready</strong>
            <p>Save your work, then refresh to use the latest version.</p>
        </div>
        <div class="app-update__actions">
            <button type="button" data-app-update-refresh>Refresh</button>
            <button type="button" class="app-update__later" data-app-update-later>Later</button>
        </div>
    </aside>
    <script src="@versionedAsset('js/app-update.js')" defer></script>
@endonce
