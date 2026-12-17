<?php
/**
 * Turns a video file name into TMDb queries and picks the result when there is little doubt.
 */
class TitleMatcher {

	/** Bump to search again for every movie that has no data yet */
	const VERSION = 1;

	/**
	 * @return array title (string), year (int or null), queries (string[], best first)
	 */
	public static function parse($filename) {
		$name = preg_replace('#\.(avi|mkv|mpg|mov|divx|mp4)$#i', '', $filename);
		// saga numbering in front: "03.05 - ", "1 - ", "3.Indiana..."
		$name = preg_replace('#^\s*(\d{1,2}(\.\d{1,2})?\s*-\s+|\d\.(?=\p{L}))#u', '', $name);
		$name = str_replace(array('_', '.'), ' ', $name);

		$year = preg_match('#\(\s*((?:19|20)\d\d)\s*\)#', $name, $m) ? (int) $m[1] : null;
		$name = preg_replace('#\[[^\]]*\]|\([^)]*\)#', ' ', $name);

		// a year that is not the first word ("1917", "2001 ..."): the last one wins, what follows is noise
		if(preg_match_all('#(?<=\s)(?:19|20)\d\d(?!\d)#', $name, $m, PREG_OFFSET_CAPTURE)) {
			$last = end($m[0]);
			$year = $year ?? (int) $last[0];
			$name = substr($name, 0, $last[1]);
		}

		// release tags; the ones that are also ordinary words only count when written like a tag
		$name = preg_replace('#\s(?:(?i:720p|1080p|2160p|4k|4klight|hdlight|blu ?ray|brrip|bdrip|dvdrip|hdrip|webrip|web-dl|hdtv|xvid|divx|x26[45]|h26[45]|hevc|e?ac3|dts|vostfr|truefrench|vf[fqi2]|cd ?\d|dvd ?\d|version longue|sp[ée]cial [ée]dition|remastered|extended|patrfa)|FRENCH|MULTI|MULTi|Multi|CUSTOM|REPACK)(?![\p{L}\d]).*$#u', '', $name . ' ');
		$title = trim(preg_replace('#\s+#', ' ', $name), " -]");

		$queries = array($title);
		// "Die Hard 1 - Piege De Cristal", "X-Men - 4 Origins Wolverine": saga number, then maybe the real title
		if(preg_match('#^(.*?) (\d|[IV]{1,4}) - (.+)$#u', $title, $m)) {
			array_push($queries, $m[1] . ' ' . $m[3], $m[3]);
		} else if(preg_match('#^(.*?) - \d (.+)$#u', $title, $m)) {
			array_push($queries, $m[1] . ' ' . $m[2]);
		}
		// "Star Wars Episode IV Un Nouvel Espoir"
		if(preg_match('#episode [ivx]+ (.+)$#i', $title, $m)) {
			$queries[] = $m[1];
		}
		// "Bad Boys 1", "X-Men - 1"
		if(preg_match('#^(.*?)[ -]+(1|I)$#', $title, $m)) {
			$queries[] = $m[1];
		}
		// "Blues Brothers 2000": the number belongs to the title
		if($year && false !== strpos($filename, (string) $year)) {
			$queries[] = $title . ' ' . $year;
		}
		$queries = array_map(function($q) { return trim(str_replace(' - ', ' ', $q)); }, $queries);

		return array('title' => $queries[0], 'year' => $year, 'queries' => array_values(array_unique(array_filter($queries, 'strlen'))));
	}

	/** Comparable form of a title: no case, accents, punctuation or roman numerals */
	public static function normalize($title) {
		$title = strtr((string) $title, array('À'=>'a','Â'=>'a','É'=>'e','È'=>'e','Ê'=>'e','Î'=>'i','Ô'=>'o','Ç'=>'c','à'=>'a','â'=>'a','ä'=>'a','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','î'=>'i','ï'=>'i','ô'=>'o','ö'=>'o','û'=>'u','ù'=>'u','ü'=>'u','ç'=>'c','œ'=>'oe','Œ'=>'oe','’'=>"'"));
		$words = preg_split('#[^a-z0-9]+#', strtolower($title), -1, PREG_SPLIT_NO_EMPTY);
		$romans = array('ii'=>2, 'iii'=>3, 'iv'=>4, 'v'=>5, 'vi'=>6, 'vii'=>7, 'viii'=>8, 'ix'=>9);
		$words = array_map(function($w) use ($romans) { return $romans[$w] ?? $w; }, $words);
		return implode('', array_diff($words, array('and', 'et')));
	}

	/**
	 * @param bool $exact Set to true when the picked title matches exactly
	 * @return int|null id of the only convincing result, null when the user should choose
	 */
	public static function pick($results, $query, $year, &$exact = false) {
		$wanted = self::normalize($query);
		$candidates = array();
		foreach($results as $movie) {
			$similarity = 0;
			$titles = array($movie['title'] ?? '', $movie['original_title'] ?? '');
			// saga films are often filed under their subtitle: "Le retour du roi"
			foreach($titles as $title) {
				if(preg_match('#(?: :|:| -) (.+)$#u', $title, $m)) {
					$titles[] = $m[1];
				}
			}
			foreach($titles as $title) {
				similar_text($wanted, self::normalize($title), $percent);
				$similarity = max($similarity, $percent);
			}
			if($year && abs((int) substr($movie['release_date'] ?? '', 0, 4) - $year) > 1) {
				continue;
			}
			$candidates[] = array('id' => $movie['id'], 'similarity' => $similarity, 'votes' => $movie['vote_count'] ?? 0);
		}

		$matches = array_values(array_filter($candidates, function($c) { return $c['similarity'] >= 99.9; }));
		$exact = (bool) $matches;
		// with the year right, the most voted homonym is the film; without it, it has to stand out
		$pool = $exact ? $matches : array_values(array_filter($candidates, function($c) { return $c['similarity'] >= 70; }));
		if(!$pool) {
			// a translated or longer title: trust TMDb only if it has a single answer for that year
			return $year && 1 === count($candidates) && $candidates[0]['similarity'] >= 40 ? $candidates[0]['id'] : null;
		}
		usort($pool, function($a, $b) { return $b['votes'] <=> $a['votes']; });
		$ratio = $exact ? ($year ? 1 : 3) : 10;
		return 1 === count($pool) || $pool[0]['votes'] >= $ratio * max(1, $pool[1]['votes']) ? $pool[0]['id'] : null;
	}

	/**
	 * Try the queries, with then without the year, until one result is convincing.
	 * @return array|false the TMDb response with "picked" (id or null) and "parser", false on a TMDb error
	 */
	public static function search($tmdb, $filename) {
		$parsed = self::parse($filename);
		$fallback = $likely = null;
		foreach($parsed['queries'] as $query) {
			foreach($parsed['year'] ? array($parsed['year'], null) : array(null) as $year) {
				$search = $tmdb->searchMovie($query, 1, false, $year);
				if(!isset($search['results'])) {
					return false;
				}
				$search['picked'] = self::pick($search['results'], $query, $parsed['year'], $exact);
				$search['parser'] = self::VERSION;
				if($search['picked']) {
					if($exact) {
						return $search;
					}
					$likely = $likely ?? $search;
				}
				if(is_null($fallback) || (!$fallback['results'] && $search['results'])) {
					$fallback = $search;
				}
			}
		}
		return $likely ?? $fallback ?? array('results' => array(), 'picked' => null, 'parser' => self::VERSION);
	}
}
