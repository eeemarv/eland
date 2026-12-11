<?php declare(strict_types=1);

namespace App\Repository;

use App\DTO\AddressAry;
use App\DTO\Schema;
use App\Service\ConfigService;
use App\Service\SystemsService;
use Doctrine\DBAL\Connection as Db;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Types\Types;
use LogicException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mime\Address;

class UserRepository
{
  public function __construct(
    private readonly Db $db,
    private readonly ConfigService $config_service,
    private readonly SystemsService $systems_service,
    #[Autowire(param: 'assert.account.group')]
    private readonly string $assert_account_group,
    #[Autowire(param: 'assert.account.status2')]
    private readonly string $assert_account_status,
  )
  {
  }

  public function get_id_from_remote_schema(
    Schema $remote_schema,
    Schema $schema,
  ):int|false
  {
    $stmt = $this->db->prepare('select remote_schema
      from ' . $schema->str() . '.users
      where remote_schema = :remote_schema
        and remote_schema is not null
        and is_active');
    $stmt->bindValue('remote_schema', $remote_schema->str(), Types::STRING);
    $res = $stmt->executeQuery();
    return $res->fetchOne();
  }

  public function get_email_addresses(
    int $user_id,
    Schema $schema,
    bool $active_only = true,
  ): AddressAry {
    $sql_active = $active_only ? ' and u.status in (1, 2)' : '';

    $stmt = $this->db->prepare(
      'select c.value, u.name
      from ' . $schema->str() . '.contact c, ' .
        $schema->str() . '.type_contact tc, ' .
        $schema->str() . '.users u
      where c.id_type_contact = tc.id
        and tc.abbrev = \'mail\'
        and c.user_id = :user_id
        and c.user_id = u.id' .
        $sql_active,
    );
    $stmt->bindValue('user_id', $user_id, Types::INTEGER);
    $res = $stmt->executeQuery();
    $ary = [];

    while ($row = $res->fetchAssociative()) {
      $ary[] = new Address($row['value'], $row['name']);
    }

    return new AddressAry($ary);
  }

  public function get_users_with_email_addresses(
    array $user_ids,
    Schema $schema,
  ): array {
    $users = [];

    $res = $this->db->executeQuery(
      'select u.*,
      coalesce(jsonb_agg(c.value) filter(where c.value is not null), \'[]\') as email_addresses
      from ' . $schema->str() . '.users u
      left join ' . $schema->str() . '.contact c
        on c.user_id = u.id
          and c.id_type_contact = (select t.id
            from ' . $schema->str() . '.type_contact t
            where t.abbrev = \'mail\')
      where u.id in (:user_ids)
      group by u.id
      order by u.code asc', [
        'user_ids' => $user_ids,
      ], [
        'user_ids' => ArrayParameterType::INTEGER,
      ],
    );

    while ($row = $res->fetchAssociative()) {
      $users[$row['id']] = [
        ...$row,
        'email_addresses' => json_decode($row['email_addresses']),
      ];
    }

    return $users;
  }

  public function get_account_str(
    int $id,
    Schema $schema,
  ): string|false
  {
    $stmt = $this->db->prepare('select 
      code, name,
      remote_schema
      from ' . $schema->str() . '.users
      where id = :id');
    $stmt->bindValue('id', $id, Types::INTEGER);
    $res = $stmt->executeQuery();
    $row = $res->fetchAssociative();
    if ($row === false)
    {
      return false;
    }
    $code = $row['code'] ?? '';
    $name = $row['name'] ?? '';
    if (isset($row['remote_schema']))
    {
      $inter_ary = $this->systems_service->get_inter_ary(
        schema: $schema->str(),
      );
      if (isset($inter_ary[$row['remote_schema']]))
      {
        $remote_schema = new Schema($row['remote_schema']);
        $name = $this->config_service->get_str(
          config_id: 'system.name', 
          schema: $remote_schema,
        );
      }
    }

    return trim($code . ' ' . $name);
  }

  public function count_email(
    string $email,
    Schema $schema,
  ): int
  {
    $email_lowercase = strtolower($email);

    return $this->db->fetchOne(
      'select count(c.*)
			from ' . $schema->str() . '.contact c, ' .
        $schema->str() . '.type_contact tc
			where c.id_type_contact = tc.id
				and tc.abbrev = \'mail\'
				and lower(c.value) = :email_lowercase', [
        'email_lowercase' => $email_lowercase,
      ], [
        'email_lowercase' => Types::STRING,
      ],
    );
  }

  public function count_active_by_email(
    string $email,
    Schema $schema,
  ): int
  {
    $email_lowercase = strtolower($email);

    return $this->db->fetchOne(
      'select count(c.*)
			from ' . $schema->str() . '.contact c, ' .
        $schema->str() . '.type_contact tc, ' .
        $schema->str() . '.users u
			where c.id_type_contact = tc.id
				and tc.abbrev = \'mail\'
				and c.user_id = u.id
				and u.status in (1, 2)
				and lower(c.value) = :email_lowercase', [
        'email_lowercase' => $email_lowercase,
      ], [
        'email_lowercase' => Types::STRING,
      ],
    );
  }

  public function get_active_id_by_email(
    string $email,
    Schema $schema,
  ): int|false {
    $email_lowercase = strtolower($email);

    $id = $this->db->fetchOne(
      'select u.id
			from ' . $schema->str() . '.contact c, ' .
        $schema->str() . '.type_contact tc, ' .
        $schema->str() . '.users u
			where c.id_type_contact = tc.id
				and tc.abbrev = \'mail\'
				and c.user_id = u.id
				and u.status in (1, 2)
				and lower(c.value) = :email_lowercase', [
        'email_lowercase' => $email_lowercase,
      ], [
        'email_lowercase' => Types::STRING,
      ],
    );

    return $id;
  }

  public function count_active_by_name(
    string $name,
    Schema $schema,
  ): int
  {
    $name_lowercase = strtolower($name);

    return $this->db->fetchOne(
      'select count(u.*)
			from ' .
        $schema->str() .
        '.users u
			where u.status in (1, 2)
				and lower(u.name) = :name_lowercase', [
        'name_lowercase' => $name_lowercase,
      ], [
        'name_lowercase' => Types::STRING,
      ],
    );
  }

  public function get_active_id_by_name(
    string $name,
    Schema $schema,
  ): int|false
  {
    $name_lowercase = strtolower($name);

    $id = $this->db->fetchOne(
      'select u.id
			from ' . $schema->str() . '.users u
			where u.status in (1, 2)
				and lower(u.name) = :name_lowercase', [
        'name_lowercase' => $name_lowercase,
      ], [
        'name_lowercase' => Types::STRING,
      ],
    );

    return $id;
  }

  public function get_all_account_codes(
    Schema $schema,
  ):array
  {
    $account_codes = [];

    $stmt = $this->db->prepare('select code
      from ' . $schema->str() . '.users
      where code is not null
      order by code asc');

    $res = $stmt->executeQuery();

    while ($code = $res->fetchOne())
    {
      if (empty($code))
      {
        continue;
      }

      $account_codes[] = $code;
    }

    return $account_codes;
  }

  /**
   * To verify uniqueness
   */
  public function get_all_names(
    Schema $schema,
  ):array
  {
    $ary = [];

    $stmt = $this->db->prepare('select name
      from ' . $schema->str() . '.users
      where name is not null
      order by name asc');

    $res = $stmt->executeQuery();

    while ($name = $res->fetchOne())
    {
      if (empty($name))
      {
        continue;
      }

      $ary[] = $name;
    }

    return $ary;
  }

  /**
   * To verify uniqueness
   */
  public function get_all_emails(
    Schema $schema,
  ):array
  {
    $ary = [];

    $stmt = $this->db->prepare('select c.value
      from ' . $schema->str() . '.contact c
      inner join ' . $schema->str() . '.type_contact t
        on t.id = c.id_type_contact
      where c.value is not null
        and t.abbrev = \'mail\'
      order by c.value asc');

    $res = $stmt->executeQuery();

    while ($email = $res->fetchOne())
    {
      if (empty($email))
      {
        continue;
      }

      $ary[$email] = true;
    }

    return array_keys($ary);
  }

  public function count_active_by_code(
    string $code,
    Schema $schema,
  ): int
  {
    $code_lowercase = strtolower($code);

    return $this->db->fetchOne(
      'select count(u.*)
			from ' . $schema->str() . '.users u
			where u.status in (1, 2)
				and lower(u.code) = :code_lowercase', [
        'code_lowercase' => $code_lowercase,
      ], [
        'code_lowercase' => Types::STRING,
      ],
    );
  }

  public function get_by_typeahead_code(
    string $code,
    Schema $schema,
  ): int|false
  {
    $code_lowercase = strtolower($code);

    $id = $this->db->fetchOne(
      'select u.id
			from ' . $schema->str() . '.users u
			where lower(u.code) = :code_lowercase', [
        'code_lowercase' => $code_lowercase,
      ], [
        'code_lowercase' => Types::STRING,
      ],
    );

    return $id;
  }

  public function get_id_by_code(
    string $code,
    Schema $schema,
  ): int|false
  {
    $code_lowercase = strtolower($code);

    $id = $this->db->fetchOne(
      'select u.id
			from ' . $schema->str() . '.users u
			where lower(u.code) = :code_lowercase', [
        'code_lowercase' => $code_lowercase,
      ], [
        'code_lowercase' => Types::STRING,
      ],
    );

    return $id;
  }

  public function get_active_id_by_code(
    string $code,
    Schema $schema,
  ): int|false
  {
    $code_lowercase = strtolower($code);

    $id = $this->db->fetchOne(
      'select u.id
			from ' . $schema->str() .
        '.users u
			where u.status in (1, 2)
				and lower(u.code) = :code_lowercase', [
        'code_lowercase' => $code_lowercase,
      ], [
        'code_lowercase' => Types::STRING,
      ],
    );

    return $id;
  }

  public function get_used_postcodes(
    Schema $schema,
  ):array
  {
    $postcodes = [];

    $stmt = $this->db->prepare('select distinct postcode
      from ' . $schema->str() . '.users
      where postcode is not null
      and is_active
      order by postcode asc');

    $res = $stmt->executeQuery();

    while ($row = $res->fetchAssociative())
    {
      if (empty($row['postcode']))
      {
        continue;
      }

      $postcodes[] = $row['postcode'];
    }

    return $postcodes;
  }

  public function get(
    int $id,
    Schema $schema,
  ): array|false
  {
    $user = $this->db->fetchAssociative(
      'select u.*
			from ' . $schema->str() . '.users u
			where u.id = :id', [
        'id' => $id,
      ], [
        'id' => Types::INTEGER,
      ],
    );

    return $user;
  }

  public function add(
    string $name,
    string $email,
    int $created_by,
    Schema $schema,
  ): int {
    $this->db->beginTransaction();

    $stmt_1 = $this->db->prepare('insert into ' . $schema->str() . '.users
      (name, created_by)
      values
      (:name, :created_by)
      returning id');
    $stmt_1->bindValue('name', $name, Types::STRING);
    $stmt_1->bindValue('created_by', $created_by, Types::INTEGER);
    $res = $stmt_1->executeQuery();

    $user_id = (int) $res->fetchOne();

    $stmt_2 = $this->db->prepare(
      'insert into ' . $schema->str() . '.contact c
			(user_id, value, created_by, is_email, id_type_contact)
			values(:user_id, :email, :created_by, true, (
				select id from ' . $schema->str() . '.type_contact
				where abbrev = \'mail\'
			))',
    );

    $stmt_2->bindValue('user_id', $user_id, Types::INTEGER);
    $stmt_2->bindValue('email', $email, Types::STRING);
    $stmt_2->bindValue('created_by', $created_by, Types::INTEGER);
    $stmt_2->executeStatement();

    $this->db->commit();

    return $user_id;
  }

  public function set_password(
    int $id,
    string $password,
    Schema $schema,
  ): int
  {
    $affected_rows = (int) $this->db->update(
      $schema->str() . '.users', [
        'password' => $password,
      ], [
        'id' => $id,
      ], [
        'password' => Types::STRING,
        'id' => Types::INTEGER,
      ],
    );
    return $affected_rows;
  }

  public function set_postcode(
    int $id,
    string $postcode,
    Schema $schema,
  ): int
  {
    $affected_rows = (int) $this->db->update(
      $schema->str() . '.users', [
        'postcode' => $postcode,
      ], [
        'id' => $id,
      ], [
        'postcode' => Types::STRING,
        'id' => Types::INTEGER,
      ],
    );
    return $affected_rows;
  }

  public function del_postcode(
    int $id,
    Schema $schema,
  ): int
  {
    $affected_rows = (int) $this->db->update(
      $schema->str() . '.users', [
        'postcode' => null,
      ], [
        'id' => $id,
      ], [
        'postcode' => Types::STRING,
        'id' => Types::INTEGER,
      ],
    );
    return $affected_rows;
  }

  public function del_image_file(
    int $id,
    Schema $schema,
  ): int
  {
    $affected_rows = (int) $this->db->update(
      $schema->str() . '.users', [
        'image_file' => null,
      ], [
        'id' => $id,
      ], [
        'image_file' => Types::STRING,
        'id' => Types::INTEGER,
      ],
    );
    return $affected_rows;
  }

  public function set_code(
    int $id,
    string|null $code,
    Schema $schema,
  ): int
  {
    $affected_rows = (int) $this->db->update(
      $schema->str() . '.users', [
        'code' => $code,
      ], [
        'id' => $id,
      ], [
        'code' => Types::STRING,
        'id' => Types::INTEGER,
      ],
    );
    return $affected_rows;
  }

  public function set_name(
    int $id,
    string $name,
    Schema $schema,
  ): int
  {
    $affected_rows = (int) $this->db->update(
      $schema->str() . '.users', [
        'name' => $name,
      ], [
        'id' => $id,
      ], [
        'name' => Types::STRING,
        'id' => Types::INTEGER,
      ],
    );
    return $affected_rows;
  }

  public function set_full_name(
    int $id,
    string $full_name,
    string $full_name_access,
    Schema $schema,
  ): int {
    $affected_rows = (int) $this->db->update(
      $schema->str() . '.users', [
        'full_name' => $full_name,
        'full_name_access' => $full_name_access,
      ], [
        'id' => $id,
      ], [
        'full_name' => Types::STRING,
        'full_name_access' => Types::STRING,
        'id' => Types::INTEGER,
      ],
    );
    return $affected_rows;
  }

  public function set_comments(
    int $id,
    string|null $comments,
    Schema $schema,
  ): int {
    $affected_rows = (int) $this->db->update(
      $schema->str() . '.users', [
        'comments' => $comments,
      ], [
        'id' => $id,
      ], [
        'comments' => Types::STRING,
        'id' => Types::INTEGER,
      ],
    );
    return $affected_rows;
  }

  public function set_hobbies(
    int $id,
    string|null $hobbies,
    Schema $schema,
  ): int {
    $affected_rows = (int) $this->db->update(
      $schema->str() . '.users', [
        'hobbies' => $hobbies,
      ], [
        'id' => $id,
      ], [
        'hobbies' => Types::STRING,
        'id' => Types::INTEGER,
      ],
    );
    return $affected_rows;
  }

  public function set_admin_comments(
    int $id,
    string|null $admin_comments,
    Schema $schema,
  ): int {
    $affected_rows = (int) $this->db->update(
      $schema->str() . '.users', [
        'admin_comments' => $admin_comments,
      ], [
        'id' => $id,
      ], [
        'admin_comments' => Types::STRING,
        'id' => Types::INTEGER,
      ],
    );
    return $affected_rows;
  }

  public function set_role(
    int $id,
    string $role,
    Schema $schema,
  ): int
  {
    if (isset($role)) {
      if (!in_array($role, ['admin', 'user'])) {
        throw new LogicException('wrong role: ' . $role);
      }
    }

    $affected_rows = (int) $this->db->update(
      $schema->str() . '.users', [
        'role' => $role,
      ], [
        'id' => $id,
      ], [
        'role' => Types::STRING,
        'id' => Types::INTEGER,
      ],
    );
    return $affected_rows;
  }

  public function set_is_leaving(
    int $id,
    bool $is_leaving,
    Schema $schema,
  ): int
  {
    $status = match ($is_leaving) {
      true => 2,
      false => 1,
    };
    $affected_rows = (int) $this->db->executeStatement(
      'update ' . $schema->str() . '.users
      set is_leaving = :is_leaving, status = :status
      where id = :id', [
        'is_leaving' => $is_leaving,
        'status' => $status,
        'id' => $id,
      ], [
        'is_leaving' => Types::BOOLEAN,
        'status' => Types::INTEGER,
        'id' => Types::INTEGER,
      ],
    );
    return $affected_rows;
  }

  public function set_is_active(
    int $id,
    bool $is_active,
    Schema $schema,
  ): int
  {
    $status = match ($is_active) {
      true => 1,
      false => 0,
    };
    $affected_rows = (int) $this->db->executeStatement(
      'update ' . $schema->str() . '.users
      set is_leaving = :is_active, status = :status
      where id = :id', [
        'is_active' => $is_active,
        'status' => $status,
        'id' => $id,
      ], [
        'is_active' => Types::BOOLEAN,
        'status' => Types::INTEGER,
        'id' => Types::INTEGER,
      ],
    );
    return $affected_rows;
  }

  public function set_periodic_overview_en(
    int $id,
    bool $periodic_overview_en,
    Schema $schema,
  ): int {
    $affected_rows = (int) $this->db->update(
      $schema->str() . '.users', [
        'periodic_overview_en' => $periodic_overview_en,
      ], [
        'id' => $id,
      ], [
        'periodic_overview_en' => Types::BOOLEAN,
        'id' => Types::INTEGER,
      ],
    );
    return $affected_rows;
  }

  /**
   * not used yet
   */
  public function register(
    array $user,
    Schema $schema,
  ): int
  {
    $this->db->beginTransaction();

    $mobile = $user['mobile'];
    $phone = $user['phone'];
    $email = $user['email'];

    unset($user['mobile'], $user['phone'], $user['email']);

    $this->db->insert($schema->str() . '.users', $user);
    // TODO returning id
    $user_id = (int) $this->db->lastInsertId();

    $tc = [];
    $stmt = $this->db->prepare(
      'select abbrev, id
      from ' . $schema->str() . '.type_contact',
    );
    $res = $stmt->executeQuery();
    while ($row = $res->fetchAssociative()) {
      $tc[$row['abbrev']] = $row['id'];
    }

    $mail = [
      'user_id' => $user_id,
      'access' => 'admin',
      'value' => strtolower($email),
      'id_type_contact' => $tc['mail'],
    ];

    $this->db->insert($schema->str() . '.contact', $mail);

    if (isset($mobile) && $mobile) {
      $gsm = [
        'user_id' => $user_id,
        'access' => 'admin',
        'value' => $mobile,
        'id_type_contact' => $tc['gsm'],
      ];

      $this->db->insert($schema->str() . '.contact', $gsm);
    }

    if (isset($phone) && $phone) {
      $tel = [
        'user_id' => $user_id,
        'access' => 'admin',
        'value' => $phone,
        'id_type_contact' => $tc['tel'],
      ];

      $this->db->insert($schema->str() . '.contact', $tel);
    }

    $this->db->commit();

    return $user_id;
  }

  /**
   * not used yet
   */
  public function del(
    int $id,
    Schema $schema,
  ): int
  {
    $affected_rows = (int) $this->db->delete(
      $schema->str() . '.users', [
        'id' => $id,
      ], [
        'id' => Types::INTEGER,
      ],
    );

    return $affected_rows;
  }

  public function is_active(
    int $id,
    Schema $schema,
  ): bool
  {
    return $this->db->fetchOne(
      'select id
			from ' . $schema->str() . '.users
			where status in (1, 2)
				and id = :id', [
        'id' => $id,
      ], [
        'id' => Types::INTEGER,
      ],
    ) ? true : false;
  }

  public function set_bulk_full_name_access(
    string $full_name_access,
    array $user_ids,
    Schema $schema,
  ): int 
  {
    return (int) $this->db->executeStatement(
      'update ' . $schema->str() . '.users
      set full_name_access = :full_name_access
      where id in (:user_ids)', [
        'full_name_access' => $full_name_access,
        'user_ids' => $user_ids,
      ], [
        'full_name_access' => Types::STRING,
        'user_ids' => ArrayParameterType::INTEGER,
      ],
    );
  }

  public function set_bulk_comments(
    string|null $comments,
    array $user_ids,
    Schema $schema,
  ): int 
  {
    if (isset($comments)) {
      return (int) $this->db->executeStatement(
        'update ' . $schema->str() . '.users
        set comments = :comments
        where id in (:user_ids)', [
          'comments' => $comments,
          'user_ids' => $user_ids,
        ], [
          'comments' => Types::STRING,
          'user_ids' => ArrayParameterType::INTEGER,
        ],
      );
    }
    return (int) $this->db->executeStatement(
      'update ' . $schema->str() . '.users
      set comments = null
      where id in (:user_ids)', [
        'user_ids' => $user_ids,
      ], [
        'user_ids' => ArrayParameterType::INTEGER,
      ],
    );
  }

  public function set_bulk_admin_comments(
    string|null $admin_comments,
    array $user_ids,
    Schema $schema,
  ): int 
  {
    if (isset($admin_comments)) {
      return (int) $this->db->executeStatement(
        'update ' . $schema->str() . '.users
        set admin_comments = :admin_comments
        where id in (:user_ids)', [
          'admin_comments' => $admin_comments,
          'user_ids' => $user_ids,
        ], [
          'admin_comments' => Types::STRING,
          'user_ids' => ArrayParameterType::INTEGER,
        ],
      );
    }
    return (int) $this->db->executeStatement(
      'update ' . $schema->str() . '.users
      set admin_comments = null
      where id in (:user_ids)', [
        'user_ids' => $user_ids,
      ], [
        'user_ids' => ArrayParameterType::INTEGER,
      ],
    );
  }

  public function set_bulk_role(
    string $role,
    array $user_ids,
    Schema $schema,
  ): int 
  {
    return (int) $this->db->executeStatement(
      'update ' . $schema->str() . '.users
      set role = :role
      where id in (:user_ids)', [
        'role' => $role,
        'user_ids' => $user_ids,
      ], [
        'role' => Types::STRING,
        'user_ids' => ArrayParameterType::INTEGER,
      ],
    );
  }

  public function set_bulk_status(
    int $status,
    array $user_ids,
    Schema $schema,
  ): int 
  {
    return (int) $this->db->executeStatement(
      'update ' . $schema->str() . '.users
      set status = :status
      where id in (:user_ids)', [
        'status' => $status,
        'user_ids' => $user_ids,
      ], [
        'status' => Types::INTEGER,
        'user_ids' => ArrayParameterType::INTEGER,
      ],
    );
  }

  public function set_bulk_active(
    bool $is_active,
    array $user_ids,
    Schema $schema,
  ): int 
  {
    $status = $is_active ? 1 : 0;
    return (int) $this->db->executeStatement(
      'update ' . $schema->str() . '.users
      set is_active = :is_active,
      status = :status,
      is_leaving = false
      where id in (:user_ids)', [
        'is_active' => $is_active,
        'status' => $status,
        'user_ids' => $user_ids,
      ], [
        'is_active' => Types::BOOLEAN,
        'status' => Types::INTEGER,
        'user_ids' => ArrayParameterType::INTEGER,
      ],
    );
  }

  public function set_bulk_leaving(
    bool $is_leaving,
    array $user_ids,
    Schema $schema,
  ): int 
  {
    $status = $is_leaving ? 2 : 1;
    return (int) $this->db->executeStatement(
      'update ' . $schema->str() . '.users
      set is_leaving = :is_leaving,
      status = :status
      where id in (:user_ids)
        and is_active
        and remote_schema is null
        and remote_email is null', [
        'is_leaving' => $is_leaving,
        'status' => $status,
        'user_ids' => $user_ids,
      ], [
        'is_leaving' => Types::BOOLEAN,
        'status' => Types::INTEGER,
        'user_ids' => ArrayParameterType::INTEGER,
      ],
    );
  }

  public function set_bulk_periodic_overview_en(
    bool $periodic_overview_en,
    array $user_ids,
    Schema $schema,
  ): int 
  {
    return (int) $this->db->executeStatement(
      'update ' . $schema->str() . '.users
      set periodic_overview_en = :periodic_overview_en
      where id in (:user_ids)', [
        'periodic_overview_en' => $periodic_overview_en,
        'user_ids' => $user_ids,
      ], [
        'periodic_overview_en' => Types::BOOLEAN,
        'user_ids' => ArrayParameterType::INTEGER,
      ],
    );
  }

  /**
   * Load data for bulk actions
   * min_limit, max_limit and
   * email_addresses included
   */
  public function get_selected(
    array $user_ids,
    Schema $schema,
  ): array
  {
    $users = [];

    $res = $this->db->executeQuery(
      'select u.*,
      min_limit.min_limit,
      max_limit.max_limit,
      emails.email_addresses
      from ' . $schema->str() . '.users u
      left join lateral (
        select minl.min_limit
        from ' .
        $schema->str() .
        '.min_limit minl
        where minl.account_id = u.id
        order by minl.created_at desc
        limit 1
      ) min_limit on true
      left join lateral (
        select maxl.max_limit
        from ' . $schema->str() . '.max_limit maxl
        where maxl.account_id = u.id
        order by maxl.created_at desc
        limit 1
      ) max_limit on true
      left join lateral (
        select coalesce(jsonb_agg(c.value) 
          filter (where c.value is not null), \'[]\') 
          as email_addresses
        from ' . $schema->str() . '.contact c
        where c.user_id = u.id
          and c.id_type_contact = (select t.id 
            from ' . $schema->str() . '.type_contact t 
            where t.abbrev = \'mail\')
      ) emails on true    
      where u.id in (:user_ids)
      order by u.code asc', [
        'user_ids' => $user_ids,
      ], [
        'user_ids' => ArrayParameterType::INTEGER,
      ],
    );

    while ($row = $res->fetchAssociative()) {
      $users[$row['id']] = [
        ...$row,
        'email_addresses' => json_decode($row['email_addresses']),
      ];
    }

    return $users;
  }

  private function get_sql_ary_on_status(
    string $status,
    Schema $schema,
  ):array
  {
    $sql = [
      'params'  => [],
      'types'   => [],
    ];

    $sql['where'] = match ($status) {
      'all' => '1 = 1',
      'active' => 'u.is_active',
      'leaving' => 'u.is_leaving
        and u.remote_schema is null
        and u.remote_email is null',
      'new' => 'u.is_active
        and u.activated_at > :activated_at
        and u.remote_schema is null
        and u.remote_email is null',
      'intersystem' => 'u.remote_schema is not null
        or u.remote_email is not null',
      'pre-active' => 'not u.is_active
        and u.activated_at is null',
      'post-active' => 'not u.is_active
        and u.activated_at is not null',
    };

    if ($status === 'new') {
      $new_user_treshold = $this->config_service->get_new_user_treshold(
        schema: $schema,
      );
      $sql['params']['activated_at'] = $new_user_treshold;
      $sql['types']['activated_at'] = Types::DATETIME_IMMUTABLE;
    }

    return $sql;
  }

  public function get_all_by_status(
    string $status,
    Schema $schema,
  ): array
  {
    $sql = $this->get_sql_ary_on_status(
      status: $status,
      schema: $schema,
    );

    $users = [];

    $query =
      'select u.*,
      min_limit.min_limit,
      max_limit.max_limit,
      coalesce(balance.balance, 0) as balance
      from ' . $schema->str() . '.users u
      left join lateral (
        select minl.min_limit
        from ' . $schema->str() . '.min_limit minl
        where minl.account_id = u.id
        order by minl.created_at desc
        limit 1
      ) min_limit on true
      left join lateral (
        select maxl.max_limit
        from ' . $schema->str() . '.max_limit maxl
        where maxl.account_id = u.id
        order by maxl.created_at desc
        limit 1
      ) max_limit on true
      left join lateral (
        select bal.balance
        from ' . $schema->str() . '.balance bal
        where bal.account_id = u.id
        order by bal.created_at desc
        limit 1
      ) balance on true
      where ' . $sql['where'] . '
      order by u.code asc';

    $res = $this->db->executeQuery($query, $sql['params'], $sql['types']);

    while ($row = $res->fetchAssociative()) {
      $users[$row['id']] = $row;
    }

    return $users;
  }

  public function get_all_by_status_incl_last_mollie(
    string $status,
    Schema $schema,
  ):array
  {
    $sql = $this->get_sql_ary_on_status(
      status: $status,
      schema: $schema,
    );

    $users = [];

    $query = 'select u.*,
        p1.is_paid, p1.is_canceled,
        p1.created_at as last_created_at,
        p1.amount, p1.description
      from ' . $schema->str() . '.users u
      left join lateral (select p.*, r.description
        from ' . $schema->str() . '.mollie_payments p,
          ' . $schema->str() . '.mollie_payment_requests r
        where p.user_id = u.id
          and r.id = p.request_id
        order by p.created_at desc
        limit 1) p1
      on true
      where ' . $sql['where'] . '
      order by u.code asc';

    $res = $this->db->executeQuery($query, $sql['params'], $sql['types']);

    while($row = $res->fetchAssociative())
    {
      $users[$row['id']] = $row;
    }

    return $users;
  }

  public function get_for_autocomplete(
    string $account_group,
    bool $limits_enabled,
    Schema $schema,
  ): array
  {
    $inter_ary = $this->systems_service->get_inter_ary(
      schema: $schema->str(),
    );

    // all|active|active-users|users|intersystems|email-intersystems|inactive
    $account_groups = explode('|', $this->assert_account_group);

    if (!in_array($account_group, $account_groups))
    {
      throw new \InvalidArgumentException(
        'Invalid account group: ' . $account_group
      );
    }

    $sql_where = match ($account_group) {
      'all' => '1 = 1',
      'active' => 'u.is_active',
      'active-users' => 'u.remote_schema is null
        and u.remote_email is null
        and u.is_active',
      'users' => 'u.remote_schema is null
        and u.remote_email is null',
      'intersystems' => '(u.remote_schema is not null
        or u.remote_email is not null)
        and u.is_active',
      'email-intersystems' => 'u.remote_email is not null
        and u.is_active',
      'inactive' => 'not u.is_active',
    };

    $users = [];

    $sql_limit_columns = '';
    $sql_limits_join = '';

    if ($limits_enabled)
    {
      $sql_limit_columns = 
        'min_limit.min_limit,
        max_limit.max_limit,';
      $sql_limits_join = 
          'left join lateral (
          select minl.min_limit
          from ' . $schema->str() . '.min_limit minl
          where minl.account_id = u.id
          order by minl.created_at desc
          limit 1
        ) min_limit on true
        left join lateral (
          select maxl.max_limit
          from ' . $schema->str() . '.max_limit maxl
          where maxl.account_id = u.id
          order by maxl.created_at desc
          limit 1
        ) max_limit on true';
    }

    $query =
      'select u.id, u.code,
      u.name, u.is_leaving,
      u.is_active,
      activated_at,
      u.remote_schema, 
      u.remote_email, 
      u.remote_currency_name, 
      u.remote_currency_ratio, ' 
      . $sql_limit_columns . ' 
      coalesce(balance.balance, 0) as balance
      from ' . $schema->str() . '.users u '
      . $sql_limits_join . '
      left join lateral (
        select bal.balance
        from ' . $schema->str() . '.balance bal
        where bal.account_id = u.id
        order by bal.created_at desc
        limit 1
      ) balance on true
      where ' . $sql_where . '
      order by u.code asc';

    $res = $this->db->executeQuery($query);

    while ($row = $res->fetchAssociative()) {
      if (isset($row['remote_schema'])
        && isset($inter_ary[$row['remote_schema']])
      )
      {
        $row['name'] = $this->config_service->get_str('system.name', new Schema($row['remote_schema']));
      }
      $users[] = array_filter($row, fn($v) => !is_null($v));
    }

    return $users;
  }

  public function get_contacts_ary(
    int $current_user_id,
    Schema $current_user_schema,
    Schema $schema,
  ): array {
    $ary = [];
    $query =
      '
      with current_user_pos as (
        select latitude, longitude
        from ' . $current_user_schema->str() . '.contact
        where user_id = :current_user_id
          and latitude is not null
          and longitude is not null
        order by last_edit_at desc
        limit 1
      )
      select
        tc.abbrev,
        c.user_id,
        c.value,
        c.access,
        case
          when tc.abbrev = \'adr\'
            and pos.latitude is not null and pos.longitude is not null
            and c.latitude is not null and c.longitude is not null
          then
            round (public.earth_distance(public.ll_to_earth(pos.latitude, pos.longitude), public.ll_to_earth(c.latitude, c.longitude))::numeric)
          else null
        end as distance_meter
      from ' . $schema->str() . '.contact c
      join ' . $schema->str() . '.type_contact tc
        on tc.id = c.id_type_contact
      join ' . $schema->str() . '.users u
        on c.user_id = u.id
      left join current_user_pos pos on true
      order by c.last_edit_at asc';

    $res = $this->db->executeQuery(
      $query, [
        'current_user_id' => $current_user_id,
      ], [
        'current_user_id' => Types::INTEGER,
      ],
    );

    while ($row = $res->fetchAssociative()) {
      $ary[$row['user_id']][$row['abbrev']][] = [
        'value' => $row['value'],
        'access' => $row['access'],
        'distance' => $row['distance_meter'],
      ];
    }

    return $ary;
  }

  public function get_address(
    int $user_id,
    Schema $schema,
  ): string|false
  {
    return $this->db->fetchOne(
      'select c.value
      from ' . $schema->str() . '.contact c, ' .
        $schema->str() . '.type_contact tc
      where c.user_id = :user_id
        and c.id_type_contact = tc.id
        and tc.abbrev = \'adr\'
      limit 1', [
        'user_id' => $user_id,
      ], [
        'user_id' => Types::INTEGER,
      ],
    );
  }

  public function get_all_active_with_addresses(
    int $current_user_id,
    Schema $current_user_schema,
    Schema $schema,
  ): array {
    $ary = [];
    $stmt = $this->db->prepare(
      'with current_user_pos as (
        select latitude, longitude
        from ' . $current_user_schema->str() . '.contact
        where user_id = :current_user_id
          and latitude is not null
          and longitude is not null
        order by last_edit_at desc
        limit 1
      )
      select
      u.id as user_id, u.name, u.code,
      c.value as address, c.access,
      c.latitude, c.longitude,
      case
        when pos.latitude is not null and pos.longitude is not null
          and c.latitude is not null and c.longitude is not null
        then
          round (public.earth_distance(public.ll_to_earth(pos.latitude, pos.longitude), public.ll_to_earth(c.latitude, c.longitude))::numeric)
        else null
      end as distance
      from ' . $schema->str() . '.users u
      left join ' . $schema->str() . '.contact c
       on c.user_id = u.id
        and c.id_type_contact = (select tc.id
        from ' . $schema->str() . '.type_contact tc
        where tc.abbrev = \'adr\')
      left join current_user_pos pos on true
      where status in (1, 2)
      order by u.code asc',
    );
    $stmt->bindValue('current_user_id', $current_user_id, Types::INTEGER);
    $res = $stmt->executeQuery();
    while ($row = $res->fetchAssociative()) {
      $ary[$row['user_id']][] = $row;
    }
    return $ary;
  }

  public function get_with_page_data(
    int $id,
    string|null $status,
    int $current_user_id,
    Schema $current_user_schema,
    Schema $schema,
  ): array|false
  {
    $sql_where = match ($status) {
      'all' => '1 = 1',
      'active' => '%table%.is_active',
      'leaving' => '%table%.is_leaving
        and %table%.remote_schema is null
        and %table%.remote_email is null',
      'new' => '%table%.is_active
        and %table%.activated_at > :activated_at
        and %table%.remote_schema is null
        and %table%.remote_email is null',
      'intersystem' => '%table%.remote_schema is not null
        or %table%.remote_email is not null',
      'pre-active' => 'not %table%.is_active
        and %table%.activated_at is null',
      'post-active' => 'not %table%.is_active
        and %table%.activated_at is not null',
    };

    $sql_where_pu = strtr($sql_where, [
      '%table%' => 'pu',
    ]);
    $sql_where_nu = strtr($sql_where, [
      '%table%' => 'nu',
    ]);

    $sql_params = [
      'id' => $id,
      'current_user_id' => $current_user_id,
    ];
    $sql_types = [
      'id' => Types::INTEGER,
      'current_user_id' => Types::INTEGER,
    ];

    if ($status === 'new') {
      $new_user_treshold = $this->config_service->get_new_user_treshold(
        schema: $schema,
      );
      $sql_params['activated_at'] = $new_user_treshold;
      $sql_types['activated_at'] = Types::DATETIME_IMMUTABLE;
    }

    $data = $this->db->fetchAssociative(
      'select u.*,
      coalesce(cd.contacts, \'[]\'::jsonb) as contacts,
      coalesce(msg.count, 0) as message_count,
      coalesce(trns.count, 0) as transaction_count,
      login.max as last_login,
      min_limit.min_limit,
      max_limit.max_limit,
      coalesce(balance.balance, 0) as balance,
      coalesce(tags.tags, \'[]\'::jsonb) as tags,
      nav.prev_id,
      nav.next_id
			from ' . $schema->str() . '.users u
      left join lateral (
        select
          (select pu.id
            from ' . $schema->str() . '.users pu
            where pu.code < u.code
              and ' . $sql_where_pu . '
            order by pu.code desc
            limit 1
          ) as prev_id,
          (select nu.id
            from ' . $schema->str() . '.users nu
            where nu.code > u.code
              and ' . $sql_where_nu . '
            order by nu.code asc
            limit 1
          ) as next_id
      ) nav on true
      left join lateral (
        with current_user_pos as (
          select latitude, longitude
          from ' . $current_user_schema->str() . '.contact
          where user_id = :current_user_id
            and latitude is not null
            and longitude is not null
          order by last_edit_at desc
          limit 1
        )
        select jsonb_agg(
          jsonb_build_object(
            \'id\', c.id,
            \'access\', c.access,
            \'value\', c.value,
            \'comments\', c.comments,
            \'abbrev\', tc.abbrev,
            \'name\', tc.name,
            \'latitude\', c.latitude,
            \'longitude\', c.longitude,
            \'distance\',
              case
                when tc.abbrev = \'adr\'
                  and pos.latitude is not null and pos.longitude is not null
                  and c.latitude is not null and c.longitude is not null
                then
                  round (public.earth_distance(public.ll_to_earth(pos.latitude, pos.longitude), public.ll_to_earth(c.latitude, c.longitude))::numeric)
                else null
              end
          )
        ) as contacts
        from ' . $schema->str() . '.contact c
        join ' . $schema->str() . '.type_contact tc
          on c.id_type_contact = tc.id
        left join current_user_pos pos on true
        where c.user_id = u.id
      ) cd on true
      left join lateral (
        select count(m.*)
        from ' . $schema->str() . '.messages m
        where m.user_id = u.id
      ) msg on true
      left join lateral (
        select count(t.*)
        from ' . $schema->str() . '.transactions t
        where t.id_to = u.id or t.id_from = u.id
      ) trns on true
      left join lateral (
        select max(l.created_at)
        from ' . $schema->str() . '.login l
        where l.user_id = u.id
      ) login on true
      left join lateral (
        select minl.min_limit
        from ' . $schema->str() . '.min_limit minl
        where minl.account_id = u.id
        order by minl.created_at desc
        limit 1
      ) min_limit on true
      left join lateral (
        select maxl.max_limit
        from ' . $schema->str() . '.max_limit maxl
        where maxl.account_id = u.id
        order by maxl.created_at desc
        limit 1
      ) max_limit on true
      left join lateral (
        select bal.balance
        from ' . $schema->str() . '.balance bal
        where bal.account_id = u.id
        order by bal.created_at desc
        limit 1
      ) balance on true
      left join lateral (
        select jsonb_agg(
          jsonb_build_object(
            \'txt\', tg.txt,
            \'txt_color\', tg.txt_color,
            \'bg_color\', tg.bg_color,
            \'description\', tg.description,
            \'id\', tg.id
          ) order by tg.pos asc
        ) as tags
        from ' . $schema->str() . '.tags tg
        join ' . $schema->str() . '.users_tags ut
          on ut.tag_id = tg.id
        where ut.user_id = u.id
          and tg.is_active
      ) tags on true
      where u.id = :id',
      $sql_params,
      $sql_types,
    );

    if ($data !== false) {
      $data['contacts'] = json_decode($data['contacts'], true);
      $data['tags'] = json_decode($data['tags'], true);
    }

    return $data;
  }

  /**
   * For validation
   */
  public function is_unique_code(
    string $code,
    null|int $except_id,
    Schema $schema,
  ): bool
  {
    if (empty($code)) 
    {
      throw new LogicException(
        'Code can not be empty string.'
      );
    }

    $lower_code = strtolower($code);

    $query = 'select id
			from ' . $schema->str() . '.users
			where code is not null
				and lower(code) = :lower_code
        and (cast(:except_id as integer) is null
          or id <> :except_id)';

    $stmt = $this->db->prepare($query);
    $stmt->bindValue('lower_code', $lower_code, Types::STRING);
    $stmt->bindValue('except_id', $except_id, Types::INTEGER);
    $res = $stmt->executeQuery();
    $id = $res->fetchOne();

    if ($id === false)
    {
      return true;
    }

    return false;
  }

  /** 
   * For validation 
   */
  public function is_unique_name(
    string $name,
    null|int $except_id,
    Schema $schema,
  ): bool
  {
    if (empty($name))
    {
      throw new LogicException(
        'Name can not be empty string.'
      );
    }

    $lower_name = strtolower($name);

    $query = 'select id
			from ' . $schema->str() . '.users
			where name is not null
				and lower(name) = :lower_name
        and (cast(:except_id as integer) is null
          or id <> :except_id)';

    $stmt = $this->db->prepare($query);
    $stmt->bindValue('lower_name', $lower_name, Types::STRING);
    $stmt->bindValue('except_id', $except_id, Types::INTEGER);
    $res = $stmt->executeQuery();
    $id = $res->fetchOne();

    if ($id === false) 
    {
      return true;
    }

    return false;
  }

  /**
   * For validation
   */
  public function is_unique_email(
    string $email,
    null|int $except_id,
    Schema $schema,
  ): bool
  {
    if (empty($email))
    {
      throw new LogicException(
        'Email can not be empty string.'
      );
    }

    $lower_email = strtolower($email);

    $query = 'select c.id
			from ' . $schema->str() . '.contact c
      inner join ' . $schema->str() . '.type_contact t
        on t.id = c.id_type_contact
			where c.value is not null
        and t.abbrev = \'mail\'
				and lower(c.value) = :lower_email
        and (cast(:except_id as integer) is null 
          or c.user_id <> :except_id)';

    $stmt = $this->db->prepare($query);
    $stmt->bindValue('lower_email', $lower_email, Types::STRING);
    $stmt->bindValue('except_id', $except_id, Types::INTEGER);
    $res = $stmt->executeQuery();
    $id = $res->fetchOne();

    if ($id === false) 
    {
      return true;
    }

    return false;
  }
}
