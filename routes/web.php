<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\RolesController;


/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {return view('welcome');})->name('landing');

Route::get('/login', [UserController::class,'showLogin'])->name('showlogin');
Route::post('/login', [UserController::class,'login'])->name('login');
Route::post('/logout', [UserController::class,'logout'])->name('logout');

Route::get('/documents', [DocumentController::class, 'getDocuments'])->name('documents.show')->middleware('auth');
Route::get('/documents/create', [DocumentController::class, 'createDocuments'])->name('documents.create')->middleware('auth');
Route::get('/dashboard', [DashboardController::class,'index'])->name('dashboard.index');
Route::get('/roles', [RolesController::class,'index'])->name('roles.index');
Route::post('/documents/store', [DocumentController::class, 'store'])->name('documents.store');