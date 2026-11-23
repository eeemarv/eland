<?php declare(strict_types=1);

namespace App\Routing;

enum AccessLevel: int
{
  case Admin = 3;
  case User = 2;
  case Guest = 1;
  case Anonymous = 0;

  /**
   * Returns the allowed {role_short} codes based on hierarchy.
   * Returns an empty array for 'anonymous' since /{role_short}/ is omitted.
   *
   * @return string[]
   */
  public function get_allowed_role_short_ary(): array
  {
    return match ($this) {
      self::Admin => ['a'],
      self::User => ['a', 'u'],
      self::Guest => ['a', 'u', 'g'],
      self::Anonymous => [],
    };
  }

  public function get_role(): string
  {
    return match ($this) {
      self::Admin => 'admin',
      self::User => 'user',
      self::Guest => 'guest',
      self::Anonymous => 'anonymous',
    };
  }

  public function get_role_short(): string|null
  {
    return match ($this) {
      self::Admin => 'a',
      self::User => 'u',
      self::Guest => 'g',
      self::Anonymous => null,
    };
  }
}
