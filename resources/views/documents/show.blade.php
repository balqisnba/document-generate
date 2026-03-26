@extends('layouts.app')

@section('content')

@php
    $roles = optional(Auth::user()->role)->name;
@endphp

<style>

	.container{
		max-width:1100px;
		margin:auto;
	}

	table{
		font-size:14px;
	}

	/* CARD */

	.card{
		background:white;
		padding:30px;
		border-radius:10px;
		box-shadow:0 3px 12px rgba(0,0,0,0.08);
		margin-bottom:30px;
	}

	/* FORM */

	.form-row{
		display:flex;
		gap:25px;
		flex-wrap:wrap;
		margin-bottom:20px;
	}

	.form-group{
		display:flex;
		flex-direction:column;
		width:215px;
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

	.select-box::after{
		content:"▾";
		position:absolute;
		right:12px;
		top:50%;
		transform:translateY(-50%);
		font-size:14px;
	}

	/* BUTTON */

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

	/* BUTTON GROUP */

	.btn-group{
		display:flex;
		gap:15px;
		flex-wrap:wrap;
	}

	/* STATUS BADGE */

	.status-badge{
		padding:6px 12px;
		border-radius:6px;
		font-size:12px;
		color:white;
	}

	.status-pending{
		background:#f1c40f;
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

	/* REVOKE ICON */

	.revoke-icon{
		display:inline-flex;
		align-items:center;
		justify-content:center;
		width:25px;
		height:25px;
		border-radius:5px;
		background:#e74c3c;
		color:white;
		text-decoration:none;
		font-size:12px;
		transition:0.2s;
		border:1.5px solid #8f5206;
	}

	.revoke-icon:hover{
		background:#c0392b;
		transform:scale(1.1);
	}

	/* CANCEL ICON */

	.cancel-icon{
		display:inline-flex;
		align-items:center;
		justify-content:center;
		width:25px;
		height:25px;
		border-radius:5px;
		background:#ff9d00;
		color:white;
		text-decoration:none;
		font-size:12px;
		transition:0.2s;
		border:1.5px solid #8f5206;
	}

	.cancel-icon:hover{
		background:#d68910;
		transform:scale(1.1);
	}

	/* VIEW ICON */

	.view-icon{
		display:inline-flex;
		align-items:center;
		justify-content:center;
		width:25px;
		height:25px;
		border-radius:5px;
		background:#34495e;
		color:white;
		text-decoration:none;
		font-size:12px;
		transition:0.2s;
		border:1.5px solid #2c3e50;
	}

	.view-icon:hover{
		background:#2c3e50;
		transform:scale(1.1);
	}

	#statusFilter,
	#fromDate,
	#toDate{
		padding:8px;
		border-radius:6px;
		border:1px solid #ccc;
		font-size:13px;
	}


</style>


<div class="container">

	<!-- CREATE DOCUMENT -->

	<div class="card">

		<h2>Student Documents</h2>

		<form action="{{ route('documents.create') }}" method="POST">
			@csrf

			<div class="form-row">

				<div class="form-group">

					<label>Student Type</label>

					<div class="select-box">

						<select name="student_type" id="student_type_main">

							@if($roles === 'SUPER ADMIN' || $roles === 'UG ADMIN')
								<option value="UG">UG</option>
							@endif

							@if($roles === 'SUPER ADMIN' || $roles === 'UG SEPARA ADMIN')
								<option value="UG-SEPARA">UG SEPARA</option>
							@endif

							@if($roles === 'SUPER ADMIN' || $roles === 'PG ADMIN')
								<option value="PG">PG</option>
							@endif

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

					<button type="submit">
						Submit
					</button>

				</div>

			</div>

		</form>

	</div>

	<div class="card">

		<h2>Upload Document</h2>

		<form action="{{ route('documents.create') }}" method="POST" enctype="multipart/form-data">
			@csrf

			<div class="form-row">

				<!-- Student Type Dropdown -->
				<div class="form-group">
					<label>Student Type</label>
					<div class="select-box">
						<select name="student_type">
							<option value="UG">UG</option>
							<option value="UG-SEPARA">UG SEPARA</option>
							<option value="PG">PG</option>
						</select>
					</div>
				</div>

				<!-- Document Type Dropdown -->
				<div class="form-group">
					<label>Document Type</label>
					<div class="select-box">
						<select name="document_type">
							<option value="TR">Transcript</option>
							<option value="SJ">Certificate</option>
							<option value="CR">Professional Certificate</option>
						</select>
					</div>
				</div>

				<!-- File Upload -->
				<div class="form-group">
					<label>Upload File</label>
					<input type="file" name="document_file" required>
				</div>

				<div class="form-group" style="justify-content:flex-end;">
					<button type="submit">
						Upload
					</button>
				</div>

			</div>

		</form>

	</div>

	<!-- ACTIVATE / REVOKE -->

	<div class="card">

		<div class="btn-group">

			<form action="{{ route('documents.activate') }}" method="POST">

				@csrf

				<button type="submit">
					Activate All Pending Documents
				</button>

			</form>


			<form action="{{ route('documents.revoke') }}" method="POST">

				@csrf

				<input type="hidden" name="quickSearch" id="quickSearch">

				<button type="submit">
					Revoke Selected Documents
				</button>

			</form>

		</div>

	</div>

	
	<div class="form-row">

		<div class="form-group">
			<label>Status</label>
			<div class="select-box">
				<select id="statusFilter">
					<option value="">All</option>
					<option value="PENDING">Pending</option>
					<option value="DOWNLOADED">Downloaded</option>
					<option value="ACTIVATED">Activated</option>
					<option value="REVOKED">Revoked</option>
				</select>
			</div>
		</div>

		<div class="form-group">
			<label>From Date</label>
			<input type="date" id="fromDate">
		</div>

		<div class="form-group">
			<label>To Date</label>
			<input type="date" id="toDate">
		</div>

		<div class="form-group" style="justify-content:flex-end">
			<button type="button" id="applyFilter">
				Apply Filter
			</button>
		</div>

	</div>

	@if($documents->isNotEmpty())

	<div class="card">

		<table id="documentsTable" class="display" style="width:100%">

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
						@if($row->status == "PENDING")

							<span class="status-badge status-pending">
								PENDING
							</span>

						@endif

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

						@if ($row->status == "ACTIVATED")

						<a href=""
							class="revoke-icon"
							title="Revoke Document"
							onclick="return confirm('Are you sure you want to revoke this document?')">

							&#10006;

						</a>

						@elseif ($row->status == "PENDING" || $row->status == "DOWNLOADED")

							<a href="{{ route('documents.view', $row->id) }}"
								class="view-icon"
								title="View Document">

								&#128065;

							</a>

							<a href=""
								class="cancel-icon"
								title="Cancel Document">

								&#10005;

							</a>

						@endif

					</td>

				</tr>

				@endforeach

			</tbody>

		</table>

	</div>

	@endif


</div>

@endsection


@push('scripts')

<script>

	$(document).ready(function(){

		let table = $('#documentsTable').DataTable({
			pageLength:10,
			lengthMenu:[5,10,25,50],
			ordering:true,
			searching:true
		});

		table.on('search.dt', function () {
			$('#quickSearch').val(table.search());
		});

		/* DATE RANGE FILTER FUNCTION */

		$.fn.dataTable.ext.search.push(function(settings, data){

			let min = $('#fromDate').val();
			let max = $('#toDate').val();
			let created = data[3]; // CREATED AT column

			if(!created) return true;

			let createdDate = new Date(created.replace(" ", "T"));

			if(
				(!min && !max) ||
				(!min && createdDate >= new Date(min)) ||
				(!max && createdDate <= new Date(max)) ||
				(createdDate >= new Date(min) && createdDate <= new Date(max))
			){
				return true;
			}

			return false;

		});


		/* APPLY FILTER BUTTON */

		$('#applyFilter').click(function(){

			let status = $('#statusFilter').val();

			if(status === ""){
				table.column(2).search('');
			}else{
				table.column(2).search(status);
			}

			table.draw();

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

@endpush