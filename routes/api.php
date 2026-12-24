<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\OrganizationController;
use App\Http\Controllers\Api\V1\ClientController;
use App\Http\Controllers\Api\V1\ClientContactController;
use App\Http\Controllers\Api\V1\ClientProjectController;



Route::prefix('v1')->group(function () {

    // Public authentication routes
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    // Protected authentication routes
    Route::middleware('auth:sanctum')->group(function () {

        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);

    // Organization Routes

    // Fetch all organizations belonging to logged-in user
    Route::get('/organizations', [OrganizationController::class, 'index']);

    // Create organization
    Route::post('/organizations', [OrganizationController::class, 'store']);

    // Fetch a single organization
    Route::get('/organizations/{id}', [OrganizationController::class, 'show']);

    // Update organization
    Route::put('/organizations/{id}', [OrganizationController::class, 'update']);

    // Partially update organization
    Route::patch('/organizations/{id}', [OrganizationController::class, 'update']);

    // Delete organization
    Route::delete('/organizations/{id}', [OrganizationController::class, 'destroy']);


    // Client Routes

    // Client listing and filtering
    Route::get('/clients/filtered', [ClientController::class, 'indexWithFilters']);
    Route::get('/clients/by-contact-email/{email}', [ClientController::class, 'findClientIdByContactEmail']);

    // Client CRUD
    Route::get('/clients', [ClientController::class, 'index']);
    Route::post('/clients', [ClientController::class, 'store']);
    Route::get('/clients/{id}', [ClientController::class, 'show']);
    Route::put('/clients/{id}', [ClientController::class, 'update']);
    Route::patch('/clients/{id}', [ClientController::class, 'update']);
    Route::delete('/clients/{id}', [ClientController::class, 'destroy']);

    // Additional client endpoints
    Route::get('/clients/{id}/details', [ClientController::class, 'viewDetail']);
    Route::get('/clients/{id}/organization-users', [ClientController::class, 'getClientUsersAndOrganizations']);
    Route::get('/clients/{id}/efficiency', [ClientController::class, 'getClientEfficiency']);



    // Fetch all contacts
    Route::get('/client-contacts', [ClientContactController::class, 'index']);

    // Create a contact
   Route::post('/client-contacts', [ClientContactController::class, 'store']);

   // Fetch a single contact
   Route::get('/client-contacts/{id}', [ClientContactController::class, 'show']);

   // Update a contact
   Route::put('/client-contacts/{id}', [ClientContactController::class, 'update']);

   // Partially update a contact
   Route::patch('/client-contacts/{id}', [ClientContactController::class, 'update']);

   // Delete a contact
   Route::delete('/client-contacts/{id}', [ClientContactController::class, 'destroy']);




   

     // Client Project Routes

    // Fetch all projects
    Route::get('/client-projects', [ClientProjectController::class, 'index']);

    // Create a project
    Route::post('/client-projects', [ClientProjectController::class, 'store']);

    // Fetch a single project
    Route::get('/client-projects/{id}', [ClientProjectController::class, 'show']);

    // Update a project
    Route::put('/client-projects/{id}', [ClientProjectController::class, 'update']);

   // Partially update a project
   Route::patch('/client-projects/{id}', [ClientProjectController::class, 'update']);

   // Delete a project
   Route::delete('/client-projects/{id}', [ClientProjectController::class, 'destroy']);
    });

});
