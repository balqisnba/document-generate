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
    <h1>{{ $template }}</h1>
    <h1>{{ $student_type }}</h1>
    @if($cleaned_output != null)
    @foreach($cleaned_output as $row)
        <table>
            <tr>
                @foreach(array_keys($row) as $key)
                    <th>{{ $key }}</th>
                @endforeach
            </tr>
            <tr>
                @foreach($row as $val)
                    <td>{{ $val }}</td>
                @endforeach
            </tr>
        </table>
        <p>---------------------------------------------------------------------------------------------------------------------------------------------------------------</p>
    @endforeach
    @endif
    <p>{{ print_r($response) }}</p>
</body>
</html>