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

if (!defined('e107_INIT')) { exit; }

define('URL_SEPARATOR', 'X'); // Used in names of 'inc' and 'dec' fields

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
		$this->qs              = $qs;
	}

	public function setQs($qs)
	{
		$this->qs = is_array($qs) ? $qs : array();
	}

	public function ShowNextPrev($from = '0', $number = 20, $total = 0)
	{
		$tp = e107::getParser();

		if ($total <= $number || empty($this->plugPrefs['link_nextprev']))
		{
			return '';
		}

		$base           = e107::url('links_page', 'index');
		$np_querystring = $base . '/[FROM]'
			. (isset($this->qs[0]) ? '.' . $this->qs[0] : '')
			. (isset($this->qs[1]) ? '.' . $this->qs[1] : '')
			. (isset($this->qs[2]) ? '.' . $this->qs[2] : '')
			. (isset($this->qs[3]) ? '.' . $this->qs[3] : '')
			. (isset($this->qs[4]) ? '.' . $this->qs[4] : '');

		$parms       = $total . ',' . $number . ',' . $from . ',' . $np_querystring;
		$nextprevHtml = $tp->parseTemplate("{NEXTPREV={$parms}}");

		$this->link_shortcodes->addVars(array('LINK_NEXTPREV' => $nextprevHtml));

		return $tp->parseTemplate($this->link_template['nextprev'], false, $this->link_shortcodes);
	}

	public function setPageTitle()
	{
		$db   = e107::getDb();
		$page = LCLAN_PAGETITLE_1;

		// show all categories
		if (!isset($this->qs[0]) && !empty($this->plugPrefs['link_page_categories']))
		{
			$page = LCLAN_PAGETITLE_1 . ' / ' . LCLAN_PAGETITLE_2;
		}
		// show all categories
		if (isset($this->qs[0]) && $this->qs[0] === 'cat' && !isset($this->qs[1]))
		{
			$page = LCLAN_PAGETITLE_1 . ' / ' . LCLAN_PAGETITLE_2;
		}
		// show all links in all categories
		if ((!isset($this->qs[0]) && empty($this->plugPrefs['link_page_categories'])) || (isset($this->qs[0]) && $this->qs[0] === 'all'))
		{
			$page = LCLAN_PAGETITLE_1 . ' / ' . LCLAN_PAGETITLE_3;
		}
		// show all links in one category
		if (isset($this->qs[0]) && $this->qs[0] === 'cat' && isset($this->qs[1]) && is_numeric($this->qs[1]))
		{
			$catName = $db->retrieve('links_page_cat', 'link_category_name', 'link_category_id = ' . (int) $this->qs[1]);
			$page    = LCLAN_PAGETITLE_1 . ' / ' . LCLAN_PAGETITLE_4 . ' / ' . $catName;
		}
		// view top rated
		if (isset($this->qs[0]) && $this->qs[0] === 'rated')
		{
			$page = LCLAN_PAGETITLE_1 . ' / ' . LCLAN_PAGETITLE_5;
		}
		// view top refer
		if (isset($this->qs[0]) && $this->qs[0] === 'top')
		{
			$page = LCLAN_PAGETITLE_1 . ' / ' . LCLAN_PAGETITLE_6;
		}
		// personal link managers
		if (isset($this->qs[0]) && $this->qs[0] === 'manage')
		{
			$page = LCLAN_PAGETITLE_1 . ' / ' . LCLAN_PAGETITLE_7;
		}
		// comments on links
		if (isset($this->qs[0]) && $this->qs[0] === 'comment' && isset($this->qs[1]) && is_numeric($this->qs[1]))
		{
			$page = LCLAN_PAGETITLE_1 . ' / ' . LCLAN_PAGETITLE_8;
		}
		// submit link
		if (isset($this->qs[0]) && $this->qs[0] === 'submit' && check_class($this->plugPrefs['link_submit_class']))
		{
			$page = LCLAN_PAGETITLE_1 . ' / ' . LCLAN_PAGETITLE_9;
		}

		if (!defined('e_PAGETITLE'))
		{
			define('e_PAGETITLE', $page);
		}
	}

	public function parse_link_append($rowl)
	{
		static $jsAdded = false;

		if (!$jsAdded)
		{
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

		if (!empty($this->plugPrefs['link_open_all']) && $this->plugPrefs['link_open_all'] == '5')
		{
			$link_open_type = $rowl['link_open'] ?? 0;
		}
		else
		{
			$link_open_type = $this->plugPrefs['link_open_all'] ?? 0;
		}

		$id  = (int) ($rowl['link_id'] ?? 0);
		$url = htmlspecialchars($rowl['link_url'] ?? '', ENT_QUOTES, 'UTF-8');

		switch ((int) $link_open_type)
		{
			case 2:
			case 3:
				return "<a class='linkspage_url' href='" . $url . "' data-linkid='" . $id . "'>";
			case 1:
			case 4:
			default:
				return "<a class='linkspage_url' href='" . $url . "' target='_blank' rel='noopener noreferrer' data-linkid='" . $id . "'>";
		}
	}

	public function showLinkSort($mode = '')
	{
		$frm     = e107::getForm();
		$baseurl = e107::url('links_page', 'base');

		$check = '';
		if (!empty($this->qs))
		{
			foreach ($this->qs as $segment)
			{
				if ($segment && substr($segment, 0, 5) === 'order')
				{
					$check = $segment;
					break;
				}
			}
		}

		if ($check)
		{
			$checks = substr($check, 6);
			$checko = substr($check, 5, 1);
		}
		else
		{
			$checks = '';
			$checko = '';
		}

		$qry = (isset($this->qs[0]) && substr($this->qs[0], 0, 5) !== 'order' ? '/' . $this->qs[0] : '')
			. (isset($this->qs[1]) && substr($this->qs[1], 0, 5) !== 'order' ? '.' . $this->qs[1] : '')
			. (isset($this->qs[2]) && substr($this->qs[2], 0, 5) !== 'order' ? '.' . $this->qs[2] : '')
			. (isset($this->qs[3]) && substr($this->qs[3], 0, 5) !== 'order' ? '.' . $this->qs[3] : '');

		$path = $baseurl . $qry;

		$order_options_cat = array(
			'heading' => LAN_LINKS_4,
			'id'      => LCLAN_OPT_41,
			'order'   => LCLAN_OPT_36
		);
		$order_options_link = array(
			'heading' => LAN_LINKS_4,
			'url'     => LAN_LINKS_5,
			'order'   => LCLAN_OPT_36,
			'refer'   => LCLAN_OPT_37,
			'date'    => LCLAN_OPT_53
		);
		$sort_options = array(
			$path . 'ordera' => LAN_LINKS_8,
			$path . 'orderd' => LAN_LINKS_9
		);

		$sotext  = "<div class='panel panel-default panel-body'>";
		$sotext .= $frm->open('linkorder', 'post', e_REQUEST_URI, 'class=form-inline');
		$sotext .= "<div class='form-group col-md-6'> <label for='link_sorter' class='control-label'>" . LAN_LINKS_15 . '</label>';

		if ($mode === 'cat')
		{
			$sotext .= $frm->select('link_sorter', $order_options_cat, $checks);
		}
		else
		{
			$sotext .= $frm->select('link_sorter', $order_options_link, $checks);
		}

		$sotext .= "</div><div class='form-group'> <label for='link_order' class='control-label'>" . LCLAN_OPT_36 . '</label>';
		$sotext .= $frm->select('link_order', $sort_options, $path . 'order' . $checko);
		$sotext .= $frm->button('submit', LCLAN_ITEM_36, 'button', '', array(
			'other' => "onclick=\"document.location.href=link_order.options[link_order.selectedIndex].value+link_sorter.options[link_sorter.selectedIndex].value;\""
		));
		$sotext .= '</div> ';
		$sotext .= $frm->close() . '</div>';

		return $sotext;
	}

	public function parseOrderCat($orderstring)
	{
		$field = substr($orderstring, 6);
		if ($field === 'heading')
		{
			$orderby  = 'link_category_name';
			$orderby2 = '';
		}
		elseif ($field === 'id')
		{
			$orderby  = 'link_category_id';
			$orderby2 = ', link_category_name ASC';
		}
		elseif ($field === 'order')
		{
			$orderby  = 'link_category_order';
			$orderby2 = ', link_category_name ASC';
		}
		else
		{
			$orderstring = 'orderdheading';
			$orderby     = 'link_category_name';
			$orderby2    = ', link_category_name ASC';
		}

		return $orderby . ' ' . (substr($orderstring, 5, 1) === 'a' ? 'ASC' : 'DESC') . ' ' . $orderby2;
	}

	public function parseOrderLink($orderstring)
	{
		$field = substr($orderstring, 6);
		if ($field === 'heading')
		{
			$orderby  = 'link_name';
			$orderby2 = '';
		}
		elseif ($field === 'url')
		{
			$orderby  = 'link_url';
			$orderby2 = ', link_name ASC';
		}
		elseif ($field === 'refer')
		{
			$orderby  = 'link_refer';
			$orderby2 = ', link_name ASC';
		}
		elseif ($field === 'date')
		{
			$orderby  = 'link_datestamp';
			$orderby2 = ', link_name ASC';
		}
		elseif ($field === 'order')
		{
			$orderby  = 'link_order';
			$orderby2 = ', link_name ASC';
		}
		else
		{
			$orderstring = 'orderaorder';
			$orderby     = 'link_order';
			$orderby2    = ', link_name ASC';
		}

		return $orderby . ' ' . (substr($orderstring, 5, 1) === 'a' ? 'ASC' : 'DESC') . ' ' . $orderby2;
	}

	public function getOrder($mode = '')
	{
		$orderstring    = '';
		$orderstringcat = null;

		for ($i = 0; $i < 4; $i++)
		{
			if (isset($this->qs[$i]) && substr($this->qs[$i], 0, 5) === 'order')
			{
				$orderstring = $this->qs[$i];
				break;
			}
		}

		if ($orderstring === '')
		{
			if ($mode === 'cat')
			{
				$orderstring = 'order' . (($this->plugPrefs['link_cat_order'] ?? 'ASC') === 'ASC' ? 'a' : 'd') . (!empty($this->plugPrefs['link_cat_sort']) ? $this->plugPrefs['link_cat_sort'] : 'date');
			}
			else
			{
				$orderstringcat = 'order' . (($this->plugPrefs['link_cat_order'] ?? 'ASC') === 'ASC' ? 'a' : 'd') . (!empty($this->plugPrefs['link_cat_sort']) ? $this->plugPrefs['link_cat_sort'] : 'date');
				$orderstring    = 'order' . (($this->plugPrefs['link_order'] ?? 'ASC') === 'ASC' ? 'a' : 'd') . (!empty($this->plugPrefs['link_sort']) ? $this->plugPrefs['link_sort'] : 'date');
			}
		}

		if ($mode === 'cat')
		{
			$str = $this->parseOrderCat($orderstring);
		}
		else
		{
			if ($orderstringcat !== null)
			{
				$str  = $this->parseOrderCat($orderstringcat);
				$str .= ', ' . $this->parseOrderLink($orderstring);
			}
			else
			{
				$str = $this->parseOrderLink($orderstring);
			}
		}

		return ' ORDER BY ' . $str;
	}

    	public function getOrderArray($mode = '')
	{
		$str    = trim(str_ireplace('ORDER BY', '', $this->getOrder($mode)));
		$result = array();

		foreach (explode(',', $str) as $part)
		{
			$part = trim($part);
			if ($part === '')
			{
				continue;
			}

			$pieces = preg_split('/\s+/', $part);
			$col    = $pieces[0];
			$dir    = strtoupper($pieces[1] ?? 'ASC');

			if ($dir !== 'ASC' && $dir !== 'DESC')
			{
				$dir = 'ASC';
			}

			if (strpos($col, '.') === false)
			{
				$col = (strpos($col, 'link_category_') === 0 ? 'lc.' : 'l.') . $col;
			}

			$result[$col] = $dir;
		}

		return $result;
	}


	public function verify_link_manage($id)
	{
$author = e107::getDb()->retrieve('links_page', 'link_author', 'link_id = ' . (int) $id);
if ($author != USERID)
{
e107::getRedirect()->go(SITEURL);
exit;
}
}
// Create/update a link
public function dbLinkCreate($mode = '')
{
$tp    = e107::getParser();
$db    = e107::getDb();
$mes   = e107::getMessage();
$cache = e107::getCache();
$event = e107::getEvent();
$link_name        = $tp->toDB($_POST['link_name'] ?? '');
$link_url         = $tp->toDB($_POST['link_url'] ?? '');
$link_description = $tp->toDB($_POST['link_description'] ?? '');
$link_button      = $tp->toDB($_POST['link_button'] ?? '');
if (!$link_name || !$link_url || !$link_description)
{
$mes->addWarning(LAN_REQUIRED_BLANK ?? 'Please fill in all required fields.');
echo $mes->render();
return;
}
if ($link_url && strpos($link_url, 'http') !== 0)
{
$link_url = 'https://' . $link_url;
}
$catId  = (int) ($_POST['cat_id'] ?? 0);
$link_t = $db->count('links_page', '(*)', 'WHERE link_category = ' . $catId);
$time   = !empty($_POST['update_datestamp']) ? time() : (!empty($_POST['link_datestamp']) ? (int) $_POST['link_datestamp'] : time());
// create link, submit area, not allowed direct post
if ($mode === 'submit')
{
$username = defined('USERNAME') ? USERNAME : LAN_LINKS_3;
$insert   = array(
'link_name'        => $link_name,
'link_url'         => $link_url,
'link_description' => $link_description,
'link_button'      => $link_button,
'link_category'    => $catId,
'link_order'       => $link_t + 1,
'link_refer'       => 0,
'link_open'        => (int) ($_POST['link_open'] ?? ($_POST['linkopentype'] ?? 0)),
'link_class'       => (int) ($_POST['link_class'] ?? 0),
'link_datestamp'   => time(),
'link_author'      => USERID,
'link_active'      => 0,
);
if ($db->insert('links_page', $insert))
{
$mes->addSuccess(LAN_LINKS_29);
}
$edata_ls = array(
'link_category'    => $catId,
'link_name'        => $link_name,
'link_url'         => $link_url,
'link_description' => $link_description,
'link_button'      => $link_button,
'username'         => $username,
);
$event->trigger('linksub', $edata_ls);
$url = e107::url('links_page', 'submitted', 'full');
e107::getRedirect()->go($url);
exit;
}
// edit link, not allowed direct posting
elseif ($mode === 'edit')
{
if (isset($this->qs[2]) && is_numeric($this->qs[2]) && ($this->qs[1] ?? '') !== 'sn')
{
$link_class  = (int) ($_POST['link_class'] ?? 0);
$link_author = (($this->qs[1] ?? '') === 'manage')
? USERID
: (!empty($_POST['link_author']) ? $tp->toDB($_POST['link_author']) : USERID);
$id     = (int) $this->qs[2];
$update = array(
'link_name'        => $link_name,
'link_url'         => $link_url,
'link_description' => $link_description,
'link_button'      => $link_button,
'link_category'    => $catId,
'link_open'        => (int) ($_POST['link_open'] ?? ($_POST['linkopentype'] ?? 0)),
'link_class'       => $link_class,
'link_datestamp'   => $time,
'link_author'      => $link_author,
'link_active'      => 0,
'WHERE'            => 'link_id = ' . $id
);
if ($db->update('links_page', $update))
{
$mes->addSuccess(LCLAN_ADMIN_3 . ' ' . LAN_LINKS_29);
echo $mes->render();
}
$cache->clear('sitelinks');
}
else
{
$mes->addError('Something went wrong. Contact admin.');
echo $mes->render();
}
}
// direct posting allowed
else
{
if (isset($this->qs[2]) && is_numeric($this->qs[2]) && ($this->qs[1] ?? '') !== 'sn')
{
$link_class  = (int) ($_POST['link_class'] ?? 0);
$link_author = (($this->qs[1] ?? '') === 'manage')
? USERID
: (!empty($_POST['link_author']) ? $tp->toDB($_POST['link_author']) : USERID);
$id     = (int) $this->qs[2];
$update = array(
'link_name'        => $link_name,
'link_url'         => $link_url,
'link_description' => $link_description,
'link_button'      => $link_button,
'link_category'    => $catId,
'link_open'        => (int) ($_POST['link_open'] ?? ($_POST['linkopentype'] ?? 0)),
'link_class'       => $link_class,
'link_datestamp'   => $time,
'link_author'      => $link_author,
'link_active'      => 1,
'WHERE'            => 'link_id = ' . $id
);
$cache->clear('sitelinks');
if ($db->update('links_page', $update))
{
$mes->addSuccess(LCLAN_ADMIN_3);
echo $mes->render();
}
}
else
{
$insert = array(
'link_name'        => $link_name,
'link_url'         => $link_url,
'link_description' => $link_description,
'link_button'      => $link_button,
'link_category'    => $catId,
'link_order'       => $link_t + 1,
'link_refer'       => 0,
'link_open'        => (int) ($_POST['link_open'] ?? ($_POST['linkopentype'] ?? 0)),
'link_class'       => (int) ($_POST['link_class'] ?? 0),
'link_datestamp'   => time(),
'link_author'      => USERID,
'link_active'      => 1,
);
if ($db->insert('links_page', $insert))
{
$cache->clear('sitelinks');
$mes->addSuccess(LCLAN_ADMIN_2);
echo $mes->render();
}
}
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
if (isset($this->qs[1]) && $this->qs[1] === 'edit' && isset($this->qs[2]) && !isset($_POST['submit']))
{
$fetched = $db->retrieve('links_page', '*', 'link_id = ' . (int) $this->qs[2]);
if ($fetched)
{
$row = $fetched;
}
}
if (isset($this->qs[1]) && $this->qs[1] === 'sn' && isset($this->qs[2]))
{
$fetched = $db->retrieve('tmp', '*', 'tmp_time = ' . (int) $this->qs[2]);
if ($fetched)
{
$submitted               = explode('^', $fetched['tmp_info']);
$row['link_category']    = $submitted[0] ?? '';
$row['link_name']        = $submitted[1] ?? '';
$row['link_url']         = $submitted[2] ?? '';
$row['link_description'] = ($submitted[3] ?? '') . "\n[i]" . LCLAN_ITEM_1 . ' ' . ($submitted[5] ?? '') . '[/i]';
$row['link_button']      = $submitted[4] ?? '';
}
}
if (isset($_POST['uploadlinkicon']))
{
$row['link_category']    = $_POST['cat_id'] ?? '';
$row['link_name']        = $_POST['link_name'] ?? '';
$row['link_url']         = $_POST['link_url'] ?? '';
$row['link_description'] = $_POST['link_description'] ?? '';
$row['link_button']      = $_POST['link_button'] ?? '';
$row['link_open']        = $_POST['link_open'] ?? ($_POST['linkopentype'] ?? '');
$row['link_class']       = $_POST['link_class'] ?? '';
}
$catlist = array();
$allRows = $db->retrieve('links_page_cat', '*', 'ORDER BY link_category_order ASC', true);
foreach ($allRows as $catrow)
{
$catlist[$catrow['link_category_id']] = $catrow['link_category_name'];
}
$winoopt = array(
'0' => LCLAN_ITEM_17,
'1' => LCLAN_ITEM_18,
'4' => LCLAN_ITEM_19,
);
$text  = "";
$text .= $frm->open('linkform', 'post', e_REQUEST_URI, array('autocomplete' => 'on', 'class' => 'form-horizontal'));
$text .= "" . LCLAN_ITEM_2 . '';
$text .= "" . $frm->select('cat_id', $catlist, $row['link_category']) . '';
$text .= "" . LCLAN_ITEM_4 . '';
$text .= "" . $frm->text('link_name', $row['link_name'], 100, array('required' => 1)) . '';
$text .= "" . LCLAN_ITEM_5 . '';
$text .= "" . $frm->text('link_url', $row['link_url'], 100, array('required' => 1)) . '';
$text .= "" . LCLAN_ITEM_6 . '';
$text .= "" . $frm->textarea('link_description', $row['link_description'], 3, 59, array('size' => 'xxlarge', 'required' => 1)) . '';
$text .= "" . LCLAN_ITEM_7 . '';
$text .= "" . $frm->imagepicker('link_button', $row['link_button'], LCLAN_ITEM_7, 'media=linkspage') . '';
$text .= "" . LCLAN_ITEM_16 . '';
$text .= "" . $frm->select('link_open', $winoopt, $row['link_open']) . '';
$text .= "" . LCLAN_ITEM_20 . '';
$text .= "" . $frm->userclass('link_class', $row['link_class'], 'dropdown', array('options' => 'public,guest,nobody,member,admin,classes')) . '';
if (isset($this->qs[2]) && $this->qs[2] && ($this->qs[1] ?? '') === 'edit')
{
$text .= $frm->hidden('link_datestamp', $row['link_datestamp']);
$text .= $frm->checkbox('update_datestamp', 1, false, array('inline' => true, 'label' => LCLAN_ITEM_21));
$text .= $frm->button('add_link', '1', 'submit', LCLAN_ITEM_22);
$text .= $frm->hidden('link_id', $row['link_id']);
$text .= $frm->hidden('link_author', $row['link_author']);
}
else
{
$text .= $frm->button('add_link', '1', 'submit', LCLAN_ITEM_23);
}
$text .= $frm->close() . '';
e107::getRender()->tablerender(LCLAN_PAGETITLE_1, $text);
}
}