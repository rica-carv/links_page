<?php
/**
 * Copyright (C) 2008-2026 e107 Inc (e107.org), Licensed under GNU GPL (http://www.gnu.org/licenses/gpl.txt)
 *
 * Latest links_page menu
 */
if (!defined('e107_INIT')) { exit; }

if (!e107::isInstalled('links_page'))
{
	return;
}

$menuPrefs = e107::getMenu()->pref();
if (is_string($menuPrefs))
{
	parse_str($menuPrefs, $menuPref);
}
else
{
	$menuPref = (array) $menuPrefs;
}

if (is_string($parm ?? null))
{
	parse_str($parm, $lpparms);
}
else
{
	$lpparms = (array) ($parm ?? array());
}

if (empty($menuPref['layout']))
{
	$menuPref['layout'] = $lpparms['layout'] ?? 'menu';
}

$limit = !empty($menuPref['limit']) ? (int) $menuPref['limit'] : (!empty($lpparms['limit']) ? (int) $lpparms['limit'] : 0);

e107::lan('links_page');

$sc = e107::getScBatch('menu', 'links_page');
$sc->wrapper('links_page_menu');

$template = e107::getTemplate('links_page', 'links_page_menu', null, true, true);

if ($menuPref['layout'] !== 'menu' && is_array($template))
{
	$layout = $menuPref['layout'];
	$template['recent_caption'] = $template[$layout . '_recent_caption'] ?? ($template['recent_caption'] ?? '');
	$template['recent_start']   = $template[$layout . '_recent_start']   ?? ($template['recent_start'] ?? '');
	$template['recent_item']    = $template[$layout . '_recent_item']    ?? ($template['recent_item'] ?? '');
	$template['recent_end']     = $template[$layout . '_recent_end']     ?? ($template['recent_end'] ?? '');
}

$sc->addVars(array(
	'template' => $template,
	'limit'    => $limit,
));

$bodyTpl = $template[$menuPref['layout']] ?? ($template['menu'] ?? '');
$text    = e107::getParser()->parseTemplate($bodyTpl, true, $sc);
$caption = e107::pref('links_page', 'link_menu_caption') ?: LCLAN_OPT_86;

e107::getRender()->tablerender($caption, $text, 'links_page_menu');