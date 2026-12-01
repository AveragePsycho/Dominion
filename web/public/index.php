<?php
// Everything comes in through here (index.php?url=...).
// Session, classes, routes, then the Router picks. Same as the demo.

require_once '../core/helpers.php';
require_once '../core/Session.php';
require_once '../core/Database.php';
require_once '../core/Csrf.php';
require_once '../core/Auth.php';
require_once '../core/Router.php';

require_once '../models/User.php';
require_once '../models/Game.php';
require_once '../models/GameTicket.php';

require_once '../controllers/AuthController.php';
require_once '../controllers/DashboardController.php';
require_once '../controllers/AccountController.php';
require_once '../controllers/AdminMemberController.php';
require_once '../controllers/GameController.php';

// Before any HTML.
Session::start();

$router = new Router();

// Anyone, logged in or not
$router->get('',           AuthController::class, 'home');
$router->get('games',      GameController::class, 'index');
$router->post('games/play', GameController::class, 'play');

// Signup, login, logout
$router->get('login',     AuthController::class, 'showLogin');
$router->post('login',    AuthController::class, 'authenticate');
$router->get('register',  AuthController::class, 'showRegister');
$router->post('register', AuthController::class, 'register');
$router->post('logout',   AuthController::class, 'logout');

// Members (require_login() in each method)
$router->get('dashboard',         DashboardController::class, 'index');
$router->get('account',           AccountController::class, 'show');
$router->get('account/edit',      AccountController::class, 'edit');
$router->post('account/edit',     AccountController::class, 'update');
$router->get('account/password',  AccountController::class, 'editPassword');
$router->post('account/password', AccountController::class, 'updatePassword');
$router->get('account/delete',    AccountController::class, 'confirmDelete');
$router->post('account/delete',   AccountController::class, 'destroy');

// Staff (require_permission() in each method)
$router->get('admin/members',         AdminMemberController::class, 'index');
$router->get('admin/members/edit',    AdminMemberController::class, 'edit');
$router->post('admin/members/edit',   AdminMemberController::class, 'update');
$router->post('admin/members/delete', AdminMemberController::class, 'destroy');

$router->dispatch();
