<!DOCTYPE html>
<html>

<head>

	<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Student Documents</title>

	<link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">

	<style>

		body{
			font-family:Arial, sans-serif;
			background:#f4f6f9;
			margin:0;
			padding:40px;
		}

		.container{
			max-width:1100px;
			margin:auto;
		}

		h1{
			margin-bottom:30px;
		}

		/* CARD */

		.card{
			background:white;
			padding:30px;
			border-radius:10px;
			box-shadow:0 3px 12px rgba(0,0,0,0.08);
			margin-bottom:30px;
		}

		/* FORM LAYOUT */

		.form-row{
			display:flex;
			gap:25px;
			flex-wrap:wrap;
			margin-bottom:20px;
		}

		.form-group{
			display:flex;
			flex-direction:column;
			width:260px;
		}

		label{
			font-weight:600;
			margin-bottom:6px;
		}

		/* DROPDOWN */

		.select-box{
			position:relative;
		}

		.select-box select{
			width:100%;
			padding:10px 35px 10px 12px;
			border:1px solid #ccc;
			border-radius:6px;
			font-size:14px;
			appearance:none;
			background:white;
			cursor:pointer;
		}

		/* DROPDOWN V SYMBOL */

		.select-box::after{
			content:"▾";
			position:absolute;
			right:12px;
			top:50%;
			transform:translateY(-50%);
			font-size:14px;
			pointer-events:none;
		}

		/* BUTTONS */

		button{
			padding:10px 20px;
			border:none;
			border-radius:6px;
			background:#2c3e50;
			color:white;
			cursor:pointer;
			font-size:14px;
		}

		button:hover{
			background:#1a252f;
		}

		/* ACTION BUTTON GROUP */

		.btn-group{
			display:flex;
			gap:15px;
			flex-wrap:wrap;
		}

        /* STATUS BADGES */

        .status-badge{
            padding:6px 12px;
            border-radius:6px;
            font-size:12px;
            text-decoration:none;
            color:white;
            display:inline-block;
        }

        .status-downloaded{
            background:#f39c12;
        }

        .status-activated{
            background:#27ae60;
        }

        .status-revoked{
            background:#e74c3c;
        }

        /* ICON BUTTON */

        .revoke-icon{
            display:inline-flex;
            align-items:center;
            justify-content:center;
            width:34px;
            height:34px;
            border-radius:6px;
            background:#e74c3c;
            color:white;
            text-decoration:none;
            font-size:16px;
            transition:0.2s;
        }

        /* hover effect */

        .revoke-icon:hover{
            background:#c0392b;
            transform:scale(1.1);
        }

        .table-container{
            width:100%;
            overflow-x:auto;
        }

        @media (max-width:768px){

            .form-row{
                flex-direction:column;
                gap:15px;
            }

            .form-group{
                width:100%;
            }

            .btn-group{
                flex-direction:column;
            }

            button{
                width:100%;
            }

        }

	</style>

</head>


<body>

<div class="container">

	<!-- CREATE DOCUMENT -->

	<div class="card">

        <h2>Student Documents</h2>

        <form action="{{ route('documents.create') }}" method="GET">

            <div class="form-row">

                <div class="form-group">

                    <label>Student Type</label>

                    <div class="select-box">
                        <select id="student_type" name="student_type">

                            <option value="UG">UG</option>
                            <option value="UG-SEPARA">UG SEPARA</option>
                            <option value="PG">PG</option>

                        </select>
                    </div>

                </div>


                <div class="form-group">

                    <label>Document Type</label>

                    <div class="select-box">
                        <select id="document_type" name="document_type">

                            <option value="TR">Transcript</option>
                            <option value="SJ">Certificate</option>
                            <option value="CR" style="display:none;">Professional Certificate</option>

                        </select>
                    </div>

                </div>


                <div class="form-group" style="justify-content:flex-end;">

                    <button type="submit">Submit</button>

                </div>

            </div>

        </form>

    </div>



	<!-- ACTIVATE / REVOKE BUTTONS -->

	<div class="card">

		<div class="btn-group">

			<form action="" method="POST">

				@csrf

				<button type="submit">
					Activate All Pending Documents
				</button>

			</form>


			<form action="" method="POST">

				@csrf

				<input type="hidden" name="quickSearch" value="{{ request('quickSearch') }}">

				<button type="submit">
					Revoke All Documents
				</button>

			</form>

		</div>

	</div>



	@if($documents->isNotEmpty())

	<div class="card">

		<div class="table-container">
        <table id="documentsTable" class="display">

			<thead>

				<tr>

					<th>DOCUMENT NAME</th>
					<th>BATCH</th>
					<th>STATUS</th>
					<th>CREATED AT</th>
					<th>UPDATED AT</th>
					<th>ACTIONS</th>

				</tr>

			</thead>


			<tbody>

				@foreach($documents as $row)

				<tr>

					<td>{{ $row->name }}</td>
					<td>{{ $row->batch_id }}</td>
					<td>
                        @if($row->status == "DOWNLOADED")

                            <span class="status-badge status-downloaded">
                                DOWNLOADED
                            </span>

                        @endif


                        @if($row->status == "ACTIVATED")

                            <span class="status-badge status-activated">
                                ACTIVATED
                            </span>

                        @endif


                        @if($row->status == "REVOKED")

                            <span class="status-badge status-revoked">
                                REVOKED
                            </span>

                        @endif

                    </td>
					<td>{{ $row->created_at }}</td>
					<td>{{ $row->updated_at }}</td>

					<td>
                        @if ($row->status == "DOWNLOADED")

                            <a href="" class="action-btn activate-btn">
                                Activate
                            </a>

                        @endif


                        @if ($row->status == "ACTIVATED")

                            <a href=""
                                class="revoke-icon"
                                title="Revoke Document"
                                onclick="return confirm('Are you sure you want to revoke this document?')">

                                    &#10006;
                            </a>

                        @endif

                    </td>

				</tr>

				@endforeach

			</tbody>

		</table>
        </div>

	</div>

	@endif


</div>



<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>

<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>



<script>

	$(document).ready(function(){

		$('#documentsTable').DataTable({
			pageLength:10,
			lengthMenu:[5,10,25,50],
			ordering:true,
			searching:true
		});

	});


	document.getElementById('student_type').addEventListener('change', function(){

		const docType = document.getElementById('document_type');
		const crOption = docType.querySelector('option[value="CR"]');

		if(this.value === 'UG'){
			crOption.style.display = 'block';
		}else{
			crOption.style.display = 'none';
		}

	});

</script>


</body>
</html>