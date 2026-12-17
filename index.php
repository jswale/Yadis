<?php
session_set_cookie_params(array('httponly' => true, 'samesite' => 'Strict'));
session_start ();
// Every parameter is a plain string: drop arrays
$_REQUEST = array_filter($_REQUEST, 'is_string');
include_once 'lib/config.project.php';
@include_once Config::get('CONFIG_PATH') . DIRECTORY_SEPARATOR . Config::get('CONFIG_FILE');

define('PHPVIDEOTOOLKIT_FFMPEG_BINARY', Config::get('FFMPEG_BINARY'));

Auth::check();
ActionResolver::getInstance()->resolve();
?>

