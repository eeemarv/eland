<?php declare(strict_types=1);

namespace App\Form\Handler\UsersBulk;

use App\Command\UsersBulk\UsersBulkTagsAddCommand;
use App\Form\Type\UsersBulk\UsersBulkTagsAddType;
use App\Repository\TagRepository;
use App\Repository\UserRepository;
use App\Service\PageParamsService;
use App\Service\SessionUserService;
use Symfony\Component\Form\FormFactoryInterface;
use Twig\Environment as Twig;

class UsersBulkTagsAddFormHandler extends UsersBulkBaseFormHandler
{
  public function __construct(
    FormFactoryInterface $form_factory,
    UserRepository $user_repository,
    PageParamsService $pp,
    private readonly SessionUserService $su,
    private readonly TagRepository $tag_repository,
    private readonly Twig $twig,
  )
  {
    parent::__construct(
      form_factory: $form_factory,
      user_repository: $user_repository,
      pp: $pp,
    );
  }

  public function get_form_type():string
  {
    return UsersBulkTagsAddType::class;
  }

  public function get_data():UsersBulkTagsAddCommand
  {
    return new UsersBulkTagsAddCommand();
  }

  public function get_log_comment_enabled(): bool
  {
    return true;
  }

  public function process_submit():void
  {
    [$tag_id] = $this->data->tags;

    $tag_ary = $this->tag_repository->get(
      id: $tag_id,
      tag_type: 'users',
      schema: $this->pp->schema_o(),
    );

    if ($tag_ary === false)
    {
      throw new \Exception(
        'Tag with id ' . $tag_id . ' not found'
      );
    }

    $user_ids_added_tag = $this->tag_repository->add_tag_for_users(
      user_ids: $this->s_user_ids,
      tag_id: $tag_id,
      comment: $this->log_comment,
      route: $this->pp->route(),
      created_by: $this->su->id() ?: null,
      schema: $this->pp->schema_o(),
    );

    $tag = $this->twig->render('component/tag.html.twig', [
      'tag' => $tag_ary,
    ]);

    $user_ids_not_added_tag = array_diff($this->s_user_ids, $user_ids_added_tag);

    if (count($user_ids_added_tag))
    {
      $this->add_flash_success(
        key: 'users_list.bulk.tags_add.flash.success',
        params: [
          'count' => count($user_ids_added_tag),
          'tag'   => $tag,
        ],
        is_raw: true,
      );
      foreach ($user_ids_added_tag as $uid)
      {
        $this->add_flash_success(
          user: $this->s_user_ary[$uid],
        );
      }
    }

    if (count($user_ids_not_added_tag))
    {
      $this->add_flash_warning(
        key: 'users_list.bulk.tags_add.flash.warning',
        params: [
          'count' => count($user_ids_not_added_tag),
          'tag' => $tag,
        ],
        is_raw: true,
      );

      foreach ($user_ids_not_added_tag as $uid)
      {
        $this->add_flash_warning(
          user: $this->s_user_ary[$uid],
        );
      }
    }
  }
}
