<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ "List of " . $selection . " Data"}}</title>
</head>
<body>
    @if($running_number != null)
        <h1>{{ print_r($running_number) }}</h1>
    @endif
    @if($cleaned_output != null)
    @foreach($cleaned_output as $row)
        @foreach($row as $key => $value)
            <h1>{{ $key . ": " . $value }}</h1>
        @endforeach
        <p>---------------------------------------------------------------------------------------------------------------------------------------------------------------</p>
    @endforeach
    @endif
</body>
</html>
{{-- test --}}