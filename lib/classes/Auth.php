<?php
class Auth {

	/**
	 * Block the request until the visitor is logged in.
	 * CSRF protection relies on the SameSite=Strict session cookie set in index.php.
	 */
	public static function check() {
		$hash = Config::get('PASSWORD_HASH');

		// shortcut: until a password exists, the first visitor can set it; do the setup before exposing the site
		if('' === $hash) {
			if(($_REQUEST[ActionResolver::ARGS_ACTION] ?? '') !== ACTION_CONFIG_SAVE) {
				$_REQUEST = array(ActionResolver::ARGS_ACTION => ACTION_CONFIG);
			}
			return;
		}

		if(hash_equals($hash, $_SESSION['auth'] ?? '')) {
			return;
		}

		if(isset($_POST['LOGIN_PASSWORD']) && is_string($_POST['LOGIN_PASSWORD'])) {
			if(password_verify($_POST['LOGIN_PASSWORD'], $hash)) {
				session_regenerate_id(true);
				$_SESSION['auth'] = $hash;
				Utils::jump(Config::get('INDEX_FILE'));
			}
			sleep(1);
		}

		die(TplManager::format("login", array("INDEX_FILE" => h(Config::get('INDEX_FILE')))));
	}
}
