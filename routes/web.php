<?php

use App\Http\Controllers\DownloadDocumentController;
use Illuminate\Support\Facades\Route;

Route::get('/documents/{document}/download', DownloadDocumentController::class)->middleware('auth')->name('documents.download');

Route::get('/', function () {
    return view('welcome');
});
