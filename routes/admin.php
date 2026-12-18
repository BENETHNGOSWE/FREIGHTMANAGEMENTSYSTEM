<?php
use Illuminate\Support\Facades\Route;

Route::prefix('/')
    ->middleware('auth')
    ->group(function () {

        Route::get('/validate_token', [\App\Http\Controllers\Admin\AdminDashboardController::class, 'validate_subscription_token'])->name('admin.validate_subscription_token');
        // no show(): a role is viewed through its edit screen (it holds the permissions)
        Route::resource('roles', App\Http\Controllers\RoleController::class)->except(['show']);
      
        // Branches Manage Here
        Route::get('branch', [App\Http\Controllers\Admin\BranchController::class, 'index'])->name('admin.list.branch');
        Route::get('branchcreate', [App\Http\Controllers\Admin\BranchController::class, 'create'])->name('admin.create.branch');
        Route::post('branch/store', [App\Http\Controllers\Admin\BranchController::class, 'store'])->name('admin.store.branch');
        Route::get('branch/edit/{branch}', [App\Http\Controllers\Admin\BranchController::class, 'edit'])->name('admin.edit.branch');
        Route::put('branch/update/{branch}', [App\Http\Controllers\Admin\BranchController::class, 'update'])->name('admin.update.branch');
        Route::get('branch/show/{branch}', [App\Http\Controllers\Admin\BranchController::class, 'show'])->name('admin.show.branch');
        Route::delete('branch/delete/{branch}', [App\Http\Controllers\Admin\BranchController::class, 'delete'])->name('admin.delete.branch');

      

        // Unit Type lives in routes/multiple.php: it was registered in both files, the same
        // URI twice and the same seven route names twice, which breaks route:cache.

        // Activename Manage Here
        Route::get('activename', [App\Http\Controllers\Admin\ActivesendernameController::class, 'index'])->name('admin.list.activename');
        Route::get('activenamecreate', [App\Http\Controllers\Admin\ActivesendernameController::class, 'create'])->name('admin.create.activename');
        Route::post('activename/store', [App\Http\Controllers\Admin\ActivesendernameController::class, 'store'])->name('admin.store.activename');
        Route::get('activename/edit/{activename}', [App\Http\Controllers\Admin\ActivesendernameController::class, 'edit'])->name('admin.edit.activename');
        Route::put('activename/update/{activename}', [App\Http\Controllers\Admin\ActivesendernameController::class, 'update'])->name('admin.update.activename');
        Route::get('activename/show/{activename}', [App\Http\Controllers\Admin\ActivesendernameController::class, 'show'])->name('admin.show.activename');
        Route::delete('activename/delete/{activename}', [App\Http\Controllers\Admin\ActivesendernameController::class, 'delete'])->name('admin.delete.activename');

    
    });
