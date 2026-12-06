@extends('layouts.admin')

@section('title', 'Announcement Center')
@section('subtitle', 'Updates and messages for your community')

@php $announcementCenterService = app(\App\Services\AnnouncementCenterService::class); @endphp

@section('content')
    <div class="announcement-center-shell">
        @if(session('status'))<div class="notification-flash" role="status"><x-ui-icon name="check-circle" :size="20" /> {{ session('status') }}</div>@endif
        @if($errors->any())<div class="alert-error" role="alert">{{ $errors->first() }}</div>@endif

        <header class="announcement-center-header">
            <div class="announcement-center-heading">
                <span class="announcement-center-heading__icon"><x-ui-icon name="megaphone" :size="25" /></span>
                <div>
                    <span class="announcement-center-eyebrow">Stay connected</span>
                    <h3>Updates for your community</h3>
                    <p>Find the latest updates, keep up with your activities, and share news with the people who need it.</p>
                </div>
            </div>
            @if($canPublish)
                <div class="announcement-center-actions">
                    <a class="announcement-center-button" href="{{ route('announcement_center.manage') }}"><x-ui-icon name="settings" :size="17" /> Manage announcements</a>
                    <a class="announcement-center-button is-primary" href="{{ route('announcement_center.create') }}"><x-ui-icon name="plus" :size="18" /> Create Announcement</a>
                </div>
            @endif
        </header>

        <nav class="announcement-center-tabs" aria-label="Announcement center views">
            <a class="{{ $tab === 'received' ? 'is-active' : '' }}" href="{{ route('announcement_center.index', ['tab' => 'received']) }}" aria-current="{{ $tab === 'received' ? 'page' : 'false' }}"><x-ui-icon name="inbox" :size="18" /> Received announcements @if(count($unreadIds))<span class="announcement-center-tab-count">{{ count($unreadIds) }} unread</span>@endif</a>
            @if($canPublish)
                <a class="{{ $tab === 'mine' ? 'is-active' : '' }}" href="{{ route('announcement_center.index', ['tab' => 'mine']) }}" aria-current="{{ $tab === 'mine' ? 'page' : 'false' }}"><x-ui-icon name="megaphone" :size="18" /> My Announcements <span class="announcement-center-tab-count">{{ number_format($mine->total()) }}</span></a>
            @endif
            <form method="POST" action="{{ route('announcement_center.read_all') }}" data-confirm-skip>
                @csrf
                <button class="announcement-center-button is-quiet" type="submit"><x-ui-icon name="check-circle" :size="17" /> Mark All as Read</button>
            </form>
        </nav>

        @if($tab === 'mine' && $canPublish)
            <section aria-labelledby="my-announcements-heading">
                <h4 id="my-announcements-heading" class="announcement-center-section-heading">My Announcements</h4>
                @if($mine->isEmpty())
                    <div class="announcement-center-empty">
                        <span class="announcement-center-empty__icon"><x-ui-icon name="megaphone" :size="28" /></span>
                        <h4>Your next update starts here</h4>
                        <p>You have not created an announcement yet. Share a message with your activity's audience or save it as a draft.</p>
                        <a class="announcement-center-button is-primary" href="{{ route('announcement_center.create') }}"><x-ui-icon name="plus" :size="18" /> Create Announcement</a>
                    </div>
                @else
                    <div class="announcement-center-list">
                        @foreach($mine as $announcement)
                            @php $labels = $announcementCenterService->audienceLabels($announcement); @endphp
                            <article class="announcement-center-card">
                                <div class="announcement-center-card__top">
                                    <div class="announcement-center-card__heading">
                                        <span class="announcement-center-card__icon"><x-ui-icon :name="$announcement->status === 'draft' ? 'file' : 'megaphone'" :size="21" /></span>
                                        <div>
                                            <h4><a href="{{ route('announcement_center.show', $announcement) }}">{{ $announcement->title }}</a></h4>
                                            <div class="announcement-center-card__meta">Created {{ $announcement->created_at?->diffForHumans() ?? 'recently' }}@if($announcement->project)<span aria-hidden="true">&middot;</span> {{ $announcement->project->title }}@endif</div>
                                        </div>
                                    </div>
                                    @include('announcement_center.partials.status', ['announcement' => $announcement])
                                </div>
                                @if($announcement->description)<p class="announcement-center-card__body">{{ \Illuminate\Support\Str::limit($announcement->description, 200) }}</p>@endif
                                <div class="announcement-center-card__facts">
                                    @foreach($labels as $label)<span class="announcement-center-pill"><x-ui-icon name="users" :size="14" /> {{ $label }}</span>@endforeach
                                    @if($announcement->priority && $announcement->priority !== 'normal')<span class="announcement-center-pill is-{{ $announcement->priority }}">{{ ucfirst($announcement->priority) }} priority</span>@endif
                                </div>
                                <footer class="announcement-center-card__footer">
                                    <div class="announcement-center-card__stats">
                                        <span><x-ui-icon name="users" :size="16" /> <strong>{{ number_format((int) ($announcement->recipient_count ?? 0)) }}</strong> recipients</span>
                                        <span><x-ui-icon name="eye" :size="16" /> <strong>{{ number_format((int) ($announcement->readership_count ?? 0)) }}</strong> read</span>
                                    </div>
                                    @include('announcement_center.partials.actions', ['announcement' => $announcement])
                                </footer>
                            </article>
                        @endforeach
                    </div>
                    <div class="announcement-center-pagination">{{ $mine->links('partials.pagination') }}</div>
                @endif
            </section>
        @else
            <section aria-labelledby="received-announcements-heading">
                <h4 id="received-announcements-heading" class="announcement-center-section-heading">Received announcements</h4>
                @if($received->isEmpty())
                    <div class="announcement-center-empty">
                        <span class="announcement-center-empty__icon"><x-ui-icon name="inbox" :size="28" /></span>
                        <h4>You're all caught up</h4>
                        <p>No announcements are addressed to you yet. Updates from your activities and community will appear here.</p>
                    </div>
                @else
                    <div class="announcement-center-list">
                        @foreach($received as $announcement)
                            @php $isUnread = in_array($announcement->id, $unreadIds, true); @endphp
                            <article class="announcement-center-card{{ $isUnread ? ' is-unread' : '' }}">
                                <div class="announcement-center-card__top">
                                    <div class="announcement-center-card__heading">
                                        <span class="announcement-center-card__icon"><x-ui-icon name="megaphone" :size="21" /></span>
                                        <div>
                                            <h4><a href="{{ route('announcement_center.show', $announcement) }}">{{ $announcement->title }}</a></h4>
                                            <div class="announcement-center-card__meta">{{ $announcement->creator?->organization_name ?: $announcement->creator?->name ?: 'ProjectLink' }} <span aria-hidden="true">&middot;</span> {{ $announcement->published_at?->diffForHumans() ?? 'Published' }}@if($announcement->project)<span aria-hidden="true">&middot;</span> {{ $announcement->project->title }}@endif</div>
                                        </div>
                                    </div>
                                    @if($isUnread)<span class="announcement-center-pill is-status is-unread"><x-ui-icon name="mail" :size="14" /> Unread</span>@endif
                                </div>
                                <p class="announcement-center-card__body">{{ \Illuminate\Support\Str::limit($announcement->description, 260) }}</p>
                                <footer class="announcement-center-card__footer">
                                    <a class="announcement-center-button is-quiet" href="{{ route('announcement_center.show', $announcement) }}">Read full announcement <x-ui-icon name="arrow-right" :size="17" /></a>
                                    @if($announcement->attachments->isNotEmpty())<span class="announcement-center-pill"><x-ui-icon name="paperclip" :size="14" /> {{ $announcement->attachments->count() }} attachment{{ $announcement->attachments->count() === 1 ? '' : 's' }}</span>@endif
                                </footer>
                            </article>
                        @endforeach
                    </div>
                    <div class="announcement-center-pagination">{{ $received->links('partials.pagination') }}</div>
                @endif
            </section>
        @endif
    </div>
@endsection
