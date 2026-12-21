@extends('layouts.admin')

@section('title', 'Support Routing Settings')
@section('topbar-title', 'Support Routing')
@section('subtitle', 'Configure automatic ticket assignment and escalation rules')

@section('content')
<div class="support-page">
    @include('support._tabs')

    @if(session('status'))
        <div class="support-alert support-alert--success" role="status">{{ session('status') }}</div>
    @endif

    @if($errors->any())
        <div class="support-alert support-alert--error" role="alert">
            <ul style="margin:0; padding-left:18px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="support-panel">
        <div class="support-panel__header">
            <div>
                <h1 class="support-panel__title" style="font-size:1.2rem;">Category Routing Configuration</h1>
                <p style="margin:4px 0 0; font-size:.9rem; color:#475569;">Update which office or specific personnel handles each support category without changing application code.</p>
            </div>
        </div>

        <div style="display:grid; gap:14px;">
            @foreach($rules as $rule)
                <form method="POST" action="{{ route('support.routing.update', $rule) }}" style="padding:16px; border:1px solid #e2e8f0; border-radius:14px; background:#f8fafc; display:grid; gap:12px;" data-confirm-skip>
                    @csrf
                    @method('PATCH')

                    <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px;">
                        <strong style="font-size:1rem; color:#0f2b23;">{{ $rule->label }}</strong>
                        <span style="font-size:.78rem; color:#64748b; font-family:monospace;">{{ $rule->category }}</span>
                    </div>

                    <div class="support-form-row-3">
                        <div class="support-field">
                            <label>Display Office Label</label>
                            <input type="text" name="office_label" value="{{ $rule->office_label }}" maxlength="120" required>
                        </div>

                        <div class="support-field">
                            <label>Primary Role</label>
                            <select name="primary_role" required>
                                @foreach($supportRoles as $roleSlug => $roleLabel)
                                    <option value="{{ $roleSlug }}" @selected($rule->primary_role === $roleSlug)>{{ $roleLabel }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="support-field">
                            <label>Primary Specific User (Optional)</label>
                            <select name="primary_user_id">
                                <option value="">Any active user in primary role</option>
                                @foreach($staffUsers as $staff)
                                    <option value="{{ $staff->id }}" @selected((int) $rule->primary_user_id === (int) $staff->id)>
                                        {{ $staff->name }} ({{ $supportRoles[$staff->role] ?? $staff->role }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="support-form-row-3">
                        <div class="support-field">
                            <label>Escalation Role</label>
                            <select name="escalation_role">
                                <option value="">None</option>
                                @foreach($supportRoles as $roleSlug => $roleLabel)
                                    <option value="{{ $roleSlug }}" @selected($rule->escalation_role === $roleSlug)>{{ $roleLabel }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="support-field">
                            <label>Escalation Specific User (Optional)</label>
                            <select name="escalation_user_id">
                                <option value="">Any active user in escalation role</option>
                                @foreach($staffUsers as $staff)
                                    <option value="{{ $staff->id }}" @selected((int) $rule->escalation_user_id === (int) $staff->id)>
                                        {{ $staff->name }} ({{ $supportRoles[$staff->role] ?? $staff->role }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="support-field">
                            <label>Reopen Window (Days)</label>
                            <input type="number" name="reopen_window_days" value="{{ $rule->reopen_window_days }}" min="1" max="60" required>
                        </div>
                    </div>

                    <div style="display:flex; justify-content:flex-end;">
                        <button type="submit" class="support-btn support-btn--primary support-btn--sm">Save Rule</button>
                    </div>
                </form>
            @endforeach
        </div>
    </section>
</div>
@endsection
