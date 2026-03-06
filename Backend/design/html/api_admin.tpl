{* Title *}
{$meta_title=$btr->rs__ra__title scope=global}

{*Название страницы*}
<div class="main_header">
    <div class="main_header__item">
        <div class="main_header__inner">
            <div class="box_heading heading_page">
                {$btr->rs__ra__title|escape}
            </div>
            <div class="box_btn_heading">
                <a class="btn btn_small btn-info fn_fancybox_button" href="#fn_create_api">
                    {include file='svg_icon.tpl' svgId='plus'}
                    <span>{$btr->rs__ra__create_key|escape}</span>
                </a>
            </div>
        </div>
    </div>
</div>

{* Messages *}
{if $message_error}
<div class="row">
    <div class="col-lg-12 col-md-12 col-sm-12">
        <div class="alert alert--center alert--icon alert--error">
            <div class="alert__content">
                <div class="alert__title">
                    {if $message_error=='api_key_creation_failed'}
                    {$btr->rs__ra__api_key_creation_failed|escape}
                    {elseif $message_error=='empty_name'}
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

{if $new_key}
<div class="row">
    <div class="col-md-12 ">
        <div class="alert alert--icon alert--success">
            <div class="alert__content">
                <div class="alert__title mb-q">{$btr->rs__ra__new_key_created|escape}</div>
                <div class="text_box">
                    <p>
                        {$btr->rs__ra__your_api_key} :
                        <a href="" class="fn_clipboard hint-bottom-middle-t-info-s-small-mobile"
                            data-hint="Click to copy" data-hint-copied="✔ Copied to clipboard">{$new_key}</a>
                        <br><span>{$btr->rs__ra__save_key_warning|escape}</span>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
{/if}

{* Page Header *}
{* <div class="page-header d-flex justify-content-between align-items-center mb-4">

    <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#createKeyModal">
        <i class="fa fa-plus"></i> {$btr->rs__ra__create_key|escape}
    </button>
</div>
*}

{* Statistics *}
<div class="boxed wrap_view_info">
    <div class="view_info_dates">
        <div class="view_info_dates__title">{$btr->rs__ra__keys_list|escape}:</div>
    </div>
    <div class="view_info_visited">
        <div class="view_info_visited__item">
            <div class="view_info_visited__inner">
                <div class="view_info_visited__left">
                    <div class="view_info_visited__status" style="color: #209db0;">{$btr->rs__ra__total_keys|escape}
                    </div>
                    <div class="view_info_visited__percent"></div>
                </div>
                <div class="view_info_visited__right">
                    <div class="view_info_visited__count">{$products_count}</div>
                </div>
            </div>
        </div>
        <div class="view_info_visited__item">
            <div class="view_info_visited__inner">
                <div class="view_info_visited__left">
                    <div class="view_info_visited__status" style="color: #444fab;">{$btr->rs__ra__active_keys|escape}
                    </div>
                    <div class="view_info_visited__percent"></div>
                </div>
                <div class="view_info_visited__right">
                    <div class="view_info_visited__count">{$keys_active_count}</div>
                </div>
            </div>
        </div>
        <div class="view_info_visited__item">
            <div class="view_info_visited__inner">
                <div class="view_info_visited__left">
                    <div class="view_info_visited__status" style="color: #b57624;">{$btr->rs__ra__total_requests|escape}
                    </div>
                    <div class="view_info_visited__percent"></div>
                </div>
                <div class="view_info_visited__right">
                    <div class="view_info_visited__count">{$total_requests}</div>
                </div>
            </div>
        </div>
        <div class="view_info_visited__item">
            <div class="view_info_visited__inner">
                <div class="view_info_visited__left">
                    <div class="view_info_visited__status" style="color: #2c8c17;">{$btr->rs__ra__success_rate|escape}
                    </div>
                    <div class="view_info_visited__percent"></div>
                </div>
                <div class="view_info_visited__right">
                    <div class="view_info_visited__count">{$success_requests}%</div>
                </div>
            </div>
        </div>

    </div>
</div>


{* API Keys Table *}
<div class="boxed fn_toggle_wrap">
    <div class="row">
        <div class="col-lg-12 col-md-12 ">
            <div class="fn_step-0 fn_toggle_wrap">
                <div class="heading_box visible_md">
                    {$btr->general_filter|escape}
                    <div class="toggle_arrow_wrap fn_toggle_card text-primary">
                        <a class="btn-minimize" href="javascript:;"><i class="fa fn_icon_arrow fa-angle-down"></i></a>
                    </div>
                </div>
                <div class="boxed_sorting toggle_body_wrap off fn_card">
                    <div class="row">
                        <div class="col-md-3 col-lg-3 col-sm-12">
                            <div>
                                <select class="selectpicker form-control" onchange="location = this.value;">
                                    <option value="{url filter=null page=null}" {if !$filter}selected{/if}>
                                        {$btr->rs__ra__all_keys|escape}
                                    </option>
                                    <option value="{url page=null filter='enabled'}" {if $filter=='enabled'
                                        }selected{/if}>
                                        {$btr->rs__ra__enabled|escape}
                                    </option>
                                    <option value="{url page=null filter='disabled'}" {if $filter=='disabled'
                                        }selected{/if}>
                                        {$btr->rs__ra__disabled|escape}
                                    </option>
                                </select>
                            </div>
                        </div>
                        <div class="col-lg-9 col-md-9 col-sm-12">
                            <div class="pull-right">
                                <select onchange="location = this.value;" class="selectpicker form-control">
                                    <option value="{url limit=5}" {if $current_limit==5}selected{/if}>
                                        {$btr->general_show_by|escape} 5</option>
                                    <option value="{url limit=10}" {if $current_limit==10}selected{/if}>
                                        {$btr->general_show_by|escape} 10</option>
                                    <option value="{url limit=25}" {if $current_limit==25}selected{/if}>
                                        {$btr->general_show_by|escape} 25</option>
                                    <option value="{url limit=50}" {if $current_limit==50}selected{/if}>
                                        {$btr->general_show_by|escape} 50</option>
                                    <option value="{url limit=100}" {if $current_limit==100}selected="" {/if}>
                                        {$btr->general_show_by|escape} 100</option>
                                </select>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>

    {if $keys}
    <div class="row">
        <div class="col-lg-12 col-md-12 col-sm-12">
            <form class="fn_form_list" method="post">
                <input type="hidden" name="session_id" value="{$smarty.session.id}">
                <div class="okay_list">
                    {*Шапка таблицы*}
                    <div class="okay_list_head">
                        <div class="okay_list_heading okay_list_check">
                            <input class="hidden_check fn_check_all" type="checkbox" id="check_all_1" name=""
                                value="" />
                            <label class="okay_ckeckbox" for="check_all_1"></label>
                        </div>
                        <div class="okay_list_heading okay_list_api_name">{$btr->rs__ra__key_name}</div>
                        <div class="okay_list_heading okay_list_api_key">{$btr->rs__ra__api_key|escape}</div>
                        <div class="okay_list_heading okay_list_api_allowed_methods">
                            {$btr->rs__ra__allowed_methods|escape}</div>
                        <div class="okay_list_heading okay_list_api_total_requests">
                            {$btr->rs__ra__total_requests|escape}</div>
                        <div class="okay_list_heading okay_list_api_last_used">{$btr->rs__ra__last_used}</div>
                        <div class="okay_list_heading okay_list_status">{$btr->general_enable|escape}</div>
                        <div class="okay_list_heading okay_list_setting okay_list_pages_setting">
                            {$btr->general_activities|escape}</div>
                        <div class="okay_list_heading okay_list_close"></div>
                    </div>
                    <div id="sortable" class="okay_list_body sortable">

                        {foreach $keys as $key}
                        <div class="fn_row okay_list_body_item">
                            <div class="okay_list_row">
                                <div class="okay_list_boding okay_list_check">
                                    <input class="hidden_check" type="checkbox" id="id_{$key->id}" name="check[]"
                                        value="{$key->id}" />
                                    <label class="okay_ckeckbox" for="id_{$key->id}"></label>
                                </div>
                                <div class="okay_list_boding okay_list_api_name">
                                    {$key->name|escape}

                                </div>
                                <div class="okay_list_boding okay_list_api_key">
                                    <a class="code fn_clipboard hint-bottom-middle-t-info-s-small-mobile"
                                        data-hint="Click to copy"
                                        data-hint-copied="✔ Copied to clipboard">{$key->api_key|escape}</a>

                                </div>
                                <div class="okay_list_boding okay_list_api_allowed_methods">
                                    {if $key->allowed_methods}
                                    {assign var="methods" value=","|explode:$key->allowed_methods}
                                    {assign var="methodCount" value=$methods|count}
                                    {if $methodCount >= 4}
                                    <span class="tag tag-success">{$btr->rs__ra__all_methods|escape}</span>
                                    {else}
                                    {foreach $methods as $method}
                                    {assign var="methodName" value=$method|trim}
                                    {if $methodName == 'read'}
                                    <span class="tag tag-primary">{$btr->rs__ra__method_read|escape}</span>
                                    {elseif $methodName == 'write'}
                                    <span class="tag tag-info">{$btr->rs__ra__method_write|escape}</span>
                                    {elseif $methodName == 'update'}
                                    <span class="tag tag-warning">{$btr->rs__ra__method_update|escape}</span>
                                    {elseif $methodName == 'delete'}
                                    <span class="tag tag-danger">{$btr->rs__ra__method_delete|escape}</span>
                                    {else}
                                    <span class="tag tag-secondary">{$methodName|escape}</span>
                                    {/if}
                                    {/foreach}
                                    {/if}
                                    {else}
                                    <span class="tag tag-secondary">{$btr->rs__ra__no_methods|escape}</span>
                                    {/if}
                                </div>
                                <div class="okay_list_boding okay_list_api_total_requests">
                                    {$key->total_requests|escape}

                                </div>
                                <div class="okay_list_boding okay_list_api_last_used">
                                    {$key->last_used_at|date_format:"%d.%m.%Y %H:%M"}

                                </div>
                                <div class="okay_list_boding okay_list_status">
                                    {*visible*}
                                    <label class="switch switch-default ">
                                        <input
                                            class="switch-input fn_ajax_action {if $key->enabled}fn_active_class{/if}"
                                            data-controller="roka_studio__rest_api" data-action="enabled"
                                            data-id="{$key->id}" name="enabled" value="1" type="checkbox" {if
                                            $key->enabled}checked=""{/if}/>
                                        <span class="switch-label"></span>
                                        <span class="switch-handle"></span>
                                    </label>
                                </div>

                                <div class="okay_list_setting okay_list_pages_setting">
                                    {*view*}
                                    <a  href="{url controller=[RokaStudio,RestApi,RestApiLogAdmin] id=$key->id return=$smarty.server.REQUEST_URI}" data-hint="{$btr->rs__ra__view_logs|escape}" class="setting_icon
                                        setting_icon_open hint-bottom-middle-t-info-s-small-mobile hint-anim">
                                        {include file='svg_icon.tpl' svgId='eye'}
                                    </a>
                                </div>
                                <div class="okay_list_boding okay_list_close">
                                    {*delete*}
                                    <button data-hint="{$btr->rs__ra__delete|escape}" type="button"
                                        class="btn_close fn_remove hint-bottom-right-t-info-s-small-mobile  hint-anim"
                                        data-toggle="modal" data-target="#fn_action_modal"
                                        onclick="success_action($(this));">
                                        {include file='svg_icon.tpl' svgId='trash'}
                                    </button>
                                </div>
                            </div>
                        </div>
                        {/foreach}
                    </div>

                    {*Блок массовых действий*}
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
                                    <option value="enable">{$btr->general_do_enable|escape}</option>
                                    <option value="disable">{$btr->general_do_disable|escape}</option>
                                    <option value="delete">{$btr->general_delete|escape}</option>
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
        <div class="col-lg-12 col-md-12 col-sm 12 txt_center">
            {include file='pagination.tpl'}
        </div>
    </div>
    {else}
    <div class="heading_box mt-1">
        <div class="text_grey">{$btr->rs__ra__no_keys|escape}</div>
    </div>
    {/if}
</div>

{* -- END API Keys -- *}

<div id="fn_create_api" class="popup" style="display: none;">

    <form method="post" class="popup__content">
        <input type=hidden name="session_id" value="{$smarty.session.id}">
        <input type="hidden" name="action" value="create_key">
        <div class="popup__header">
            <div class="popup__title">
                <span data-language="rs__ra__create_new_key">{$btr->rs__ra__create_new_key|escape}</span>
            </div>
        </div>
        <div class="popup__body">
            <p>{$btr->rs__ra__add_key_desc}</p>
            <div class="form-group">
                <label>{$btr->rs__ra__key_name|escape} *</label>
                <input type="text" name="name" class="form-control"
                    placeholder="{$btr->rs__ra__key_name_placeholder|escape}">
            </div>

            <div class="form-group">
                <label>{$btr->rs__ra__allowed_methods|escape}</label>
                <div class="activity_of_switch mb-1">
                    <div class="activity_of_switch_item"> {* row block *}
                        <div class="okay_switch clearfix">
                            <label class="switch_label">{$btr->rs__ra__method_read|escape} (GET)
                            </label>
                            <label class="switch switch-default">
                                <input class="switch-input read-only-checkbox" name="allowed_methods[]" value="read"
                                    type="checkbox" checked="checked" readonly onclick="return false;" />
                                <span class="switch-label"></span>
                                <span class="switch-handle"></span>
                            </label>
                        </div>
                    </div>
                </div>
                <div class="activity_of_switch mb-1">
                    <div class="activity_of_switch_item"> {* row block *}
                        <div class="okay_switch clearfix">
                            <label class="switch_label">{$btr->rs__ra__method_write|escape} (POST)
                            </label>
                            <label class="switch switch-default">
                                <input class="switch-input" name="allowed_methods[]" value='write' type="checkbox" />
                                <span class="switch-label"></span>
                                <span class="switch-handle"></span>
                            </label>
                        </div>
                    </div>
                </div>
                <div class="activity_of_switch mb-1">
                    <div class="activity_of_switch_item"> {* row block *}
                        <div class="okay_switch clearfix">
                            <label class="switch_label">{$btr->rs__ra__method_update|escape} (PUT/PATCH)
                            </label>
                            <label class="switch switch-default">
                                <input class="switch-input" name="allowed_methods[]" value='update' type="checkbox" />
                                <span class="switch-label"></span>
                                <span class="switch-handle"></span>
                            </label>
                        </div>
                    </div>
                </div>
                <div class="activity_of_switch mb-1">
                    <div class="activity_of_switch_item"> {* row block *}
                        <div class="okay_switch clearfix">
                            <label class="switch_label">{$btr->rs__ra__method_delete|escape} (DELETE)
                            </label>
                            <label class="switch switch-default">
                                <input class="switch-input" name="allowed_methods[]" value='delete' type="checkbox" />
                                <span class="switch-label"></span>
                                <span class="switch-handle"></span>
                            </label>
                        </div>
                    </div>
                </div>
                <small class="form-text text-muted">
                    {$btr->rs__ra__methods_help|escape}
                </small>
            </div>

            <div class="form-roup">
                <div class="activity_of_switch mb-1">
                    <div class="activity_of_switch_item"> {* row block *}
                        <div class="okay_switch clearfix">
                            <label class="switch_label">{$btr->rs__ra__active|escape}
                            </label>
                            <label class="switch switch-default">
                                <input class="switch-input" name="status" value='1' type="checkbox" />
                                <span class="switch-label"></span>
                                <span class="switch-handle"></span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="popup__footer">
                <button type="submit" class="btn btn_small btn_blue add">
                    {include file='svg_icon.tpl' svgId='exchange'}
                    <span>{$btr->rs__ra__generate_key|escape}</span>
                </button>
            </div>
        </div>

    </form>

</div>

<script>
    sclipboard();

    $('.fn_fancybox_button').on('click', function (e) {
        e.preventDefault();
        $.fancybox.open({
            src: $(this).attr('href'),
            type: 'inline',
            touch: false,
            baseClass: 'fancybox-custom-size'
        });
    });

</script>
<style>
    .okay_list_api_name {
        width: 10%;
    }

    .okay_list_api_key {
        width: 35%;
    }

    .okay_list_api_allowed_methods {
        width: 15%;
    }

    .okay_list_api_total_requests {
        min-width: 10%;
    }

    .okay_list_api_last_used {
        min-width: 12%;
    }

    .okay_list_status {
        min-width: 8%;
    }

    .code {
        padding: 0.2rem 0.4rem;
        font-size: 90%;
        color: #bd4147;
        background-color: #f7f7f9;
    }

    .fancybox-custom-size .fancybox-content {
        width: 750px;
        max-width: 90%;
        padding: 20px;
    }

    .read-only-checkbox {
        pointer-events: none;
        opacity: 0.7;
    }
</style>