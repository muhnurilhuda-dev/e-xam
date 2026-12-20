<?php

use App\Http\Controllers\Admin\StudentController as AdminStudentController;
use App\Http\Controllers\Admin\RewardController as AdminRewardController;
use App\Http\Controllers\Admin\RewardRequestController as AdminRewardRequestController;
use App\Http\Controllers\Admin\SemesterialRewardRequestController as AdminSemesterialRewardRequestController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClassGradeController;
use App\Http\Controllers\ExamHistoryController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StudentExamController;
use App\Http\Controllers\StudentRewardController;
use App\Http\Controllers\SemesterialRewardingController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\SubjectQuestionController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'auth.login')->name('home');
Route::view('/login', 'auth.login')->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.store');
Route::view('/register', 'auth.register')->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.store');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::get('/profile', [ProfileController::class, 'show'])->middleware('auth')->name('profile.show');

Route::middleware('auth')->prefix('student')->name('student.')->group(function () {
    Route::get('/subjects', [StudentExamController::class, 'index'])->name('subjects.index');
    Route::get('/exam-history', [ExamHistoryController::class, 'studentIndex'])->name('history.index');
    Route::get('/exam-history/{examAttempt}', [ExamHistoryController::class, 'studentShow'])->name('history.show');
    Route::get('/rewards', [StudentRewardController::class, 'index'])->name('rewards.index');
    Route::post('/rewards/{reward}/requests', [StudentRewardController::class, 'store'])->name('rewards.requests.store');
    Route::get('/semesterial-rewarding', [SemesterialRewardingController::class, 'index'])->name('semesterial-rewarding.index');
    Route::post('/semesterial-rewarding', [SemesterialRewardingController::class, 'store'])->name('semesterial-rewarding.store');
    Route::post('/subjects/{subject}/exams', [StudentExamController::class, 'start'])->name('exams.start');
    Route::get('/exams/{examAttempt}', [StudentExamController::class, 'show'])->name('exams.show');
    Route::put('/exams/{examAttempt}/answers', [StudentExamController::class, 'saveAnswer'])->name('exams.answers.save');
    Route::post('/exams/{examAttempt}', [StudentExamController::class, 'submit'])->name('exams.submit');
    Route::get('/exams/{examAttempt}/result', [StudentExamController::class, 'result'])->name('exams.result');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/class-grades', [ClassGradeController::class, 'index'])->name('class-grades.index');
    Route::post('/class-grades', [ClassGradeController::class, 'store'])->name('class-grades.store');
    Route::put('/class-grades/{classGrade}', [ClassGradeController::class, 'update'])->name('class-grades.update');
    Route::delete('/class-grades/{classGrade}', [ClassGradeController::class, 'destroy'])->name('class-grades.destroy');

    Route::get('/students', [AdminStudentController::class, 'index'])->name('students.index');
    Route::put('/students/{student}', [AdminStudentController::class, 'update'])->name('students.update');
    Route::get('/exam-history', [ExamHistoryController::class, 'adminIndex'])->name('exam-history.index');
    Route::get('/exam-history/{examAttempt}', [ExamHistoryController::class, 'adminShow'])->name('exam-history.show');

    Route::get('/rewards', [AdminRewardController::class, 'index'])->name('rewards.index');
    Route::post('/rewards', [AdminRewardController::class, 'store'])->name('rewards.store');
    Route::put('/rewards/{reward}', [AdminRewardController::class, 'update'])->name('rewards.update');
    Route::delete('/rewards/{reward}', [AdminRewardController::class, 'destroy'])->name('rewards.destroy');
    Route::put('/reward-requests/{rewardRequest}', [AdminRewardRequestController::class, 'update'])->name('reward-requests.update');
    Route::get('/semesterial-reward-requests', [AdminSemesterialRewardRequestController::class, 'index'])->name('semesterial-reward-requests.index');
    Route::get('/semesterial-reward-requests/{semesterialRewardRequest}', [AdminSemesterialRewardRequestController::class, 'show'])->name('semesterial-reward-requests.show');
    Route::put('/semesterial-reward-requests/{semesterialRewardRequest}', [AdminSemesterialRewardRequestController::class, 'update'])->name('semesterial-reward-requests.update');

    Route::get('/subjects', [SubjectController::class, 'index'])->name('subjects.index');
    Route::post('/subjects', [SubjectController::class, 'store'])->name('subjects.store');
    Route::put('/subjects/{subject}', [SubjectController::class, 'update'])->name('subjects.update');
    Route::delete('/subjects/{subject}', [SubjectController::class, 'destroy'])->name('subjects.destroy');
    Route::get('/subjects/{subject}/questions', [SubjectQuestionController::class, 'index'])->name('subjects.questions.index');
    Route::put('/subjects/{subject}/questions', [SubjectQuestionController::class, 'update'])->name('subjects.questions.update');
    Route::post('/subjects/{subject}/questions/import', [SubjectQuestionController::class, 'import'])->name('subjects.questions.import');
});
