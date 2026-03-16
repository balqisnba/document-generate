<!DOCTYPE html>
<html>

<head>

	<meta charset="UTF-8">
	<title>UTeM System</title>

	<link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">

	<style>

		body{
			font-family:Arial, sans-serif;
			background:#f4f6f9;
			margin:0;
		}

		.layout{
			display:flex;
			min-height:100vh;
		}

		/* SIDEBAR */

		.sidebar{
			width:220px;
			background:#2c3e50;
			color:white;
			padding-top:20px;
			flex-shrink:0;
		}

		.sidebar-title{
			font-size:18px;
			font-weight:bold;
			padding:15px 20px;
			border-bottom:1px solid rgba(255,255,255,0.1);
			margin-bottom:15px;
		}

		.sidebar-link{
			display:block;
			padding:12px 20px;
			color:white;
			text-decoration:none;
			font-size:14px;
			transition:0.2s;
		}

		.sidebar-link:hover{
			background:#34495e;
		}

		.sidebar-link.active{
			background:#1abc9c;
		}

		/* MAIN CONTENT */

		.main-content{
			flex:1;
			padding:40px;
		}

		.container{
			max-width:1100px;
			margin:auto;
		}

		.card{
			background:white;
			padding:30px;
			border-radius:10px;
			box-shadow:0 3px 12px rgba(0,0,0,0.08);
			margin-bottom:30px;
		}

	</style>

</head>

<body>

<div class="layout">

	<!-- SIDEBAR -->

	<div class="sidebar">

		<div class="sidebar-title">
			UTeM System
		</div>

		<a href="{{ route('dashboard.index') }}"
			class="sidebar-link {{ request()->routeIs('dashboard.*') ? 'active' : '' }}">
			&#128200; Dashboard
		</a>

		<a href="{{ route('documents.show') }}"
			class="sidebar-link {{ request()->routeIs('documents.*') ? 'active' : '' }}">
			&#128196; Student Documents
		</a>

		<a href="{{ route('roles.index') }}"
			class="sidebar-link {{ request()->routeIs('roles.*') ? 'active' : '' }}">
			&#128100; Roles
		</a>

	</div>


	<!-- PAGE CONTENT -->

	<div class="main-content">

		<div class="container">

			@yield('content')

		</div>

	</div>

</div>

<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>

@stack('scripts')

</body>
</html>