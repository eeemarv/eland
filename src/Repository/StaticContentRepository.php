<?php declare(strict_types=1);

namespace App\Repository;

use App\DTO\Schema;
use Doctrine\DBAL\Connection as Db;
use Doctrine\DBAL\Types\Types;

class StaticContentRepository
{
	public function __construct(
		private readonly Db $db
	)
	{
	}

	private function get_sql(
		string $lang,
		string|null $role,
		string|null $route,
		int|null $page_id,
		string|null $block,
    string|null $content,
    int|null $edit_by, 
	):array
	{
    $sql = [
      'where' => [],
      'params'  => [],
      'types' => [],
    ];

    $sql['where']['lang'] = 'lang = :lang';
    $sql['params']['lang'] = $lang;
    $sql['types']['lang'] = Types::STRING;

    $w_role = 'role ';
    $w_role .= isset($role) ? '= :role' : 'is null';
		$sql['where']['role'] = $w_role;
    $sql['params']['role'] = $role;
    $sql['types']['role'] = Types::STRING;

    $w_route = 'route ';
    $w_route .= isset($route) ? '= :route' : 'is null';
    $sql['where']['route'] = $w_route;
    $sql['params']['route'] = $route;
    $sql['types']['route'] = Types::STRING;

    $w_page_id = 'page_id ';
    $w_page_id .= isset($page_id) ? '= :page_id' : 'is null';
    $sql['where']['page_id'] = $w_page_id;
    $sql['params']['page_id'] = $page_id;
    $sql['types']['page_id'] = Types::INTEGER;

    if (isset($block))
    {
      $sql['where']['block'] = 'block = :block';
      $sql['params']['block'] = $block;
      $sql['types']['block'] = Types::STRING;      
    }

    $sql['params']['content'] = $content;
    $sql['types']['content'] = Types::STRING;

    $sql['params']['last_edit_by'] = $edit_by;
    $sql['types']['last_edit_by'] = Types::INTEGER;    

    $sql['params']['created_by'] = $edit_by;
    $sql['types']['created_by'] = Types::INTEGER; 

		return $sql;
	}

	public function set_content_block(
		string $lang,
		string|null $role,
		string|null $route,
		int|null $page_id,
		string $block,
		string|null $content,
    int|null $edit_by,
		Schema $schema,
	):void
	{
		$sql = $this->get_sql(
      lang: $lang, 
      role: $role, 
      route: $route, 
      page_id: $page_id, 
      block: $block,
      content: $content,
      edit_by: $edit_by,
    );

		$sql_where = implode(' and ', $sql['where']);

		if (!$content)
		{
			$this->db->executeStatement('delete
				from ' . $schema->str() . '.s_content
				where ' . $sql_where, 
        $sql['params'], 
        $sql['types'],
      );

			return;
		}

		$affected_rows = $this->db->executeStatement('update ' . $schema->str() . '.s_content
			set content = :content, last_edit_by = :last_edit_by
			where ' . $sql_where,
			$sql['params'], 
      $sql['types'],
		);

		if ($affected_rows !== 0)
		{
			return;
		}

    $this->db->executeStatement('insert into ' . $schema->str() . '.s_content
      (content, created_by, last_edit_by, 
      lang, role, route, page_id, block)
      values
      (:content, :created_by, :last_edit_by,
      :lang, :role, :route, :page_id, :block)', 
      $sql['params'], 
      $sql['types'],
    );

		return;
	}

	public function get_content_block_ary(
		string $lang,
		null|string $role,
		null|string $route,
		null|int $page_id,
		Schema $schema,
	):array
	{
		$sql = $this->get_sql(
      lang: $lang, 
      role: $role, 
      route: $route, 
      page_id: $page_id, 
      block: null,
      content: null,
      edit_by: null,
    );

		$sql_where = implode(' and ', $sql['where']);

		$block_ary = [];

		$res = $this->db->executeQuery('select content, block
			from ' . $schema->str() . '.s_content
			where ' . $sql_where,
			$sql['params'], 
      $sql['types'],
		);

		while ($row = $res->fetchAssociative())
		{
			$block_ary[$row['block']] = $row['content'];
		}

		return $block_ary;
	}
}
