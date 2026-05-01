<?php

use App\Http\Controllers\FeatureImportanceController;
use App\Http\Controllers\LineageController;
use App\Http\Controllers\LoanApplicationController;
use App\Http\Controllers\ModelVersionController;
use App\Http\Controllers\PredictionController;
use App\Http\Controllers\TransformationController;
use Illuminate\Support\Facades\Route;

// Loan Applications
Route::get('/loans', [LoanApplicationController::class, 'index']);
Route::post('/loans', [LoanApplicationController::class, 'store']);
Route::post('/loans/simple', [LoanApplicationController::class, 'storeSimple']);
Route::get('/loans/{loan}', [LoanApplicationController::class, 'show']);

// Transformations
Route::post('/transformations', [TransformationController::class, 'store']);
Route::get('/loans/{loan}/transformations', [TransformationController::class, 'show']);

// Model Versions
Route::get('/model-versions', [ModelVersionController::class, 'index']);
Route::post('/model-versions', [ModelVersionController::class, 'store']);

// Predictions
Route::post('/predictions', [PredictionController::class, 'store']);
Route::get('/loans/{loan}/prediction', [PredictionController::class, 'show']);

// Lineage
Route::get('/lineage/{loan}', [LineageController::class, 'show']);

// Feature Importance
Route::post('/feature-importance', [FeatureImportanceController::class, 'store']);
Route::get('/predictions/{prediction}/feature-importance', [FeatureImportanceController::class, 'show']);
