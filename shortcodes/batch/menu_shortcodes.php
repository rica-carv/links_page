<?php
if (!defined('e107_INIT')) { exit; }

class plugin_links_page_menu_shortcodes extends e_shortcode
{
	private $plugPrefs = array();
	private $tp;
	private $sql;
	private $rs;
	private $bullet = '';

	public function __construct()
	{
		$this->plugPrefs = e107::getPlugConfig('links_page')->getPref();
		$this->tp        = e107::getParser();
		$this->sql       = e107::getDb();
		$this->rs        = e107::getForm();

		if (defined('BULLET'))
		{
			$this->bullet = '<img src="' . THEME_ABS . 'images/' . BULLET . '" alt="" style="vertical-align: middle;" />';
		}
		elseif (file_exists(THEME . 'images/bullet2.gif'))
		{
			$this->bullet = '<img src="' . THEME_ABS . 'images/bullet2.gif" alt="" style="vertical-align: middle;" />';
		}
	}

	public function sc_link_menu_navigator($parm = '')
	{
		$mains = array();
		$cap   = !empty($this->plugPrefs['link_menu_navigator_caption']) ? $this->plugPrefs['link_menu_navigator_caption'] : LCLAN_OPT_82;

		if (!empty($this->plugPrefs['link_menu_navigator_frontpage']))
		{
			$mains[e107::url('links_page', 'index')] = LAN_LINKS_14;
		}
		if (!empty($this->plugPrefs['link_menu_navigator_refer']))
		{
			$mains[e107::url('links_page', 'top')] = LAN_LINKS_12;
		}
		if (!empty($this->plugPrefs['link_menu_navigator_rated']) && !empty($this->plugPrefs['link_rating']))
		{
			$mains[e107::url('links_page', 'rated')] = LAN_LINKS_13;
		}
		if (!empty($this->plugPrefs['link_menu_navigator_category']))
		{
			$mains[e107::url('links_page', 'allcats')] = LAN_LINKS_43;
		}
		if (!empty($this->plugPrefs['link_menu_navigator_links']))
		{
			$mains[e107::url('links_page', 'alllinks')] = LCLAN_OPT_68;
		}
		if (!empty($this->plugPrefs['link_menu_navigator_submit']) && !empty($this->plugPrefs['link_submit']) && check_class($this->plugPrefs['link_submit_class']))
		{
			$mains[e107::url('links_page', 'submit')] = LAN_LINKS_27;
		}
		if (!empty($this->plugPrefs['link_menu_navigator_manager']) && !empty($this->plugPrefs['link_manager']) && check_class($this->plugPrefs['link_manager_class']))
		{
			$mains[e107::url('links_page', 'manage')] = LCLAN_ITEM_35;
		}

		if (empty($mains))
		{
			return '';
		}

		if (($this->plugPrefs['link_menu_navigator_rendertype'] ?? '0') == '1')
		{
			$options['other'] = "style='width:100%;' onchange=\"if(this.options[this.selectedIndex].value != ''){ return document.location=this.options[this.selectedIndex].value; }\" ";
			return $this->rs->select('navigator', $mains, false, $options, $cap) . '<br />';
		}

		$text = $cap . '<br />';
		foreach ($mains as $url => $label)
		{
			$text .= $this->bullet . " <a href='" . $url . "'>" . $label . '</a><br />';
		}
		return $text . '<br />';
	}

public function sc_link_menu_categories($parm = '')
	{
		if (empty($this->plugPrefs['link_menu_category']))
		{
			return '';
		}

		$mains  = array();
		$mainst = '';
		$cap    = !empty($this->plugPrefs['link_menu_category_caption']) ? $this->plugPrefs['link_menu_category_caption'] : LAN_LINKS_19;

		$qb = $this->sql->createQueryBuilder();
		$qb->select('c.link_category_id', 'c.link_category_name', 'c.link_category_sef')
			->from('links_page_cat', 'c')
			->where($qb->expr()->regexp('c.link_category_class', e_CLASS_REGEXP))
			->orderBy('c.link_category_order', 'ASC');

		$cats = $qb->fetchAll();

		if (empty($cats))
		{
			return '';
		}

		foreach ($cats as $rowc)
		{
			$amount = '';
			if (!empty($this->plugPrefs['link_menu_category_amount']))
			{
				$qbCount = $this->sql->createQueryBuilder();
				$count   = $qbCount->from('links_page', 'l')
					->where('l.link_category', (int) $rowc['link_category_id'])
					->andWhere('l.link_active', 1)
					->andWhere($qbCount->expr()->regexp('l.link_class', e_CLASS_REGEXP))
					->count();
				$amount  = '(' . $count . ')';
			}

			$catUrl = e107::url('links_page', 'category', $rowc, 'full');
			if (($this->plugPrefs['link_menu_category_rendertype'] ?? '0') == '1')
			{
				$mains[$catUrl] = $rowc['link_category_name'] . ' ' . $amount;
			}
			else
			{
				$mainst .= $this->bullet . " <a href='" . $catUrl . "'>" . $this->tp->toHTML($rowc['link_category_name'], true) . '</a> ' . $amount . '<br />';
			}
		}

		if (($this->plugPrefs['link_menu_category_rendertype'] ?? '0') == '1')
		{
			$options['other'] = "style='width:100%;' onchange=\"if(this.options[this.selectedIndex].value != ''){ return document.location=this.options[this.selectedIndex].value; }\" ";
			return $this->rs->select('category_nav', $mains, false, $options, $cap) . '<br />';
		}

		return $cap . '<br />' . $mainst;
	}

	public function sc_link_menu_recent($parms = '')
	{
		if (empty($this->plugPrefs['link_menu_recent']))
		{
			return '';
		}

		$tpl     = $this->var['template'] ?? array();
		$caption = !empty($tpl['recent_caption'])
			? $this->tp->parseTemplate($tpl['recent_caption'], true, $this)
			: (!empty($this->plugPrefs['link_menu_recent_caption']) ? $this->plugPrefs['link_menu_recent_caption'] : LCLAN_OPT_84) . '<br />';

		if (!empty($parms['caption']))
		{
			return $caption;
		}

		$limit = !empty($this->var['limit'])
			? (int) $this->var['limit']
			: (int) ($this->plugPrefs['link_menu_recent_number'] ?? 5);

		$qb = $this->sql->createQueryBuilder();
		$qb->select(
				'l.link_id',
				'l.link_name',
				'l.link_url',
				'l.link_description',
				'l.link_open',
				'l.link_refer',
				'l.link_datestamp',
				'c.link_category_id',
				'c.link_category_name',
				'c.link_category_sef'
			)
			->from('links_page', 'l')
			->leftJoin('links_page_cat', 'c', $qb->expr()->compareColumns('c.link_category_id', 'l.link_category'))
			->where('l.link_active', 1)
			->andWhere($qb->expr()->regexp('l.link_class', e_CLASS_REGEXP))
			->andWhere($qb->expr()->regexp('c.link_category_class', e_CLASS_REGEXP))
			->orderBy('l.link_datestamp', 'DESC')
			->setFirstResult(0)
			->setMaxResults($limit);

		$rows = $qb->fetchAll();
		$text = '';

		if (!empty($rows))
		{
			require_once(e_PLUGIN . 'links_page/includes/link_class.php');
			$lc = new linkclass();

			foreach ($rows as $row)
			{
				$catUrl = e107::url('links_page', 'category', $row);
				$menulinkvars = array(
					'LINK_MENU_BULLET'        => $this->bullet,
					'LINK_MENU_LINK'          => $lc->parse_link_append($row) . $this->tp->toHTML($row['link_name'], true) . '</a>',
					'LINK_MENU_LINKCAT'       => !empty($this->plugPrefs['link_menu_recent_category']) ? "<br /><a href='" . $catUrl . "'>" . $this->tp->toHTML($row['link_category_name'], true) . '</a>' : '',
					'LINK_MENU_LINKDESC'      => (!empty($this->plugPrefs['link_menu_recent_description']) && !empty($row['link_description'])) ? '<br />' . $this->tp->toHTML($row['link_description'], true) : '',
					'LINK_MENU_LINKREFER'     => (int) $row['link_refer'],
					'LINK_MENU_LINKDATESTAMP' => $this->tp->toDate($row['link_datestamp'], 'short'),
				);

				$text .= $this->tp->parseTemplate($tpl['recent_item'] ?? '', true, $menulinkvars);
			}

			$text = $this->tp->parseTemplate(($tpl['recent_start'] ?? '') . $text . ($tpl['recent_end'] ?? ''), true, $this);
		}

		if (!empty($parms['links']))
		{
			return $text;
		}

		return $caption . $text;
	}
}