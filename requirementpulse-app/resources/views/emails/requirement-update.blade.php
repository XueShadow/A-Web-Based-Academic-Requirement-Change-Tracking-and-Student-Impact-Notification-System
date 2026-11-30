<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Requirement update</title>
</head>
<body>
    <h1>{{ $version->requirement->title }}</h1>
    <p>Version {{ $version->version_no }} was published by {{ $version->editor->full_name }}.</p>
    @if ($version->change_reason)
        <p><strong>Reason:</strong> {{ $version->change_reason }}</p>
    @endif
    @if ($version->description)
        <p><strong>Description:</strong> {{ $version->description }}</p>
    @endif
    <p><strong>Instructions:</strong> {{ $version->instructions }}</p>
    <p><strong>Deadline:</strong> {{ $version->deadline->format('Y-m-d H:i') }}</p>
    <p><strong>Submission format:</strong> {{ $version->submission_format }}</p>
    @if ($version->submission_method)
        <p><strong>Submission method:</strong> {{ $version->submission_method }}</p>
    @endif
    <p><a href="{{ url('/#/requirements/' . $version->requirement_id) }}">Open in RequirementPulse</a></p>
</body>
</html>
