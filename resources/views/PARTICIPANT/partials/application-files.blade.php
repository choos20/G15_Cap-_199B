@if($application->attachments->isNotEmpty())
    <div class="application-attachments">@foreach($application->attachments as $doc)<a class="application-attachment" href="{{ route('volunteer_applications.documents.view', $doc) }}"><x-ui-icon name="file" :size="16" /><span>{{ $doc->original_name }}</span></a>@endforeach</div>
@else
    <span class="application-empty-files">No files submitted</span>
@endif
