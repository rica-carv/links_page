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

if (!defined('e107_INIT')) {
	require_once('../../class2.php');
}

if (!e107::isInstalled('links_page')) {
	e107::redirect();
	exit;
}

class links_page_front
{
	private $db;
	private $tp;
	private $mes;
	private $cobj;
	private $sc;
	private $lc;
	private $template = array();
	private $prefs = array();
	private $qs = array();
	private $from = '0';
	private $navShown = false;
	private $sortShown = false;

	public function __construct()
	{
		if (!defined('NAVIGATION_ACTIVE')) {
			define('NAVIGATION_ACTIVE', 'links_page');
		}

		require_once(e_PLUGIN . 'links_page/includes/link_defines.php');
		require_once(e_PLUGIN . 'links_page/includes/link_class.php');

		$this->db       = e107::getDb();
		$this->tp       = e107::getParser();
		$this->mes      = e107::getMessage();
		$this->cobj     = e107::getComment();
		$this->prefs    = e107::getPlugConfig('links_page')->getPref();
		$this->template = e107::getTemplate('links_page', 'links_page');
		$this->sc       = e107::getScBatch('links_page', true);
		$this->sc->wrapper('links_page');

		if (e_QUERY) {
			$qs = explode('.', e_QUERY);
			$qs = array_values(array_filter($qs, 'strlen'));

			if (isset($qs[0]) && is_numeric($qs[0])) {
				$this->from = array_shift($qs);
			}
			$this->qs = $qs;
		}

		$this->lc = new linkclass($this->qs);
		e107::lan('links_page');
	}

	/**
	 * Executa ações pré-header (título, submissão de comentários e redirecionamento/contagem de cliques).
	 */
	public function init()
	{
		$this->lc->setPageTitle();

		// Submit comment
		if (isset($_POST['commentsubmit'])) {
			$commentLinkId = isset($this->qs[1]) ? (int) $this->qs[1] : 0;
			$validId       = $this->db->retrieve('links_page', 'link_id', 'link_id = ' . $commentLinkId);

			if (!$validId) {
				e107::redirect();
				exit;
			} elseif (ANON === true || USER === true) {
				$pid     = (int) ($_POST['pid'] ?? 0);
				$subject = $_POST['subject'] ?? '';
				$this->cobj->enter_comment($_POST['author_name'], $_POST['comment'], 'links_page', $commentLinkId, $pid, $subject);
				e107::getCache()->clear("comment.links_page.{$commentLinkId}");
			}
		}

		// Update refer
		if (isset($this->qs[0]) && $this->qs[0] === 'view' && isset($this->qs[1]) && is_numeric($this->qs[1])) {
			$viewId = (int) $this->qs[1];
			$row    = $this->db->retrieve('links_page', '*', "link_id = {$viewId} AND link_class REGEXP '" . e_CLASS_REGEXP . "'");

			if ($row) {
				$this->db->update('links_page', "link_refer = link_refer + 1 WHERE link_id = {$viewId}");
				e107::getRedirect()->go($row['link_url']);
				exit;
			}
		}
	}

	/**
	 * Processa formulários POST e faz o routing da vista frontal.
	 */
	public function render()
	{
		$this->handlePostActions();

		if (isset($this->qs[0]) && $this->qs[0] === 's') {
			$this->mes->addSuccess('<b>' . LAN_LINKS_28 . '</b> ' . LAN_LINKS_29);
			echo $this->mes->render();
		}

		$qsorder = (isset($this->qs[0]) && substr($this->qs[0], 0, 5) === 'order');

		// Frontpage separated to categories
		if ((!isset($this->qs[0]) || $qsorder) && !empty($this->prefs['link_page_categories'])) {
			$this->displayCategory();
		}

		if (isset($this->qs[1]) && substr($this->qs[1], 0, 5) === 'order') {
			$qsorder = true;
		}

		if (isset($this->qs[0]) && $this->qs[0] === 'cat' && (!isset($this->qs[1]) || $qsorder)) {
			$this->displayCategory('cat');
		}

		// Show all links in all categories or Frontpage without categories
		if (((!isset($this->qs[0]) || $qsorder) && empty($this->prefs['link_page_categories'])) || (isset($this->qs[0]) && $this->qs[0] === 'all')) {
			$this->displayCategoryLinks();
		}

		// Show all links in one category
		if (isset($this->qs[0]) && $this->qs[0] === 'cat' && isset($this->qs[1]) && is_numeric($this->qs[1])) {
			$this->displayCategoryLinks((int) $this->qs[1]);
		}

		// View top rated
		if (isset($this->qs[0]) && $this->qs[0] === 'rated') {
			$this->displayTopRated();
		}

		// View top refer
		if (isset($this->qs[0]) && $this->qs[0] === 'top') {
			$this->displayTopRefer();
		}

		// Personal link managers
		if (isset($this->qs[0]) && $this->qs[0] === 'manage') {
			$this->displayPersonalManager();
		}

		// Comments on links
		if (isset($this->qs[0]) && $this->qs[0] === 'comment' && isset($this->qs[1]) && is_numeric($this->qs[1])) {
			$this->displayLinkComment();
		}

		// Submit link
		if (isset($this->qs[0]) && $this->qs[0] === 'submit') {
			if (check_class($this->prefs['link_submit_class'])) {
				$this->displayLinkSubmit();
			} else {
				$this->mes->addError(LAN_LINKS_50);
				echo $this->mes->render();
			}
		}
	}

	private function handlePostActions()
	{
		if (!isset($_POST['add_link'])) {
			return;
		}

		$action = $this->qs[0] ?? '';

		if ($action === 'submit') {
			if (check_class($this->prefs['link_submit_class'])) {
				$this->lc->dbLinkCreate(!empty($this->prefs['link_submit_directpost']) ? '' : 'submit');
			} else {
				e107::getRedirect()->go(e_REQUEST_URI);
				exit;
			}
		} elseif ($action === 'manage') {
			if (check_class($this->prefs['link_manager_class'])) {
				if (isset($this->qs[2]) && is_numeric($this->qs[2])) {
					$this->lc->verify_link_manage($this->qs[2]);
					$this->lc->dbLinkCreate(!empty($this->prefs['link_directpost']) ? '' : 'edit');
				} else {
					$this->lc->dbLinkCreate(!empty($this->prefs['link_directpost']) ? '' : 'submit');
				}
			} else {
				e107::getRedirect()->go(e_REQUEST_URI);
				exit;
			}
		}
	}

	public function displayNavigator($mode = '')
	{
		if ($this->navShown) {
			return '';
		}
		$this->navShown = true;

		$text1 = !empty($this->prefs['link_display_navigator'])
			? $this->tp->parseTemplate($this->template['navigator'], false, $this->sc)
			: '';

		$text2 = !empty($this->prefs['link_navigator_allcat'])
			? $this->tp->parseTemplate($this->template['categories']['navigator'], false, $this->sc)
			: '';

		return $text1 . $text2;
	}

	private function displaySortOrder($mode = '')
	{
		if ($this->sortShown) {
			return '';
		}
		$this->sortShown = true;

		$sortHtml = '';
		if ($mode === 'cat') {
			if (!empty($this->prefs['link_cat_sortorder'])) {
				$sortHtml = $this->lc->showLinkSort('cat');
			}
		} else {
			if (!empty($this->prefs['link_sortorder'])) {
				$sortHtml = $this->lc->showLinkSort();
			}
		}

		$this->sc->addVars(array('LINK_SORTORDER' => $sortHtml));
		return $this->tp->parseTemplate($this->template['sortorder'], false, $this->sc);
	}

	private function displayTopRated()
	{
		$number  = (int) ($this->prefs['link_nextprev_number'] ?? 20);
		$ratemin = (float) ($this->prefs['link_rating_minimum'] ?? 0);

		$qbCount = $this->db->createQueryBuilder();
		$qbCount->from('rate', 'r')
			->leftJoin('links_page', 'l', $qbCount->expr()->compareColumns('l.link_id', 'r.rate_itemid'))
			->leftJoin('links_page_cat', 'lc', $qbCount->expr()->compareColumns('lc.link_category_id', 'l.link_category'))
			->where('l.link_active', 1)
			->andWhere('r.rate_table', 'links_page')
			->andWhere($qbCount->expr()->regexp('l.link_class', e_CLASS_REGEXP))
			->andWhere($qbCount->expr()->regexp('lc.link_category_class', e_CLASS_REGEXP));

		if (isset($this->qs[1]) && is_numeric($this->qs[1])) {
			$qbCount->andWhere('l.link_category', (int) $this->qs[1]);
		}

		$linktotalrated = $qbCount->count();

		$qb = $this->db->createQueryBuilder();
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

		if (isset($this->qs[1]) && is_numeric($this->qs[1])) {
			$qb->andWhere('l.link_category', (int) $this->qs[1]);
		}

		$qb->orderBy('rate_avg', 'DESC');

		if (!empty($this->prefs['link_nextprev'])) {
			$qb->setFirstResult((int) $this->from)
				->setMaxResults($number);
		}

		$list = $qb->fetchAll();

		if (empty($list)) {
			$navigator  = $this->displayNavigator();
			$navigator .= $this->displaySortOrder();
			$error      = $this->tp->simpleParse($this->template['message']['error'], array('ERROR_MESSAGE' => LAN_LINKS_33));
			e107::getRender()->tablerender(LAN_LINKS_11, $navigator . $error);
			return;
		}

		$link_rated_table_string = '';
		$cat = '';

		foreach ($list as $rowl) {
			if ($rowl['rate_avg'] > $ratemin) {
				$cat = $rowl['link_category_name'];
				$rowl['LINK_RATED_APPEND']   = $this->lc->parse_link_append($rowl);
				$rowl['hide_rated_category'] = isset($this->qs[1]);

				$this->sc->setVars($rowl);
				$link_rated_table_string .= $this->tp->parseTemplate($this->template['rate']['item'], false, $this->sc);
			}
		}

		$link_rated_table_start = $this->tp->parseTemplate($this->template['rate']['start'], false, $this->sc);
		$link_rated_table_end   = $this->tp->parseTemplate($this->template['rate']['end'], false, $this->sc);

		$captioncat = isset($this->qs[1]) ? ' : ' . LAN_LINKS_40 . ' : ' . $cat : '';
		$caption    = LAN_LINKS_11 . $captioncat;
		$text       = $link_rated_table_start . $link_rated_table_string . $link_rated_table_end;
		$navigator  = $this->displayNavigator();
		$pagination = $this->lc->ShowNextPrev($this->from, $number, $linktotalrated);
		e107::getRender()->tablerender($caption, $navigator . $text . $pagination);
	}
	private function displayTopRefer()
	{
		$number = (int) ($this->prefs['link_nextprev_number'] ?? 20);
		$min    = (int) ($this->prefs['link_refer_minimum'] ?? 0);
		$qbCount = $this->db->createQueryBuilder();
		$qbCount->from('links_page', 'l')
			->where('l.link_active', 1)
			->andWhere($qbCount->expr()->regexp('l.link_class', e_CLASS_REGEXP));
		if ($min > 0) {
			$qbCount->andWhere($qbCount->expr()->gt('l.link_refer', $min));
		}
		$link_total = $qbCount->count();
		$qb = $this->db->createQueryBuilder();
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
		if ($min > 0) {
			$qb->andWhere($qb->expr()->gt('l.link_refer', $min));
		}
		$qb->groupBy('l.link_id')
			->orderBy('l.link_refer', 'DESC');
		if (!empty($this->prefs['link_nextprev'])) {
			$qb->setFirstResult((int) $this->from)
				->setMaxResults($number);
		}
		$list = $qb->fetchAll();
		if (empty($list)) {
			$this->mes->addError(LAN_LINKS_42 . ' - ' . LAN_LINKS_10);
			echo $this->mes->render();
			return;
		}
		$link_top_table_string = '';
		$links_total = 0;
		$allrefer    = 0;
		foreach ($list as $rowl) {
			$links_total++;
			$allrefer += (int) $rowl['link_refer'];
			$rowl['LINK_APPEND'] = $this->lc->parse_link_append($rowl);
			$this->sc->setVars($rowl);
			$link_top_table_string .= $this->tp->parseTemplate($this->template['list']['item'], false, $this->sc);
		}
		$this->sc->addVars(array(
			'links_total' => $links_total,
			'allrefer'    => $allrefer,
		));
		$link_top_table_start = $this->tp->parseTemplate($this->template['list']['refer'], false, $this->sc);
		$link_top_table_end   = $this->tp->parseTemplate($this->template['list']['end'], false, $this->sc);
		$text       = $link_top_table_start . $link_top_table_string . $link_top_table_end;
		$navigator  = $this->displayNavigator();
		$pagination = $this->lc->ShowNextPrev($this->from, $number, $link_total);
		e107::getRender()->tablerender(LAN_LINKS_10, $navigator . $text . $pagination);
	}
	private function displayPersonalManager()
	{
		if (empty($this->prefs['link_manager']) || !check_class($this->prefs['link_manager_class'])) {
			e107::getRedirect()->go(e107::url('links_page', 'index'));
			exit;
		}
		if (!empty($this->prefs['link_directdelete']) && isset($_POST['delete']) && is_array($POST['delete'])) {
			$keys = array_keys($POST['delete']);
			$tmp  = array_pop($keys);
			if (strpos($tmp, '') !== false) {
				list($delete, $del_id) = explode('', $tmp, 2);
				$del_id = (int) $del_id;
				if ($delete === 'main' && $del_id > 0) {
					$row = $this->db->retrieve('links_page', 'link_category, link_order, link_author', 'link_id = ' . $del_id);
					if (!$row || $row['link_author'] != USERID) {
						e107::redirect();
						exit;
					}
					$this->db->update('links_page', 'link_order = link_order - 1 WHERE link_order > ' . (int) $row['link_order'] . ' AND link_category = ' . (int) $row['link_category']);
					if ($this->db->delete('links_page', 'link_id = ' . $del_id)) {
						$this->mes->addSuccess(LCLAN_ADMIN_10 . ' #' . $del_id . ' ' . LCLAN_ADMIN_11);
						echo $this->mes->render();
					}
				}
			}
		}
		$qb = $this->db->createQueryBuilder();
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
		if (empty($rows)) {
			$text = LAN_LINKS_MANAGER_4;
		} else {
			$link_table_manage       = '';
			$link_table_manage_start = $this->tp->parseTemplate($this->template['manage']['start'], false, $this->sc);
			foreach ($rows as $row) {
				$this->sc->setVars($row);
				$link_table_manage .= $this->tp->parseTemplate($this->template['manage']['item'], false, $this->sc);
			}
			$link_table_manage_end = $this->tp->parseTemplate($this->template['manage']['end'], false, $this->sc);
			$text = $link_table_manage_start . $link_table_manage . $link_table_manage_end;
		}
		$navigator = $this->displayNavigator();
		e107::getRender()->tablerender(LAN_LINKS_35, $navigator . $text);
		$this->lc->show_link_create();
	}
	private function displayLinkComment()
	{
		if (empty($this->prefs['link_comment'])) {
			e107::getRedirect()->go(e107::url('links_page', 'index'));
			exit;
		}
		$linkId = (int) ($this->qs[1] ?? 0);
		$qb     = $this->db->createQueryBuilder();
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
		if (!$rowl) {
			e107::getRedirect()->go(e107::url('links_page', 'index'));
			exit;
		}
		$rowl['LINK_APPEND']         = $this->lc->parse_link_append($rowl);
		$rowl['link_category_total'] = 1;
		$subject                     = $rowl['link_name'];
		$this->sc->setVars($rowl);
		$text  = $this->tp->parseTemplate($this->template['list']['start'], true, $this->sc);
		$text .= $this->tp->parseTemplate($this->template['list']['item'], true, $this->sc);
		$text .= $this->tp->parseTemplate($this->template['list']['end'], false, $this->sc);
		$navigator = $this->displayNavigator();
		e107::getRender()->tablerender(LAN_LINKS_36, $navigator . $text);
		$this->cobj->compose_comment('links_page', 'comment', $linkId, 0, $subject, false);
	}
	private function displayLinkSubmit()
	{
		$this->sc->setVars(array());
		$text      = $this->tp->parseTemplate($this->template['submit'], false, $this->sc);
		$navigator = $this->displayNavigator();
		e107::getRender()->tablerender(LAN_LINKS_27, $navigator . $text);
	}
	private function displayCategory($mode = '')
	{
		$qb = $this->db->createQueryBuilder();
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
		foreach ($this->lc->getOrderArray('cat') as $col => $dir) {
			$qb->orderBy($col, $dir);
		}
		$list           = $qb->fetchAll();
		$category_total = count($list);
		if ($category_total === 0) {
			$this->mes->addError(LCLAN_ITEM_3 . ' - ' . LAN_LINKS_30);
			echo $this->mes->render();
			return;
		}
		$link_main_table_string = '';
		$alllinks               = 0;
		foreach ($list as $rowl) {
			$qbCatCount = $this->db->createQueryBuilder();
			$rowl['total_links'] = $qbCatCount->from('links_page', 'l')
				->where('l.link_category', (int) $rowl['link_category_id'])
				->andWhere('l.link_active', 1)
				->andWhere($qbCatCount->expr()->regexp('l.link_class', e_CLASS_REGEXP))
				->count();
			$showEmpty = !empty($this->prefs['link_cat_empty']);
			if ($showEmpty || $rowl['total_links'] > 0) {
				$alllinks += $rowl['total_links'];
				$this->sc->setVars($rowl);
				$link_main_table_string .= $this->tp->parseTemplate($this->template['categories']['item'], true, $this->sc);
			}
		}
		$this->sc->setVars(array(
			'alllinks'       => $alllinks,
			'category_total' => $category_total,
		));
		$link_main_table_start = $this->tp->parseTemplate($this->template['categories']['start'], true, $this->sc);
		$link_main_table_end   = $this->tp->parseTemplate($this->template['categories']['end'], true, $this->sc);
		$text                  = $link_main_table_start . $link_main_table_string . $link_main_table_end;
		$navigator  = $this->displayNavigator('cat');
		$navigator .= $this->displaySortOrder('cat');
		$caption    = $this->tp->parseTemplate($this->template['categories']['caption'], true, $this->sc);
		e107::getRender()->tablerender($caption, $navigator . $text);
	}
	private function displayCategoryLinks($mode = '')
	{
		$number = (int) ($this->prefs['link_nextprev_number'] ?? 20);
		$qbCount = $this->db->createQueryBuilder();
		$qbCount->from('links_page', 'l')
			->where('l.link_active', 1)
			->andWhere($qbCount->expr()->regexp('l.link_class', e_CLASS_REGEXP));
		if ($mode) {
			$qbCount->andWhere('l.link_category', (int) $mode);
		}
		$link_total = $qbCount->count();
		$qb = $this->db->createQueryBuilder();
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
			->andWhere($qb->expr()->regexp('l.link_class', e_CLASS_REGEXP))
			->andWhere($qb->expr()->regexp('lc.link_category_class', e_CLASS_REGEXP));
		if ($mode) {
			$qb->andWhere('l.link_category', (int) $mode);
		}
		$qb->groupBy('l.link_id');
		foreach ($this->lc->getOrderArray() as $col => $dir) {
			$qb->orderBy($col, $dir);
		}
		if ($mode && !empty($this->prefs['link_nextprev'])) {
			$qb->setFirstResult((int) $this->from)
				->setMaxResults($number);
		}
		$list = $qb->fetchAll();
		if (empty($list)) {
			$navigator  = $this->displayNavigator();
			$navigator .= $this->displaySortOrder();
			$error      = $this->tp->simpleParse($this->template['message']['error'], array('ERROR_MESSAGE' => LAN_LINKS_34));
			e107::getRender()->tablerender(LCLAN_PAGETITLE_1, $navigator . $error);
			return;
		}
		if ($mode) {
			$link_table_string = '';
			$firstRow          = $list[0];
			foreach ($list as $rowl) {
				$rowl['LINK_APPEND'] = $this->lc->parse_link_append($rowl);
				$this->sc->setVars($rowl);
				$link_table_string .= $this->tp->parseTemplate($this->template['list']['item'], true, $this->sc);
			}
			$firstRow['link_category_total'] = $link_total;
			$this->sc->setVars($firstRow);
			$link_table_start = $this->tp->parseTemplate($this->template['list']['start'], true, $this->sc);
			$link_table_end   = $this->tp->parseTemplate($this->template['list']['end'], false, $this->sc);
			$text             = $link_table_start . $link_table_string . $link_table_end;
			$caption          = $this->tp->parseTemplate($this->template['list']['caption'], true, $this->sc);
			$navigator  = $this->displayNavigator('cat');
			$navigator .= $this->displaySortOrder('cat');
			$text       = $navigator . $text;
			if (is_numeric($mode)) {
				$text .= $this->lc->ShowNextPrev($this->from, $number, $link_total);
			}
			e107::getRender()->tablerender($caption, $text);
		} else {
			$arr = array();
			foreach ($list as $rowl) {
				$arr[$rowl['link_category_id']][] = $rowl;
			}
			$text               = '';
			$link_table_caption = LCLAN_PAGETITLE_1;
			foreach ($arr as $value) {
				$link_table_string = '';
				$firstRow          = $value[0];
				foreach ($value as $rowl) {
					$rowl['LINK_APPEND'] = $this->lc->parse_link_append($rowl);
					$this->sc->setVars($rowl);
					$link_table_string .= $this->tp->parseTemplate($this->template['list']['item'], false, $this->sc);
				}
				$firstRow['link_category_total'] = count($value);
				$this->sc->setVars($firstRow);
				$link_table_caption = $this->tp->parseTemplate($this->template['list']['caption'], false, $this->sc);
				$link_table_start   = $this->tp->parseTemplate($this->template['list']['start'], true, $this->sc);
				$link_table_end     = $this->tp->parseTemplate($this->template['list']['end'], false, $this->sc);
				$text              .= $link_table_start . $link_table_string . $link_table_end;
			}
			$navigator  = $this->displayNavigator();
			$navigator .= $this->displaySortOrder();
			e107::getRender()->tablerender($link_table_caption, $navigator . $text);
		}
	}
}
$linksFront = new links_page_front();
$linksFront->init();
require_once(HEADERF);
$linksFront->render();
require_once(FOOTERF);