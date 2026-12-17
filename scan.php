<?php
// Fetches the data of new movies without any page open. Run by a scheduled task.
if(PHP_SAPI !== 'cli') {
	http_response_code(403);
	exit;
}
chdir(__DIR__);
$_SESSION = array();
include 'lib/config.project.php';
include Config::get('CONFIG_PATH') . DIRECTORY_SEPARATOR . Config::get('CONFIG_FILE');
define('PHPVIDEOTOOLKIT_FFMPEG_BINARY', Config::get('FFMPEG_BINARY'));

function note($message) {
	file_put_contents('cache/scan.log', date('Y-m-d H:i:s ') . $message . PHP_EOL, FILE_APPEND);
}

if(!Config::getInstance()->isOnline()) {
	note('offline, nothing done');
	exit(1);
}

$files = $new = 0;
$current = null;
// errors end the script from inside the app: say on which file
register_shutdown_function(function() use (&$current) {
	if($current) {
		note("stopped on $current");
		exit(1);
	}
});
foreach(Config::getInstance()->getDataFolder(MEDIA_VIDEO) as $root) {
	// an unreachable share is not an error: try again next time
	if(!is_dir($root)) {
		note("unreachable: $root");
		continue;
	}
	$videos = MediaMaintenance::getInstance()->getAllFiles($root . DIRECTORY_SEPARATOR);
	// shortcut: one failing movie ends the run; shuffling keeps it from always blocking the same others
	shuffle($videos);
	foreach($videos as $fileInfo) {
		$files++;
		$current = $fileInfo->getPath();
		$known = MovieHelper::getInstance()->isFileCached($fileInfo, MovieHelper::DETAIL_FILE);
		if(!$known) {
			MovieHelper::getInstance()->getMoviePosterDisplay($fileInfo, false, true);
			$new += (int) MovieHelper::getInstance()->isFileCached($fileInfo, MovieHelper::DETAIL_FILE);
		}
	}
}
$current = null;
if($new) {
	MovieCategoryHelper::getInstance()->buildIndex();
}
note("$files videos, $new new movie(s)");
