@extends('layouts.app')

@section('content')

<style>

	.card{
		background:white;
		padding:30px;
		border-radius:10px;
		box-shadow:0 3px 12px rgba(0,0,0,0.08);
		margin-bottom:30px;
	}

	table{
		width:100%;
		border-collapse:collapse;
	}

	th, td{
		padding:10px;
		border-bottom:1px solid #ddd;
		text-align:left;
        font-size:14px;
	}

	th{
		background:#f4f6f9;
	}

	.action-btn{
		padding:6px 10px;
		border-radius:5px;
		text-decoration:none;
		color:white;
		font-size:12px;
		margin-right:5px;
	}

	.edit-btn{
		background:#3498db;
	}

	.delete-btn{
		background:#e74c3c;
	}

</style>


<div class="card">

	<h2>Roles</h2>

	<table>

		<thead>

			<tr>

				<th>ROLE NAME</th>
				<th>PERMISSION</th>
				<th>ACTIONS</th>

			</tr>

		</thead>

		<tbody>

			@foreach($roles as $roles)

			<tr>

				<td>{{ $roles['name'] }}</td>

				<td>{{ $roles['description'] }}</td>


				<td>

					{{-- <a href="#" class="action-btn edit-btn">
						Edit
					</a>

					<a href="#" class="action-btn delete-btn">
						Delete
					</a> --}}

				</td>

			</tr>

			@endforeach

		</tbody>

	</table>

</div>

@endsection