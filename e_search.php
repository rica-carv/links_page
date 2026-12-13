<?php

if (!defined('e107_INIT')) { exit; }

class links_page_search extends e_search
{
	private $plugPrefs = array();

	public function __construct()
	{
		$this->plugPrefs = e107::getPlugConfig('links_page')->getPref();
	}

	public function config()
	{
		$db      = e107::getDb();
		$catList = array();
		$catList[] = array('id' => 'all', 'title' => LAN_SEARCH_51);

		$qb = $db->createQueryBuilder();
		$qb->select('c.link_category_id', 'c.link_category_name')
			->from('links_page_cat', 'c')
			->where($qb->expr()->regexp('c.link_category_class', e_CLASS_REGEXP))
			->orderBy('c.link_category_order', 'ASC');

		foreach ($qb->fetchAll() as $row)
		{
			$catList[] = array('id' => $row['link_category_id'], 'title' => $row['link_category_name']);
		}

		return array(
			'name'          => LCLAN_PAGETITLE_1,
			'table'         => 'links_page AS l LEFT JOIN #links_page_cat AS c ON l.link_category = c.link_category_id',
			'advanced'      => array(
				'cat' => array('type' => 'dropdown', 'text' => LAN_SEARCH_63 . ':', 'list' => $catList)
			),
			'return_fields' => array('l.link_id', 'l.link_name', 'l.link_description', 'l.link_url', 'l.link_open', 'l.link_category', 'l.link_class', 'c.link_category_name', 'c.link_category_sef', 'c.link_category_class'),
			'search_fields' => array('l.link_name' => '1.2', 'l.link_description' => '0.6'),
			'order'         => array('l.link_name' => 'DESC'),
			'refpage'       => e_PLUGIN_ABS . 'links_page/links.php'
		);
	}

	public function compile($row)
	{
		$res      = array();
		$linkopen = $this->link_open($row);

		$res['link']      = '';
		$res['pre_title'] = $row['link_category_name'] . ' | ';
		$res['title']     = $row['link_name'];
		$res['summary']   = $row['link_description'];
		$res['detail']    = "<a href='" . htmlspecialchars($row['link_url'], ENT_QUOTES, 'UTF-8') . "' " . $linkopen . ">" . htmlspecialchars($row['link_url'], ENT_QUOTES, 'UTF-8') . "</a>";

		return $res;
	}

	public function where($parm = '')
	{
		$qry = "l.link_active = 1 AND l.link_class IN (" . USERCLASS_LIST . ") AND c.link_category_class IN (" . USERCLASS_LIST . ") AND ";

		if (isset($parm['cat']) && is_numeric($parm['cat']))
		{
			$qry .= "l.link_category = " . (int) $parm['cat'] . " AND ";
		}

		return $qry;
	}

	private function link_open($row)
	{
		if (!empty($this->plugPrefs['link_open_all']) && $this->plugPrefs['link_open_all'] == '5')
		{
			$link_open_type = $row['link_open'] ?? 0;
		}
		else
		{
			$link_open_type = $this->plugPrefs['link_open_all'] ?? 0;
		}

		$viewUrl = e_PLUGIN_ABS . 'links_page/links.php?view.' . (int) $row['link_id'];

		switch ((int) $link_open_type)
		{
			case 1:
				return "onclick=\"open_window('" . $viewUrl . "','full');return false;\"";
			case 4:
				return "onclick=\"open_window('" . $viewUrl . "');return false;\"";
			case 2:
			case 3:
			default:
				return "onclick=\"location.href='" . $viewUrl . "';return false;\"";
		}
	}
}
