<?php

use AdamMarshall\FilamentCms\Http\Controllers\EnquiryController;
use Illuminate\Support\Facades\Route;

Route::post('cms-forms/{form}', EnquiryController::class)
    ->middleware('web')
    ->whereNumber('form')
    ->name('filament-cms.forms.submit');
