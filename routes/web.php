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

Route::get('/register', [UserController::class,'showRegister'])->name('showregister');
Route::post('/register', [UserController::class,'register'])->name('register');
Route::get('/login', [UserController::class,'showLogin'])->name('showlogin');
Route::post('/login', [UserController::class,'login'])->name('login');
Route::post('/logout', [UserController::class,'logout'])->name('logout');

Route::get('/documents', [DocumentController::class, 'getDocuments'])->name('documents.show')->middleware('auth');
Route::post('/documents/create', [DocumentController::class, 'createDocuments'])->name('documents.create')->middleware('auth');
Route::post('/documents/activate', [DocumentController::class, 'activateDocuments'])->name('documents.activate')->middleware('auth');
Route::post('/documents/revoke', [DocumentController::class, 'revokeDocuments'])->name('documents.revoke')->middleware('auth');
Route::get('/dashboard', [DashboardController::class,'index'])->name('dashboard.index');
Route::get('/roles', [RolesController::class,'index'])->name('roles.index');
Route::post('/documents/store', [DocumentController::class, 'store'])->name('documents.store');
Route::get('/documents/{id}', [DocumentController::class, 'view'])->name('documents.view');
Route::get('/stream/{filename}', [DocumentController::class, 'stream'])->name('documents.stream');