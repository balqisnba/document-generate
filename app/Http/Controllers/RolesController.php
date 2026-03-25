<?php

namespace App\Http\Controllers;

use App\Models\Role;

class RolesController extends Controller
{

	public function index()
	{
		$roles = Role::all();

		return view('roles.index', compact('roles'));
	}

}