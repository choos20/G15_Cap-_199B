@extends('layouts.admin')

@section('title', 'Contact Support')
@section('topbar-title', 'Contact Support')
@section('subtitle', 'Submit a tracked support request to the assigned office')

@section('content')
<div class="support-page">
    @include('support._tabs')

    @if($errors->any())
        <div class="support-alert support-alert--error" role="alert">
            <strong>Please review the form:</strong>
            <ul style="margin:6px 0 0; padding-left:18px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="support-panel">
        <div class="support-panel__header">
            <div>
                <h1 class="support-panel__title" style="font-size:1.25rem;">Submit a Support Request</h1>
                <p style="margin:4px 0 0; font-size:.9rem; color:#475569;">Your account details are automatically attached, and the responsible office is assigned based on your concern category.</p>
            </div>
        </div>

        <form method="POST" action="{{ route('support.store') }}" enctype="multipart/form-data" class="support-form-grid">
            @csrf

            <div class="support-form-row-3">
                <div class="support-field">
                    <label for="requester_name">Requester Name</label>
                    <input type="text" id="requester_name" value="{{ $user->name }}" readonly>
                </div>
                <div class="support-field">
                    <label for="requester_email">Email Address</label>
                    <input type="email" id="requester_email" value="{{ $user->email }}" readonly>
                </div>
                <div class="support-field">
                    <label for="requester_role">Account Role</label>
                    <input type="text" id="requester_role" value="{{ function_exists('role_label') ? role_label($user->role) : ucwords(str_replace('_', ' ', $user->role)) }}" readonly>
                </div>
            </div>

            <div class="support-form-row-2">
                <div class="support-field">
                    <label for="support-category-select">Concern Category <span style="color:#dc2626;">*</span></label>
                    <select id="support-category-select" name="category" required>
                        <option value="">Select a category...</option>
                        @foreach($rules as $rule)
                            <option
                                value="{{ $rule->category }}"
                                data-office="{{ $rule->office_label }}"
                                @selected(old('category', $preselectedCategory) === $rule->category)
                            >
                                {{ $rule->label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="support-field">
                    <label>Assigned Office</label>
                    <div class="support-office-preview">
                        <div>
                            <strong id="support-assigned-office-value" style="display:block; font-size:.94rem;">Automatically determined based on your concern</strong>
                            <small style="color:#166534;">Assigned automatically by ProjectLink routing rules.</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="support-field">
                <label for="support-subject">Subject <span style="color:#dc2626;">*</span></label>
                <input
                    type="text"
                    id="support-subject"
                    name="subject"
                    value="{{ old('subject') }}"
                    maxlength="180"
                    placeholder="Briefly summarize your concern (e.g., Unable to submit narrative report)"
                    required
                >
            </div>

            <div class="support-field">
                <label for="support-description">Detailed Description <span style="color:#dc2626;">*</span></label>
                <textarea
                    id="support-description"
                    name="description"
                    rows="6"
                    maxlength="5000"
                    placeholder="Describe what happened, the project or activity involved, and any error message you saw..."
                    required
                >{{ old('description') }}</textarea>
            </div>

            <div class="support-field">
                <label for="support-attachment">Attachment (Optional)</label>
                <input
                    type="file"
                    id="support-attachment"
                    name="attachment"
                    accept=".{{ implode(',.', $allowedExtensions) }}"
                >
                <small style="display:block; margin-top:5px; color:#475569;">
                    Allowed formats: {{ strtoupper(implode(', ', $allowedExtensions)) }} · Maximum size: {{ $maxAttachmentMb }} MB. Stored privately and accessible only to you and authorized support personnel.
                </small>
            </div>

            <div style="display:flex; flex-wrap:wrap; gap:10px; justify-content:flex-end; padding-top:6px;">
                <a href="{{ route('support.index') }}" class="support-btn">Cancel</a>
                <button type="submit" class="support-btn support-btn--primary">
                    <x-ui-icon name="send" :size="16" />
                    <span>Submit Support Request</span>
                </button>
            </div>
        </form>
    </section>
</div>
@endsection
