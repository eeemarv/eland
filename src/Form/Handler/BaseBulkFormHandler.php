<?php declare(strict_types=1);

namespace App\Form\Handler;

abstract class BaseBulkFormHandler extends BaseFormHandler
{
  protected array $selected_ids = [];

  public function process_data():void
  {
    $selected = $this->data->selected;
    $select_ary = explode(',', $selected);
    foreach ($select_ary as $sel_id)
    {
      $this->selected_ids[] = (int) trim($sel_id);
    }
  }
}