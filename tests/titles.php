<?php
// Run: php tests/titles.php
include __DIR__ . '/../lib/classes/TitleMatcher.php';

$fail = 0;
function same($expected, $actual, $label) {
	global $fail;
	if($expected !== $actual) {
		$fail++;
		echo "FAIL $label: ", var_export($actual, true), "\n";
	}
}

foreach(array(
	'Matrix.1999.TRUEFRENCH.BRRip.x264.AC3-ladavtt.mkv' => array('Matrix', 1999),
	'3.10 To Yuma (2007) [2008].avi' => array('3 10 To Yuma', 2007),
	'3.Indiana.Jones.And.The.Last.Crusade.1989.MULTi.BluRay720p.x264.mkv' => array('Indiana Jones And The Last Crusade', 1989),
	'02.06 - Avengers - Age Of Ultron.mkv' => array('Avengers Age Of Ultron', null),
	'2 - Les deux tours(dvd 1).avi' => array('Les deux tours', null),
	'Iron man - 2007.avi' => array('Iron man', 2007),
	'Les Inconnus CD1 divx.avi' => array('Les Inconnus', null),
	'The French Connection.mkv' => array('The French Connection', null),
	'1917.2019.1080p.mkv' => array('1917', 2019),
	'La Communauté de l\'Anneau 2001 VERSION LONGUE 1080p.mkv' => array('La Communauté de l\'Anneau', 2001),
	'Men in Black (1997) 720p].mkv' => array('Men in Black', 1997),
) as $file => $expected) {
	$p = TitleMatcher::parse($file);
	same($expected, array($p['title'], $p['year']), $file);
}
same(true, in_array('Piege De Cristal', TitleMatcher::parse('Die Hard 1 - Piege De Cristal.avi')['queries']), 'subtitle query');
same(false, in_array('Le Coeur', TitleMatcher::parse('Il etait une fois la vie - 07 - Le Coeur.avi')['queries']), 'no episode subtitle');

$r = function($id, $title, $date, $votes) { return array('id' => $id, 'title' => $title, 'original_title' => $title, 'release_date' => $date, 'vote_count' => $votes); };
same(1, TitleMatcher::pick(array($r(2, 'Matrix Reloaded', '2003-05-01', 9000), $r(1, 'Matrix', '1999-06-01', 25000)), 'Matrix', 1999), 'exact + year');
same(1, TitleMatcher::pick(array($r(1, 'Scarface', '1983-12-01', 11000), $r(2, 'Scarface', '1932-04-01', 800)), 'Scarface', null), 'dominant homonym');
same(null, TitleMatcher::pick(array($r(1, 'Total Recall', '1990-01-01', 7000), $r(2, 'Total Recall', '2012-01-01', 6000)), 'Total Recall', null), 'ambiguous remake');
same(2, TitleMatcher::pick(array($r(2, 'Retour vers le futur II', '1989-11-22', 12000)), 'Retour Vers Le Futur 2', null), 'roman numeral');
same(null, TitleMatcher::pick(array($r(9, 'Something else entirely', '2012-01-01', 5)), 'Lawman', null), 'unrelated');

same(1, TitleMatcher::pick(array($r(2, 'Le retour du roi', '1980-05-01', 700), $r(1, 'Le Seigneur des anneaux : Le retour du roi', '2003-12-01', 24000)), 'Le retour du roi', null), 'saga subtitle');

echo $fail ? "$fail failure(s)\n" : "ok\n";
exit($fail ? 1 : 0);
