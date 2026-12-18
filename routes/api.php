<?php

use App\Http\Controllers\CommentController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\TaskActivityController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TaskManagementController;
use App\Http\Controllers\TaskReviewController;
use App\Models\Organization;
use Illuminate\Http\Request;
use Illuminate\Image\Transformations\Rotate;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/register', [RegisterController::class, 'register']);
Route::post('/login', [LoginController::class, 'login']);

Route::middleware('auth:sanctum')->group(function (){
    Route::post('/organization/create',[ OrganizationController::class, 'store']);
    Route::get('/organizations',[ OrganizationController::class, 'index']);

    Route::get('/organizations/{organization}/members',[OrganizationController::class, 'members']);
    Route::post('/organizations/{organization}/members',[OrganizationController::class, 'addMember']);
    Route::patch('/organizations/{organization}/members/{user}', [OrganizationController::class, 'updateRole']);
    Route::delete('/organizations/{organization}/members/{user}', [OrganizationController::class, 'removeMember']);

    Route::post('/organizations/{organization}/projects', [ProjectController::class, 'store']);
    Route::get('/organizations/{organization}/projects', [ProjectController::class, 'index']);

    Route::post('/projects/{project}/member', [ProjectController::class, 'addMember']);
    Route::post('/projects/{project}/members/bulk',[ProjectController::class, 'addMultipleMembers']);
    Route::get('/projects/{project}', [ProjectController::class, 'show'] );
    Route::get('/projects/{project}/members',[ProjectController::class, 'projectMembers']);
    Route::delete('/projects/{project}/members', [ProjectController::class, 'removeMember']);
    Route::patch('/projects/{project}', [ProjectController::class, 'updateProject']);
    Route::delete('/projects/{project}', [ProjectController::class, 'destroy']);

    Route::post('/projects/{project}/tasks', [TaskManagementController::class, 'store']);    
    Route::patch('/projects/{project}/tasks/{task}', [TaskManagementController::class, 'update']);
    Route::post('/projects/{project}/tasks/{task}/assign', [TaskManagementController::class, 'assign']);
    Route::delete('/projects/{project}/tasks/{task}', [TaskManagementController::class, 'deleteTask']);
    Route::delete('/projects/{project}/tasks/{task}/unassign', [TaskManagementController::class, 'removeMember']);
    Route::get('/project/{project}/tasks/{task}/',[TaskManagementController::class, 'submittedTasks']);

    Route::get('/projects/{project}/tasks/pending-review',[TaskReviewController::class, 'index']);
    Route::patch('/projects/{project}/tasks/{task}/submissions/{submission}/approve',[TaskReviewController::class, 'approve']);
    Route::patch('/projects/{project}/tasks/{task}/submissions/{submission}/reject',[TaskReviewController::class, 'reject']);
    
    Route::get('/projects/{project}/tasks', [TaskController::class, 'index']);
    Route::get('/projects/{project}/tasks/{task}', [TaskController::class, 'show']);
    Route::patch('/projects/{project}/tasks/{task}/start', [TaskController::class, 'startTask']);
    Route::patch('/projects/{project}/tasks/{task}/submit-for-review', [TaskController::class, 'submitTask']);


    Route::get('/projects/{project}/tasks/{task}/activities',[TaskActivityController::class, 'index']);

    Route::get('/my-tasks', [TaskController::class, 'assignedTasks']);


    Route::get('/projects/{project}/tasks/{task}/comments',[CommentController::class, 'index']);
    Route::post('/projects/{project}/tasks/{task}/comments',[CommentController::class, 'store']);
    Route::patch('/projects/{project}/tasks/{task}/comments/{comment}',[CommentController::class, 'update']);
    Route::delete('/projects/{project}/tasks/{task}/comments/{comment}',[CommentController::class, 'destroy']);

    Route::post('/logout', [LoginController::class, 'logout']);
});


