<?php
/**
 * Champs d'un formulaire décrit par un catalogue.
 * @var list<array<string,mixed>> $fields
 * @var array<string,string> $values
 * @var array<string,string> $errors
 * @var array<string,list<array<string,mixed>>> $options
 */

use App\Support\Validator;

$values = $values ?? [];
$errors = $errors ?? [];
?>
<div class="form-grid">
<?php foreach ($fields as $f):
    $name = (string) $f['name'];
    $id = 'f_' . $name;
    $type = (string) ($f['type'] ?? 'text');
    $val = (string) ($values[$name] ?? '');
    $err = $errors[$name] ?? null;
    $required = !empty($f['required']);
    $describedBy = trim(($err ? $id . '_err ' : '') . (!empty($f['help']) ? $id . '_help' : ''));
    $attrs = ($required ? ' required' : '') . ($err ? ' aria-invalid="true"' : '') . ($describedBy !== '' ? ' aria-describedby="' . e($describedBy) . '"' : '');
?>
    <div class="field w-<?= e($f['width'] ?? 'full') ?><?= $err ? ' has-error' : '' ?>">
        <label for="<?= e($id) ?>"><?= e($f['label']) ?><?php if ($required): ?><span class="req" title="Obligatoire">*</span><?php endif; ?></label>

        <?php if ($type === 'select'):
            $opts = Validator::options($f, $options);
            $dep = isset($f['dependsOn'])
                ? ' data-depends-on="f_' . e($f['dependsOn']) . '" data-depends-attr="' . e($f['dependsAttr'] ?? 'station') . '"'
                : '';
        ?>
            <select class="input" id="<?= e($id) ?>" name="<?= e($name) ?>"<?= $attrs ?><?= $dep ?>>
                <option value=""><?= e($f['empty'] ?? ($required ? '— Choisir —' : '— Aucun —')) ?></option>
                <?php foreach ($opts as $o):
                    $data = '';
                    foreach (($o['data'] ?? []) as $k => $v) {
                        $data .= ' data-' . e($k) . '="' . e($v) . '"';
                    }
                ?>
                    <option value="<?= e($o['id']) ?>"<?= (string) $o['id'] === $val ? ' selected' : '' ?><?= !empty($o['disabled']) ? ' disabled' : '' ?><?= $data ?>><?= e($o['label']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if ($opts === [] && $required): ?>
                <small class="help">Aucun choix disponible pour le moment.</small>
            <?php endif; ?>

        <?php else:
            $htmlType = match ($type) {
                'email' => 'email', 'tel' => 'tel', 'date' => 'date',
                'number', 'decimal', 'hours' => 'number',
                default => 'text',
            };
            $extra = '';
            if ($htmlType === 'number') {
                $extra .= ' step="' . e($f['step'] ?? ($type === 'number' ? '1' : 'any')) . '"';
                $extra .= isset($f['min']) ? ' min="' . e($f['min']) . '"' : '';
                $extra .= isset($f['max']) ? ' max="' . e($f['max']) . '"' : '';
                $extra .= ' inputmode="decimal"';
            }
            if ($htmlType === 'date' && ($f['max'] ?? null) === 'today') {
                $extra .= ' max="' . date('Y-m-d') . '"';
            }
            if (isset($f['maxlength'])) {
                $extra .= ' maxlength="' . (int) $f['maxlength'] . '"';
            }
            if (isset($f['placeholder'])) {
                $extra .= ' placeholder="' . e($f['placeholder']) . '"';
            }
        ?>
            <input class="input" id="<?= e($id) ?>" name="<?= e($name) ?>" type="<?= e($htmlType) ?>" value="<?= e($val) ?>"<?= $extra . $attrs ?>>
        <?php endif; ?>

        <?php if (!empty($f['help'])): ?><small class="help" id="<?= e($id) ?>_help"><?= e($f['help']) ?></small><?php endif; ?>
        <?php if ($err): ?><small class="error" id="<?= e($id) ?>_err"><?= icon('alert', 13) ?> <?= e($err) ?></small><?php endif; ?>
    </div>
<?php endforeach; ?>
</div>
