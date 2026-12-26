<?php
declare(strict_types=1);

use CareerPulse\Controllers\Admin;
use CareerPulse\Controllers\ApplicationController;
use CareerPulse\Controllers\AuthController;
use CareerPulse\Controllers\CourseController;
use CareerPulse\Controllers\HomeController;
use CareerPulse\Controllers\NotificationController;
use CareerPulse\Controllers\OfferController;
use CareerPulse\Controllers\ProfileController;
use CareerPulse\Controllers\QuizController;

/**
 * Table de routage : index.php?action=<clé> => [Contrôleur, méthode].
 */
return [
    // ---------------- FRONTOFFICE ----------------
    // Public
    'home'             => [HomeController::class, 'index'],
    'courses'          => [CourseController::class, 'index'],
    'course'           => [CourseController::class, 'show'],
    'offers'           => [OfferController::class, 'index'],
    'offers/favorites' => [OfferController::class, 'favorites'],
    'register'         => [AuthController::class, 'registerPage'],
    'register/check-availability' => [AuthController::class, 'checkRegistrationAvailability'],
    'login'            => [AuthController::class, 'loginPage'],
    'forgot-password'  => [AuthController::class, 'forgotPasswordPage'],

    // Réservé aux utilisateurs connectés (requireAuth)
    'logout'       => [AuthController::class, 'logout'],
    'dashboard'    => [AuthController::class, 'dashboard'],
    'profile'      => [ProfileController::class, 'index'],
    'notifications' => [NotificationController::class, 'index'],
    'notifications/read-all' => [NotificationController::class, 'readAll'],
    'notifications/count' => [NotificationController::class, 'count'],
    'quiz'         => [QuizController::class, 'index'], // quiz de placement obligatoire après l’inscription
    'quiz/result'  => [QuizController::class, 'result'],

    // Suivi des candidatures étudiant (écritures POST + CSRF)
    'applications'          => [ApplicationController::class, 'index'],
    'applications/show'     => [ApplicationController::class, 'show'],
    'applications/apply'    => [ApplicationController::class, 'apply'],
    'applications/withdraw' => [ApplicationController::class, 'withdraw'],
    'applications/event'    => [ApplicationController::class, 'event'],
    'applications/cv'       => [ApplicationController::class, 'cv'],

    // ---------------- BACKOFFICE (rôle admin uniquement : requireRole('admin')) ----------------
    'admin'             => [Admin\DashboardController::class, 'index'],
    'admin/dashboard'   => [Admin\DashboardController::class, 'index'],
    'admin/courses'     => [Admin\CourseController::class, 'index'],
    'admin/offers'      => [Admin\OfferController::class, 'index'],
    'admin/offer-types' => [Admin\OfferTypeController::class, 'index'],
    'admin/categories'  => [Admin\CategoryController::class, 'index'],
    'admin/quiz'        => [Admin\QuizController::class, 'index'],
    'admin/rewards'     => [Admin\RewardController::class, 'index'],
    'admin/gamification' => [Admin\GamificationController::class, 'index'],
    'admin/gamification/evidence' => [Admin\GamificationController::class, 'evidence'],
    'admin/applications'        => [Admin\ApplicationController::class, 'index'],
    'admin/applications/show'   => [Admin\ApplicationController::class, 'show'],
    'admin/applications/status' => [Admin\ApplicationController::class, 'status'],
    'admin/applications/event'  => [Admin\ApplicationController::class, 'event'],
    'admin/applications/delete' => [Admin\ApplicationController::class, 'delete'],

    // CRUD utilisateurs + rôles (écritures : POST + CSRF uniquement)
    'admin/users'        => [Admin\UserController::class, 'index'],
    'admin/users/show'   => [Admin\UserController::class, 'show'],
    'admin/users/create' => [Admin\UserController::class, 'create'],
    'admin/users/edit'   => [Admin\UserController::class, 'edit'],
    'admin/users/delete' => [Admin\UserController::class, 'delete'],
    'admin/users/role'   => [Admin\UserController::class, 'role'],
    'admin/users/status' => [Admin\UserController::class, 'status'],
];
