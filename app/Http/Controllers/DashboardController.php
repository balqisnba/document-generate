<?php

namespace App\Http\Controllers;

class DashboardController extends Controller
{
	public function index()
{
	$pending = \App\Models\Document::where('status','PENDING')->count();

	$downloaded = \App\Models\Document::where('status','DOWNLOADED')->count();

	$activated = \App\Models\Document::where('status','ACTIVATED')->count();

	$revoked = \App\Models\Document::where('status','REVOKED')->count();

	return view('dashboard.index',[
		'pending' => $pending,
		'downloaded' => $downloaded,
		'activated' => $activated,
		'revoked' => $revoked
	]);
}
}