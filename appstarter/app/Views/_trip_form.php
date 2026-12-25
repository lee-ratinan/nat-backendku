<?php
/**
 * Form shared by the edit pages of Trip controller
 * @var array $row Current values, no 'id' means a new row
 * @var array $config Fields to show
 * @var string $save_url
 */
foreach ($config as $field => $field_config) {
    generate_form_field($field, $field_config, $row[$field] ?? '');
}
$required_fields = array_keys(array_filter($config, static fn($field_config) => !empty($field_config['required'])));
?>
<div class="text-end">
    <hr>
    <button class="btn btn-sm btn-outline-primary" id="btn-save"><i class="fa-solid fa-save fa-fw me-2"></i> Save</button>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        $('#btn-save').click(function (e) {
            e.preventDefault();
            for (const id of <?= json_encode($required_fields) ?>) {
                if ('' === $('#' + id).val().trim()) {
                    toastr.warning('Please ensure all mandatory fields are filled.');
                    $('#' + id).focus();
                    return;
                }
            }
            const button = $(this).prop('disabled', true);
            const data   = {mode: '<?= empty($row['id']) ? 'new' : 'edit' ?>', id: <?= (int) ($row['id'] ?? 0) ?>};
            for (const id of <?= json_encode(array_keys($config)) ?>) {
                data[id] = $('#' + id).val();
            }
            $.ajax({
                url: '<?= base_url(session()->locale . $save_url) ?>',
                type: 'post',
                data: data,
                success: function (response) {
                    if ('success' === response.status) {
                        toastr.success(response.toast);
                        setTimeout(function () {
                            window.location.href = response.redirect;
                        }, 1000);
                    } else {
                        button.prop('disabled', false);
                        toastr.error(response.toast);
                    }
                },
                error: function (xhr) {
                    button.prop('disabled', false);
                    toastr.error(xhr.responseJSON?.toast ?? '<?= lang('System.status_message.generic_error') ?>');
                }
            });
        });
    });
</script>
