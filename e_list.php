<?php
/*
 * e107 website system
 *
 * Copyright (C) 2008-2026 e107 Inc (e107.org)
 * Released under the terms and conditions of the
 * GNU General Public License (http://gnu.org)
 */

if (!defined('e107_INIT')) { exit; }

class list_links_page
{
	private $parent;

	public function __construct($parent)
	{
		$this->parent = $parent;
	}

	public function getListData()
	{
		$list_caption = $this->parent->settings['caption'];
		$list_display = ($this->parent->settings['open'] ? '' : 'none');

		$bullet = $this->parent->getBullet($this->parent->settings['icon']);
		$amount = (int) ($this->parent->settings['amount'] ?? 10);

		$db = e107::getDb();
		$qb = $db->createQueryBuilder();

		$qb->select(
				'l.link_id',
				'l.link_name',
				'l.link_url',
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
			->andWhere($qb->expr()->regexp('c.link_category_class', e_CLASS_REGEXP));

		if ($this->parent->mode === 'new_page' || $this->parent->mode === 'new_menu')
		{
			$qb->andWhere($qb->expr()->gt('l.link_datestamp', (int) $this->parent->getlvisit()));
		}

		$qb->orderBy('l.link_datestamp', 'DESC')
			->setFirstResult(0)
			->setMaxResults($amount);

		$rows = $qb->fetchAll();

		if (empty($rows))
		{
			$list_data = defined('LIST_LINKS_2') ? LIST_LINKS_2 : LAN_LINKS_34;
		}
		else
		{
			$list_data = array();
			foreach ($rows as $row)
			{
				$record     = array();
				$rowheading = $this->parent->parse_heading($row['link_name']);

				$record['icon']     = $bullet;
				$record['heading']  = "<a href='" . htmlspecialchars($row['link_url'], ENT_QUOTES, 'UTF-8') . "' rel='external' title='" . htmlspecialchars($row['link_name'], ENT_QUOTES, 'UTF-8') . "'>" . $rowheading . '</a>';
				$record['author']   = '';
				$record['category'] = !empty($this->parent->settings['category']) ? "<a href='" . e107::url('links_page', 'category', $row) . "'>" . $row['link_category_name'] . '</a>' : '';
				$record['date']     = !empty($this->parent->settings['date']) ? $this->parent->getListDate($row['link_datestamp']) : '';
				$record['info']     = '';

				$list_data[] = $record;
			}
		}

		return array(
			'records' => $list_data,
			'caption' => $list_caption,
			'display' => $list_display
		);
	}
}
