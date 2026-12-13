<?php

if (!defined('e107_INIT')) { exit; }

$feed['name']     = 'Links Page';
$feed['url']      = 'links';
$feed['topic_id'] = '';
$feed['path']     = 'links_page';
$feed['text']     = 'this is the rss feed for the links_page entries';
$feed['class']    = '0';
$feed['limit']    = '9';

$limit = (int) ($this->limit ?: 9);
$db    = e107::getDb();
$qb    = $db->createQueryBuilder();

$qb->select(
		'l.link_id',
		'l.link_name',
		'l.link_url',
		'l.link_description',
		'l.link_datestamp',
		'c.link_category_id',
		'c.link_category_name',
		'c.link_category_sef'
	)
	->from('links_page', 'l')
	->leftJoin(
		'links_page_cat',
		'c',
		$qb->expr()->compareColumns('c.link_category_id', 'l.link_category')
	)
	->where('l.link_active', 1)
	->andWhere($qb->expr()->regexp('l.link_class', e_CLASS_REGEXP))
	->andWhere($qb->expr()->regexp('c.link_category_class', e_CLASS_REGEXP))
	->orderBy('l.link_datestamp', 'DESC')
	->setFirstResult(0)
	->setMaxResults($limit);

$rss  = array();
$rows = $qb->fetchAll();

if (!empty($rows))
{
	foreach ($rows as $i => $rowrss)
	{
		$rss[$i]['author']        = '';
		$rss[$i]['author_email']  = '';
		$rss[$i]['link']          = $rowrss['link_url'];
		$rss[$i]['linkid']        = $rowrss['link_id'];
		$rss[$i]['title']         = $rowrss['link_name'];
		$rss[$i]['description']   = $rowrss['link_description'];
		$rss[$i]['category_name'] = $rowrss['link_category_name'];
		$rss[$i]['category_link'] = e107::url('links_page', 'category', $rowrss, 'full');
		$rss[$i]['datestamp']     = $rowrss['link_datestamp'];
		$rss[$i]['enc_url']       = '';
		$rss[$i]['enc_leng']      = '';
		$rss[$i]['enc_type']      = '';
	}
}

$eplug_rss_data[] = $rss;
$eplug_rss_feed[] = $feed;
