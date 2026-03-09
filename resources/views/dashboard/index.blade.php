@extends('layouts.app')

@section('content')

<div class="card">

	<h2>Dashboard</h2>

	<canvas id="statusChart" height="120"></canvas>

</div>

@endsection


@push('scripts')

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>

	const ctx = document.getElementById('statusChart');

	new Chart(ctx, {

		type: 'bar',

		data: {

			labels: [
				'Pending',
				'Downloaded',
				'Activated',
				'Revoked'
			],

			datasets: [{

				label: 'Document Status',

				data: [
					{{ $pending }},
					{{ $downloaded }},
					{{ $activated }},
					{{ $revoked }}
				],

				backgroundColor: [
					'#f1c40f',
					'#f39c12',
					'#27ae60',
					'#e74c3c'
				]

			}]

		},

		options: {

			responsive:true,

			scales:{
				y:{
					beginAtZero:true
				}
			}

		}

	});

</script>

@endpush