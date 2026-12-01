<?php declare(strict_types=1);

namespace App\Repository;

use App\DTO\Schema;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection as Db;
use Doctrine\DBAL\Types\Types;

class MessageRepository
{
	public function __construct(
		private readonly Db $db
	)
	{
	}

	public function get_with_prev_next(
    int $id,
    Schema $schema,
  ):array|false
	{
    $stmt = $this->db->prepare('
      select 
        m.*,
        (select id 
          from ' . $schema->str() . '.messages 
          where id < :id 
          order by id desc 
          limit 1) 
          as prev_id,
        (select id 
          from ' . $schema->str() . '.messages 
          where id > :id 
          order by id asc 
          limit 1) 
          as next_id,
        (select count(*) 
          from ' . $schema->str() . '.messages_logs ml 
          where ml.message_id = m.id) 
          as log_count,
        jsonb_build_object(
          \'id\', u.id,
          \'name\', u.name,
          \'code\', u.code,
          \'is_active\', u.is_active,
          \'activated_at\', u.activated_at,
          \'is_leaving\', u.is_leaving,
          \'remote_schema\', u.remote_schema,
          \'remote_email\', u.remote_email
        ) as user,
        jsonb_build_object(
          \'id\', cu.id,
          \'name\', cu.name,
          \'code\', cu.code,
          \'is_active\', cu.is_active
        ) as created_by_user
      from ' . $schema->str() . '.messages m
      left join ' . $schema->str() . '.users u on u.id = m.user_id
      left join ' . $schema->str() . '.users cu on cu.id = m.created_by
      where m.id = :id
    ');

		$stmt->bindValue('id', $id, Types::INTEGER);
		$res = $stmt->executeQuery();
		$message = $res->fetchAssociative();

    if ($message === false)
    {
      return false;
    }

    $user = json_decode($message['user'], true);
    $created_by_user = json_decode($message['created_by_user'], true);

    $message = [
      ...$message,
      'user' => $user,
      'created_by_user' => $created_by_user,
    ];

    return $message;
	}

	public function get(
    int $id,
    Schema $schema,
  ):array|false
	{
    $stmt = $this->db->prepare('select *
      from ' . $schema->str() . '.messages
      where id = :id');
    $stmt->bindValue('id', $id, Types::INTEGER);
    $res = $stmt->executeQuery();
    $message = $res->fetchAssociative();
		return $message;
	}

  // not used yet
	public function del(
    int $id,
    Schema $schema,
  ):int
	{
		return (int) $this->db->delete($schema->str() . '.messages', [
      'id' => $id,
    ], [
      'id'  => Types::INTEGER,
    ]);
	}

  // not used
	public function update(
    array $message,
    int $id,
    Schema $schema,
  ):int
	{
		return (int) $this->db->update($schema->str() . '.messages', $message, [
      'id' => $id,
    ], [
      'id'  => Types::INTEGER,
    ]);
	}

	public function update_image_files(
		array $image_files,
		int $id,
		Schema $schema
	):void
	{
    $image_files = json_encode(array_values($image_files));

		$this->db->update($schema->str() . '.messages', [
      'image_files' => $image_files,
    ], [
      'id' => $id,
    ], [
      'image_files' => Types::JSONB,
      'id'  => Types::INTEGER,
    ]);
	}

	public function get_max_id(
    Schema $schema
  ):int
	{
		return $this->db->fetchOne('select max(id)
			from ' . $schema->str() . '.messages') ?: 0;
	}

  public function get_counts_for_each_user(
    Schema $schema,
  ):array
  {
    $msgs_count = [];
    $res = $this->db->executeQuery('select m.user_id,
      count(m.id) filter (where m.offer_want = \'offer\') as offers,
      count(m.id) filter (where m.offer_want = \'want\') as wants,
      count(m.id) as total
      from ' . $schema->str() . '.messages m
      group by m.user_id');

    while ($row = $res->fetchAssociative())
    {
      $msgs_count[$row['user_id']]['offers'] = $row['offers'];
      $msgs_count[$row['user_id']]['wants'] = $row['wants'];
      $msgs_count[$row['user_id']]['total'] = $row['total'];
    }

    return $msgs_count;
  }

  public function get_filtered_messages(
    string|null $text_search,
    int|null $user_id,
    int|null $category_id,
    array|null $service_stuff_ary,
    int $start,
    int $limit,
    string $order_by,
    bool $asc,
    Schema $schema,
  )
  {
    $allowed_sort_cols = [
      'amount'      => 't.amount',
      'description' => 't.description',
      'to_code'     => 'tu.code',
      'from_code'   => 'fu.code',
      'created_at'  => 't.created_at',
    ];

    if (!isset($allowed_sort_cols[$order_by]))
    {
      throw new \Exception('Not allowed order_by ' . $order_by);
    }

    $real_order_by = $allowed_sort_cols[$order_by];

    $sql = [
      'where'     => [
        'common'  => '1 = 1',
      ],
      'params'    => [],
      'types'     => [],
    ];

    if (isset($text_search))
    {
      $sql['where']['text_search'] = '(m.subject ilike :text_search or m.content ilike :text_search)';
      $sql['params']['text_search'] = '%' . $text_search . '%';
      $sql['types']['text_search'] = Types::STRING;
    }

    if (isset($user_id))
    {
      $sql['where']['user_id'][] = 'u.id = :user_id';
      $sql['params']['user_id'][] = $user_id;
      $sql['types']['user_id'][] = Types::INTEGER;
    }

        $filter_valid_expired = $expires_at_enabled
            && isset($filter_command->ve)
            && $filter_command->ve;

        if ($filter_valid_expired)
        {
            $sql['valid_expired'] = $sql_map;

            if (in_array('valid', $filter_command->ve))
            {
                $sql['valid_expired']['where_or'][] = '(m.expires_at >= timezone(\'utc\', now()) or m.expires_at is null)';
            }

            if (in_array('expired', $filter_command->ve))
            {
                $sql['valid_expired']['where_or'][] = 'm.expires_at < timezone(\'utc\', now())';
                $params['f']['expired'] = '1';
            }

            if (count($sql['valid_expired']['where_or']))
            {
                $sql['valid_expired']['where'][] = ' (' . implode(' or ', $sql['valid_expired']['where_or']) . ') ';
            }
        }

        $filter_offer_want = isset($filter_command->ow) && $filter_command->ow;

        if ($filter_offer_want)
        {
            $sql['offer_want'] = $sql_map;

            if (in_array('want', $filter_command->ow))
            {
                $sql['offer_want']['where_or'][] = 'm.offer_want = \'want\'';
            }

            if (in_array('offer', $filter_command->ow))
            {
                $sql['offer_want']['where_or'][] = 'm.offer_want = \'offer\'';
            }

            if (count($sql['offer_want']['where_or']))
            {
                $sql['offer_want']['where'][] = ' (' . implode(' or ', $sql['offer_want']['where_or']) . ') ';
            }
        }

        $filter_service_stuff = $service_stuff_enabled
            && (isset($filter_command->srvc)
            && $filter_command->srvc
        );

        if ($filter_service_stuff)
        {
            $sql['service_stuff'] = $sql_map;

            if (in_array('srvc', $filter_command->srvc))
            {
                $sql['service_stuff']['where_or'][] = 'm.service_stuff = \'service\'';
            }

            if (in_array('stff', $filter_command->srvc))
            {
                $sql['service_stuff']['where_or'][] = 'm.service_stuff = \'stuff\'';
            }

            if (in_array('null', $filter_command->srvc))
            {
                $sql['service_stuff']['where_or'][] = 'm.service_stuff is null';
            }

            if (count($sql['service_stuff']['where_or']))
            {
                $sql['service_stuff']['where'][] = '(' . implode(' or ', $sql['service_stuff']['where_or']) . ')';
            }
        }

        $filter_user_status = isset($filter_command->us)
            && $filter_command->us;

        if ($filter_user_status)
        {
            $sql_user_status_where = [];
            $sql['user_status'] = $sql_map;

            if (in_array('new', $filter_command->us))
            {
                $sql_user_status_where[] = '(u.activated_at > ? and u.status = 1)';
                $sql['user_status']['params'][] = $new_user_treshold;
                $sql['user_status']['types'][] = Types::DATETIME_IMMUTABLE;
            }

            if (in_array('leaving', $filter_command->us))
            {
                $sql_user_status_where[] = 'u.status = 2';
            }

            if (in_array('active', $filter_command->us))
            {
                $sql_user_status_where[] = '(u.activated_at <= ? and u.status = 1)';
                $sql['user_status']['params'][] = $new_user_treshold;
                $sql['user_status']['types'][] = Types::DATETIME_IMMUTABLE;
            }

            if (count($sql_user_status_where))
            {
                $sql['user_status']['where'][] = '(' . implode(' or ', $sql_user_status_where) . ')';
            }
        }

        $filter_access = isset($filter_command->access)
            && $filter_command->access;

        if ($filter_access)
        {
            $sql_access_where = [];
            $sql['access'] = $sql_map;

            if (in_array('admin', $filter_command->access))
            {
                $sql_access_where[] = 'm.access = \'admin\'';
            }

            if (in_array('user', $filter_command->access))
            {
                $sql_access_where[] = 'm.access = \'user\'';
            }

            if (in_array('guest', $filter_command->access))
            {
                $sql_access_where[] = 'm.access = \'guest\'';
            }

            if (count($sql_access_where))
            {
                $sql['access']['where'][] = '(' . implode(' or ', $sql_access_where) . ')';
            }
        }

        if ($pp->is_guest())
        {
            $sql['is_guest'] = $sql_map;
            $sql['is_guest']['where'][] = 'm.access = \'guest\'';
        }

        $sql['common']['where'][] = 'u.status in (1, 2)';

        $filter_category = isset($filter_command->cat)
            && $filter_command->cat
            && $category_enabled;

        if ($filter_category)
        {
            $sql['category'] = $sql_map;

            if ($filter_command->cat === 'null')
            {
                $sql['category']['where'][] = 'm.category_id is null';
            }
            else
            {
                $cat_lr = $db->fetchAssociative('select left_id, right_id
                    from ' . $pp->schema() . '.categories
                    where id = ?',
                    [$filter_command->cat],
                    [Types::INTEGER]);

                if (!$cat_lr)
                {
                    throw new BadRequestHttpException('Category not found, id:' . $filter_command->cat);
                }

                $sql['category']['where'][] = 'c.left_id >= ? and c.right_id <= ?';
                $sql['category']['params'][] = $cat_lr['left_id'];
                $sql['category']['params'][] = $cat_lr['right_id'];
                $sql['category']['types'][] = Types::INTEGER;
                $sql['category']['types'][] = Types::INTEGER;
            }
        }

        $sql['pagination'] = $sql_map;
        $sql['pagination']['params'][] = $pag_limit;
        $sql['pagination']['types'][] = Types::INTEGER;
        $sql['pagination']['params'][] = $pag_start;
        $sql['pagination']['types'][] = Types::INTEGER;

        $sql_where = implode(' and ', array_merge(...array_column($sql, 'where')));

        $sort_ary = self::COLUMNS_DEF_ARY[$sort_col]['sort'];

        $order_query = [];

        foreach ($sort_ary['col'] as $col)
        {
            $order_query[] = $col . ' ' . $sort_dir;
        }

        $query = 'select m.*, u.postcode
            from ' . $pp->schema() . '.messages m
            inner join ' . $pp->schema() . '.users u
                on m.user_id = u.id
            left join ' . $pp->schema() . '.categories c
                on m.category_id = c.id
            left join ' . $pp->schema() . '.categories cp
                on c.parent_id = cp.id
            where ' . $sql_where . '
            order by ' . implode(', ', $order_query) . '
            limit ? offset ?';

        $messages = [];

        $res = $db->executeQuery($query,
            array_merge(...array_column($sql, 'params')),
            array_merge(...array_column($sql, 'types')));

        while ($msg = $res->fetchAssociative())
        {
            $msg['label'] = MessagesShowController::get_label($msg['offer_want']);
            $messages[] = $msg;
        }

        $count_ary = [
            'offer'                 => 0,
            'want'                  => 0,
            'service'               => 0,
            'stuff'                 => 0,
            'null_service_stuff'    => 0,
            'valid'                 => 0,
            'expired'               => 0,
            'active'                => 0,
            'new'                   => 0,
            'leaving'               => 0,
            'admin'                 => 0,
            'user'                  => 0,
            'guest'                 => 0,
        ];

        $sql_omit_pagination = $sql;
        unset($sql_omit_pagination['pagination']);

        $sql_omit_offer_want = $sql_omit_pagination;
        unset($sql_omit_offer_want['offer_want']);

        $sql_omit_offer_want_where = implode(' and ', array_merge(...array_column($sql_omit_offer_want, 'where')));

        $count_offer_want_query = 'select count(m.*), m.offer_want
            from ' . $pp->schema() . '.messages m
            inner join ' . $pp->schema() . '.users u
                on m.user_id = u.id
            left join ' . $pp->schema() . '.categories c
                on c.id = m.category_id
            where ' . $sql_omit_offer_want_where . '
            group by m.offer_want';

        $res = $db->executeQuery($count_offer_want_query,
            array_merge(...array_column($sql_omit_offer_want, 'params')),
            array_merge(...array_column($sql_omit_offer_want, 'types')));

        while($row = $res->fetchAssociative())
        {
            $count_ary[$row['offer_want']] = $row['count'];
        }

        if ($service_stuff_enabled)
        {
            $sql_omit_service_stuff = $sql_omit_pagination;
            unset($sql_omit_service_stuff['service_stuff']);

            $sql_omit_service_stuff_where = implode(' and ', array_merge(...array_column($sql_omit_service_stuff, 'where')));

            $count_service_stuff_query = 'select count(m.*), m.service_stuff
                from ' . $pp->schema() . '.messages m
                inner join ' . $pp->schema() . '.users u
                    on m.user_id = u.id
                left join ' . $pp->schema() . '.categories c
                    on c.id = m.category_id
                where ' . $sql_omit_service_stuff_where . '
                group by m.service_stuff';

            $res = $db->executeQuery($count_service_stuff_query,
                array_merge(...array_column($sql_omit_service_stuff, 'params')),
                array_merge(...array_column($sql_omit_service_stuff, 'types')));

            while($row = $res->fetchAssociative())
            {
                $count_ary[$row['service_stuff'] ?? 'null_service_stuff'] = $row['count'];
            }
        }

        if ($expires_at_enabled)
        {
            $sql_omit_valid_expired = $sql_omit_pagination;
            unset($sql_omit_valid_expired['valid_expired']);

            $sql_omit_valid_expired_where = implode(' and ', array_merge(...array_column($sql_omit_valid_expired, 'where')));

            $count_valid_expired_query = 'select count(m.*),
                    (m.expires_at >= timezone(\'utc\', now()) or m.expires_at is null) as valid
                from ' . $pp->schema() . '.messages m
                inner join ' . $pp->schema() . '.users u
                    on m.user_id = u.id
                left join ' . $pp->schema() . '.categories c
                    on c.id = m.category_id
                where ' . $sql_omit_valid_expired_where . '
                group by valid';

            $res = $db->executeQuery($count_valid_expired_query,
                array_merge(...array_column($sql_omit_valid_expired, 'params')),
                array_merge(...array_column($sql_omit_valid_expired, 'types')));

            while($row = $res->fetchAssociative())
            {
                $count_ary[$row['valid'] ? 'valid' : 'expired'] = $row['count'];
            }
        }

        $sql_omit_user_status = $sql_omit_pagination;
        unset($sql_omit_user_status['user_status']);

        $sql_omit_user_status_where = implode(' and ', array_merge(...array_column($sql_omit_user_status, 'where')));

        $count_user_status_query = 'select count(m.*),
                (case
                    when u.status = 2 then \'leaving\'
                    when u.status = 1 and u.activated_at > ? then \'new\'
                    when u.status = 1 then \'active\'
                    else \'inactive\'
                end) as u_status
            from ' . $pp->schema() . '.messages m
            inner join ' . $pp->schema() . '.users u
                on m.user_id = u.id
            left join ' . $pp->schema() . '.categories c
                on c.id = m.category_id
            where ' . $sql_omit_user_status_where . '
            group by u_status';

        $res = $db->executeQuery($count_user_status_query,
            array_merge([$new_user_treshold], ...array_column($sql_omit_user_status, 'params')),
            array_merge([Types::DATETIME_IMMUTABLE], ...array_column($sql_omit_user_status, 'types')));

        while($row = $res->fetchAssociative())
        {
            $count_ary[$row['u_status']] = $row['count'];
        }

        $sql_omit_access = $sql_omit_pagination;
        unset($sql_omit_access['access']);

        $sql_omit_access_where = implode(' and ', array_merge(...array_column($sql_omit_access, 'where')));

        $count_access_query = 'select count(m.*), m.access
            from ' . $pp->schema() . '.messages m
            inner join ' . $pp->schema() . '.users u
                on m.user_id = u.id
            left join ' . $pp->schema() . '.categories c
                on c.id = m.category_id
            where ' . $sql_omit_access_where . '
            group by m.access';

        $res = $db->executeQuery($count_access_query,
            array_merge(...array_column($sql_omit_access, 'params')),
            array_merge(...array_column($sql_omit_access, 'types')));

        while($row = $res->fetchAssociative())
        {
            $count_ary[$row['access']] = $row['count'];
        }

        $sql_omit_category = $sql_omit_pagination;
        unset($sql_omit_category['category']);

        $sql_omit_category_where = implode(' and ', array_merge(...array_column($sql_omit_category, 'where')));

        $cat_count_ary = [];
        $no_cat_count = 0;

        $count_category_query = 'select count(m.*), m.category_id
            from ' . $pp->schema() . '.messages m
            inner join ' .  $pp->schema() . '.users u
                on m.user_id = u.id
            where ' . $sql_omit_category_where . '
            group by m.category_id';

        $res = $db->executeQuery($count_category_query,
            array_merge(...array_column($sql_omit_category, 'params')),
            array_merge(...array_column($sql_omit_category, 'types')));

        while($row = $res->fetchAssociative())
        {
            if (isset($row['category_id']))
            {
                $cat_count_ary[$row['category_id']] = $row['count'];
                continue;
            }

            $cat_count_ary['null'] = $row['count'];
        }

        if (isset($filter_command->cat)
            && $category_enabled)
        {
            $row_count = $db->fetchOne('select count(m.*)
                from ' . $pp->schema() . '.messages m
                inner join ' . $pp->schema() . '.users u
                    on m.user_id = u.id
                left join ' . $pp->schema() . '.categories c
                    on c.id = m.category_id
                where ' . $sql_where,
                array_merge(...array_column($sql_omit_pagination, 'params')),
                array_merge(...array_column($sql_omit_pagination, 'types')));
        }
        else
        {
            $row_count = array_sum($cat_count_ary);
            $row_count += $no_cat_count;
        }
  }
}
