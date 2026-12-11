<section class="en-card" style="margin-bottom:18px" data-saved-forms data-manage-url="{{ route('evaluations.forms.manage', $announcement) }}" data-respondent-type="{{ $respondentType }}">
    <style>
        .ef-list { display:flex; flex-wrap:wrap; gap:10px; margin-top:12px; padding:0; list-style:none; }
        .ef-chip { display:flex; align-items:center; gap:4px; padding:5px; border:1px solid #dce6e0; border-radius:8px; background:#fff; }
        .ef-chip.is-dragging { opacity:.5; }
        .ef-chip.is-selected { border-color:#0b6a4a; background:#f3faf6; }
        .ef-chip a { padding:5px; color:#164c36; text-decoration:none; font-size:14px; font-weight:600; }
        .ef-chip button { display:inline-flex; align-items:center; justify-content:center; width:28px; height:28px; padding:0; border:0; border-radius:5px; background:transparent; color:#526158; cursor:pointer; }
        .ef-chip button:hover { background:#f0f4f1; }
        .ef-chip .ef-handle { cursor:grab; }
        .ef-chip .ef-remove { color:#b42318; }
        .ef-chip .ef-remove:hover { background:#fef2f2; }
        .ef-chip button:focus-visible,.ef-chip a:focus-visible { outline:2px solid #0b6a4a; outline-offset:2px; }
        @media(hover:hover) and (pointer:fine) { .ef-chip .ef-remove { opacity:0; } .ef-chip:hover .ef-remove,.ef-chip:focus-within .ef-remove { opacity:1; } }
        .ef-toolbar { display:flex; align-items:center; flex-wrap:wrap; gap:10px; margin-top:10px; }
        .ef-toolbar[hidden] { display:none; }
        .ef-removed { margin-top:14px; border-top:1px solid #e5eae7; padding-top:12px; font-size:14px; color:#37473e; }
        .ef-removed summary { cursor:pointer; }
        .ef-removed-row { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; padding:10px 0; border-bottom:1px solid #edf0ee; }
        .ef-removed-row p { margin:4px 0 0; overflow-wrap:anywhere; }
        .ef-dialog { width:min(500px,calc(100vw - 32px)); max-height:calc(100dvh - 32px); overflow:auto; padding:24px; border:1px solid #dce6e0; border-radius:12px; box-sizing:border-box; color:#17221d; }
        .ef-dialog::backdrop { background:rgba(15,23,42,.55); }
        .ef-dialog h3 { margin:0 0 12px; font-size:20px; }
        .ef-dialog p { line-height:1.6; font-size:14px; color:#37473e; }
        .ef-dialog textarea { width:100%; min-height:90px; padding:10px; margin:8px 0 12px; border:1px solid #b9cbbf; border-radius:6px; font:inherit; box-sizing:border-box; }
        .ef-dialog footer { display:flex; justify-content:flex-end; flex-wrap:wrap; gap:10px; margin-top:18px; }
        .ef-confirm { display:flex; align-items:flex-start; gap:8px; font-size:14px; line-height:1.5; }
        .ef-confirm input { margin-top:4px; }
    </style>
    <div class="en-card-head"><h3>Saved {{ $respondentTypes[$respondentType] }} forms</h3></div>
    <p class="en-scale" style="margin:6px 0">Edit a form, remove an extra response, or drag the handle to reorder. Arrow buttons also move forms.</p>
    @if(session('removed_form_id'))
        <form method="POST" action="{{ route('evaluations.forms.manage', $announcement) }}" data-form-operation data-confirm-handled style="margin-top:10px">
            @csrf
            <input type="hidden" name="operation" value="restore"><input type="hidden" name="response_id" value="{{ session('removed_form_id') }}"><input type="hidden" name="respondent_type" value="{{ $respondentType }}">
            <button class="en-btn en-btn-ghost en-btn-inline" type="submit">Undo removal</button>
        </form>
    @endif
    <ol class="ef-list" data-form-list aria-label="Saved forms in display order">
        @forelse($savedResponses as $savedResponse)
            <li class="ef-chip {{ $editResponse?->id === $savedResponse->id ? 'is-selected' : '' }}" data-response-id="{{ $savedResponse->id }}">
                <button type="button" class="ef-handle" draggable="true" data-drag-handle aria-label="Drag Form {{ $loop->iteration }} to reorder"><x-ui-icon name="menu" :size="16" /></button>
                <a href="{{ route('evaluations.encode', [$announcement, 'respondent_type' => $respondentType, 'edit_response' => $savedResponse->id]) }}" @if($editResponse?->id === $savedResponse->id) aria-current="page" @endif><span data-form-label>Form {{ $loop->iteration }}</span> &middot; {{ $editResponse?->id === $savedResponse->id ? 'Editing' : 'Edit' }}</a>
                <button type="button" data-form-move="-1" aria-label="Move Form {{ $loop->iteration }} left">&lsaquo;</button>
                <button type="button" data-form-move="1" aria-label="Move Form {{ $loop->iteration }} right">&rsaquo;</button>
                <button type="button" class="ef-remove" data-form-remove aria-label="Remove Form {{ $loop->iteration }}">&times;</button>
            </li>
        @empty
            <li class="en-scale">No saved forms in this respondent group.</li>
        @endforelse
    </ol>
    <div class="ef-toolbar" data-order-toolbar hidden>
        <button class="en-btn en-btn-primary en-btn-inline" type="button" data-save-order>Save order</button>
        <button class="en-btn en-btn-ghost en-btn-inline" type="button" data-reset-order>Cancel reorder</button>
        <span class="en-scale" data-order-message aria-live="polite"></span>
    </div>
    @if($removedResponses->isNotEmpty())
        <details class="ef-removed"><summary>Removed forms ({{ $removedResponses->count() }})</summary>
            @foreach($removedResponses as $removedResponse)
                <div class="ef-removed-row"><div>Previously Form {{ $removedResponse->removed_form_number }}<p>{{ $removedResponse->removal_reason }}</p></div>
                    <form method="POST" action="{{ route('evaluations.forms.manage', $announcement) }}" data-form-operation data-confirm-handled>
                        @csrf
                        <input type="hidden" name="operation" value="restore"><input type="hidden" name="response_id" value="{{ $removedResponse->id }}"><input type="hidden" name="respondent_type" value="{{ $respondentType }}">
                        <button class="en-btn en-btn-ghost en-btn-inline" type="submit">Restore</button>
                    </form>
                </div>
            @endforeach
        </details>
    @endif
    <dialog class="ef-dialog" data-remove-dialog aria-labelledby="ef-remove-title">
        <h3 id="ef-remove-title">Remove this form?</h3>
        <p>Are you sure you want to remove <strong data-remove-label></strong>? Its answers and attachment will be kept for Undo or Restore, but excluded from counts and averages.</p>
        <form method="POST" action="{{ route('evaluations.forms.manage', $announcement) }}" data-form-operation data-confirm-handled>
            @csrf
            <input type="hidden" name="operation" value="remove"><input type="hidden" name="response_id"><input type="hidden" name="respondent_type" value="{{ $respondentType }}">
            <label for="ef-remove-reason">Reason for removal *</label><textarea id="ef-remove-reason" name="reason" required maxlength="500" placeholder="For example: duplicate response or encoded by mistake."></textarea>
            <label class="ef-confirm"><input type="checkbox" name="confirm_remove" value="1" required>Yes, remove this form from the active evaluation.</label>
            <footer><button type="button" class="en-btn en-btn-ghost en-btn-inline" data-remove-cancel>Keep form</button><button type="submit" class="en-btn en-btn-inline" style="background:#b42318;color:#fff">Remove form</button></footer>
        </form>
    </dialog>
</section>
<script src="@versionedAsset('js/evaluation-saved-forms.js')" defer></script>
