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
//	private $navShown = false;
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
			$qs = array_values(array_filter(explode('.', e_QUERY), 'strlen'));
			if (isset($qs[0]) && is_numeric($qs[0])) {
				$this->from = array_shift($qs);
			}
			$this->qs = $qs;
		}

		$this->lc = new linkclass($this->qs);
		e107::lan('links_page');
	}

	public function init()
	{
		$this->lc->setPageTitle();

		if (isset($_POST['commentsubmit'])) {
			$commentLinkId = isset($this->qs[1]) ? (int) $this->qs[1] : 0;
			if (!$this->db->retrieve('links_page', 'link_id', 'link_id = ' . $commentLinkId)) {
				e107::redirect();
				exit;
			} elseif (ANON === true || USER === true) {
				$this->cobj->enter_comment(
					$_POST['author_name'],
					$_POST['comment'],
					'links_page',
					$commentLinkId,
					(int) ($_POST['pid'] ?? 0),
					$_POST['subject'] ?? ''
				);
				e107::getCache()->clear("comment.links_page.{$commentLinkId}");
			}
		}

		if (($this->qs[0] ?? '') === 'view' && isset($this->qs[1]) && is_numeric($this->qs[1])) {
			$viewId = (int) $this->qs[1];
			$row    = $this->db->retrieve('links_page', 'link_url', "link_id = {$viewId} AND link_class REGEXP '" . e_CLASS_REGEXP . "'");

			if ($row) {
				$this->db->update('links_page', "link_refer = link_refer + 1 WHERE link_id = {$viewId}");
				e107::getRedirect()->go($row);
				exit;
			}
		}
	}

	public function render()
	{
		$this->handlePostActions();

		$q0 = $this->qs[0] ?? null;
		$q1 = $this->qs[1] ?? null;

		if ($q0 === 's') {
			$this->mes->addSuccess('<b>' . LAN_LINKS_28 . '</b> ' . LAN_LINKS_29);
			echo $this->mes->render();
		}

		$qsorder = ($q0 && substr($q0, 0, 5) === 'order') || ($q1 && substr($q1, 0, 5) === 'order');

		if ((!$q0 || $qsorder) && !empty($this->prefs['link_page_categories'])) {
			$this->displayCategory();
		}

		if ($q0 === 'cat' && (!$q1 || $qsorder)) {
			$this->displayCategory('cat');
		}

		if (((!$q0 || $qsorder) && empty($this->prefs['link_page_categories'])) || $q0 === 'all') {
			$this->displayCategoryLinks();
		}

		if ($q0 === 'cat' && is_numeric($q1)) {
			$this->displayCategoryLinks((int) $q1);
		}

		if ($q0 === 'rated') {
			$this->displayTopRated();
		}

		if ($q0 === 'top') {
			$this->displayTopRefer();
		}

		if ($q0 === 'manage') {
			$this->displayPersonalManager();
		}

		if ($q0 === 'comment' && is_numeric($q1)) {
			$this->displayLinkComment();
		}

		if ($q0 === 'submit') {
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
				return;
			}
		} elseif ($action === 'manage') {
			if (check_class($this->prefs['link_manager_class'])) {
				if (isset($this->qs[2]) && is_numeric($this->qs[2])) {
					$this->lc->verify_link_manage($this->qs[2]);
					$this->lc->dbLinkCreate(!empty($this->prefs['link_directpost']) ? '' : 'edit');
				} else {
					$this->lc->dbLinkCreate(!empty($this->prefs['link_directpost']) ? '' : 'submit');
				}
				return;
			}
		}

		e107::getRedirect()->go(e_REQUEST_URI);
		exit;
	}

	/**
	 * Constrói a query base partilhada por todas as listagens de links (com joins de categoria e contagem de comentários).
	 */
	private function createBaseLinksQuery($withComments = true, $onlyActive = true)
	{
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
		);

		if ($withComments) {
			$qb->selectAggregate('COUNT', 'c.comment_id', 'link_comment');
		}

		$qb->from('links_page', 'l')
			->leftJoin('links_page_cat', 'lc', $qb->expr()->compareColumns('lc.link_category_id', 'l.link_category'));

		if ($withComments) {
			$qb->leftJoin(
				'comments',
				'c',
				$qb->expr()->allOf(
					$qb->expr()->compareColumns('c.comment_item_id', 'l.link_id'),
					$qb->expr()->eq('c.comment_type', 'links_page')
				)
			);
		}

		if ($onlyActive) {
			$qb->where('l.link_active', 1)
				->andWhere($qb->expr()->regexp('l.link_class', e_CLASS_REGEXP))
				->andWhere($qb->expr()->regexp('lc.link_category_class', e_CLASS_REGEXP));
		}

		if ($withComments) {
			$qb->groupBy('l.link_id');
		}

		return $qb;
	}

	/**
	 * Conta links ativos reutilizando os filtros padrão.
	 */
	private function countActiveLinks($catId = 0, $minRefer = 0)
	{
		$qb = $this->db->createQueryBuilder();
		$qb->from('links_page', 'l')
			->where('l.link_active', 1)
			->andWhere($qb->expr()->regexp('l.link_class', e_CLASS_REGEXP));

		if ($catId > 0) {
			$qb->andWhere('l.link_category', (int) $catId);
		}
		if ($minRefer > 0) {
			$qb->andWhere($qb->expr()->gt('l.link_refer', (int) $minRefer));
		}

		return $qb->count();
	}

/*
	public function displayNavigator($mode = '')
	{
		if ($this->navShown) {
			return '';
		}
		$this->navShown = true;

		$text1 = !empty($this->prefs['link_display_navigator']) ? $this->tp->parseTemplate($this->template['navigator'], false, $this->sc) : '';
		$text2 = !empty($this->prefs['link_navigator_allcat']) ? $this->tp->parseTemplate($this->template['categories']['navigator'], false, $this->sc) : '';

		return $text1 . $text2;
	}
*/
	private function displaySortOrder($mode = '')
	{
		if ($this->sortShown) {
			return '';
		}
		$this->sortShown = true;

		$prefKey  = ($mode === 'cat') ? 'link_cat_sortorder' : 'link_sortorder';
		$sortHtml = !empty($this->prefs[$prefKey]) ? $this->lc->showLinkSort($mode) : '';

		$this->sc->addVars(array('LINK_SORTORDER' => $sortHtml));
		return $this->tp->parseTemplate($this->template['sortorder'], false, $this->sc);
	}

	private function renderHeaderElements($mode = '')
	{
		return $this->sc->sc_navigator() . $this->displaySortOrder($mode);
	}

	private function displayTopRated()
	{
		$number  = (int) ($this->prefs['link_nextprev_number'] ?? 20);
		$ratemin = (float) ($this->prefs['link_rating_minimum'] ?? 0);
		$catId   = (isset($this->qs[1]) && is_numeric($this->qs[1])) ? (int) $this->qs[1] : 0;

		$qbCount = $this->db->createQueryBuilder();
		$qbCount->from('rate', 'r')
			->leftJoin('links_page', 'l', $qbCount->expr()->compareColumns('l.link_id', 'r.rate_itemid'))
			->leftJoin('links_page_cat', 'lc', $qbCount->expr()->compareColumns('lc.link_category_id', 'l.link_category'))
			->where('l.link_active', 1)
			->andWhere('r.rate_table', 'links_page')
			->andWhere($qbCount->expr()->regexp('l.link_class', e_CLASS_REGEXP))
			->andWhere($qbCount->expr()->regexp('lc.link_category_class', e_CLASS_REGEXP));

		if ($catId > 0) {
			$qbCount->andWhere('l.link_category', $catId);
		}
		$linktotalrated = $qbCount->count();

		$qb = $this->createBaseLinksQuery(false, true);
		$qb->select('r.rate_id', 'r.rate_rating', 'r.rate_votes')
			->selectRaw('(r.rate_rating / r.rate_votes) AS rate_avg')
			->innerJoin('rate', 'r', $qb->expr()->allOf(
				$qb->expr()->compareColumns('r.rate_itemid', 'l.link_id'),
				$qb->expr()->eq('r.rate_table', 'links_page')
			))
			->orderBy('rate_avg', 'DESC');

		if ($catId > 0) {
			$qb->andWhere('l.link_category', $catId);
		}
		if (!empty($this->prefs['link_nextprev'])) {
			$qb->setFirstResult((int) $this->from)->setMaxResults($number);
		}

		$list = $qb->fetchAll();

		if (empty($list)) {
			$error = $this->tp->simpleParse($this->template['message']['error'], array('ERROR_MESSAGE' => LAN_LINKS_33));
			e107::getRender()->tablerender(LAN_LINKS_11, $this->renderHeaderElements() . $error);
			return;
		}

		$itemsHtml = '';
		$cat       = '';

		foreach ($list as $rowl) {
			if ($rowl['rate_avg'] > $ratemin) {
				$cat                         = $rowl['link_category_name'];
				$rowl['LINK_RATED_APPEND']   = $this->lc->parse_link_append($rowl);
				$rowl['hide_rated_category'] = ($catId > 0);
				$this->sc->setVars($rowl);
				$itemsHtml .= $this->tp->parseTemplate($this->template['rate']['item'], false, $this->sc);
			}
		}
		$caption    = LAN_LINKS_11 . ($catId > 0 ? ' : ' . LAN_LINKS_40 . ' : ' . $cat : '');
		$text       = $this->tp->parseTemplate($this->template['rate']['start'] . $itemsHtml . $this->template['rate']['end'], false, $this->sc);
		$pagination = $this->renderPagination($number, $linktotalrated);
		e107::getRender()->tablerender($caption, $this->sc->sc_navigator() . $text . $pagination);
	}
	private function displayTopRefer()
	{
		$number     = (int) ($this->prefs['link_nextprev_number'] ?? 20);
		$min        = (int) ($this->prefs['link_refer_minimum'] ?? 0);
		$link_total = $this->countActiveLinks(0, $min);
		$qb = $this->createBaseLinksQuery(true, true);
		if ($min > 0) {
			$qb->andWhere($qb->expr()->gt('l.link_refer', $min));
		}
		$qb->orderBy('l.link_refer', 'DESC');
		if (!empty($this->prefs['link_nextprev'])) {
			$qb->setFirstResult((int) $this->from)->setMaxResults($number);
		}
		$list = $qb->fetchAll();
		if (empty($list)) {
			$this->mes->addError(LAN_LINKS_42 . ' - ' . LAN_LINKS_10);
			echo $this->mes->render();
			return;
		}
		$itemsHtml   = '';
		$links_total = 0;
		$allrefer    = 0;
		foreach ($list as $rowl) {
			$links_total++;
			$allrefer           += (int) $rowl['link_refer'];
			$rowl['LINK_APPEND'] = $this->lc->parse_link_append($rowl);
			$this->sc->setVars($rowl);
			$itemsHtml .= $this->tp->parseTemplate($this->template['list']['item'], false, $this->sc);
		}
		$this->sc->addVars(array('links_total' => $links_total, 'allrefer' => $allrefer));
		$text       = $this->tp->parseTemplate($this->template['list']['refer'] . $itemsHtml . $this->template['list']['end'], true, $this->sc);
		$pagination = $this->renderPagination($number, $link_total);
		e107::getRender()->tablerender(LAN_LINKS_10, $this->sc->sc_navigator() . $text . $pagination);
	}
	private function displayPersonalManager()
	{
		if (empty($this->prefs['link_manager']) || !check_class($this->prefs['link_manager_class'])) {
			e107::getRedirect()->go(e107::url('links_page', 'index'));
			exit;
		}
		if (!empty($this->prefs['link_directdelete']) && isset($_POST['delete']) && is_array($_POST['delete'])) {
			$keys = array_keys($_POST['delete']);
			$tmp  = array_pop($keys);
			if (strpos($tmp, '_') !== false) {
				list($delete, $del_id) = explode('_', $tmp, 2);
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
		$qb = $this->createBaseLinksQuery(false, false);
		$qb->where('l.link_author', (string) USERID)
			->orderBy('l.link_name', 'ASC');
		$rows = $qb->fetchAll();
		if (empty($rows)) {
			$text = LAN_LINKS_MANAGER_4;
		} else {
			$itemsHtml = '';
			foreach ($rows as $row) {
				$this->sc->setVars($row);
				$itemsHtml .= $this->tp->parseTemplate($this->template['manage']['item'], false, $this->sc);
			}
			$text = $this->tp->parseTemplate($this->template['manage']['start'] . $itemsHtml . $this->template['manage']['end'], false, $this->sc);
		}
		e107::getRender()->tablerender(LAN_LINKS_35, $this->sc->sc_navigator() . $text);
		$this->lc->show_link_create();
	}
	private function displayLinkComment()
	{
		if (empty($this->prefs['link_comment'])) {
			e107::getRedirect()->go(e107::url('links_page', 'index'));
			exit;
		}
		$linkId = (int) ($this->qs[1] ?? 0);
		$qb     = $this->createBaseLinksQuery(true, true);
		$qb->andWhere('l.link_id', $linkId);
		$rows = $qb->fetchAll();
		$rowl = $rows[0] ?? null;
		if (!$rowl) {
			e107::getRedirect()->go(e107::url('links_page', 'index'));
			exit;
		}
		$rowl['LINK_APPEND']         = $this->lc->parse_link_append($rowl);
		$rowl['link_category_total'] = 1;
		$this->sc->setVars($rowl);
		$text = $this->tp->parseTemplate($this->template['list']['start'] . $this->template['list']['item'] . $this->template['list']['end'], true, $this->sc);
		e107::getRender()->tablerender(LAN_LINKS_36, $this->sc->sc_navigator() . $text);
		$this->cobj->compose_comment('links_page', 'comment', $linkId, 0, $rowl['link_name'], false);
	}
	private function displayLinkSubmit()
	{
		$this->sc->setVars(array());
		$text = $this->tp->parseTemplate($this->template['submit'], false, $this->sc);
		e107::getRender()->tablerender(LAN_LINKS_27, $this->sc->sc_navigator() . $text);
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
		$itemsHtml = '';
		$alllinks  = 0;
		$showEmpty = !empty($this->prefs['link_cat_empty']);
		foreach ($list as $rowl) {
			$rowl['total_links'] = $this->countActiveLinks((int) $rowl['link_category_id']);
			if ($showEmpty || $rowl['total_links'] > 0) {
				$alllinks += $rowl['total_links'];
				$this->sc->setVars($rowl);
				$itemsHtml .= $this->tp->parseTemplate($this->template['categories']['item'], true, $this->sc);
			}
		}
		$this->sc->setVars(array('alllinks' => $alllinks, 'category_total' => $category_total));
		$text    = $this->tp->parseTemplate($this->template['categories']['start'] . $itemsHtml . $this->template['categories']['end'], true, $this->sc);
		$caption = $this->tp->parseTemplate($this->template['categories']['caption'], true, $this->sc);
		e107::getRender()->tablerender($caption, $this->renderHeaderElements('cat') . $text);
	}
	private function displayCategoryLinks($mode = '')
	{
		$catId      = is_numeric($mode) ? (int) $mode : 0;
		$number     = (int) ($this->prefs['link_nextprev_number'] ?? 20);
		$link_total = $this->countActiveLinks($catId);
		$qb = $this->createBaseLinksQuery(true, true);
		if ($catId > 0) {
			$qb->andWhere('l.link_category', $catId);
		}
		foreach ($this->lc->getOrderArray() as $col => $dir) {
			$qb->orderBy($col, $dir);
		}
		if ($catId > 0 && !empty($this->prefs['link_nextprev'])) {
			$qb->setFirstResult((int) $this->from)->setMaxResults($number);
		}
		$list        = $qb->fetchAll();
		$headerHtml  = $this->renderHeaderElements($catId > 0 ? 'cat' : '');
		$pageCaption = $this->template['page_caption'] ?? LCLAN_PAGETITLE_1;
		if (empty($list)) {
			$error = $this->tp->simpleParse($this->template['message']['error'], array('ERROR_MESSAGE' => LAN_LINKS_34));
			e107::getRender()->tablerender($this->tp->parseTemplate($pageCaption, true, $this->sc), $headerHtml . $error);
			return;
		}
		$grouped = array();
		foreach ($list as $rowl) {
			$grouped[$rowl['link_category_id']][] = $rowl;
		}
		$text = '';
		foreach ($grouped as $catLinks) {
			$itemsHtml = '';
			foreach ($catLinks as $rowl) {
				$rowl['LINK_APPEND'] = $this->lc->parse_link_append($rowl);
				$this->sc->setVars($rowl);
				$itemsHtml .= $this->tp->parseTemplate($this->template['list']['item'], true, $this->sc);
			}
			$firstRow = $catLinks[0];
			$firstRow['link_category_total'] = $catId > 0 ? $link_total : count($catLinks);
			$this->sc->setVars($firstRow);
			$catCaption = $this->tp->parseTemplate($this->template['list']['caption'], true, $this->sc);
			$boxContent = $this->tp->parseTemplate($this->template['list']['start'] . $itemsHtml . $this->template['list']['end'], true, $this->sc);
			if ($catId > 0) {
				$pageCaption = $catCaption;
				$text       .= $boxContent . $this->renderPagination($number, $link_total);
			} else {
				$text .= e107::getRender()->tablerender($catCaption, $boxContent, 'links_page', true) . '<br>';
			}
		}
		if ($catId === 0) {
			$pageCaption = $this->tp->parseTemplate($pageCaption, true, $this->sc);
		}
		e107::getRender()->tablerender($pageCaption, $headerHtml . $text);
	}

	private function renderPagination($number, $total)
	{
		if ($total <= $number || empty($this->prefs['link_nextprev']))
		{
			return '';
		}

		$base     = e107::url('links_page', 'index');
		$segments = '';
		for ($i = 0; $i < 5; $i++)
		{
			if (isset($this->qs[$i]))
			{
				$segments .= '.' . $this->qs[$i];
			}
		}

		$url   = urlencode($base . '/[FROM]' . $segments);	
		$parms = "tmpl_prefix=default"."&total={$total}&amount={$number}&current={$this->from}&url={$url}";

		return $this->tp->parseTemplate("{NEXTPREV={$parms}}");
	}

}
$linksFront = new links_page_front();
$linksFront->init();
require_once(HEADERF);
$linksFront->render();
require_once(FOOTERF);
