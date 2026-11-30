RequirementPulse
Academic requirement update

{{ $snapshot['title'] }}
Version {{ $snapshot['version_no'] }}
{{ $snapshot['version_no'] === 1 ? 'Published' : 'Published or updated' }} by {{ $snapshot['instructor'] }}
{{ $snapshot['version_no'] === 1 ? 'Published' : 'Modified' }}: {{ $snapshot['changed_at'] }}

@if ($snapshot['description'])
Description:
{{ $snapshot['description'] }}
@endif
Instructions:
{{ $snapshot['instructions'] }}

Modification reason:
{{ $snapshot['reason'] ?: 'Original publication' }}

@if ($snapshot['version_no'] > 1)
ACTUAL CHANGES
@foreach ($changes as $change)
{{ $change['field'] }}
Previous: {{ $change['previous'] }}
Updated: {{ $change['updated'] }}

@endforeach
@else
This is the original publication.
@endif
Deadline: {{ $snapshot['deadline'] ? \Carbon\Carbon::parse($snapshot['deadline'])->format('F j, Y at g:i A') : 'Not specified' }}
Submission format: {{ $snapshot['submission_format'] ?: 'Not specified' }}
Submission method: {{ $snapshot['submission_method'] ?: 'Not specified' }}
@if ($targetLabels)
Affected section/group: {{ implode(', ', $targetLabels) }}
@endif

Please review this update and acknowledge it in RequirementPulse.

View requirement: {{ rtrim((string) config('app.url'), '/') }}/#/requirements/{{ $snapshot['requirement_id'] }}

RequirementPulse · Every Change. Every Update. Everyone Informed.
