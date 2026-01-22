<?php
/**
 * JPN Logout Handler
 */

require_once __DIR__ . '/bootstrap-jpn.php';

use Core\App;
use Core\Auth;

Auth::logout();
App::setFlash('info', 'Anda telah berjaya log keluar.');
App::redirect('admin/jpn-login.php');
