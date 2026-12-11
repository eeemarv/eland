<?php declare(strict_types=1);

namespace App\Service;

use App\DTO\Schema;
use App\Repository\StaticContentRepository;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

class StaticContentService
{
	const PREFIX = 'static_content.';
	const TTL = 86400; // 1 day
	const BETA = 1;

	private $local_cache = [];

	public function __construct(
    private readonly StaticContentRepository $static_content_repository,
    private readonly TagAwareCacheInterface $cache,
  )
	{
	}

	public function clear_cache(null|Schema $schema):void
	{
		$this->local_cache = [];

		if (isset($schema))
		{
			$this->cache->invalidateTags(['static_content.' . $schema->str()]);
		}
		else
		{
			$this->cache->invalidateTags(['static_content']);
		}
	}

	private function get_cache_key(
		string $lang,
		null|string $role,
		null|string $route,
		null|int $page_id,
		Schema $schema
	):string
	{
		$key = $schema->str();
		$key .= '.' . $lang;
		$key .= isset($role) ? '.' . $role : '.all_roles';
		$key .= isset($route) ? '.' . $route : '.all_routes';
		$key .= isset($page_id) ? '.' . $page_id : '';
		return $key;
	}

	public function set(
		null|string $role,
		null|string $route,
		null|int $page_id,
		string $block,
		string $content,
		int|null $edit_by,
		Schema $schema
	):void
	{
		$lang = 'nl';

		/**
		 * @depreciated empty string for $role and $route
		 * (should be null)
		 * */

		if ($role === '')
		{
			$role = null;
		}

		if ($route === '')
		{
			$route = null;
		}

		/**
		 * @depreciated _admin routes
		 * */

		if (isset($route) && substr($route, -6) === '_admin')
		{
			$route = substr($route, 0, strlen($route) - 6);
		}

		/** */

		$current_content = $this->get(
      role: $role, 
      route: $route, 
      page_id: $page_id, 
      block: $block, 
      schema: $schema,
    );

		if ($current_content === $content)
		{
			return;
		}

		$key = $this->get_cache_key(
      lang: $lang, 
      role: $role, 
      route: $route, 
      page_id: $page_id, 
      schema: $schema,
    );

		$this->static_content_repository->set_content_block(
      lang: $lang,
      role: $role,
      route: $route,
      page_id: $page_id,
      block: $block,
      content: $content,
      edit_by: $edit_by,
      schema: $schema,
		);

		unset($this->local_cache[$key]);
		$this->cache->delete(self::PREFIX . $key);

		return;
	}

	public function get(
		null|string $role,
		null|string $route,
		null|int $page_id,
		string $block,
		Schema $schema
	):string
	{
		$lang = 'nl';

		/**
		 * @depreciated empty string for $role and $route
		 * (should be null)
		 * */

		 if ($role === '')
		 {
			 $role = null;
		 }

		 if ($route === '')
		 {
			 $route = null;
		 }

		 /**
		  * @depreciated _admin routes
		  * */

		if (isset($route) && substr($route, -6) === '_admin')
		{
			$route = substr($route, 0, strlen($route) - 6);
		}

		$key = $this->get_cache_key(
      lang: $lang, 
      role: $role, 
      route: $route, 
      page_id: $page_id, 
      schema: $schema,
    );

		if (isset($this->local_cache[$key]))
		{
			return $this->local_cache[$key][$block] ?? '';
		}

		$this->local_cache[$key] = $this->cache->get(self::PREFIX . $key, function(ItemInterface $item) use ($schema, $key, $lang, $role, $route, $page_id){
			$item->tag(['static_content', 'static_content.' . $schema->str()]);
			$item->expiresAfter(self::TTL);
			return $this->static_content_repository->get_content_block_ary(
        lang: $lang, 
        role: $role, 
        route: $route, 
        page_id: $page_id, 
        schema: $schema,
      );
		}, self::BETA);

		return $this->local_cache[$key][$block] ?? '';
	}


/*
	public function clear_cache(string $schema):void
	{
		$this->local_cache = [];
		$this->redis->del(self::PREFIX . $schema);
	}

	private function get_sql(
		string $lang,
		string $role,
		string $route,
		string $block
	):array
	{
		$sql = [
			'where'	=> [
				'lang = ?',
				'block = ?',
			],
			'columns'	=> [
				'lang',
				'block',
			],
			'params' => [
				$lang,
				$block,
			],
			'types'	=> [
				Types::STRING,
				Types::STRING,
			],
		];

		if ($role === '')
		{
			$sql['where'][] = 'role is null';
		}
		else
		{
			$sql['where'][] = 'role = ?';
			$sql['columns'][] = 'role';
			$sql['params'][] = $role;
			$sql['types'][] = Types::STRING;
		}

		if ($route === '')
		{
			$sql['where'][] = 'route is null';
		}
		else
		{
			$sql['where'][] = 'route = ?';
			$sql['columns'][] = 'route';
			$sql['params'][] = $route;
			$sql['types'][] = Types::STRING;
		}

		return $sql;
	}

	public function set(
		string $role,
		string $route,
		string $block,
		string $content,
		SessionUserService $su,
		string $schema
	):void
	{
		if (substr($route, -6) === '_admin')
		{
			$route = substr($route, 0, strlen($route) - 6);
		}

		$current_content = $this->get($role, $route, $block, $schema);

		if ($current_content === $content)
		{
			return;
		}

		$lang = 'nl';

		$sql = $this->get_sql($lang, $role, $route, $block);
		$sql_where = implode(' and ', $sql['where']);

		if ($content === '')
		{
			$this->db->executeStatement('delete
				from ' . $schema . '.s_content
				where ' . $sql_where, $sql['params'], $sql['types']);
		}
		else
		{
			$sql_params = [$content, $su->id(), ...$sql['params']];
			$sql_types = [Types::STRING, Types::INTEGER, ...$sql['types']];

			$affected_rows = $this->db->executeStatement('update ' . $schema . '.s_content
				set content = ?, last_edit_by = ?
				where ' . $sql_where,
				$sql_params, $sql_types
			);

			if ($affected_rows === 0)
			{
				$sql_columns = ['content', 'last_edit_by', ...$sql['columns']];
				$insert_ary = array_combine($sql_columns, $sql_params);
				$insert_ary['created_by'] = $su->id();
				$sql_types[] = Types::INTEGER;

				$this->db->insert($schema . '.s_content',
					$insert_ary,
					$sql_types
				);
			}
		}

		$key = self::PREFIX . $schema;
		$field = $lang;
		$field .= $role === '' ? '' : '.' . $role;
		$field .= $route === '' ? '' : '.' . $route;
		$field .= '.' . $block;

		unset($this->local_cache[$field]);
		$this->redis->hdel($key, $field);

		return;
	}

	public function get(
		string $role,
		string $route,
		string $block,
		string $schema
	):string
	{
		$lang = 'nl';

		if (substr($route, -6) === '_admin')
		{
			$route = substr($route, 0, strlen($route) - 6);
		}

		$key = self::PREFIX . $schema;
		$field = $lang;
		$field .= $role === '' ? '' : '.' . $role;
		$field .= $route === '' ? '' : '.' . $route;
		$field .= '.' . $block;

		if (isset($this->local_cache[$field]))
		{
			return $this->local_cache[$field];
		}

		$str = $this->redis->hget($key, $field);

		if (is_string($str))
		{
			$this->local_cache[$field] = $str;
			return $str;
		}

		$sql = $this->get_sql($lang, $role, $route, $block);

		$sql_where = implode(' and ', $sql['where']);

		$content = $this->db->fetchOne('select content
			from ' . $schema . '.s_content
			where ' . $sql_where,
			$sql['params'], $sql['types']
		);

		if ($content === false)
		{
			$content = '';
		}

		$this->local_cache[$field] = $content;
		$this->redis->hset($key, $field, $content);
		return $content;
	}
*/
}
