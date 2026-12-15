@if(in_array(auth()->user()?->role, ['student_org', 'college_department'], true))
    @php
        $proposalLinks = [
            ['route' => 'templates.index', 'patterns' => ['templates.*'], 'label' => 'Forms & Requirements', 'icon' => 'file'],
            ['route' => 'projects.create', 'patterns' => ['projects.create', 'student_org.csa_compliance'], 'label' => 'Submit Proposal', 'icon' => 'plus'],
            ['route' => 'student_org.proposals', 'patterns' => ['student_org.proposals', 'projects.edit', 'projects.show_review', 'projects.tracking.*', 'projects.attachments.*', 'projects.csa_compliance.*', 'csa.documents.*'], 'label' => 'My Proposals', 'icon' => 'clipboard'],
        ];
        $activityLinks = [
            ['route' => 'student_org.activities', 'patterns' => ['student_org.activities'], 'label' => 'My Activities', 'icon' => 'calendar-check'],
            ['route' => 'activities.index', 'patterns' => ['activities.index', 'activities.show'], 'label' => 'Browse Activities', 'icon' => 'location'],
            ['route' => 'student_org.volunteers', 'patterns' => ['student_org.volunteers*', 'volunteer_applications.documents.*'], 'label' => 'Volunteer Applications', 'icon' => 'users'],
            ['route' => 'student_org.attendance', 'patterns' => ['student_org.attendance*'], 'label' => 'Attendance', 'icon' => 'calendar-check'],
            ['route' => 'student_org.evaluations', 'patterns' => ['student_org.evaluations', 'evaluations.*'], 'label' => 'Evaluations', 'icon' => 'star'],
            ['route' => 'narrative_reports.index', 'patterns' => ['narrative_reports.*'], 'label' => 'Narrative Reports & Certification', 'icon' => 'file'],
        ];
        $organizationLinks = [
            ['route' => 'org.about.edit', 'patterns' => ['org.about.*'], 'label' => 'My Organization Profile', 'icon' => 'building'],
            ['route' => 'organizations.index', 'patterns' => ['organizations.*'], 'label' => 'Browse Organizations', 'icon' => 'building'],
        ];
    @endphp

    <x-sidebar-link route="student_org.dashboard" label="Dashboard" icon="home" :patterns="['student_org.dashboard']" />

    <x-sidebar-group id="initiator-proposal-links" label="Proposals" icon="file" :items="$proposalLinks" />

    <x-sidebar-group id="initiator-activity-links" label="Activities & Volunteers" icon="users" :items="$activityLinks" />

    <x-sidebar-group id="initiator-organization-links" label="Organizations" icon="building" :items="$organizationLinks" />

    <x-sidebar-link route="student_org.reports" label="Reports" icon="chart" :patterns="['student_org.reports*']" />
@endif
