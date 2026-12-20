<?php
if (!defined('e107_INIT')) {
	exit;
}

class links_page_shortcodes extends e_shortcode
{
	private $plugPrefs = array();
	private $tp;
	private $sql;
	private $navShown = false;

	public function __construct()
	{
		$this->plugPrefs = e107::getPlugConfig('links_page')->getPref();
		$this->tp        = e107::getParser();
		$this->sql       = e107::getDb();
	}

	public function sc_link_navigator($parm = '')
	{
		$mains = '';

		if (!empty($this->plugPrefs['link_navigator_frontpage'])) {
			$mains .= '<li><a class="btn btn-default" href="' . e107::url('links_page', 'index') . '">' . LAN_LINKS_14 . '</a></li>';
		}
		if (!empty($this->plugPrefs['link_navigator_refer'])) {
			$mains .= '<li><a class="btn btn-default" href="' . e107::url('links_page', 'top') . '">' . LAN_LINKS_12 . '</a></li>';
		}
		if (!empty($this->plugPrefs['link_navigator_rated']) && !empty($this->plugPrefs['link_rating'])) {
			$mains .= '<li><a class="btn btn-default" href="' . e107::url('links_page', 'rated') . '">' . LAN_LINKS_13 . '</a></li>';
		}
		if (!empty($this->plugPrefs['link_navigator_category'])) {
			$mains .= '<li><a class="btn btn-default" href="' . e107::url('links_page', 'allcats') . '">' . LAN_LINKS_43 . '</a></li>';
		}
		if (!empty($this->plugPrefs['link_navigator_links'])) {
			$mains .= '<li><a class="btn btn-default" href="' . e107::url('links_page', 'alllinks') . '">' . LCLAN_OPT_68 . '</a></li>';
		}
		if (!empty($this->plugPrefs['link_navigator_submit']) && !empty($this->plugPrefs['link_submit']) && check_class($this->plugPrefs['link_submit_class'])) {
			$mains .= '<li><a class="btn btn-default" href="' . e107::url('links_page', 'submit') . '">' . LAN_LINKS_27 . '</a></li>';
		}
		if (!empty($this->plugPrefs['link_navigator_manager']) && !empty($this->plugPrefs['link_manager']) && check_class($this->plugPrefs['link_manager_class'])) {
			$mains .= '<li><a class="btn btn-default" href="' . e107::url('links_page', 'manage') . '">' . LAN_LINKS_35 . '</a></li>';
		}

		return $mains;
	}

	public function sc_link_nav_allcats($parm = '')
	{
		$mains = '';
		if (!empty($this->plugPrefs['link_navigator_allcat'])) {
			$cats = $this->sql->retrieve(
				'links_page_cat',
				'link_category_id, link_category_name, link_category_sef',
				"link_category_class REGEXP '" . e_CLASS_REGEXP . "' ORDER BY link_category_name ASC",
				true
			);
			foreach ($cats as $rowc) {
				$mains .= '<li><a class="btn btn-default" href="' . e107::url('links_page', 'category', $rowc, 'full') . '">' . $this->tp->toHTML($rowc['link_category_name'], true) . '</a></li>';
			}
		}
		return $mains;
	}

	public function sc_link_sortorder($parm = '')
	{
		return $this->var['LINK_SORTORDER'] ?? '';
	}
/*
	public function sc_link_nextprev($parm = '')
	{
		return $this->var['LINK_NEXTPREV'] ?? '';
	}
*/
	// PERSONAL MANAGER ------------------------------------------------
	public function sc_link_manage_icon($parm = '')
	{
		return '';
	}

	public function sc_link_manage_name($parm = '')
	{
		return $this->tp->toHTML($this->var['link_name'] ?? '', true);
	}

	public function sc_link_manage_options($parm = '')
	{
		$baseurl = e107::url('links_page', 'index');
		$linkid  = (int) ($this->var['link_id'] ?? 0);
		$editUrl = $baseurl . '/manage.edit.' . $linkid;
		$options = "<a href='" . $editUrl . "' title='" . LCLAN_ITEM_31 . "'>" . LINK_ICON_EDIT . '</a>';

		if (!empty($this->plugPrefs['link_directdelete'])) {
			$options .= " <input type='image' title='delete' name='delete[main_{$linkid}]' alt='" . LCLAN_ITEM_32 . "' src='" . LINK_ICON_DELETE_BASE . "' onclick=\"return jsconfirm('" . $this->tp->toJSON(LCLAN_ITEM_33 . ' [ ' . ($this->var['link_name'] ?? '') . ' ]') . "')\" style='vertical-align:top;' />";
		}
		return $options;
	}

	public function sc_link_manage_cat($parm = '')
	{
		return $this->tp->toHTML($this->var['link_category_name'] ?? '', true);
	}

	public function sc_link_manage_newlink($parm = '')
	{
		return e107::url('links_page', 'manage');
	}

	public function sc_link_manage_active($parm = '')
	{
		return !empty($this->var['link_active']) ? LINK_ICON_TRUE : LINK_ICON_FALSE;
	}

	// CATEGORIES FRONTPAGE --------------------------------------------
	public function sc_link_main_heading($parm = '')
	{
		$name  = $this->tp->toHTML($this->var['link_category_name'] ?? '', true);
		$total = (int) ($this->var['total_links'] ?? 0);

		return !$total ? $name : "<a href='" . $this->sc_link_main_catlink() . "'>" . $name . '</a>';
	}

	public function sc_link_main_desc($parm = '')
	{
		return !empty($this->plugPrefs['link_cat_desc'])
			? $this->tp->toHTML($this->var['link_category_description'] ?? '', true, 'description')
			: '';
	}

	public function sc_link_main_number($parm = '')
	{
		return !empty($this->plugPrefs['link_cat_amount']) ? (int) ($this->var['total_links'] ?? 0) : '';
	}

	public function sc_link_main_icon($parm = '')
	{
		if (empty($this->plugPrefs['link_cat_icon'])) {
			return '';
		}

		$iconHtml = '&nbsp;';
		$parms    = eHelper::scParams($parm);
		$w        = !empty($parms['w']) ? $parms['w'] : $this->tp->thumbWidth();
		$h        = !empty($parms['h']) ? $parms['h'] : $this->tp->thumbHeight();
		$x        = !empty($parms['x']) ? $parms['x'] : 0;
		$crop     = isset($parms['crop']) ? $parms['crop'] : 1;
		$class    = $parms['class'] ?? '';
		$caption  = $this->tp->toAttribute($this->var['link_category_name'] ?? '');
		$att      = array('w' => $w, 'h' => $h, 'class' => $class, 'alt' => $caption, 'x' => $x, 'crop' => $crop);

		if (!empty($this->var['link_category_icon'])) {
			$iconHtml = $this->tp->toImage($this->var['link_category_icon'], $att);
		}
		if (!empty($this->var['total_links']) && $iconHtml !== '&nbsp;') {
			$iconHtml = "<a href='" . e107::url('links_page', 'category', $this->var, 'full') . "'>" . $iconHtml . '</a>';
		}

		return $iconHtml;
	}

	public function sc_link_main_catlink($parm = '')
	{
		return e107::url('links_page', 'category', $this->var);
	}

	public function sc_link_main_total($parm = '')
	{
		if (empty($this->plugPrefs['link_cat_total'])) {
			return '';
		}

		$alllinks       = (int) ($this->var['alllinks'] ?? 0);
		$category_total = (int) ($this->var['category_total'] ?? 0);

		return $this->tp->lanVars(
			$this->tp->toHTML(LAN_LINKS_21_NEW, true),
			array(
				'x' => $alllinks,
				'y' => ($alllinks === 1 ? LAN_LINKS_MANAGER_1 : LAN_LINKS_18),
				'z' => $category_total,
				'w' => ($category_total === 1 ? LAN_LINKS_MANAGER_5 : LAN_LINKS_19),
			)
		);
	}

	public function sc_link_main_showall($parm = '')
	{
		return !empty($this->plugPrefs['link_cat_total'])
			? "<a href='" . e107::url('links_page', 'alllinks', array(), 'full') . "'>" . LAN_LINKS_25 . '</a>'
			: '';
	}

	// LINK_TABLE ------------------------------------------------------
	public function sc_link_button($parm = '')
	{
		if (empty($this->plugPrefs['link_icon'])) {
			return '';
		}

		$parms   = eHelper::scParams($parm);
		$w       = isset($parms['w']) ? $parms['w'] : 0;
		$h       = isset($parms['h']) ? $parms['h'] : 0;
		$x       = isset($parms['x']) ? $parms['x'] : 0;
		$crop    = isset($parms['crop']) ? $parms['crop'] : 0;
		$class   = $parms['class'] ?? 'img-responsive link-logo-safe';
		$caption = $this->tp->toAttribute($this->var['link_name'] ?? '');
		$att     = array('w' => $w, 'h' => $h, 'class' => $class, 'alt' => $caption, 'x' => $x, 'crop' => $crop);

		if (!empty($this->var['link_button'])) {
			return $this->tp->toImage($this->var['link_button'], $att);
		}

		return '&nbsp;';
	}

	public function sc_link_open($parm = '')
	{
		if (!empty($this->plugPrefs['link_open_all']) && $this->plugPrefs['link_open_all'] == '5') {
			$link_open_type = $this->var['link_open'] ?? 0;
		} else {
			$link_open_type = $this->plugPrefs['link_open_all'] ?? 0;
		}

		$viewUrl = e_PLUGIN_ABS . 'links_page/links.php?view.' . (int) ($this->var['link_id'] ?? 0);

		switch ((int) $link_open_type) {
			case 1:
				return "onclick=\"open_window('" . $viewUrl . "','full');return false;\"";
			case 4:
				return "onclick=\"open_window('" . $viewUrl . "');return false;\"";
			case 2:
			case 3:
			default:
				return "onclick=\"location.href='" . $viewUrl . "';return false\"";
		}
	}

	public function sc_button_column($parm = '')
	{
		return !empty($this->plugPrefs['link_icon']) ? 2 : 1;
	}

/*
	public function sc_link_append($parm = '')
	{
		return $this->var['LINK_APPEND'] ?? '';
	}
*/
	public function sc_link_name($parm = '')
	{
		$name = $this->tp->toHTML($this->var['link_name'] ?? '', true);
		if ($parm === 'text' || empty($this->var['LINK_APPEND']))
		{
			return $name;
		}
		return $this->var['LINK_APPEND'] . $name . '</a>';
	}

	public function sc_link_page_url($parm = '')
	{
		if (empty($this->plugPrefs['link_url'])) {
			return '';
		}
		$url  = htmlspecialchars($this->var['link_url'] ?? '', ENT_QUOTES, 'UTF-8');
		$desc = htmlspecialchars($this->var['link_description'] ?? '', ENT_QUOTES, 'UTF-8');

		return ($parm === 'link')
			? "<a class='linkspage_url' href=\"" . $url . "\" rel='external' title=\"" . $desc . "\">" . $url . '</a>'
			: $url;
	}

	public function sc_link_refer($parm = '')
	{
		return !empty($this->plugPrefs['link_referal']) ? (int) ($this->var['link_refer'] ?? 0) : '';
	}

	public function sc_link_refer_total($parm = '')
	{
		if (empty($this->plugPrefs['link_cat_total'])) {
			return '';
		}

		$allrefer    = (int) ($this->var['allrefer'] ?? 0);
		$links_total = (int) ($this->var['links_total'] ?? 0);

		if (($allrefer == 0) || ($links_total == 0)) {
			return '';
		}

		return $this->tp->lanVars(
			$this->tp->toHTML(LAN_LINKS_21_NEW, true),
			array(
				'x' => $allrefer,
				'y' => lcfirst($allrefer === 1 ? LCLAN_OPT_17 : LAN_LINKS_26),
				'z' => $links_total,
				'w' => lcfirst($links_total === 1 ? LAN_LINKS_MANAGER_1 : LAN_LINKS_18),
			)
		);
	}

	public function sc_link_comment($parm = '')
	{
		if (empty($this->plugPrefs['link_comment']))
		{
			return '';
		}
		$commentUrl = e107::url('links_page', 'comment', $this->var, 'full');
		$count      = (int) ($this->var['link_comment'] ?? 0);

		return '<a href="' . $commentUrl . '">' . $count . '</a>';
	}

	public function sc_link_desc($parm = '')
	{
		return !empty($this->plugPrefs['link_desc'])
			? $this->tp->toHTML($this->var['link_description'] ?? '', true, 'BODY')
			: '';
	}
	public function sc_link_rating($parm = '')
	{
		if (empty($this->plugPrefs['link_rating'])) {
			return '';
		}
		$frm     = e107::getForm();
		$options = array('label' => ' ', 'template' => 'RATE|VOTES|STATUS');
		return $frm->rate('links_page', (int) ($this->var['link_id'] ?? 0), $options);
	}
	public function sc_link_new($parm = '')
	{
		if (USER && !empty($this->var['link_datestamp']) && $this->var['link_datestamp'] > USERLV) {
			return IMAGE_NEW;
		}
		return '';
	}
	public function sc_link_cat_name($parm = '')
	{
		return $this->tp->toHTML($this->var['link_category_name'] ?? '', true);
	}
	public function sc_link_cat_desc($parm = '')
	{
		return $this->tp->toHTML($this->var['link_category_description'] ?? '', true);
	}
	public function sc_link_cat_total($parm = '')
	{
		$total = (int) ($this->var['link_category_total'] ?? 0);
		
		if ($total == 0) {
			return '';
		}
		$out = '';
		if (ADMIN)
		{
		$out = '<span title="' . LAN_LINKS_2 . '">' . $total . ' ' . LAN_LINKS_2 . '</span> / ';
		}
		$out .= '<span title="' . LAN_LINKS_1 . '">' . $total . ' ' . LAN_LINKS_1 . '</span>';
		return $out;
	}

	public function sc_link_refer_lan($parm = '')
	{
		return !empty($this->plugPrefs['link_referal']) ? LAN_LINKS_26 : '';
	}
	public function sc_link_comment_lan($parm = '')
	{
		return !empty($this->plugPrefs['link_comment']) ? LAN_LINKS_37 : '';
	}
	public function sc_link_rating_lan($parm = '')
	{
		return !empty($this->plugPrefs['link_rating']) ? LCLAN_ITEM_39 : '';
	}
	public function sc_navigator($parm = '')
	{
		if ($this->navShown)
		{
			return '';
		}
		$this->navShown = true;

		$template = e107::getTemplate('links_page', 'links_page');
		$text1    = !empty($this->plugPrefs['link_display_navigator'])
			? $this->tp->parseTemplate($template['navigator'] ?? '', false, $this)
			: '';
		$text2    = !empty($this->plugPrefs['link_navigator_allcat'])
			? $this->tp->parseTemplate($template['categories']['navigator'] ?? '', false, $this)
			: '';

		return $text1 . $text2;
	}
	// LINK_RATED_TABLE ------------------------------------------------
	public function sc_link_rated_rating($parm = '')
	{
		if (empty($this->plugPrefs['link_rating'])) {
			return '';
		}
		$frm     = e107::getForm();
		$options = array('label' => ' ', 'template' => 'RATE|VOTES|STATUS');
		return $frm->rate('links_page', (int) ($this->var['link_id'] ?? 0), $options);
	}
/*
	public function sc_link_rated_append($parm = '')
	{
		return $this->var['LINK_RATED_APPEND'] ?? '';
	}
	*/
	public function sc_link_rated_category($parm = '')
	{
		if (!empty($this->var['hide_rated_category']))
		{
			return '';
		}
		$url  = e107::url('links_page', 'category', $this->var);
		$name = $this->tp->toHTML($this->var['link_category_name'] ?? '', true);

		return '<a href="' . $url . '">' . $name . '</a>';
	}

	public function sc_link_rated_name($parm = '')
	{
		$name = $this->tp->toHTML($this->var['link_name'] ?? '', true);
		if ($parm === 'text' || empty($this->var['LINK_RATED_APPEND']))
		{
			return $name;
		}
		return $this->var['LINK_RATED_APPEND'] . $name . '</a>';
	}
	public function sc_link_rated_url($parm = '')
	{
		return !empty($this->plugPrefs['link_url']) ? htmlspecialchars($this->var['link_url'] ?? '', ENT_QUOTES, 'UTF-8') : '';
	}
	public function sc_link_rated_refer($parm = '')
	{
		return !empty($this->plugPrefs['link_referal']) ? LAN_LINKS_26 . ' ' . (int) ($this->var['link_refer'] ?? 0) : '';
	}
	public function sc_link_rated_desc($parm = '')
	{
		return !empty($this->plugPrefs['link_desc']) ? $this->tp->toHTML($this->var['link_description'] ?? '', true) : '';
	}
	// LINK_SUBMIT_TABLE -----------------------------------------------
	public function sc_link_submit_cat($parm = '')
	{
		$frm     = e107::getForm();
		$catlist = array();
		$allRows = $this->sql->retrieve('links_page_cat', 'link_category_id, link_category_name', "link_category_class REGEXP '" . e_CLASS_REGEXP . "' ORDER BY link_category_order ASC", true);
		foreach ($allRows as $catrow) {
			$catlist[$catrow['link_category_id']] = $catrow['link_category_name'];
		}
		return $frm->select('cat_id', $catlist, $this->var['link_category'] ?? '');
	}
	public function sc_link_submit_pretext($parm = '')
	{
		return !empty($this->plugPrefs['link_submit_directpost']) ? '' : LCLAN_SL_9;
	}
	public function sc_link_submit_name($parm = '')
	{
		return e107::getForm()->text('link_name', $this->var['link_name'] ?? '', 100, array('required' => '1'));
	}
	public function sc_link_submit_url($parm = '')
	{
		return e107::getForm()->text('link_url', $this->var['link_url'] ?? '', 100, array('required' => '1'));
	}
	public function sc_link_submit_description($parm = '')
	{
		return e107::getForm()->textarea('link_description', $this->var['link_description'] ?? '', 3, 59, array('size' => 'xxlarge', 'required' => '1'));
	}
	public function sc_link_submit_image($parm = '')
	{
		return e107::getForm()->imagepicker('link_button', $this->var['link_button'] ?? '', LCLAN_ITEM_7, 'media=linkspage');
	}
	public function sc_link_back_to_category_list($parm = '')
	{
		return "<a class='btn btn-default btn-xs btn-mini' href='" . e107::url('links_page', 'index') . "'>" . LAN_LINKS_49 . '</a>';
	}
}
