<!DOCTYPE html>
<html lang="en">
<head>
    @vite('resources/css/app.css')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <title>DOCUMENTS</title>
</head>
<body>
    <form action="{{ route('documents.create') }}" method="GET">
        @csrf
        <label for="student_type">Student Type</label>
        <select id="student_type" name="student_type">
            <option value="UG">UG</option>
            <option value="UG-SEPARA">UG SEPARA</option>
            <option value="PG">PG</option> 
        </select>
        <label for="document_type">Document Type</label>
        <select id="document_type" name="document_type">
            <option value="TR">Transcript</option>
            <option value="SJ">Certificate</option>
            <option value="CR" style="display:none;">Professional Certificate</option>
        </select>
        <button type="submit">Submit</button>
    </form>

    <script>
        document.getElementById('student_type').addEventListener('change', function() {
            const docType = document.getElementById('document_type');
            const crOption = docType.querySelector('option[value="CR"]');

            if (this.value === 'UG') {
                crOption.style.display = 'block';
            } else {
                crOption.style.display = 'none';
            }
        });
    </script>


    <form action="" method="POST">
        @csrf
        <button type="Submit">ACTIVATE ALL PENDING DOCUMENTS</button>
    </form>

    <form action="" method="POST">
        @csrf
        <input type="hidden" name="quickSearch" value="{{ request('quickSearch') }}"/>
        <button type="Submit">REVOKE ALL DOCUMENTS</button>
    </form>

    <form id="quickSearch-form" action="" method="GET">
        <input type="text" name="quickSearch" placeholder="Search..." value="{{ request('quickSearch') }}">
        <button type="submit">Search</button>
    </form>

    @if($documents->isNotEmpty())
    <?php $hidden_columns = ['id'] ?>
        <table class="full-width-table">
            <tr>
                <th>DOCUMENT NAME</th>
                <th>BATCH</th>
                <th>STATUS</th>
                <th>CREATED AT</th>
                <th>UPDATED AT</th>
                <th>ACTIONS</th>
            </tr>
            @foreach($documents as $row)
                <tr>
                    <td>{{ $row->name }}</td>
                    <td>{{ $row->batch_id }}</td>
                    <td>{{ $row->status }}</td>
                    <td>{{ $row->created_at }}</td>
                    <td>{{ $row->updated_at }}</td>
                    @if ($row->status == "DOWNLOADED")
                        <td><a href ="">Activate Document</a></td>
                    @endif
                    @if ($row->status == "ACTIVATED")
                        <td><a href ="">Revoke Document</a></td>
                    @endif
                </tr>
            @endforeach
        </table>
    @endif
</body>
</html>