<?php
/**
 * Plain PHP template for the Solic form.
 *
 * @var object $data
 * @var string $action
 * @var string $content
 * @var bool   $escapeContent
 * @var callable $e HTML escaper (equivalent of Blade's {{ }})
 */
?>
<style type="text/css">
    .solic-form {
        font: 13px Arial, Helvetica, sans-serif;
    }
    .solic-form .form-group {
        margin: 0px 0px 15px 0px;
    }
    .solic-form label {
        display: block;
        margin: 0px 0px 5px 0px;
    }
    .solic-form input{
        width: 100%;

    }
    .solic-form input,
    .solic-form textarea{
        box-sizing: border-box;
        -webkit-box-sizing: border-box;
        -moz-box-sizing: border-box;
        border: 1px solid #C2C2C2;
        box-shadow: 1px 1px 4px #EBEBEB;
        -moz-box-shadow: 1px 1px 4px #EBEBEB;
        -webkit-box-shadow: 1px 1px 4px #EBEBEB;
        border-radius: 3px;
        -webkit-border-radius: 3px;
        -moz-border-radius: 3px;
        padding: 7px;
        outline: none;
    }
    .solic-form input:focus,
    .solic-form textarea:focus{
        border: 1px solid #0C0;
    }
    .solic-form textarea{
        height:100px;
        width: 100%;
    }
    .solic-form input[type=submit],
    .solic-form input[type=button]{
        border: none;
        padding: 8px 15px 8px 15px;
        background: #FF8500;
        color: #fff;
        box-shadow: 1px 1px 4px #DADADA;
        -moz-box-shadow: 1px 1px 4px #DADADA;
        -webkit-box-shadow: 1px 1px 4px #DADADA;
        border-radius: 3px;
        -webkit-border-radius: 3px;
        -moz-border-radius: 3px;
    }
    .solic-form input[type=submit]:hover,
    .solic-form input[type=button]:hover{
        background: #EA7B00;
        color: #fff;
    }
<?php foreach ($data->fields as $token): ?>
<?php if ($token->type === 'honeypot'): ?>
    .form-group.<?= $e($token->field_token) ?> {
        display: none;
    }
<?php endif; ?>
<?php endforeach; ?>
</style>

<div class="solic-form">
    <form id="<?= $e($data->name) ?>" action="<?= $e($action) ?>" method="post">
        <input type="hidden" name="csrf_token" value="<?= $e($data->csrf_token) ?>" />
<?php foreach ($data->fields as $field): ?>
        <div class="form-group <?= $e($field->field_token) ?>">
            <label for="<?= $e($field->field_token) ?>"><?= $e($field->name) ?></label>
<?php if ($field->type === 'textarea'): ?>
            <textarea name="<?= $e($field->field_token) ?>" id="<?= $e($field->field_token) ?>"></textarea>
<?php else: ?>
            <input type="<?= $e($field->type === 'honeypot' ? 'text' : $field->type) ?>" name="<?= $e($field->field_token) ?>" id="<?= $e($field->field_token) ?>" />
<?php endif; ?>
        </div>
<?php endforeach; ?>
        <input type="submit" name="submit_button" value="Send" />
    </form>
</div>

<?php if ($escapeContent === false): ?>
<?= $content ?>

<?php else: ?>
<?= $e($content) ?>

<?php endif; ?>
