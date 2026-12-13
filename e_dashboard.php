<?php
/**
 * e107 Links Page plugin
 */
if (!defined('e107_INIT')) { exit; }

e107::lan('links_page', 'admin', true);

class links_page_dashboard
{
	public function chart()
	{
		return false;
	}

	public function status()
	{
		$db = e107::getDb();

		$qbLinks = $db->createQueryBuilder();
		$alllinks = $qbLinks->from('links_page', 'l')
			->where('l.link_active', 1)
			->count();

		$var[0]['icon']  = "<img src='" . e_PLUGIN_ABS . "links_page/images/linkspage_16.png' style='width: 16px; height: 16px; vertical-align: bottom' alt='' /> ";
		$var[0]['title'] = LAN_LINKS_1;
		$var[0]['url']   = e_PLUGIN . 'links_page/admin_config.php?mode=main&action=list';
		$var[0]['total'] = $alllinks;

		$qbCats = $db->createQueryBuilder();
		$allcatlinks = $qbCats->from('links_page_cat', 'c')->count();

		$var[1]['icon']  = "<img src='" . e_PLUGIN_ABS . "links_page/images/linkspage_16.png' style='width: 16px; height: 16px; vertical-align: bottom' alt='' /> ";
		$var[1]['title'] = LCLAN_CAT_12;
		$var[1]['url']   = e_PLUGIN . 'links_page/admin_config.php?mode=cat&action=list';
		$var[1]['total'] = $allcatlinks;

		return $var;
	}

	public function latest()
	{
		$db = e107::getDb();

		$qbPending = $db->createQueryBuilder();
		$submitted_links = $qbPending->from('links_page', 'l')
			->where('l.link_active', 0)
			->count();

		$var[0]['icon']  = "<img src='" . e_PLUGIN_ABS . "links_page/images/linkspage_16.png' style='width: 16px; height: 16px; vertical-align: bottom' alt='' /> ";
		$var[0]['title'] = LCLAN_ADMINMENU_7;
		$var[0]['url']   = e_PLUGIN . 'links_page/admin_config.php?mode=submitted&action=list';
		$var[0]['total'] = $submitted_links ?: 0;

		return $var;
	}
}
