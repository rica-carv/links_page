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
	exit;
}

define('URL_SEPARATOR', 'X');

class linkclass
{
	private $plugPrefs = array();
	private $link_shortcodes;
	private $link_template = array();
	private $qs = array();

	public function __construct($qs = array())
	{
		$this->plugPrefs       = e107::getPlugConfig('links_page')->getPref();
		$this->link_shortcodes = e107::getScBatch('links_page', true);
		$this->link_template   = e107::getTemplate('links_page', 'links_page');
		$this->qs              = is_array($qs) ? $qs : array();
	}

	public function setQs($qs)
	{
		$this->qs = is_array($qs) ? $qs : array();
	}
/*
	public function ShowNextPrev($from = '0', $number = 20, $total = 0)
	{
		if ($total <= $number || empty($this->plugPrefs['link_nextprev'])) {
			return '';
		}

		$tp   = e107::getParser();
		$base = e107::url('links_page', 'index');

		$segments = '';
		for ($i = 0; $i < 5; $i++) {
			if (isset($this->qs[$i])) {
				$segments .= '.' . $this->qs[$i];
			}
		}

		$parms        = $total . ',' . $number . ',' . $from . ',' . $base . '/[FROM]' . $segments;
		$nextprevHtml = $tp->parseTemplate("{NEXTPREV={$parms}}");

		$this->link_shortcodes->addVars(array('LINK_NEXTPREV' => $nextprevHtml));
		return $tp->parseTemplate($this->link_template['nextprev'], false, $this->link_shortcodes);
	}
*/
	public function setPageTitle()
	{
		$q0   = $this->qs[0] ?? null;
		$q1   = $this->qs[1] ?? null;
		$page = LCLAN_PAGETITLE_1;

		if ((!$q0 && !empty($this->plugPrefs['link_page_categories'])) || ($q0 === 'cat' && !$q1)) {
			$page .= ' / ' . LCLAN_PAGETITLE_2;
		} elseif ((!$q0 && empty($this->plugPrefs['link_page_categories'])) || $q0 === 'all') {
			$page .= ' / ' . LCLAN_PAGETITLE_3;
		} elseif ($q0 === 'cat' && is_numeric($q1)) {
			$catName = e107::getDb()->retrieve('links_page_cat', 'link_category_name', 'link_category_id = ' . (int) $q1);
			$page   .= ' / ' . LCLAN_PAGETITLE_4 . ' / ' . $catName;
		} elseif ($q0 === 'rated') {
			$page .= ' / ' . LCLAN_PAGETITLE_5;
		} elseif ($q0 === 'top') {
			$page .= ' / ' . LCLAN_PAGETITLE_6;
		} elseif ($q0 === 'manage') {
			$page .= ' / ' . LCLAN_PAGETITLE_7;
		} elseif ($q0 === 'comment' && is_numeric($q1)) {
			$page .= ' / ' . LCLAN_PAGETITLE_8;
		} elseif ($q0 === 'submit' && check_class($this->plugPrefs['link_submit_class'])) {
			$page .= ' / ' . LCLAN_PAGETITLE_9;
		}

		if (!defined('e_PAGETITLE')) {
			define('e_PAGETITLE', $page);
		}
	}

	public function parse_link_append($rowl)
	{
		static $jsAdded = false;

		if (!$jsAdded) {
			$trackBaseUrl = e_PLUGIN_ABS . 'links_page/links.php?view.';
			e107::js('footer-inline', "
				document.addEventListener('click', function(e) {
					const link = e.target.closest('a.linkspage_url[data-linkid]');
					if (link && navigator.sendBeacon) {
						navigator.sendBeacon('{$trackBaseUrl}' + link.dataset.linkid);
					}
				});
			");
			$jsAdded = true;
		}

		$openPref       = $this->plugPrefs['link_open_all'] ?? 0;
		$link_open_type = ($openPref == '5') ? ($rowl['link_open'] ?? 0) : $openPref;

		$id  = (int) ($rowl['link_id'] ?? 0);
		$url = htmlspecialchars($rowl['link_url'] ?? '', ENT_QUOTES, 'UTF-8');

		$attrs = in_array((int) $link_open_type, array(2, 3), true)
			? ''
			: " target='_blank' rel='noopener noreferrer'";

		return "<a class='linkspage_url' href='{$url}'{$attrs} data-linkid='{$id}'>";
	}

	public function showLinkSort($mode = '')
	{
		$frm     = e107::getForm();
		$baseurl = e107::url('links_page', 'base');

		$check = '';
		foreach ($this->qs as $segment) {
			if ($segment && substr($segment, 0, 5) === 'order') {
				$check = $segment;
				break;
			}
		}

		$checks = $check ? substr($check, 6) : '';
		$checko = $check ? substr($check, 5, 1) : '';

		$qry = '';
		for ($i = 0; $i < 4; $i++) {
			if (isset($this->qs[$i]) && substr($this->qs[$i], 0, 5) !== 'order') {
				$qry .= ($i === 0 ? '/' : '.') . $this->qs[$i];
			}
		}

		$path = $baseurl . $qry;

		$order_options = ($mode === 'cat')
			? array('heading' => LAN_LINKS_4, 'id' => LCLAN_OPT_41, 'order' => LCLAN_OPT_36)
			: array('heading' => LAN_LINKS_4, 'url' => LAN_LINKS_5, 'order' => LCLAN_OPT_36, 'refer' => LCLAN_OPT_37, 'date' => LCLAN_OPT_53);

		$sort_options = array(
			$path . 'ordera' => LAN_LINKS_8,
			$path . 'orderd' => LAN_LINKS_9
		);

		$sotext  = "<div class='panel panel-default panel-body'>";
		$sotext .= $frm->open('linkorder', 'post', e_REQUEST_URI, 'class=form-inline');
		$sotext .= "<div class='form-group col-md-6'><label for='link_sorter' class='control-label'>" . LAN_LINKS_15 . '</label> ';
		$sotext .= $frm->select('link_sorter', $order_options, $checks);
		$sotext .= "</div><div class='form-group'><label for='link_order' class='control-label'>" . LCLAN_OPT_36 . '</label> ';
		$sotext .= $frm->select('link_order', $sort_options, $path . 'order' . $checko);
		$sotext .= ' ' . $frm->button('submit', LCLAN_ITEM_36, 'button', '', array(
			'other' => "onclick=\"document.location.href=link_order.options[link_order.selectedIndex].value+link_sorter.options[link_sorter.selectedIndex].value;\""
		));
		$sotext .= '</div>' . $frm->close() . '</div>';

		return $sotext;
	}

	private function parseOrder($orderstring, $mode = '')
	{
		$dir   = (substr($orderstring, 5, 1) === 'a') ? 'ASC' : 'DESC';
		$field = substr($orderstring, 6);

		if ($mode === 'cat') {
			$map = array(
				'heading' => 'link_category_name',
				'id'      => 'link_category_id',
				'order'   => 'link_category_order',
			);
			$col       = $map[$field] ?? 'link_category_name';
			$secondary = ($col !== 'link_category_name') ? ', link_category_name ASC' : '';
		} else {
			$map = array(
				'heading' => 'link_name',
				'url'     => 'link_url',
				'refer'   => 'link_refer',
				'date'    => 'link_datestamp',
				'order'   => 'link_order',
			);
			$col       = $map[$field] ?? 'link_order';
			$secondary = ($col !== 'link_name') ? ', link_name ASC' : '';
		}

		return $col . ' ' . $dir . $secondary;
	}

	public function getOrder($mode = '')
	{
		$orderstring = '';
		for ($i = 0; $i < 4; $i++) {
			if (isset($this->qs[$i]) && substr($this->qs[$i], 0, 5) === 'order') {
				$orderstring = $this->qs[$i];
				break;
			}
		}

		if ($mode === 'cat') {
			if ($orderstring === '') {
				$orderstring = 'order' . (($this->plugPrefs['link_cat_order'] ?? 'ASC') === 'ASC' ? 'a' : 'd') . ($this->plugPrefs['link_cat_sort'] ?: 'date');
			}
			return ' ORDER BY ' . $this->parseOrder($orderstring, 'cat');
		}

		$catOrderStr = 'order' . (($this->plugPrefs['link_cat_order'] ?? 'ASC') === 'ASC' ? 'a' : 'd') . ($this->plugPrefs['link_cat_sort'] ?: 'date');
		if ($orderstring === '') {
			$orderstring = 'order' . (($this->plugPrefs['link_order'] ?? 'ASC') === 'ASC' ? 'a' : 'd') . ($this->plugPrefs['link_sort'] ?: 'date');
		}

		return ' ORDER BY ' . $this->parseOrder($catOrderStr, 'cat') . ', ' . $this->parseOrder($orderstring, 'link');
	}

	public function getOrderArray($mode = '')
	{
		$str    = trim(str_ireplace('ORDER BY', '', $this->getOrder($mode)));
		$result = array();

		foreach (explode(',', $str) as $part) {
			$part = trim($part);
			if ($part === '') {
				continue;
			}

			$pieces = preg_split('/\s+/', $part);
			$col    = $pieces[0];
			$dir    = (strtoupper($pieces[1] ?? 'ASC') === 'DESC') ? 'DESC' : 'ASC';

			if (strpos($col, '.') === false) {
				$col = (strpos($col, 'link_category_') === 0 ? 'lc.' : 'l.') . $col;
			}

			$result[$col] = $dir;
		}

		return $result;
	}

	public function verify_link_manage($id)
	{
		$author = e107::getDb()->retrieve('links_page', 'link_author', 'link_id = ' . (int) $id);
		if ($author != USERID) {
			e107::getRedirect()->go(SITEURL);
			exit;
		}
	}

	public function dbLinkCreate($mode = '')
	{
		$tp    = e107::getParser();
		$db    = e107::getDb();
		$mes   = e107::getMessage();
		$cache = e107::getCache();

		$link_name        = $tp->toDB($_POST['link_name'] ?? '');
		$link_url         = $tp->toDB($_POST['link_url'] ?? '');
		$link_description = $tp->toDB($_POST['link_description'] ?? '');
		$link_button      = $tp->toDB($_POST['link_button'] ?? '');

		if (!$link_name || !$link_url || !$link_description) {
			$mes->addWarning(LAN_REQUIRED_BLANK ?? 'Please fill in all required fields.');
			echo $mes->render();
			return;
		}

		if (strpos($link_url, 'http') !== 0) {
			$link_url = 'https://' . $link_url;
		}

		$catId  = (int) ($_POST['cat_id'] ?? 0);
		$isEdit = isset($this->qs[2]) && is_numeric($this->qs[2]) && ($this->qs[1] ?? '') !== 'sn';
		$time   = !empty($_POST['update_datestamp']) ? time() : (!empty($_POST['link_datestamp']) ? (int) $_POST['link_datestamp'] : time());

		$data = array(
			'link_name'        => $link_name,
			'link_url'         => $link_url,
			'link_description' => $link_description,
			'link_button'      => $link_button,
			'link_category'    => $catId,
			'link_open'        => (int) ($_POST['link_open'] ?? ($_POST['linkopentype'] ?? 0)),
			'link_class'       => (int) ($_POST['link_class'] ?? 0),
			'link_datestamp'   => ($mode === 'submit') ? time() : $time,
			'link_author'      => (($this->qs[1] ?? '') === 'manage') ? USERID : (!empty($_POST['link_author']) ? $tp->toDB($_POST['link_author']) : USERID),
			'link_active'      => ($mode === 'submit' || $mode === 'edit') ? 0 : 1,
		);

		// Atualização de registo existente
		if ($isEdit && $mode !== 'submit') {
			$data['WHERE'] = 'link_id = ' . (int) $this->qs[2];
			if ($db->update('links_page', $data)) {
				$msg = ($mode === 'edit') ? (LCLAN_ADMIN_3 . ' ' . LAN_LINKS_29) : LCLAN_ADMIN_3;
				$mes->addSuccess($msg);
				echo $mes->render();
			}
			$cache->clear('sitelinks');
			return;
		}
		if ($mode === 'edit') {
			$mes->addError('Something went wrong. Contact admin.');
			echo $mes->render();
			return;
		}
		// Inserção de novo registo (submit ou criação direta)
		$data['link_order'] = $db->count('links_page', '(*)', 'WHERE link_category = ' . $catId) + 1;
		$data['link_refer'] = 0;
		if ($db->insert('links_page', $data)) {
			$cache->clear('sitelinks');
			if ($mode === 'submit') {
				$mes->addSuccess(LAN_LINKS_29);
				e107::getEvent()->trigger('linksub', array(
					'link_category'    => $catId,
					'link_name'        => $link_name,
					'link_url'         => $link_url,
					'link_description' => $link_description,
					'link_button'      => $link_button,
					'username'         => defined('USERNAME') ? USERNAME : LAN_LINKS_3,
				));
				e107::getRedirect()->go(e107::url('links_page', 'submitted', 'full'));
				exit;
			}
			$mes->addSuccess(LCLAN_ADMIN_2);
			echo $mes->render();
		}
	}
	public function show_link_create()
	{
		$frm = e107::getForm();
		$db  = e107::getDb();
		$row = array(
			'link_id'          => 0,
			'link_category'    => '',
			'link_name'        => '',
			'link_url'         => '',
			'link_description' => '',
			'link_button'      => '',
			'link_open'        => '',
			'link_class'       => '',
			'link_datestamp'   => 0,
			'link_author'      => USERID,
		);
		$q1 = $this->qs[1] ?? '';
		$q2 = $this->qs[2] ?? '';
		if ($q1 === 'edit' && is_numeric($q2) && !isset($_POST['submit'])) {
			$row = $db->retrieve('links_page', '*', 'link_id = ' . (int) $q2) ?: $row;
		} elseif ($q1 === 'sn' && is_numeric($q2)) {
			if ($fetched = $db->retrieve('tmp', '*', 'tmp_time = ' . (int) $q2)) {
				$submitted               = explode('^', $fetched['tmp_info']);
				$row['link_category']    = $submitted[0] ?? '';
				$row['link_name']        = $submitted[1] ?? '';
				$row['link_url']         = $submitted[2] ?? '';
				$row['link_description'] = ($submitted[3] ?? '') . "\n[i]" . LCLAN_ITEM_1 . ' ' . ($submitted[5] ?? '') . '[/i]';
				$row['link_button']      = $submitted[4] ?? '';
			}
		}
		$catlist = array();
		foreach ($db->retrieve('links_page_cat', 'link_category_id, link_category_name', 'ORDER BY link_category_order ASC', true) as $catrow) {
			$catlist[$catrow['link_category_id']] = $catrow['link_category_name'];
		}
		$winoopt = array(
			'0' => LCLAN_ITEM_17,
			'1' => LCLAN_ITEM_18,
			'4' => LCLAN_ITEM_19,
		);
		$fields = array(
			array('cat_id', LCLAN_ITEM_2, $frm->select('cat_id', $catlist, $row['link_category'])),
			array('link_name', LCLAN_ITEM_4, $frm->text('link_name', $row['link_name'], 100, array('required' => 1))),
			array('link_url', LCLAN_ITEM_5, $frm->text('link_url', $row['link_url'], 100, array('required' => 1))),
			array('link_description', LCLAN_ITEM_6, $frm->textarea('link_description', $row['link_description'], 3, 59, array('size' => 'xxlarge', 'required' => 1))),
			array('link_button', LCLAN_ITEM_7, $frm->imagepicker('link_button', $row['link_button'], LCLAN_ITEM_7, 'media=linkspage')),
			array('link_open', LCLAN_ITEM_16, $frm->select('link_open', $winoopt, $row['link_open'])),
			array('link_class', LCLAN_ITEM_20, $frm->userclass('link_class', $row['link_class'], 'dropdown', array('options' => 'public,guest,nobody,member,admin,classes'))),
		);
		$text = "<div style='text-align:center'>" . $frm->open('linkform', 'post', e_REQUEST_URI, array('autocomplete' => 'on', 'class' => 'form-horizontal'));
		foreach ($fields as list($id, $label, $input)) {
			$text .= "<div class='form-group'><label for='{$id}' class='col-sm-2 control-label'>{$label}</label><div class='col-sm-10'>{$input}</div></div>";
		}
		$text .= "<div class='form-group'>";
		if ($q1 === 'edit' && is_numeric($q2)) {
			$text .= $frm->hidden('link_datestamp', $row['link_datestamp']);
			$text .= $frm->hidden('link_id', $row['link_id']);
			$text .= $frm->hidden('link_author', $row['link_author']);
			$text .= $frm->checkbox('update_datestamp', 1, false, array('inline' => true, 'label' => LCLAN_ITEM_21)) . ' ';
			$text .= $frm->button('add_link', '1', 'submit', LCLAN_ITEM_22);
		} else {
			$text .= $frm->button('add_link', '1', 'submit', LCLAN_ITEM_23);
		}
		$text .= '</div>' . $frm->close() . '</div>';
		e107::getRender()->tablerender(LCLAN_PAGETITLE_1, $text);
	}
}
