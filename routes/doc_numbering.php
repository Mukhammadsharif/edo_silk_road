<?php

/**
 * Маршруты «Нумерация документов» (префиксы / суффиксы по типу документа).
 * Доступ: Super_Admin / IT_Admin (проверка в контроллере).
 */

use App\Http\Controllers\Admin\DocNumberTemplateController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('admin')->group(function () {
    Route::get('doc-numbering',            [DocNumberTemplateController::class, 'index'])->name('doc-numbering.index');
    Route::get('doc-numbering/create',     [DocNumberTemplateController::class, 'create'])->name('doc-numbering.create');
    Route::post('doc-numbering',           [DocNumberTemplateController::class, 'store'])->name('doc-numbering.store');
    Route::get('doc-numbering/{id}/edit',  [DocNumberTemplateController::class, 'edit'])->whereNumber('id')->name('doc-numbering.edit');
    Route::put('doc-numbering/{id}',       [DocNumberTemplateController::class, 'update'])->whereNumber('id')->name('doc-numbering.update');
    Route::delete('doc-numbering/{id}',    [DocNumberTemplateController::class, 'destroy'])->whereNumber('id')->name('doc-numbering.destroy');
});
