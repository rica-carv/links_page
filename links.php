<?php
/*
+ ----------------------------------------------------------------------------+
|     e107 website system
|
|     Copyright (C) 2001-2002 Steve Dunstan (jalist@e107.org)
|     Copyright (C) 2008-2026 e107 Inc (e107.org)
|
|     Released under the terms and conditions of the
|     GNU General Public License (http://gnu.org).
+----------------------------------------------------------------------------+
*/

if (!defined('e107_INIT'))
{
	require_once('../../class2.php');
}

if (!e107::isInstalled('links_page'))
{
	e107::redirect();
	exit;
}

define('NAVIGATION_ACTIVE', 'links_page');

$link_shortcodes = e107::getScBatch('links_page', true);
$link_shortcodes->wrapper('links_page');

require_once(e_PLUGIN . 'links_page/includes/link_defines.php');
require_once(e_PLUGIN . 'links_page/includes/link_class.php');

$db             = e107::getDb();
$mes            = e107::getMessage();
$cobj           = e107::getComment();
$tp             = e107::getParser();
$linkspage_pref = e107::getPlugConfig('links_page')->getPref();

$from = '0';
$qs   = array();

if (e_QUERY)
{
	$qs = explode('.', e_QUERY);
	$qs = array_values(array_filter($qs, 'strlen'));

	if (isset($qs[0]) && is_numeric($qs[0]))
	{
		$from = array_shift($qs);
	}
}

$lc = new linkclass($qs);

e107::lan('links_page');
$lc->setPageTitle();

// Submit comment
if (isset($_POST['commentsubmit']))
{
	$commentLinkId = isset($qs[1]) ? (int) $qs[1] : 0;
	$validId       = $db->retrieve('links_page', 'link_id', 'link_id = ' . $commentLinkId);

	if (!$validId)
	{
		e107::redirect();
		exit;
	}
	elseif (ANON === true || USER === true)
	{
		$pid     = (int) ($_POST['pid'] ?? 0);
		$subject = $_POST['subject'] ?? '';
		$cobj->enter_comment($_POST['author_name'], $_POST['comment'], 'links_page', $commentLinkId, $pid, $subject);
		e107::getCache()->clear("comment.links_page.{$commentLinkId}");
	}
}

// Update refer
if (isset($qs[0]) && $qs[0] === 'view' && isset($qs[1]) && is_numeric($qs[1]))
{
	$viewId = (int) $qs[1];
	$row    = $db->retrieve('links_page', '*', "link_id = {$viewId} AND link_class REGEXP '" . e_CLASS_REGEXP . "'");

	if ($row)
	{
		$db->update('links_page', "link_refer = link_refer + 1 WHERE link_id = {$viewId}");
		e107::getRedirect()->go($row['link_url']);
		exit;
	}
}

require_once(HEADERF);

// Submit / Manage link
if (isset($_POST['add_link']))
{
	if (isset($qs[0]) && $qs[0] === 'submit')
	{
		if (check_class($linkspage_pref['link_submit_class']))
		{
			if (!empty($linkspage_pref['link_submit_directpost']))
			{
				$lc->dbLinkCreate();
			}
			else
			{
				$lc->dbLinkCreate('submit');
			}
		}
		else
		{
			e107::getRedirect()->go(e_REQUEST_URI);
			exit;
		}
	}
	elseif (isset($qs[0]) && $qs[0] === 'manage')
	{
		if (check_class($linkspage_pref['link_manager_class']))
		{
			if (isset($qs[2]) && is_numeric($qs[2]))
			{
				// Edit
				$lc->verify_link_manage($qs[2]);
				if (!empty($linkspage_pref['link_directpost']))
				{
					$lc->dbLinkCreate();
				}
				else
				{
					$lc->dbLinkCreate('edit');
				}
			}
			else
			{
				// Create
				if (!empty($linkspage_pref['link_directpost']))
				{
					$lc->dbLinkCreate();
				}
				else
				{
					$lc->dbLinkCreate('submit');
				}
			}
		}
		else
		{
			e107::getRedirect()->go(e_REQUEST_URI);
			exit;
		}
	}
}

// Message submitted link
if (isset($qs[0]) && $qs[0] === 's')
{
	$mes->addSuccess('<b>' . LAN_LINKS_28 . '</b> ' . LAN_LINKS_29);
	echo $mes->render();
}

$qsorder = (isset($qs[0]) && substr($qs[0], 0, 5) === 'order');

// Frontpage separated to categories
if ((!isset($qs[0]) || $qsorder) && !empty($linkspage_pref['link_page_categories']))
{
	displayCategory($lc, $qs, $from);
}

if (isset($qs[1]) && substr($qs[1], 0, 5) === 'order')
{
	$qsorder = true;
}

if (isset($qs[0]) && $qs[0] === 'cat' && (!isset($qs[1]) || $qsorder))
{
	displayCategory($lc, $qs, $from, 'cat');
}

// Show all links in all categories or Frontpage without categories
if (((!isset($qs[0]) || $qsorder) && empty($linkspage_pref['link_page_categories'])) || (isset($qs[0]) && $qs[0] === 'all'))
{
	displayCategoryLinks($lc, $qs, $from);
}

// Show all links in one category
if (isset($qs[0]) && $qs[0] === 'cat' && isset($qs[1]) && is_numeric($qs[1]))
{
	displayCategoryLinks($lc, $qs, $from, (int) $qs[1]);
}

// View top rated
if (isset($qs[0]) && $qs[0] === 'rated')
{
	displayTopRated($lc, $qs, $from);
}

// View top refer
if (isset($qs[0]) && $qs[0] === 'top')
{
	displayTopRefer($lc, $qs, $from);
}

// Personal link managers
if (isset($qs[0]) && $qs[0] === 'manage')
{
	displayPersonalManager($lc, $qs);
}

// Comments on links
if (isset($qs[0]) && $qs[0] === 'comment' && isset($qs[1]) && is_numeric($qs[1]))
{
	displayLinkComment($lc, $qs);
}

// Submit link
if (isset($qs[0]) && $qs[0] === 'submit')
{
	if (check_class($linkspage_pref['link_submit_class']))
	{
		displayLinkSubmit();
	}
	else
	{
		$mes->addError(LAN_LINKS_50);
		echo $mes->render();
	}
}

function displayTopRated($lc, $qs, $from)
{
	$db             = e107::getDb();
	$template       = e107::getTemplate('links_page', 'links_page');
	$tp             = e107::getParser();
	$linkspage_pref = e107::getPlugConfig('links_page')->getPref();
	$sc             = e107::getScBatch('links_page', true);

	$number  = (int) ($linkspage_pref['link_nextprev_number'] ?? 20);
	$ratemin = (float) ($linkspage_pref['link_rating_minimum'] ?? 0);

	// 1. Contagem total
	$qbCount = $db->createQueryBuilder();
	$qbCount->from('rate', 'r')
		->leftJoin('links_page', 'l', $qbCount->expr()->compareColumns('l.link_id', 'r.rate_itemid'))
		->leftJoin('links_page_cat', 'lc', $qbCount->expr()->compareColumns('lc.link_category_id', 'l.link_category'))
		->where('l.link_active', 1)
		->andWhere('r.rate_table', 'links_page')
		->andWhere($qbCount->expr()->regexp('l.link_class', e_CLASS_REGEXP))
		->andWhere($qbCount->expr()->regexp('lc.link_category_class', e_CLASS_REGEXP));

	if (isset($qs[1]) && is_numeric($qs[1]))
	{
		$qbCount->andWhere('l.link_category', (int) $qs[1]);
	}

	$linktotalrated = $qbCount->count();

	// 2. Query principal
	$qb = $db->createQueryBuilder();
	$qb->select(
			'l.link_id',
			'l.link_name',
			'l.link_url',
			'l.link_description',
			'l.link_button',
			'l.link_category',
			'l.link_order',
			'l.link_refer',
			'l.link_open',
			'l.link_class',
			'l.link_datestamp',
			'l.link_author',
			'l.link_active',
			'r.rate_id',
			'r.rate_rating',
			'r.rate_votes',
			'lc.link_category_id',
			'lc.link_category_name',
			'lc.link_category_sef'
		)
		->selectRaw('(r.rate_rating / r.rate_votes) AS rate_avg')
		->from('rate', 'r')
		->leftJoin('links_page', 'l', $qb->expr()->compareColumns('l.link_id', 'r.rate_itemid'))
		->leftJoin('links_page_cat', 'lc', $qb->expr()->compareColumns('lc.link_category_id', 'l.link_category'))
		->where('l.link_active', 1)
		->andWhere('r.rate_table', 'links_page')
		->andWhere($qb->expr()->regexp('l.link_class', e_CLASS_REGEXP))
		->andWhere($qb->expr()->regexp('lc.link_category_class', e_CLASS_REGEXP));

	if (isset($qs[1]) && is_numeric($qs[1]))
	{
		$qb->andWhere('l.link_category', (int) $qs[1]);
	}

	$qb->orderBy('rate_avg', 'DESC');

	if (!empty($linkspage_pref['link_nextprev']))
	{
		$qb->setFirstResult((int) $from)
			->setMaxResults($number);
	}

	$list = $qb->fetchAll();

	if (empty($list))
	{
		$navigator  = displayNavigator();
		$navigator .= displaySortOrder($lc);
		$error      = $tp->simpleParse($template['message']['error'], array('ERROR_MESSAGE' => LAN_LINKS_33));
		e107::getRender()->tablerender(LAN_LINKS_11, $navigator . $error);
		return;
	}

	$link_rated_table_string = '';
	$cat = '';

	foreach ($list as $rowl)
	{
		if ($rowl['rate_avg'] > $ratemin)
		{
			$cat = $rowl['link_category_name'];
			$rowl['LINK_RATED_APPEND']   = $lc->parse_link_append($rowl);
			$rowl['hide_rated_category'] = isset($qs[1]);

			$sc->setVars($rowl);
			$link_rated_table_string .= $tp->parseTemplate($template['rate']['item'], false, $sc);
		}
	}

	$link_rated_table_start = $tp->parseTemplate($template['rate']['start'], false, $sc);
	$link_rated_table_end   = $tp->parseTemplate($template['rate']['end'], false, $sc);

	$captioncat = isset($qs[1]) ? ' : ' . LAN_LINKS_40 . ' : ' . $cat : '';
	$caption    = LAN_LINKS_11 . $captioncat;
	$text       = $link_rated_table_start . $link_rated_table_string . $link_rated_table_end;

	$navigator  = displayNavigator();
	$pagination = $lc->ShowNextPrev($from, $number, $linktotalrated);
	e107::getRender()->tablerender($caption, $navigator . $text . $pagination);
}

function displayTopRefer($lc, $qs, $from)
{
	$db             = e107::getDb();
	$mes            = e107::getMessage();
	$template       = e107::getTemplate('links_page', 'links_page');
	$tp             = e107::getParser();
	$linkspage_pref = e107::getPlugConfig('links_page')->getPref();
	$sc             = e107::getScBatch('links_page', true);

	$number = (int) ($linkspage_pref['link_nextprev_number'] ?? 20);
	$min    = (int) ($linkspage_pref['link_refer_minimum'] ?? 0);

	// 1. Contagem total
	$qbCount = $db->createQueryBuilder();
	$qbCount->from('links_page', 'l')
		->where('l.link_active', 1)
		->andWhere($qbCount->expr()->regexp('l.link_class', e_CLASS_REGEXP));

	if ($min > 0)
	{
		$qbCount->andWhere($qbCount->expr()->gt('l.link_refer', $min));
	}

	$link_total = $qbCount->count();

	// 2. Query principal
	$qb = $db->createQueryBuilder();
	$qb->select(
			'l.link_id',
			'l.link_name',
			'l.link_url',
			'l.link_description',
			'l.link_button',
			'l.link_category',
			'l.link_order',
			'l.link_refer',
			'l.link_open',
			'l.link_class',
			'l.link_datestamp',
			'l.link_author',
			'l.link_active',
			'lc.link_category_id',
			'lc.link_category_name',
			'lc.link_category_description',
			'lc.link_category_icon',
			'lc.link_category_sef'
		)
		->selectAggregate('COUNT', 'c.comment_id', 'link_comment')
		->from('links_page', 'l')
		->leftJoin('links_page_cat', 'lc', $qb->expr()->compareColumns('lc.link_category_id', 'l.link_category'))
		->leftJoin(
			'comments',
			'c',
			$qb->expr()->allOf(
				$qb->expr()->compareColumns('c.comment_item_id', 'l.link_id'),
				$qb->expr()->eq('c.comment_type', 'links_page')
			)
		)
		->where('l.link_active', 1)
		->andWhere($qb->expr()->regexp('l.link_class', e_CLASS_REGEXP));

	if ($min > 0)
	{
		$qb->andWhere($qb->expr()->gt('l.link_refer', $min));
	}

	$qb->groupBy('l.link_id')
		->orderBy('l.link_refer', 'DESC');

	if (!empty($linkspage_pref['link_nextprev']))
	{
		$qb->setFirstResult((int) $from)
			->setMaxResults($number);
	}

	$list = $qb->fetchAll();

	if (empty($list))
	{
		$mes->addError(LAN_LINKS_42 . ' - ' . LAN_LINKS_10);
		echo $mes->render();
		return;
	}

	$link_top_table_string = '';
	$links_total = 0;
	$allrefer    = 0;

	foreach ($list as $rowl)
	{
		$links_total++;
		$allrefer += (int) $rowl['link_refer'];
		$rowl['LINK_APPEND'] = $lc->parse_link_append($rowl);

		$sc->setVars($rowl);
		$link_top_table_string .= $tp->parseTemplate($template['list']['item'], false, $sc);
	}

	$sc->addVars(array(
		'links_total' => $links_total,
		'allrefer'    => $allrefer,
	));

	$link_top_table_start = $tp->parseTemplate($template['list']['refer'], false, $sc);
	$link_top_table_end   = $tp->parseTemplate($template['list']['end'], false, $sc);

	$text       = $link_top_table_start . $link_top_table_string . $link_top_table_end;
	$navigator  = displayNavigator();
	$pagination = $lc->ShowNextPrev($from, $number, $link_total);

	e107::getRender()->tablerender(LAN_LINKS_10, $navigator . $text . $pagination);
}

function displayPersonalManager($lc, $qs)
{
	$db             = e107::getDb();
	$mes            = e107::getMessage();
	$template       = e107::getTemplate('links_page', 'links_page');
	$tp             = e107::getParser();
	$linkspage_pref = e107::getPlugConfig('links_page')->getPref();
	$sc             = e107::getScBatch('links_page', true);

	if (empty($linkspage_pref['link_manager']) || !check_class($linkspage_pref['link_manager_class']))
	{
		e107::getRedirect()->go(e107::url('links_page', 'index'));
		exit;
	}

	if (!empty($linkspage_pref['link_directdelete']) && isset($_POST['delete']) && is_array($_POST['delete']))
	{
		$keys = array_keys($_POST['delete']);
		$tmp  = array_pop($keys);
		if (strpos($tmp, '_') !== false)
		{
			list($delete, $del_id) = explode('_', $tmp, 2);
			$del_id = (int) $del_id;

			if ($delete === 'main' && $del_id > 0)
			{
				$row = $db->retrieve('links_page', 'link_category, link_order, link_author', 'link_id = ' . $del_id);
				if (!$row || $row['link_author'] != USERID)
				{
					e107::redirect();
					exit;
				}

				$db->update('links_page', 'link_order = link_order - 1 WHERE link_order > ' . (int) $row['link_order'] . ' AND link_category = ' . (int) $row['link_category']);
				if ($db->delete('links_page', 'link_id = ' . $del_id))
				{
					$mes->addSuccess(LCLAN_ADMIN_10 . ' #' . $del_id . ' ' . LCLAN_ADMIN_11);
					echo $mes->render();
				}
			}
		}
	}

	$qb = $db->createQueryBuilder();
	$qb->select(
			'l.link_id',
			'l.link_name',
			'l.link_url',
			'l.link_description',
			'l.link_button',
			'l.link_category',
			'l.link_order',
			'l.link_refer',
			'l.link_open',
			'l.link_class',
			'l.link_datestamp',
			'l.link_author',
			'l.link_active',
			'lc.link_category_id',
			'lc.link_category_name',
			'lc.link_category_sef'
		)
		->from('links_page', 'l')
		->leftJoin('links_page_cat', 'lc', $qb->expr()->compareColumns('lc.link_category_id', 'l.link_category'))
		->where('l.link_author', (string) USERID)
		->orderBy('l.link_name', 'ASC');

	$rows = $qb->fetchAll();
	if (empty($rows))
	{
		$text = LAN_LINKS_MANAGER_4;
	}
	else
	{
		$link_table_manage       = '';
		$link_table_manage_start = $tp->parseTemplate($template['manage']['start'], false, $sc);

		foreach ($rows as $row)
		{
			$sc->setVars($row);
			$link_table_manage .= $tp->parseTemplate($template['manage']['item'], false, $sc);
		}

		$link_table_manage_end = $tp->parseTemplate($template['manage']['end'], false, $sc);
		$text = $link_table_manage_start . $link_table_manage . $link_table_manage_end;
	}

	$navigator = displayNavigator();
	e107::getRender()->tablerender(LAN_LINKS_35, $navigator . $text);

	$lc->show_link_create();
}

function displayLinkComment($lc, $qs)
{
	$db             = e107::getDb();
	$cobj           = e107::getComment();
	$template       = e107::getTemplate('links_page', 'links_page');
	$tp             = e107::getParser();
	$linkspage_pref = e107::getPlugConfig('links_page')->getPref();
	$sc             = e107::getScBatch('links_page', true);

	if (empty($linkspage_pref['link_comment']))
	{
		e107::getRedirect()->go(e107::url('links_page', 'index'));
		exit;
	}

	$linkId = (int) ($qs[1] ?? 0);
	$qb     = $db->createQueryBuilder();
	$qb->select(
'l.link_id',
'l.link_name',
'l.link_url',
'l.link_description',
'l.link_button',
'l.link_category',
'l.link_order',
'l.link_refer',
'l.link_open',
'l.link_class',
'l.link_datestamp',
'l.link_author',
'l.link_active',
'lc.link_category_id',
'lc.link_category_name',
'lc.link_category_description',
'lc.link_category_icon',
'lc.link_category_sef'
)
->selectAggregate('COUNT', 'c.comment_id', 'link_comment')
->from('links_page', 'l')
->leftJoin('links_page_cat', 'lc', $qb->expr()->compareColumns('lc.link_category_id', 'l.link_category'))
->leftJoin(
'comments',
'c',
$qb->expr()->allOf(
$qb->expr()->compareColumns('c.comment_item_id', 'l.link_id'),
$qb->expr()->eq('c.comment_type', 'links_page')
)
)
->where('l.link_active', 1)
->andWhere('l.link_id', $linkId)
->andWhere($qb->expr()->regexp('lc.link_category_class', e_CLASS_REGEXP))
->andWhere($qb->expr()->regexp('l.link_class', e_CLASS_REGEXP))
->groupBy('l.link_id');
$rows = $qb->fetchAll();
$rowl = $rows[0] ?? null;
if (!$rowl)
{
e107::getRedirect()->go(e107::url('links_page', 'index'));
exit;
}
$rowl['LINK_APPEND']         = $lc->parse_link_append($rowl);
$rowl['link_category_total'] = 1;
$subject                     = $rowl['link_name'];
$sc->setVars($rowl);
$text  = $tp->parseTemplate($template['list']['start'], true, $sc);
$text .= $tp->parseTemplate($template['list']['item'], true, $sc);
$text .= $tp->parseTemplate($template['list']['end'], false, $sc);
$navigator = displayNavigator();
e107::getRender()->tablerender(LAN_LINKS_36, $navigator . $text);
$cobj->compose_comment('links_page', 'comment', $linkId, 0, $subject, false);
}
function displayLinkSubmit()
{
$tp       = e107::getParser();
$template = e107::getTemplate('links_page', 'links_page');
$sc       = e107::getScBatch('links_page', true);
$sc->setVars(array());
$text      = $tp->parseTemplate($template['submit'], false, $sc);
$navigator = displayNavigator();
e107::getRender()->tablerender(LAN_LINKS_27, $navigator . $text);
}
function displayCategory($lc, $qs, $from, $mode = '')
{
$mes            = e107::getMessage();
$db             = e107::getDb();
$tp             = e107::getParser();
$template       = e107::getTemplate('links_page', 'links_page');
$linkspage_pref = e107::getPlugConfig('links_page')->getPref();
$sc             = e107::getScBatch('links_page', true);
$qb = $db->createQueryBuilder();
$qb->select(
'lc.link_category_id',
'lc.link_category_name',
'lc.link_category_description',
'lc.link_category_icon',
'lc.link_category_order',
'lc.link_category_class',
'lc.link_category_datestamp',
'lc.link_category_sef'
)
->from('links_page_cat', 'lc')
->where($qb->expr()->regexp('lc.link_category_class', e_CLASS_REGEXP));
foreach ($lc->getOrderArray('cat') as $col => $dir)
{
$qb->orderBy($col, $dir);
}
$list           = $qb->fetchAll();
$category_total = count($list);
if ($category_total === 0)
{
$mes->addError(LCLAN_ITEM_3 . ' - ' . LAN_LINKS_30);
echo $mes->render();
return;
}
$link_main_table_string = '';
$alllinks               = 0;
foreach ($list as $rowl)
{
$qbCatCount = $db->createQueryBuilder();
$rowl['total_links'] = $qbCatCount->from('links_page', 'l')
->where('l.link_category', (int) $rowl['link_category_id'])
->andWhere('l.link_active', 1)
->andWhere($qbCatCount->expr()->regexp('l.link_class', e_CLASS_REGEXP))
->count();
$showEmpty = !empty($linkspage_pref['link_cat_empty']);
if ($showEmpty || $rowl['total_links'] > 0)
{
$alllinks += $rowl['total_links'];
$sc->setVars($rowl);
$link_main_table_string .= $tp->parseTemplate($template['categories']['item'], true, $sc);
}
}
$sc->setVars(array(
'alllinks'       => $alllinks,
'category_total' => $category_total,
));
$link_main_table_start = $tp->parseTemplate($template['categories']['start'], true, $sc);
$link_main_table_end   = $tp->parseTemplate($template['categories']['end'], true, $sc);
$text                  = $link_main_table_start . $link_main_table_string . $link_main_table_end;
$navigator  = displayNavigator('cat');
$navigator .= displaySortOrder($lc, 'cat');
$caption    = $tp->parseTemplate($template['categories']['caption'], true, $sc);
e107::getRender()->tablerender($caption, $navigator . $text);
}
function displayNavigator($mode = '')
{
static $hasBeenShown = false;
if ($hasBeenShown)
{
return '';
}
$hasBeenShown = true;
$tp       = e107::getParser();
$template = e107::getTemplate('links_page', 'links_page');
$sc       = e107::getScBatch('links_page', true);
$text1 = '';
$text2 = '';
if (e107::pref('links_page', 'link_display_navigator'))
{
$text1 = $tp->parseTemplate($template['navigator'], false, $sc);
}
if (e107::pref('links_page', 'link_navigator_allcat'))
{
$text2 = $tp->parseTemplate($template['categories']['navigator'], false, $sc);
}
return $text1 . $text2;
}
function displaySortOrder($lc, $mode = '')
{
static $hasBeenShown = false;
if ($hasBeenShown)
{
return '';
}
$hasBeenShown = true;
$tp       = e107::getParser();
$template = e107::getTemplate('links_page', 'links_page');
$sc       = e107::getScBatch('links_page', true);
$sortHtml = '';
if ($mode === 'cat')
{
if (e107::pref('links_page', 'link_cat_sortorder'))
{
$sortHtml = $lc->showLinkSort('cat');
}
}
else
{
if (e107::pref('links_page', 'link_sortorder'))
{
$sortHtml = $lc->showLinkSort();
}
}
$sc->addVars(array('LINK_SORTORDER' => $sortHtml));
return $tp->parseTemplate($template['sortorder'], false, $sc);
}
function displayCategoryLinks($lc, $qs, $from, $mode = '')
{
	$db             = e107::getDb();
	$tp             = e107::getParser();
	$template       = e107::getTemplate('links_page', 'links_page');
	$linkspage_pref = e107::getPlugConfig('links_page')->getPref();
	$sc             = e107::getScBatch('links_page', true);

	$order  = $lc->getOrder();
	$number = (int) ($linkspage_pref['link_nextprev_number'] ?? 20);

	// 1. Contagem total via QueryBuilder
	$qbCount = $db->createQueryBuilder();
	$qbCount->from('links_page', 'l')
		->where('l.link_active', 1)
		->andWhere($qbCount->expr()->regexp('l.link_class', e_CLASS_REGEXP));

	if ($mode)
	{
		$qbCount->andWhere('l.link_category', (int) $mode);
	}

	$link_total = $qbCount->count();

	// 2. Query principal via QueryBuilder (colunas explícitas para o strict mode)
	$qb = $db->createQueryBuilder();
	$qb->select(
			'l.link_id',
			'l.link_name',
			'l.link_url',
			'l.link_description',
			'l.link_button',
			'l.link_category',
			'l.link_order',
			'l.link_refer',
			'l.link_open',
			'l.link_class',
			'l.link_datestamp',
			'l.link_author',
			'l.link_active',
			'lc.link_category_id',
			'lc.link_category_name',
			'lc.link_category_description',
			'lc.link_category_icon',
			'lc.link_category_order',
			'lc.link_category_class',
			'lc.link_category_datestamp',
			'lc.link_category_sef'
		)
		->selectAggregate('COUNT', 'c.comment_id', 'link_comment')
		->from('links_page', 'l')
		->leftJoin(
			'links_page_cat',
			'lc',
			$qb->expr()->compareColumns('lc.link_category_id', 'l.link_category')
		)
		->leftJoin(
			'comments',
			'c',
			$qb->expr()->allOf(
				$qb->expr()->compareColumns('c.comment_item_id', 'l.link_id'),
				$qb->expr()->eq('c.comment_type', 'links_page')
			)
		)
		->where('l.link_active', 1)
		->andWhere($qb->expr()->regexp('l.link_class', e_CLASS_REGEXP))
		->andWhere($qb->expr()->regexp('lc.link_category_class', e_CLASS_REGEXP));

	if ($mode)
	{
		$qb->andWhere('l.link_category', (int) $mode);
	}

	$qb->groupBy('l.link_id');

	foreach ($lc->getOrderArray() as $col => $dir)
	{
		$qb->orderBy($col, $dir);
	}

	if ($mode && !empty($linkspage_pref['link_nextprev']))
	{
		$qb->setFirstResult((int) $from)
			->setMaxResults($number);
	}

	$list = $qb->fetchAll();

	// 3. Renderização
	if (empty($list))
	{
		$navigator  = displayNavigator();
		$navigator .= displaySortOrder($lc);
		$error      = $tp->simpleParse($template['message']['error'], array('ERROR_MESSAGE' => LAN_LINKS_34));
		e107::getRender()->tablerender(LCLAN_PAGETITLE_1, $navigator . $error);
		return;
	}

	if ($mode)
	{
		$link_table_string = '';
		$firstRow          = $list[0];

		foreach ($list as $rowl)
		{
			$rowl['LINK_APPEND'] = $lc->parse_link_append($rowl);
			$sc->setVars($rowl);
			$link_table_string .= $tp->parseTemplate($template['list']['item'], true, $sc);
		}

		$firstRow['link_category_total'] = $link_total;
		$sc->setVars($firstRow);

		$link_table_start = $tp->parseTemplate($template['list']['start'], true, $sc);
		$link_table_end   = $tp->parseTemplate($template['list']['end'], false, $sc);
		$text             = $link_table_start . $link_table_string . $link_table_end;
		$caption          = $tp->parseTemplate($template['list']['caption'], true, $sc);

		$navigator  = displayNavigator('cat');
		$navigator .= displaySortOrder($lc, 'cat');
		$text       = $navigator . $text;

		if (is_numeric($mode))
		{
			$text .= $lc->ShowNextPrev($from, $number, $link_total);
		}

		e107::getRender()->tablerender($caption, $text);
	}
	else
	{
		$arr = array();
		foreach ($list as $rowl)
		{
			$arr[$rowl['link_category_id']][] = $rowl;
		}

		$text               = '';
		$link_table_caption = LCLAN_PAGETITLE_1;

		foreach ($arr as $value)
		{
			$link_table_string = '';
			$firstRow          = $value[0];

			foreach ($value as $rowl)
			{
				$rowl['LINK_APPEND'] = $lc->parse_link_append($rowl);
				$sc->setVars($rowl);
				$link_table_string .= $tp->parseTemplate($template['list']['item'], false, $sc);
			}

			$firstRow['link_category_total'] = count($value);
			$sc->setVars($firstRow);

			$link_table_caption = $tp->parseTemplate($template['list']['caption'], false, $sc);
			$link_table_start   = $tp->parseTemplate($template['list']['start'], true, $sc);
			$link_table_end     = $tp->parseTemplate($template['list']['end'], false, $sc);
			$text              .= $link_table_start . $link_table_string . $link_table_end;
		}

		$navigator  = displayNavigator();
		$navigator .= displaySortOrder($lc);
		e107::getRender()->tablerender($link_table_caption, $navigator . $text);
	}
}

require_once(FOOTERF);