<?php

namespace App\Http\Controllers;

use App\Models\Roles;

class RolesController extends Controller
{

	public function index()
	{
		$roles = Roles::all();

		return view('roles.index', compact('roles'));
	}

}