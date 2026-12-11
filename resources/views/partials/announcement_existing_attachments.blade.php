<section class="announcement-existing-files" data-existing-files aria-labelledby="existing-files-heading">
    <style>
        .announcement-existing-files { margin-top:18px; padding-top:16px; border-top:1px solid #e3ebe6; }
        .announcement-existing-files h4 { margin:0 0 5px; color:#172b21; font-size:15px; }
        .announcement-existing-files p { margin:0 0 12px; color:#475c50; font-size:14px; line-height:1.5; }
        .announcement-existing-file { display:flex; align-items:center; gap:12px; flex-wrap:wrap; padding:12px 0; border-bottom:1px solid #edf1ee; }
        .announcement-existing-file__copy { flex:1 1 200px; min-width:0; }
        .announcement-existing-file__copy strong { display:block; overflow-wrap:anywhere; color:#182e22; font-size:14px; font-weight:600; }
        .announcement-existing-file__copy small { display:block; margin-top:3px; color:#526158; font-size:12px; }
        .announcement-existing-file__actions { display:flex; gap:8px; flex-wrap:wrap; }
        .announcement-existing-file__actions a,.announcement-existing-file__actions button { display:inline-flex; align-items:center; justify-content:center; min-height:36px; padding:7px 10px; border:1px solid #cdded3; border-radius:7px; background:#fff; color:#0b6a4a; font:inherit; font-size:13px; font-weight:600; text-decoration:none; cursor:pointer; }
        .announcement-existing-file__actions [data-remove-existing] { color:#a32a20; border-color:#e9c8c4; }
        .announcement-existing-file__actions a:hover,.announcement-existing-file__actions button:hover { background:#f3f8f5; }
        .announcement-existing-file__actions :focus-visible { outline:2px solid #0b6a4a; outline-offset:2px; }
        .announcement-existing-file.is-pending { background:#fffaf5; }
        .announcement-existing-file [data-removal-label] { display:block; margin-top:4px; color:#8a4515; font-size:12px; }
        .announcement-existing-file [data-removal-label][hidden],.announcement-existing-file button[hidden] { display:none; }
        @media(max-width:600px) { .announcement-existing-file__actions { width:100%; } }
    </style>
    <h4 id="existing-files-heading">Saved attachments</h4>
    <p>Preview or download saved files. Mark incorrect files for removal, then save your changes. Undo keeps the file.</p>
    @foreach($announcement->attachments as $attachment)
        @php
            $pendingRemoval = in_array((string) $attachment->id, array_map('strval', (array) old('remove_attachments', [])), true);
        @endphp
        <div class="announcement-existing-file {{ $pendingRemoval ? 'is-pending' : '' }}" data-existing-file data-file-name="{{ $attachment->original_name }}">
            <x-document-type-icon :file-name="$attachment->original_name" :size="32" />
            <div class="announcement-existing-file__copy">
                <strong>{{ $attachment->original_name }}</strong>
                <small>{{ strtoupper(pathinfo($attachment->original_name, PATHINFO_EXTENSION)) ?: 'FILE' }} &middot; {{ number_format((int) $attachment->size / 1024, 1) }} KB</small>
                <span data-removal-label @if(!$pendingRemoval) hidden @endif>Pending removal &middot; applied when you save</span>
            </div>
            <input type="checkbox" name="remove_attachments[]" value="{{ $attachment->id }}" @checked($pendingRemoval) hidden data-remove-existing-input>
            <div class="announcement-existing-file__actions">
                <a href="{{ route('announcement_center.attachments.preview', [$announcement, $attachment]) }}" data-file-preview
                   data-preview-url="{{ route('announcement_center.attachments.preview', [$announcement, $attachment]) }}"
                   data-download-url="{{ route('announcement_center.attachments.download', [$announcement, $attachment]) }}"
                   data-preview-name="{{ $attachment->original_name }}">Preview</a>
                <a href="{{ route('announcement_center.attachments.download', [$announcement, $attachment]) }}">Download</a>
                <button type="button" data-remove-existing @if($pendingRemoval) hidden @endif aria-label="Remove {{ $attachment->original_name }}">Remove</button>
                <button type="button" data-undo-existing @if(!$pendingRemoval) hidden @endif aria-label="Undo removal of {{ $attachment->original_name }}">Undo</button>
            </div>
        </div>
    @endforeach
    <p data-attachment-total role="status" aria-live="polite" style="margin-top:12px"></p>
</section>
<script src="@versionedAsset('js/announcement-existing-attachments.js')" defer></script>
