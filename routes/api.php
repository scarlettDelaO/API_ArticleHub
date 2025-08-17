<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\ArticleCollection;
use App\Http\Controllers\Api\ArticleController;


Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

/*Route::get('/user/{id}', function (string $id) {
    return new UserResource(User::findOrFail($id));
});*/

//Route::get('/user/{id}',[UserController::class,'show'])->name('api.users.show');
//Route::apiResource('articles', ArticleController::class);
//Route::middleware('auth:sanctum')->get('/me', [UserController::class, 'me']);

//RUTA DE USUARIOS
Route::post('/register', [UserController::class, 'register']);
Route::post('/login', [UserController::class, 'login']);


//RUTA DE ARTICLES 
Route::resource('articles', ArticleController::class)
    ->only(['index', 'show'])
    ->names('api.articles');

//RUTAS DE ARTICLES CON AUTENTICACION
Route::middleware('auth:sanctum')->group(function () {
    // Info del usuario autenticado
    Route::get('/me', [UserController::class, 'me']);
    // Rutas de artículos autenticados
    Route::resource('articles', ArticleController::class)
        ->only(['store', 'update', 'destroy'])
        ->names('api.articles');
    //Ruta cerrar sesión
    Route::post('/logout', [UserController::class, 'logout']);
});


//'show', 'update', 'destroy'