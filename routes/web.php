<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SchedulerController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\StudentController;

Route::get('/', [SchedulerController::class, 'index'])->name('scheduler.index');

Route::post('/import-excel', [SchedulerController::class, 'importExcel'])->name('scheduler.import');
Route::post('/clear-all', [SchedulerController::class, 'clearAll'])->name('scheduler.clear');
Route::post('/generate-schedule', [SchedulerController::class, 'generateSchedule'])->name('scheduler.generate');

Route::post('/courses', [CourseController::class, 'store'])->name('courses.store');
Route::put('/courses/{course}', [CourseController::class, 'update'])->name('courses.update');
Route::delete('/courses/{course}', [CourseController::class, 'destroy'])->name('courses.destroy');

Route::post('/students', [StudentController::class, 'store'])->name('students.store');
Route::put('/students/{student}', [StudentController::class, 'update'])->name('students.update');
Route::delete('/students/{student}', [StudentController::class, 'destroy'])->name('students.destroy');

Route::post('/generate-schedule', [SchedulerController::class, 'generateSchedule'])->name('scheduler.generate');
Route::get('/export-pdf', [SchedulerController::class, 'exportPdf'])->name('scheduler.pdf');

Route::get('/download-dummy-excel', function () {
    $path = public_path('samples/dummy_exam_data.xlsx');
    if (!file_exists($path)) {
        abort(404, 'Sample file not found.');
    }
    return response()->download($path, 'ExamFlow_Dummy_Data.xlsx');
})->name('sample.download');