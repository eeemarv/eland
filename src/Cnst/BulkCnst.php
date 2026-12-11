<?php declare(strict_types=1);

namespace App\Cnst;

class BulkCnst
{
  const TPL_CHECKBOX_ITEM = <<<'TPL'
  <span>
  <label for="sel[%id%]">
  <input type="checkbox" name="sel[%id%]" id="sel[%id%]" value="1"%attr%>&nbsp;&nbsp;
  %label%
  </label>
  </span>
  TPL;

  const TPL_CHECKBOX_ITEM_2 = <<<'TPL'
  <span>
  <label for="sel_%id%">
  <input type="checkbox" name="sel[%id%]" id="sel_%id%" value="%id%"%attr%>&nbsp;&nbsp;
  %label%
  </label>
  </span>
  TPL;

  const TPL_INPUT_FA =  <<<'TPL'
  <div class="form-group">
  <label for="%name%" class="control-label">%label%</label>
  <div class="input-group">
  <span class="input-group-addon">
  <span class="fa fa-%fa%"></span></span>
  <input type="%type%" id="%name%" name="%name%" value="%value%" class="form-control"%attr%>
  </div>
  %explain%
  </div>
  TPL;

  const TPL_INPUT_ADDON =  <<<'TPL'
  <div class="form-group">
  <label for="%name%" class="control-label">%label%</label>
  <div class="input-group">
  <span class="input-group-addon">
  %addon%</span>
  <input type="%type%" id="%name%" name="%name%" class="form-control" value="%value%"%attr%>
  </div>
  %explain%
  </div>
  TPL;

  const TPL_CHECKBOX = <<<'TPL'
  <div class="form-group">
  <label for="%name%" class="control-label">
  <input type="checkbox" id="%name%" name="%name%"%attr%>
  &nbsp;%label%</label>
  </div>
  TPL;

  const TPL_CHECKBOX_DIV_ATTR = <<<'TPL'
  <div class="form-group"%div_attr%>
  <label for="%name%" class="control-label">
  <input type="checkbox" id="%name%" name="%name%"%attr%>
  &nbsp;%label%</label>
  </div>
  TPL;

  const TPL_SELECT = <<<'TPL'
  <div class="form-group">
  <label for="%name%" class="control-label">
  %label%</label>
  <div class="input-group">
  <span class="input-group-addon">
  <span class="fa fa-%fa%"></span></span>
  <select name="%name%" id="%name%"
  class="form-control"%attr%>
  %options%
  </select>
  </div>
  %explain%
  </div>
  TPL;

  const TPL_RADIO_INLINE = <<<'TPL'
  <label class="radio-inline">
  <input type="radio" name="%name%"
  value="%value%"%attr%>
  &nbsp;%label%</label>
  TPL;

  const TPL_CHECKBOX_BTN_INLINE = <<<'TPL'
  <label class="checkbox-inline" for="%name%">
  <input type="checkbox" name="%name%" value="1" id="%name%"%attr%>
  &nbsp;
  <span class="btn btn-%btn_class%">%label%</span></label>
  TPL;

  const TPL_CHECKBOX_INLINE = <<<'TPL'
  <label class="checkbox-inline" for="%name%">
  <input type="checkbox" name="%name%" id="%name%"%attr%>
  &nbsp;
  %label%</label>
  TPL;
}
