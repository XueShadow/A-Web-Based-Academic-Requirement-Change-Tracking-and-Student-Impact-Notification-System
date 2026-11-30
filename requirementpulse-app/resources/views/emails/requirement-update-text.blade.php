RequirementPulse
Academic requirement update

{{ $version->requirement->title }}
Version {{ $version->version_no }}
Published or updated by {{ $version->editor?->full_name ?? 'Requirement instructor' }}

@if ($version->description)
Description:
{{ $version->description }}
@endif
Instructions:
{{ $version->instructions }}

Modification reason:
{{ $version->change_reason ?: 'Original publication' }}

Deadline: {{ $version->deadline->format('F j, Y \a\t g:i A') }}
Submission format: {{ $version->submission_format }}
Submission method: {{ $version->submission_method ?: 'Not specified' }}
@if ($targetLabels)
Affected section/group: {{ implode(', ', $targetLabels) }}
@endif

Please review this update and acknowledge it in RequirementPulse.

View requirement: {{ rtrim((string) config('app.url'), '/') }}/#/requirements/{{ $version->requirement_id }}

RequirementPulse · Every Change. Every Update. Everyone Informed.
