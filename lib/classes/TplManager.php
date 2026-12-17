<?php

class TplManager {

	const TPL_EXT = ".html";

	/**
	 * Retrieve a template formatted
	 * @param string $template The template name
	 * @param array $keys Keys to replace in the template
	 * @return string
	 */
	public static function format($template, $keys = null) {
		$data = file_get_contents(Config::get('TEMPLATE_PATH') . DIRECTORY_SEPARATOR . $template . self::TPL_EXT);

		// Recherche des clés de langue
		preg_match_all("|#\{([^\}]*)}|", $data,	$lng_matches, PREG_SET_ORDER);
		$replace = array();
		foreach($lng_matches as $match) {
			$replace[$match[0]] = I18n::getInstance()->getText(explode(".", $match[1]));
		}

		// Remplacement des clés (en une passe : les valeurs ne sont jamais réinterprétées)
		foreach((array) $keys as $key => $value) {
			$replace['${' . $key . '}'] = (string) $value;
		}
		if($replace) {
			$data = strtr($data, $replace);
		}

		return $data;
	}

}