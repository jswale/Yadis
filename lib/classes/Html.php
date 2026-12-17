<?php
class Html {

	/**
	 * @var Html
	 * @access private
	 */
	private static $_instance = null;

	/**
	 * The html content parts of the page
	 * @var array
	 */
	private $_html = null;

	/**
	 * The gestures links
	 * @var array
	 */
	private $_gestures = null;


	private function __construct() {
		$this->_gestures = array();
		$this->_html = array(
				'content' => array(),
				'info' => array(),
				'error' => array()
		);
	}

	/**
	 * @return Html
	 */
	public static function getInstance() {
		if(is_null(self::$_instance)) {
			self::$_instance = new Html();
		}
		return self::$_instance;
	}

	public function setGesture($direction, $link) {
		$this->_gestures[$direction] = $link;
	}

	public function append($html) {
		array_push($this->_html['content'], $html);
	}

	public function info($html) {
		array_push($this->_html['info'], $html);
	}

	public function error($html) {
		array_push($this->_html['error'], $html);
	}

	public function stop($html) {
		$this->error($html);
		$this->show();
	}

	public function show() {
		// Affichage du header
		$html = $this->getHeader();

		// Affichage de la navigation
		$html .= $this->getNavigation();

		// Affichage des gestures
		$html .= $this->getGestures();

		// Affichage des messages d'alerte
		if(count($this->_html['error']) > 0) {
			$html .= '<div class="errors">';
			$html .= implode('<br/>', $this->_html['error']);
			$html .= '</div>';
		}

		// Affichage des messages d'information
		if(count($this->_html['info']) > 0) {
			$html .= '<div class="infos">';
			$html .= implode('<br/>', $this->_html['info']);
			$html .= '</div>';
		}

		// Affichage du corps de la page
		if(count($this->_html['content']) > 0) {
			$html .= implode('', $this->_html['content']);
		}

		// Affichage du footer
		$html .= $this->getFooter();

		// Fin de l'affichage
		die($html);
	}

	private function getGestures() {
		$params = array();
		foreach(array("RIGHT", "LEFT", "UP", "DOWN") as $gesture) {
			$params[$gesture] = array_key_exists($gesture, $this->_gestures) ? $this->_gestures[$gesture] : "";
		}
		return TplManager::format("gestures", $params);
	}

	private function getHeader() {

		$title = array();
		array_push($title, Config::get('SITE_NAME'));
		if(ActionResolver::getInstance()->getKey(ActionResolver::KEY_MEDIA)) {
			array_push($title, I18n::getInstance()->getText(array("media", ActionResolver::getInstance()->getKey(ActionResolver::KEY_MEDIA))));
		}
		if(ActionResolver::getInstance()->getKey(ActionResolver::KEY_FILE)) {
			$fileInfo = ActionResolver::getInstance()->getKey(ActionResolver::KEY_FILE);
			$infos = pathinfo($fileInfo->getName());
			array_push($title, h($infos["filename"]));
		}

		return TplManager::format("header", array(
				"TITLE" => implode(" :: ", $title),
				"REQUIRE_ONLINE_ACTION_DISPLAY" => Config::getInstance()->isOnline() ? "" : "none"
		));
	}

	private function getFooter() {
		return TplManager::format("footer");
	}


	private function getNavigation() {
		$home = Utils::getUrl(Config::get('INDEX_FILE'));
		$crumbs = array(array(
				"url" => $home,
				"name" => h(Config::get('SITE_NAME')),
				"icon" => '<img src="ressources/img/icon-video.png" alt=""/>'
		));

		// Media type
		$media = ActionResolver::getInstance()->getKey(ActionResolver::KEY_MEDIA);
		if(isset($media)) {
			$crumbs[] = array(
					"url" => Utils::getUrl(Config::get('INDEX_FILE'), array(ActionResolver::ARGS_MEDIA => $media)),
					"name" => h(I18n::getInstance()->getText(array("media", $media)))
			);
		}

		// Media part name
		$pid = ActionResolver::getInstance()->getKey(ActionResolver::KEY_PARAM_PID);
		if(isset($pid)) {
			$name = h(basename(Config::getInstance()->getDataFolder($media, $pid)));
			// a root folder named like its media ("Films") would show twice
			if(strcasecmp($name, $crumbs[count($crumbs) - 1]["name"]) == 0) {
				array_pop($crumbs);
			}
			$crumbs[] = array(
					"url" => Utils::getUrl(Config::get('INDEX_FILE'), array(ActionResolver::ARGS_MEDIA => $media, ActionResolver::ARGS_PATH_ID => $pid)),
					"name" => $name
			);
		}

		// Path
		$folders = explode(DIRECTORY_SEPARATOR, (string) ActionResolver::getInstance()->getKey(ActionResolver::KEY_PATH));
		array_shift($folders);
		array_pop($folders);

		$current = "";
		foreach ($folders as $folder) {
			$current .= DIRECTORY_SEPARATOR . $folder;
			$crumbs[] = array(
					"url" => Utils::getUrl(Config::get('INDEX_FILE'), array_merge(ActionResolver::getInstance()->getUrlArgs(), array(ActionResolver::ARGS_PATH => $current . DIRECTORY_SEPARATOR))),
					"name" => h($folder)
			);
		}

		// File name
		$fileInfo = ActionResolver::getInstance()->getKey(ActionResolver::KEY_FILE);
		if(!is_null($fileInfo)) {
			$crumbs[] = array("name" => h($fileInfo->getName()));
		}

		// Up gesture goes to the parent step
		if(count($crumbs) > 1) {
			$this->setGesture("UP", $crumbs[count($crumbs) - 2]["url"]);
		}

		$items = '';
		foreach($crumbs as $i => $crumb) {
			$label = (isset($crumb["icon"]) ? $crumb["icon"] : '') . '<span>' . $crumb["name"] . '</span>';
			$attrs = ' title="' . $crumb["name"] . '"' . ($i == count($crumbs) - 1 ? ' aria-current="page"' : '');
			$items .= '<li>' . (isset($crumb["url"])
					? '<a href="' . $crumb["url"] . '"' . $attrs . '>' . $label . '</a>'
					: '<b' . $attrs . '>' . $label . '</b>') . '</li>';
		}

		// Buttons on the right
		$actions = '';
		if(is_null($fileInfo)) {
			$actions .= '<a href="' . Utils::getUrl(Config::get('INDEX_FILE'), array(ActionResolver::ARGS_ACTION => ACTION_SHOW_CATEGORIES)) . '" title="Catégories" aria-label="Catégories">'
					. '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z"/></svg></a>';
		}
		$actions .= '<a href="' . Utils::getUrl(Config::get('INDEX_FILE'), array(ActionResolver::ARGS_ACTION => ACTION_CONFIG)) . '" title="Configuration" aria-label="Configuration">'
				. '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h10M18 7h2M4 17h4M12 17h8"/><circle cx="16" cy="7" r="2"/><circle cx="10" cy="17" r="2"/></svg></a>';

		return TplManager::format("navigation", array(
				"ITEMS" => $items,
				"ACTIONS" => $actions
		));
	}

}
