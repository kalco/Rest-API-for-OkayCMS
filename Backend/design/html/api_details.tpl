{$meta_title = $key->name scope=global}

{*Page heading*}
<div class="row">
    <div class="col-lg-12 col-md-12">
        <div class="wrap_heading">
            <div class="box_heading heading_page">
                {$key->name|escape} ({$btr->rs__ra__api_key|escape})
            </div>
        </div>
    </div>
</div>

{*Messages*}
{if $message_success}
<div class="row">
    <div class="col-lg-12 col-md-12 col-sm-12">
        <div class="alert alert--center alert--icon alert--success">
            <div class="alert__content">
                <div class="alert__title">
                    {if $message_success == 'updated'}
                    {$btr->rs__ra__api_key_updated|escape}
                    {elseif $message_success == 'logs_deleted'}
                    {$btr->logs_cleared_for_key|escape}
                    {/if}
                </div>
            </div>
            {if $smarty.get.return}
            <a class="alert__button" href="{$smarty.get.return}">
                {include file='svg_icon.tpl' svgId='return'}
                <span>{$btr->general_back|escape}</span>
            </a>
            {/if}
        </div>
    </div>
</div>
{/if}

{if $message_error}
<div class="row">
    <div class="col-lg-12 col-md-12 col-sm-12">
        <div class="alert alert--center alert--icon alert--error">
            <div class="alert__content">
                <div class="alert__title">
                    {if $message_error=='empty_name'}
                    {$btr->rs__ra__api_key_name_required|escape}
                    {else}
                    {$message_error|escape}
                    {/if}
                </div>
            </div>
        </div>
    </div>
</div>
{/if}

{*API Key Form*}
<form method="post" class="fn_fast_button" enctype="multipart/form-data">
    <input type="hidden" name="session_id" value="{$smarty.session.id}">
    <input type="hidden" name="action" value="update_key">

    <div class="row">
        <div class="col-xs-12">
            <div class="boxed match_matchHeight_true">
                <div class="row d_flex">
                    <div class="col-lg-10 col-md-9 col-sm-12">
                        <div class="">
                            <div class="heading_label heading_label--required">
                                <span>{$btr->rs__ra__key_name|escape}</span>
                            </div>
                            <div class="form-group">
                                <input class="form-control" name="name" type="text" value="{$key->name|escape}" />
                                <input name="id" type="hidden" value="{$key->id|escape}" />
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-xs-12 col-lg-6">
                                <div class="heading_label">
                                    <span>{$btr->rs__ra__api_key|escape}</span>
                                </div>
                                <div class="form-group">
                                    <input class="form-control" name="api_key" type="text"
                                        value="{$key->api_key|escape}" readonly />
                                </div>
                            </div>
                            <div class="col-lg-6 col-sm-12">
                                {assign var=methods_arr value=","|explode:$key->allowed_methods}

                                <div class="activity_of_switch mb-1">
                                    <div class="activity_of_switch_item">
                                        <div class="okay_switch clearfix">
                                            <label class="switch_label">{$btr->rs__ra__method_read|escape} (GET)</label>
                                            <label class="switch switch-default">
                                                <input class="switch-input" name="allowed_methods[]" value="read"
                                                    type="checkbox" checked readonly onclick="return false;" />
                                                <span class="switch-label"></span>
                                                <span class="switch-handle"></span>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="activity_of_switch mb-1">
                                    <div class="activity_of_switch_item">
                                        <div class="okay_switch clearfix">
                                            <label class="switch_label">{$btr->rs__ra__method_write|escape}
                                                (POST)</label>
                                            <label class="switch switch-default">
                                                <input class="switch-input" name="allowed_methods[]" value="write"
                                                    type="checkbox" {if in_array('write', $methods_arr)}checked{/if} />
                                                <span class="switch-label"></span>
                                                <span class="switch-handle"></span>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="activity_of_switch mb-1">
                                    <div class="activity_of_switch_item">
                                        <div class="okay_switch clearfix">
                                            <label class="switch_label">{$btr->rs__ra__method_update|escape}
                                                (PUT/PATCH)</label>
                                            <label class="switch switch-default">
                                                <input class="switch-input" name="allowed_methods[]" value="update"
                                                    type="checkbox" {if in_array('update', $methods_arr)}checked{/if} />
                                                <span class="switch-label"></span>
                                                <span class="switch-handle"></span>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="activity_of_switch mb-1">
                                    <div class="activity_of_switch_item">
                                        <div class="okay_switch clearfix">
                                            <label class="switch_label">{$btr->rs__ra__method_delete|escape}
                                                (DELETE)</label>
                                            <label class="switch switch-default">
                                                <input class="switch-input" name="allowed_methods[]" value="delete"
                                                    type="checkbox" {if in_array('delete', $methods_arr)}checked{/if} />
                                                <span class="switch-label"></span>
                                                <span class="switch-handle"></span>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-2 col-md-3 col-sm-12">
                        <div class="activity_of_switch">
                            <div class="activity_of_switch_item">
                                <div class="okay_switch clearfix">
                                    <label class="switch_label">{$btr->general_enable|escape}</label>
                                    <label class="switch switch-default">
                                        <input class="switch-input" name="enabled" value='1' type="checkbox" {if
                                            $key->enabled}checked{/if}/>
                                        <span class="switch-label"></span>
                                        <span class="switch-handle"></span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="boxed">
        <div class="row">
            <div class="col-lg-12 col-md-12">
                <button type="submit" class="btn btn_small btn_blue float-md-right">
                    {include file='svg_icon.tpl' svgId='checked'}
                    <span>{$btr->general_apply|escape}</span>
                </button>
            </div>
        </div>
    </div>
</form>
{*Logs Section*}
<div class="boxed fn_toggle_wrap">
    <div class="heading_box">
        {$btr->rs__ra__logs|escape} ({$logs_count})
        <div class="toggle_arrow_wrap fn_toggle_card text-primary"></div>

   <button type="submit"
        form="delete_all_logs_form"
        class="btn btn_small btn_red float-right mr-1">
    {include file='svg_icon.tpl' svgId='trash'}
    {$btr->rs__ra__delete_all_logs}
</button>

<form id="delete_all_logs_form" method="post">
    <input type="hidden" name="action" value="delete_logs_all">
    <input type="hidden" name="id" value="{$key->id}">
     <input type="hidden" name="session_id" value="{$smarty.session.id}">
</form>
    </div>

    <div class="toggle_body_wrap on fn_card">
        {*Filters*}
        <div class="row">
            <div class="col-lg-12 col-md-12">
                <div class="fn_step-0 fn_toggle_wrap">
                    <div class="heading_box visible_md">
                        {$btr->general_filter|escape}
                        <div class="toggle_arrow_wrap fn_toggle_card text-primary">
                            <a class="btn-minimize" href="javascript:;"><i
                                    class="fa fn_icon_arrow fa-angle-down"></i></a>
                        </div>
                    </div>
                    <div class="boxed_sorting toggle_body_wrap off fn_card">
                        <div class="row">
                            <div class="col-md-3 col-lg-3 col-sm-12">
                                <div>
                                    <select class="selectpicker form-control" onchange="location = this.value;">
                                        <option value="{url method=null page=null}" {if !$filter_method}selected{/if}>
                                            {$btr->rs__ra__all_methods|escape}
                                        </option>
                                        <option value="{url page=null method='GET'}" {if $filter_method=='GET'
                                            }selected{/if}>GET</option>
                                        <option value="{url page=null method='POST'}" {if $filter_method=='POST'
                                            }selected{/if}>POST</option>
                                        <option value="{url page=null method='PUT'}" {if $filter_method=='PUT'
                                            }selected{/if}>PUT</option>
                                        <option value="{url page=null method='PATCH'}" {if $filter_method=='PATCH'
                                            }selected{/if}>PATCH</option>
                                        <option value="{url page=null method='DELETE'}" {if $filter_method=='DELETE'
                                            }selected{/if}>DELETE</option>
                                    </select>
                                </div>
                            </div>

                            <div class="col-lg-9 col-md-9 col-sm-12">
                                <div class="pull-right">
                                    <select onchange="location = this.value;" class="selectpicker form-control">
                                        <option value="{url limit=5 page=null}" {if $current_limit==5}selected{/if}>
                                            {$btr->general_show_by|escape} 5</option>
                                        <option value="{url limit=10 page=null}" {if $current_limit==10}selected{/if}>
                                            {$btr->general_show_by|escape} 10</option>
                                        <option value="{url limit=25 page=null}" {if $current_limit==25}selected{/if}>
                                            {$btr->general_show_by|escape} 25</option>
                                        <option value="{url limit=50 page=null}" {if $current_limit==50}selected{/if}>
                                            {$btr->general_show_by|escape} 50</option>
                                        <option value="{url limit=100 page=null}" {if $current_limit==100}selected{/if}>
                                            {$btr->general_show_by|escape} 100</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {if $logs}
        <div class="row">
            <div class="col-lg-12 col-md-12 col-sm-12">
                <form class="fn_form_list" method="post">
                    <input type="hidden" name="session_id" value="{$smarty.session.id}">
                    <input type="hidden" name="action" value="delete_logs">

                    <div class="okay_list">
                        {*Table header*}
                        <div class="okay_list_head">
                            <div class="okay_list_heading okay_list_check">
                                <input class="hidden_check fn_check_all" type="checkbox" id="check_all_1" name=""
                                    value="" />
                                <label class="okay_ckeckbox" for="check_all_1"></label>
                            </div>
                            <div class="okay_list_heading okay_list_log_date">{$btr->general_date|escape}</div>
                            <div class="okay_list_heading okay_list_log_endpoint">{$btr->rs__ra__endpoint|escape}</div>
                            <div class="okay_list_heading okay_list_log_method">{$btr->rs__ra__method|escape}</div>
                            <div class="okay_list_heading okay_list_log_status">{$btr->rs__ra__status_code|escape}</div>
                            <div class="okay_list_heading okay_list_log_time">{$btr->rs__ra__execution_time|escape}
                            </div>
                            <div class="okay_list_heading okay_list_log_ip">{$btr->rs__ra__ip_address|escape}</div>
                            <div class="okay_list_heading okay_list_close"></div>
                        </div>

                        <div id="sortable" class="okay_list_body sortable">
                            {foreach $logs as $log}
                            <div class="fn_row okay_list_body_item">
                                <div class="okay_list_row">
                                    <div class="okay_list_boding okay_list_check">
                                        <input class="hidden_check" type="checkbox" id="log_{$log->id}" name="check[]"
                                            value="{$log->id}" />
                                        <label class="okay_ckeckbox" for="log_{$log->id}"></label>
                                    </div>
                                    <div class="okay_list_boding okay_list_log_date">
                                        {$log->created_at|date_format:"%d.%m.%Y %H:%M:%S"}
                                    </div>
                                    <div class="okay_list_boding okay_list_log_endpoint">
                                        <code>{$log->endpoint|escape|truncate:50}</code>
                                    </div>
                                    <div class="okay_list_boding okay_list_log_method">
                                        <span
                                            class="tag tag-{if $log->method=='GET'}primary{elseif $log->method=='POST'}info{elseif $log->method=='PUT' || $log->method=='PATCH'}warning{elseif $log->method=='DELETE'}danger{else}secondary{/if} upercase">
                                            {$log->method|escape}
                                        </span>
                                    </div>
                                    <div class="okay_list_boding okay_list_log_status">
                                        <span
                                            class="tag tag-{if $log->status_code < 300}success{elseif $log->status_code < 400}info{elseif $log->status_code < 500}warning{else}danger{/if}">
                                            {$log->status_code}
                                        </span>
                                    </div>
                                    <div class="okay_list_boding okay_list_log_time">
                                        {$log->execution_time|string_format:"%.2f"}<span class="styled"><sup>
                                                ms</sup></span>
                                    </div>
                                    <div class="okay_list_boding okay_list_log_ip">
                                        {$log->ip_address|escape}
                                    </div>
                                    <div class="okay_list_boding okay_list_close">
                                        <button data-hint="{$btr->rs__ra__delete|escape}" type="button"
                                            class="btn_close fn_remove hint-bottom-right-t-info-s-small-mobile hint-anim"
                                            data-toggle="modal" data-target="#fn_action_modal"
                                            onclick="success_action($(this));">
                                            {include file='svg_icon.tpl' svgId='trash'}
                                        </button>
                                    </div>
                                </div>
                            </div>
                            {/foreach}
                        </div>

                        {*Mass actions block*}
                        <div class="okay_list_footer fn_action_block">
                            <div class="okay_list_foot_left">
                                <div class="okay_list_boding okay_list_drag"></div>
                                <div class="okay_list_heading okay_list_check">
                                    <input class="hidden_check fn_check_all" type="checkbox" id="check_all_2" name=""
                                        value="" />
                                    <label class="okay_ckeckbox" for="check_all_2"></label>
                                </div>
                                <div class="okay_list_option">
                                    <select name="action" class="selectpicker form-control">
                                        <option value="delete_logs">{$btr->general_delete|escape}</option>
                                    </select>
                                </div>
                            </div>
                            <button type="submit" class="btn btn_small btn_blue">
                                {include file='svg_icon.tpl' svgId='checked'}
                                <span>{$btr->general_apply|escape}</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-12 col-md-12 col-sm-12 txt_center">
                {include file='pagination.tpl'}
            </div>
        </div>
        {else}
        <div class="heading_box mt-1">
            <div class="text_grey">{$btr->rs__ra__no_logs|escape}</div>
        </div>
        {/if}
    </div>
</div>
<style>
    /* Column width proportions */
    .okay_list_log_date {
        width: 20%;
    }

    .okay_list_log_endpoint {
        width: 40%;
    }

    .okay_list_log_method {
        width: 10%;
    }

    .okay_list_log_status {
        width: 10%;
    }

    .okay_list_log_time {
        width: 10%;
    }

    .okay_list_log_ip {
        width: 10%;
    }

    .upercase {
        text-transform: uppercase;
        font-weight: bold;
    }

    .styled sup {
        color: orange;
        font-weight: bold;
        top: 0.1em !important;
    }
</style>