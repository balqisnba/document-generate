@extends('layouts.app')

@section('content')

<style>
.container{
    max-width:800px;
    margin:auto;
}

.card{
    background:white;
    padding:30px;
    border-radius:12px;
    box-shadow:0 5px 15px rgba(0,0,0,0.08);
}

.header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:20px;
}

.title{
    font-size:20px;
    font-weight:bold;
}

.badge{
    padding:6px 12px;
    border-radius:6px;
    font-size:12px;
    color:white;
}

.pending{ background:#f1c40f; }
.downloaded{ background:#f39c12; }
.activated{ background:#27ae60; }
.revoked{ background:#e74c3c; }

.grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:20px;
}

.field{
    display:flex;
    flex-direction:column;
}

.label{
    font-size:12px;
    color:#888;
    margin-bottom:3px;
}

.value{
    font-weight:600;
}

.footer{
    margin-top:30px;
    text-align:right;
}

.back-btn{
    padding:8px 15px;
    border:none;
    border-radius:6px;
    background:#34495e;
    color:white;
    cursor:pointer;
}

.back-btn:hover{
    background:#2c3e50;
}
</style>

<div class="container">

    <div class="card">

        <div class="header">
            <div class="title">Document Details</div>

            <div class="badge 
                @if($document->status == 'PENDING') pending
                @elseif($document->status == 'DOWNLOADED') downloaded
                @elseif($document->status == 'ACTIVATED') activated
                @elseif($document->status == 'REVOKED') revoked
                @endif
            ">
                {{ $document->status }}
            </div>
        </div>

        <div class="grid">

            <div class="field">
                <div class="label">Document Name</div>
                <div class="value">{{ $document->name }}</div>
            </div>

            <div class="field">
                <div class="label">Batch ID</div>
                <div class="value">{{ $document->batch_id }}</div>
            </div>

            <div class="field">
                <div class="label">Student Type</div>
                <div class="value">{{ $document->student_type }}</div>
            </div>

            <div class="field">
                <div class="label">Created At</div>
                <div class="value">{{ $document->created_at->setTimezone('Asia/Kuala_Lumpur')->format('d M Y, h:i A') }}</div>
            </div>

            <div class="field">
                <div class="label">Updated At</div>
                <div class="value">{{ $document->updated_at->setTimezone('Asia/Kuala_Lumpur')->format('d M Y, h:i A') }}</div>
            </div>

        </div>

        @if($exists)
            <iframe 
                src="{{ $streamUrl }}" 
                width="100%" 
                height="800px" 
                style="border: none;">
            </iframe>
        @endif

        <div class="footer">
            <a href="{{ route('documents.show') }}">
                <button class="back-btn">← Back</button>
            </a>
        </div>

    </div>

</div>

@endsection